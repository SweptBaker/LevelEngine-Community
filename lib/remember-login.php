<?php
declare(strict_types=1);

const LE_REMEMBER_COOKIE='le_remember';
const LE_REMEMBER_SECONDS=30*86400;

function le_remember_prepare_sso(): void {
    if((string)parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)!=='/levelgame-id.php'||($_SERVER['REQUEST_METHOD']??'')!=='GET'||($_GET['action']??'')!=='start')return;
    start_session();unset($_SESSION['twofa_remember']);$_SESSION['le_remember_sso_choice']=($_GET['remember']??'1')!=='0';
}
function le_remember_verified_sso(int $userId): ?array {
    $verified=$GLOBALS['le_lgid_verified_login']??null;
    if(!is_array($verified)||($verified['expires']??0)<=time())return null;
    $q=db()->prepare('SELECT 1 FROM sso_identities WHERE user_id=? AND subject=?');$q->execute([$userId,$verified['subject']??'']);
    return $q->fetchColumn()?$verified+['user_id'=>$userId]:null;
}

function le_remember_cookie(string $value,int $expires): void {
    setcookie(LE_REMEMBER_COOKIE,$value,['expires'=>$expires,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    if($value==='')unset($_COOKIE[LE_REMEMBER_COOKIE]);else $_COOKIE[LE_REMEMBER_COOKIE]=$value;
}
function le_remember_parts(): ?array {
    $raw=$_COOKIE[LE_REMEMBER_COOKIE]??null;
    return is_string($raw)&&preg_match('/^([a-f0-9]{32})\.([a-f0-9]{64})$/D',$raw,$m)?[$m[1],$m[2]]:null;
}
function le_remember_forget(): void {
    if($parts=le_remember_parts()){
        try{db()->prepare('DELETE FROM le_remember_logins WHERE selector=? AND (validator_hash=? OR (previous_hash=? AND previous_until>=NOW()))')->execute([$parts[0],hash('sha256',$parts[1]),hash('sha256',$parts[1])]);}
        catch(Throwable $error){levelengine_log('error','Nie udało się usunąć zapamiętanego logowania.');}
    }
    if(isset($_COOKIE[LE_REMEMBER_COOKIE]))le_remember_cookie('',time()-3600);
    unset($_SESSION['le_remember_enabled'],$_SESSION['le_remember_sso_reauth']);
}
function le_remember_login(int $userId,bool $enabled,?array $sso=null): void {
    le_remember_forget();
    $_SESSION['le_remember_enabled']=$enabled;
    if(!$enabled||!le_https())return;
    try {
        $q=db()->prepare("SELECT session_version FROM users WHERE id=? AND status='active'");$q->execute([$userId]);$version=$q->fetchColumn();
        if($version===false)return;
        $sealed=null;
        if($sso!==null){
            if(($sso['user_id']??0)!==$userId||($sso['expires']??0)<=time())return;
            le_vault_init();$sealed=le_encrypt(json_encode($sso,JSON_THROW_ON_ERROR));
        }
        $selector=bin2hex(random_bytes(16));$validator=bin2hex(random_bytes(32));$expires=time()+LE_REMEMBER_SECONDS;
        db()->prepare('INSERT INTO le_remember_logins(selector,validator_hash,user_id,session_version,sso_session,expires_at) VALUES(?,?,?,?,?,FROM_UNIXTIME(?))')
            ->execute([$selector,hash('sha256',$validator),$userId,(int)$version,$sealed,$expires]);
        db()->exec('DELETE FROM le_remember_logins WHERE expires_at<NOW() LIMIT 100');
        le_remember_cookie($selector.'.'.$validator,$expires);
    }catch(Throwable $error){$_SESSION['le_remember_enabled']=false;levelengine_log('error','Nie udało się zapamiętać logowania. Bieżąca sesja pozostaje aktywna.');}
}
function le_remember_restore(): void {
    static $attempted=false;
    if($attempted||!empty($_SESSION['user_id'])||!isset($_COOKIE[LE_REMEMBER_COOKIE]))return;
    $attempted=true;
    if(!le_https()||!($parts=le_remember_parts())){le_remember_cookie('',time()-3600);return;}
    $pdo=db();
    try {
        $pdo->beginTransaction();
        $q=$pdo->prepare('SELECT r.*,UNIX_TIMESTAMP(r.expires_at) expires_ts,UNIX_TIMESTAMP(r.previous_until) previous_ts,u.status,u.session_version current_version FROM le_remember_logins r JOIN users u ON u.id=r.user_id WHERE r.selector=? FOR UPDATE');$q->execute([$parts[0]]);$row=$q->fetch();
        $hash=hash('sha256',$parts[1]);
        $current=$row&&hash_equals($row['validator_hash'],$hash);
        $previous=$row&&!empty($row['previous_hash'])&&(int)$row['previous_ts']>=time()&&hash_equals($row['previous_hash'],$hash);
        if(!$row||(!$current&&!$previous)){$pdo->commit();le_remember_cookie('',time()-3600);return;}
        if($row['status']!=='active'||(int)$row['session_version']!==(int)$row['current_version']||(int)$row['expires_ts']<=time()){
            $pdo->prepare('DELETE FROM le_remember_logins WHERE selector=?')->execute([$parts[0]]);$pdo->commit();le_remember_cookie('',time()-3600);return;
        }
        $sso=null;
        if($row['sso_session']!==null){
            $sso=json_decode(le_decrypt($row['sso_session']),true,16,JSON_THROW_ON_ERROR);
            if(!is_array($sso)||($sso['user_id']??0)!==(int)$row['user_id'])throw new RuntimeException('Nieprawidłowe zapamiętane logowanie ID.');
            if(($sso['expires']??0)<=time()){
                $pdo->commit();$_SESSION['le_remember_sso_reauth']=true;return;
            }
            $sso['checked']=0; // Revalidate centrally; never restore ID as an independent local login.
        }
        $next=null;
        if($current){
            $next=bin2hex(random_bytes(32));
            $pdo->prepare('UPDATE le_remember_logins SET previous_hash=validator_hash,previous_until=DATE_ADD(NOW(),INTERVAL 60 SECOND),validator_hash=?,last_used_at=NOW() WHERE selector=?')
                ->execute([hash('sha256',$next),$parts[0]]);
        }
        $pdo->commit();
        session_regenerate_id(true);
        $_SESSION['csrf']=bin2hex(random_bytes(32));$_SESSION['user_id']=(int)$row['user_id'];$_SESSION['session_version']=(int)$row['current_version'];$_SESSION['le_remember_enabled']=true;
        unset($_SESSION['lgid'],$_SESSION['lgid_pending'],$_SESSION['lgid_mfa_pending'],$_SESSION['twofa_pending'],$_SESSION['twofa_pending_until'],$_SESSION['twofa_remember'],$_SESSION['le_remember_sso_reauth'],$_SESSION['le_remember_reauth_attempted']);
        if($sso!==null)$_SESSION['lgid']=$sso;
        if($next!==null)le_remember_cookie($parts[0].'.'.$next,(int)$row['expires_ts']);
    }catch(Throwable $error){
        if($pdo->inTransaction())$pdo->rollBack();
        le_remember_cookie('',time()-3600);levelengine_log('error','Nie udało się odtworzyć zapamiętanego logowania.');
    }
}
function le_remember_reauthorize(): void {
    if(empty($_SESSION['le_remember_sso_reauth'])||!empty($_SESSION['le_remember_reauth_attempted']))return;
    $path=(string)parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
    if(($_SERVER['REQUEST_METHOD']??'')!=='GET'||!str_contains((string)($_SERVER['HTTP_ACCEPT']??''),'text/html')
        ||str_starts_with($path,'/hub/api/')||str_starts_with($path,'/admin/')||in_array($path,['/levelgame-id.php','/logout','/account/logout'],true)||!lgid_config())return;
    $_SESSION['le_remember_reauth_attempted']=true;
    redirect('/levelgame-id.php?action=start&remember=1');
}
