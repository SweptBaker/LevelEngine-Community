<?php
declare(strict_types=1);
/** Shared first-party LevelGame client for LevelEngine and LevelPromo. */
function lgid_sites():array{return ['www'=>'https://www.levelgame.pl','mc'=>'https://mc.levelgame.pl','mta'=>'https://mta.levelgame.pl','cms'=>'https://cms.levelgame.pl'];}
function lgid_config():?array {
    if(function_exists('cfg')&&cfg('edition')==='public-community')return null;
    static $loaded=false,$config=null;if($loaded)return $config;$loaded=true;
    $file=dirname(__DIR__).'/storage/levelgame-id.php';if(!is_file($file))return null;
    $c=require $file;
    if(!is_array($c)||empty($c['enabled'])||!isset(lgid_sites()[$c['site']??''])||($c['client_id']??'')!=='levelgame-'.$c['site']||!preg_match('/^[a-f0-9]{64}$/D',$c['client_secret']??''))return null;
    return $config=$c;
}
function lgid_callback(array $c):string{return lgid_sites()[$c['site']].'/levelgame-id.php?action=callback';}
function lgid_schema():void {
    db()->exec('CREATE TABLE IF NOT EXISTS sso_identities (subject CHAR(36) NOT NULL PRIMARY KEY,user_id INT UNSIGNED NOT NULL UNIQUE,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_sso_local_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
function lgid_http(string $endpoint,?array $data=null,?string $bearer=null):array {
    $c=lgid_config();if(!$c||!function_exists('curl_init'))throw new RuntimeException('SSO nie jest skonfigurowane.');
    if(!in_array($endpoint,['token','userinfo','account-emails'],true))throw new RuntimeException('Nieznany endpoint.');
    $ch=curl_init('https://api.levelgame.pl/v1/sso/'.$endpoint);$body='';$headers=['Accept: application/json'];
    if($bearer!==null){if(!preg_match('/^[a-f0-9]{64}$/D',$bearer))throw new RuntimeException('Nieprawidłowy token.');$headers[]='Authorization: Bearer '.$bearer;}
    $options=[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>8,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_HTTPHEADER=>$headers,CURLOPT_WRITEFUNCTION=>static function($h,string $part)use(&$body):int{if(strlen($body)+strlen($part)>16384)return 0;$body.=$part;return strlen($part);}];
    if($data!==null){$options[CURLOPT_POST]=true;$options[CURLOPT_POSTFIELDS]=http_build_query($data,'','&',PHP_QUERY_RFC3986);$options[CURLOPT_HTTPAUTH]=CURLAUTH_BASIC;$options[CURLOPT_USERPWD]=$c['client_id'].':'.$c['client_secret'];}
    curl_setopt_array($ch,$options);$ok=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
    if($ok===false||$status!==200)throw new RuntimeException('Nie udało się potwierdzić logowania w ID.');
    $r=json_decode($body,true,16,JSON_THROW_ON_ERROR);if(!is_array($r))throw new RuntimeException('Nieprawidłowa odpowiedź ID.');return $r;
}
function lgid_identity(string $token,array $c):array {
    $r=lgid_http('userinfo',null,$token);
    if(($r['iss']??'')!=='https://id.levelgame.pl'||($r['aud']??'')!==$c['client_id']||!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D',$r['sub']??'')||!is_int($r['exp']??null)||$r['exp']<=time()||!is_string($r['username']??null))throw new RuntimeException('Nieprawidłowa tożsamość ID.');
    if((string)parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)==='/levelgame-id.php'&&($_GET['action']??'')==='callback')
        $GLOBALS['le_lgid_verified_login']=['subject'=>$r['sub'],'token'=>$token,'expires'=>$r['exp'],'checked'=>time()];
    return $r;
}
function lgid_subject(mixed $sub): bool {
    return is_string($sub)&&preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D',$sub)===1;
}
function lgid_email_claims(array $claims): ?array {
    $email=$claims['email']??null;
    $verified=$claims['email_verified']??null;
    if(!is_string($email)||strlen($email)>190||!filter_var($email,FILTER_VALIDATE_EMAIL)||!is_bool($verified)){
        return null;
    }
    return [$email,(int)$verified];
}
function lgid_email_store(string $subject,?array $email): void {
    db()->prepare('UPDATE sso_identities SET id_email=?,id_email_verified=?,id_email_synced_at=UTC_TIMESTAMP() WHERE subject=?')
        ->execute([$email[0]??null,$email[1]??null,$subject]);
}
function lgid_email_cache(array $identity): void {
    if(!lgid_subject($identity['sub']??null)||($identity['aud']??null)!=='levelgame-www')return;
    $email=lgid_email_claims($identity);
    if($email!==null)lgid_email_store($identity['sub'],$email);
}
function lgid_refresh_email(array $identity): void {
    try{lgid_email_cache($identity);}
    catch(Throwable $e){levelengine_log('error','Nie udało się zapisać danych e-mail LevelGame ID.');}
}
function lgid_email_batch_data(array $response,array $subjects): array {
    if(($response['issuer']??'')!=='https://id.levelgame.pl'||($response['client_id']??'')!=='levelgame-www'
        ||!is_array($response['accounts']??null)||!array_is_list($response['accounts'])){
        throw new RuntimeException('Nieprawidłowa odpowiedź synchronizacji LevelGame ID.');
    }
    $emails=array_fill_keys($subjects,null);
    foreach($response['accounts'] as $account){
        if(!is_array($account)||!lgid_subject($account['sub']??null)||!array_key_exists($account['sub'],$emails)
            ||$emails[$account['sub']]!==null||($email=lgid_email_claims($account))===null){
            throw new RuntimeException('Nieprawidłowa odpowiedź synchronizacji LevelGame ID.');
        }
        $emails[$account['sub']]=$email;
    }
    return $emails;
}
function lgid_email_sync_due(): int {
    $config=lgid_config();
    if(!$config||$config['site']!=='www'||lg_site_profile()!=='network')return 0;
    $pdo=db();
    if((int)$pdo->query("SELECT GET_LOCK(CONCAT('lgid_email_',MD5(DATABASE())),0)")->fetchColumn()!==1)return 0;
    try{
        $subjects=$pdo->query("SELECT subject FROM sso_identities
            WHERE id_email_synced_at IS NULL OR id_email_synced_at<=UTC_TIMESTAMP()-INTERVAL 10 MINUTE
            ORDER BY id_email_synced_at,subject LIMIT 40")->fetchAll(PDO::FETCH_COLUMN);
        if(!$subjects)return 0;
        $emails=lgid_email_batch_data(lgid_http('account-emails',['subjects'=>$subjects]),$subjects);
        $pdo->beginTransaction();
        try{
            foreach($emails as $subject=>$email)lgid_email_store($subject,$email);
            $pdo->commit();
        }catch(Throwable $e){
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
        return count($emails);
    }finally{
        $pdo->query("SELECT RELEASE_LOCK(CONCAT('lgid_email_',MD5(DATABASE())))");
    }
}
function lgid_email_record(int $uid): ?array {
    $q=db()->prepare('SELECT id_email,id_email_verified FROM sso_identities WHERE user_id=?');
    $q->execute([$uid]);
    return $q->fetch()?:null;
}
function lgid_email_view(array $user,?array $linked): array {
    if($linked!==null||str_ends_with(strtolower((string)$user['email']),'@accounts.levelgame.invalid')){
        $email=$linked['id_email']??null;
        return [
            'email'=>$email,
            'verified'=>$email!==null?(bool)$linked['id_email_verified']:null,
            'central'=>true,
        ];
    }
    return ['email'=>$user['email'],'verified'=>!empty($user['email_verified_at']),'central'=>false];
}
function lgid_email_status(array $data): string {
    return match($data['verified']){
        true=>'E-mail potwierdzony',
        false=>'E-mail niepotwierdzony',
        null=>'Oczekuje na dane z LevelGame ID',
    };
}

function lgid_user(array $identity):int {
    $pdo=db();lgid_schema();
    $q=$pdo->prepare('SELECT user_id FROM sso_identities WHERE subject=?');$q->execute([$identity['sub']]);$existing=$q->fetchColumn();if($existing){lgid_refresh_email($identity);return (int)$existing;}
    $pdo->beginTransaction();try{
        // Deliberately never match existing local accounts by email or username.
        $username=preg_match('/^[A-Za-z0-9_]{3,32}$/D',$identity['username']??'')?$identity['username']:'LGID_'.substr(str_replace('-','',$identity['sub']),0,16);
        $q=$pdo->prepare('SELECT id FROM users WHERE username=?');$q->execute([$username]);if($q->fetchColumn())$username.='_'.bin2hex(random_bytes(4));
        $q=$pdo->prepare('INSERT INTO users(username,display_name,email,password_hash,role_id,status) VALUES(?,?,?,?,4,?)');
        $q->execute([$username,mb_substr($identity['username'],0,80),'id-'.bin2hex(random_bytes(16)).'@accounts.levelgame.invalid',password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),'active']);$id=(int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO sso_identities(subject,user_id) VALUES(?,?)')->execute([$identity['sub'],$id]);$pdo->commit();lgid_refresh_email($identity);return $id;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$q=$pdo->prepare('SELECT user_id FROM sso_identities WHERE subject=?');$q->execute([$identity['sub']]);if($id=$q->fetchColumn()){lgid_refresh_email($identity);return (int)$id;}throw $e;}
}
function lgid_session_valid(int $userId):bool {
    if(!isset($_SESSION['lgid']))return true;
    $s=$_SESSION['lgid'];$c=lgid_config();
    if(!$c||($s['user_id']??0)!==$userId||($s['expires']??0)<=time())return false;
    if(($s['checked']??0)>time()-60)return true;
    try{$identity=lgid_identity($s['token']??'',$c);if($identity['sub']!==$s['subject'])return false;lgid_refresh_email($identity);$_SESSION['lgid']['checked']=time();return true;}catch(Throwable){return false;}
}
function lgid_button():void {
    if(lgid_config())echo '<p><a class="btn primary" href="/levelgame-id.php?action=start">Zaloguj przez LevelGame ID</a></p>';
}
function lgid_mfa_ready(int $userId):?array {
    $s=$_SESSION['lgid_mfa_pending']??null;if($s===null)return null;
    try{$c=lgid_config();if(!$c||($s['user_id']??0)!==$userId||($s['expires']??0)<=time())throw new RuntimeException('Wygasłe logowanie.');$i=lgid_identity($s['token'],$c);if($i['sub']!==$s['subject'])throw new RuntimeException('Niezgodne konto.');$s['checked']=time();return $s;}
    catch(Throwable){unset($_SESSION['lgid_mfa_pending'],$_SESSION['twofa_pending'],$_SESSION['twofa_pending_until']);redirect('/login');}
}
