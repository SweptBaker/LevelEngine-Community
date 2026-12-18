<?php
declare(strict_types=1);
require __DIR__.'/lib/bootstrap.php';
header('Cache-Control: no-store, private');header('Referrer-Policy: no-referrer');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header("Content-Security-Policy: default-src 'none'; style-src 'self'; base-uri 'none'; frame-ancestors 'none'");
start_session();
try{
    if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);exit('Method not allowed');}
    $c=lgid_config();if(!$c)throw new RuntimeException('Administrator musi najpierw skonfigurować LevelGame ID w panelu.');
    if(($_SERVER['HTTPS']??'')!=='on'||($_SERVER['HTTP_HOST']??'')!==parse_url(lgid_sites()[$c['site']],PHP_URL_HOST))throw new RuntimeException('Otwórz logowanie na właściwej domenie HTTPS.');
    $action=$_GET['action']??'';
    if($action==='start'){
        if(current_user())redirect('/profile');
        $state=bin2hex(random_bytes(32));$verifier=bin2hex(random_bytes(32));
        $_SESSION['lgid_pending']=['state'=>$state,'verifier'=>$verifier,'expires'=>time()+300];
        $params=['response_type'=>'code','scope'=>'profile','client_id'=>$c['client_id'],'redirect_uri'=>lgid_callback($c),'state'=>$state,'code_challenge'=>rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'='),'code_challenge_method'=>'S256'];
        header('Location: https://id.levelgame.pl/sso/authorize?'.http_build_query($params,'','&',PHP_QUERY_RFC3986),true,303);exit;
    }
    if($action!=='callback')throw new RuntimeException('Nieznana operacja.');
    $pending=$_SESSION['lgid_pending']??null;unset($_SESSION['lgid_pending']);
    if(!$pending||$pending['expires']<=time()||!is_string($_GET['state']??null)||!hash_equals($pending['state'],$_GET['state'])||($_GET['iss']??'')!=='https://id.levelgame.pl')throw new RuntimeException('Logowanie wygasło lub pochodzi z innej sesji. Rozpocznij je ponownie.');
    if(isset($_GET['error']))throw new RuntimeException('Logowanie zostało anulowane.');
    $code=$_GET['code']??'';if(!is_string($code)||!preg_match('/^[a-f0-9]{64}$/D',$code))throw new RuntimeException('Nieprawidłowy kod logowania.');
    $grant=lgid_http('token',['grant_type'=>'authorization_code','code'=>$code,'redirect_uri'=>lgid_callback($c),'code_verifier'=>$pending['verifier']]);
    if(($grant['issuer']??'')!=='https://id.levelgame.pl'||($grant['client_id']??'')!==$c['client_id']||($grant['token_type']??'')!=='Bearer'||($grant['scope']??'')!=='profile')throw new RuntimeException('Nieprawidłowa odpowiedź ID.');
    $identity=lgid_identity($grant['access_token']??'',$c);$id=lgid_user($identity);
    $q=db()->prepare('SELECT * FROM users WHERE id=?');$q->execute([$id]);$local=$q->fetch();if(!$local||$local['status']!=='active')throw new RuntimeException('Konto tej witryny jest zablokowane.');
    $session=['subject'=>$identity['sub'],'user_id'=>$id,'token'=>$grant['access_token'],'expires'=>$identity['exp'],'checked'=>time()];
    if(!empty($local['twofa_enabled'])){session_regenerate_id(true);$_SESSION['twofa_pending']=$id;$_SESSION['twofa_pending_until']=time()+300;$_SESSION['lgid_mfa_pending']=$session;redirect('/2fa');}
    login_user($id);$_SESSION['lgid']=$session;
    audit_log('auth.levelgame_id','user',(string)$id);header('Location: /profile',true,303);exit;
}catch(Throwable $e){
    http_response_code(400);
    // Deliberately no exception details, response bodies or credentials in public diagnostics.
    echo '<!doctype html><html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>LevelGame ID</title><h1>Nie udało się zakończyć logowania</h1><p>Spróbuj ponownie. Jeśli problem się powtarza, administrator powinien sprawdzić konfigurację witryny, klienta ID i połączenie HTTPS.</p><a href="/login">Wróć do logowania</a></html>';
}
