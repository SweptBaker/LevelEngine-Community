<?php
declare(strict_types=1);
require __DIR__.'/../lib/bootstrap.php';
$admin=require_admin();if((int)$admin['role_id']!==1){http_response_code(403);exit('Tylko Head Admin.');}
header('Cache-Control: no-store, private');header('X-Robots-Tag: noindex, nofollow');
$message='';$error='';
if(($_SERVER['REQUEST_METHOD']??'')==='POST')try{
    if(!csrf_ok())throw new RuntimeException('Formularz wygasł.');
    $site=$_POST['site']??'';$secret=$_POST['client_secret']??'';
    if(!is_string($site)||!isset(lgid_sites()[$site]))throw new RuntimeException('Wybierz witrynę.');
    $current=lgid_config();if($secret===''&&$current&&$current['site']===$site)$secret=$current['client_secret'];
    if(!is_string($secret)||!preg_match('/^[a-f0-9]{64}$/D',$secret))throw new RuntimeException('Wpisz 64-znakowy sekret z polecenia app:sso.');
    lgid_schema();
    $config=['enabled'=>!empty($_POST['enabled']),'site'=>$site,'client_id'=>'levelgame-'.$site,'client_secret'=>$secret];
    $file=__DIR__.'/../storage/levelgame-id.php';$tmp=$file.'.'.bin2hex(random_bytes(8)).'.tmp';
    try{if(file_put_contents($tmp,"<?php\nreturn ".var_export($config,true).";\n",LOCK_EX)===false)throw new RuntimeException('Nie można zapisać konfiguracji.');chmod($tmp,0600);if(!rename($tmp,$file))throw new RuntimeException('Nie można zapisać konfiguracji.');}finally{if(is_file($tmp))unlink($tmp);}
    audit_log('settings.levelgame_id','settings',null);flash('Zapisano konfigurację LevelGame ID.');redirect('/admin/levelgame-id.php');
}catch(Throwable){$error='Nie zapisano. Sprawdź formularz, sekret, uprawnienia storage i dostęp do bazy.';}
$config=lgid_config();$message=flash()??'';
?><!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>LevelGame ID — konfiguracja</title><link rel="stylesheet" href="/assets/css/admin.css"><link rel="stylesheet" href="/assets/hub/admin-tools.css?v=131"></head><body class="admin-body"><main class="panel" style="max-width:850px;margin:35px auto;padding:24px"><a class="btn" href="/admin/">← Panel</a><h1>Logowanie przez LevelGame ID</h1><?php if($message):?><p role="status"><?=e($message)?></p><?php endif;?><?php if($error):?><p role="alert"><?=e($error)?></p><?php endif;?><p>Na hoście ID wykonaj app:sso z nazwą tej witryny. Otrzymany sekret wpisz tutaj. Każda domena ma osobnego klienta.</p><form method="post"><?=csrf_field()?><label>Witryna<select class="input" name="site"><?php foreach(lgid_sites() as $key=>$url):?><option value="<?=e($key)?>" <?=($config['site']??'')===$key?'selected':''?>><?=e($url)?></option><?php endforeach;?></select></label><label>Client secret<input class="input" type="password" name="client_secret" autocomplete="new-password" maxlength="64"></label><p>Pozostaw puste, aby zachować sekret już włączonej konfiguracji tej samej witryny. Sekret nie jest wyświetlany.</p><label><input type="checkbox" name="enabled" value="1" <?=$config?'checked':''?>>Włącz logowanie przez LevelGame ID</label><p>Nowe konta ID otrzymują zwykłą lokalną rangę użytkownika. Nie łączymy istniejących kont po nazwie ani e-mailu. Weryfikacja sesji co 60 sekund, sesja SSO do godziny. Wylogowanie tej witryny nie wylogowuje pozostałych.</p><button class="btn primary">Zapisz</button></form></main></body></html>
