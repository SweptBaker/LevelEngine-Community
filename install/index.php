<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/runtime.php';
require_once __DIR__.'/community-schema.php';
require_once __DIR__.'/../lib/public-display.php';
require_once __DIR__.'/../lib/updater.php';
const COMMUNITY_VERSION='1.6.12';
const COMMUNITY_BUILD=2026121812;
// Used only by the clean installer and its schema migrations.
function setting(string $key,string $fallback=''): string {
    $pdo=$GLOBALS['pdo']??null;if(!$pdo instanceof PDO)return $fallback;
    $q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute([$key]);
    $value=$q->fetchColumn();return $value===false?$fallback:(string)$value;
}
ini_set('session.use_strict_mode','1');session_set_cookie_params(['httponly'=>true,'secure'=>le_https(),'samesite'=>'Lax','path'=>'/']);session_start();require_once __DIR__.'/../lib/i18n.php';le_i18n_init();require_once __DIR__.'/../lib/common.php';require_once __DIR__.'/../lib/release.php';$_SESSION['install_csrf']??=bin2hex(random_bytes(32));
function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
if (is_file(__DIR__.'/../config.php')) { header('Location: /'); exit; }
function hub_install_writable(string $dir): bool {
    if(is_writable($dir)) return true;
    if(PHP_OS_FAMILY !== 'Windows' || !is_dir($dir)) return false;
    $path=$dir.'/.write-'.bin2hex(random_bytes(12));
    $handle=@fopen($path,'xb');
    if(!$handle) return false;
    fclose($handle);
    return unlink($path);
}
function checks(): array { return [
 'PHP >= 8.1'=>version_compare(PHP_VERSION,'8.1.0','>='),
 'PDO MySQL'=>extension_loaded('pdo_mysql'),'cURL'=>extension_loaded('curl'),'JSON'=>extension_loaded('json'),'ZIP'=>extension_loaded('zip'),'mbstring'=>extension_loaded('mbstring'),'DOM'=>class_exists('DOMDocument'),'OpenSSL'=>extension_loaded('openssl'),'GD'=>extension_loaded('gd'),
 'uploads/ zapis'=>is_dir(__DIR__.'/../uploads')&&hub_install_writable(__DIR__.'/../uploads'),'katalog CMS zapis'=>hub_install_writable(__DIR__.'/..'),'storage zapis'=>hub_install_writable(__DIR__.'/../storage'),'backups zapis'=>hub_install_writable(__DIR__.'/../backups'),'upgrade zapis'=>hub_install_writable(__DIR__.'/../upgrade')]; }
$error='';$pdo=null;$installTx=false;
$siteLanguage=le_valid_locale($_POST['site_language']??null)??le_locale();
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!isset($_POST['install_csrf'])||!hash_equals($_SESSION['install_csrf'],(string)$_POST['install_csrf']))throw new RuntimeException(le_text('Sesja instalatora wygasła.'));
  if(!le_valid_locale($_POST['site_language']??null))throw new RuntimeException(le_text('Wybierz język strony.'));
  foreach(checks() as $label=>$ok)if(!$ok)throw new RuntimeException(le_text('Brak wymaganego elementu: ').$label);
  $probe=__DIR__.'/../storage/install-write-test';le_atomic_write($probe,'test');unlink($probe);
  $host=trim((string)($_POST['host']??'localhost')); $port=(int)($_POST['port']??3306); $name=trim((string)($_POST['name']??'levelengine')); $dbuser=trim((string)($_POST['dbuser']??'')); $dbpass=(string)($_POST['dbpass']??'');
  $packageProfiles=require __DIR__.'/package-profile.php';$profile=(string)($_POST['site_profile']??$packageProfiles[0]);if(!in_array($profile,$packageProfiles,true))throw new RuntimeException('Nieprawidłowy profil strony.'); $preset='generic'; $site=trim((string)($_POST['site_name']??'Moja społeczność')); $tagline=trim((string)($_POST['tagline']??'')); $theme=trim((string)($_POST['theme_color']??'#ff923e'));
  if($site===''||!mb_check_encoding($site,'UTF-8')||mb_strlen($site)>50||mb_strlen($tagline)>100)throw new RuntimeException('Podaj nazwę od 1 do 50 znaków i hasło do 100 znaków.');
  $footer=trim((string)($_POST['footer_text']??''));if($footer==='')$footer='© '.date('Y').' '.$site.'. Wszelkie prawa zastrzeżone.'; $links=(string)($_POST['footer_links']??'[]');
  $publicUrl=rtrim(trim((string)($_POST['public_url']??'')),'/');$publicParts=parse_url($publicUrl);
  if(!$publicParts||!filter_var($publicUrl,FILTER_VALIDATE_URL)||isset($publicParts['user'])||isset($publicParts['pass'])||isset($publicParts['query'])||isset($publicParts['fragment'])||!in_array($publicParts['path']??'',['','/'],true)||!in_array($publicParts['scheme']??'',['https','http'],true)||($publicParts['scheme']!=='https'&&!in_array($publicParts['host']??'',['localhost','127.0.0.1'],true)))throw new RuntimeException('Podaj publiczny adres HTTPS (HTTP tylko localhost).');
  $username=trim((string)($_POST['username']??'admin')); $email=strtolower(trim((string)($_POST['email']??''))); $adminpass=(string)($_POST['adminpass']??'');
  if(!preg_match('/^[a-zA-Z0-9.-]+$/D',$host)||$port<1||$port>65535)throw new RuntimeException('Nieprawidłowy host lub port bazy.');
  if(!preg_match('/^[A-Za-z0-9_]{1,64}$/',$name)) throw new RuntimeException(le_text('Nieprawidłowa nazwa bazy.'));
  if(!preg_match('/^[A-Za-z0-9_]{3,50}$/',$username)) throw new RuntimeException(le_text('Nieprawidłowy login.'));
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException(le_text('Nieprawidłowy e-mail.')); le_password_check($adminpass);
  if(!preg_match('/^#[0-9A-Fa-f]{6}$/',$theme)) $theme='#ff923e'; le_footer_links($links);
  $lock=fopen(__DIR__.'/../storage/install.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException(le_text('Instalator jest zajęty.'));if(is_file(__DIR__.'/../config.php'))throw new RuntimeException(le_text('Instalacja jest już skonfigurowana.'));
  if(!extension_loaded('pdo_mysql')) throw new RuntimeException(le_text('Brak PDO MySQL.'));
  $socket=(string)($_POST['dbsocket']??'');if(str_contains($socket,';')||str_contains($socket,"\0"))throw new RuntimeException('Nieprawidłowy socket.');$dsn=$socket!==''?'mysql:host=.;unix_socket='.$socket.';charset=utf8mb4':"mysql:host={$host};port={$port};charset=utf8mb4";
  $pdo=new PDO($dsn,$dbuser,$dbpass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  try{$pdo->exec('CREATE DATABASE IF NOT EXISTS `'.str_replace('`','',$name).'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');}catch(Throwable $ignored){}
  $pdo->exec('USE `'.str_replace('`','',$name).'`'); if($pdo->query('SHOW TABLES')->fetchColumn()!==false)throw new RuntimeException(le_text('Baza zawiera istniejących użytkowników. Wybierz pustą bazę lub użyj aktualizacji.'));$sql=file_get_contents(__DIR__.'/schema.sql'); if($sql===false) throw new RuntimeException(le_text('Brak schema.sql.'));
  foreach(engine_sql_statements($sql) as $stmt){$stmt=trim($stmt);if($stmt!==''&&!str_starts_with($stmt,'--'))$pdo->exec($stmt);}
  require_once __DIR__.'/../lib/suite-schema.php';le_schema_install($pdo);require_once __DIR__.'/../lib/levelbridge-v2.php';lb2_install($pdo);require_once __DIR__.'/../lib/integrations.php';le_vault_init();
  $pdo->beginTransaction();$installTx=true;
  $roles=[1=>['Head Admin','#ff3333','★',1,1,'{"manage_roles":true,"manage_users":true,"manage_content":true,"manage_media":true,"manage_settings":true,"manage_gallery":true,"manage_pages":true,"manage_plugins":true,"manage_servers":true,"manage_themes":true,"view_audit_log":true}'],2=>['Admin','#33cc33','◆',1,1,'{"manage_users":true,"manage_content":true,"manage_media":true,"manage_settings":true,"manage_gallery":true,"manage_pages":true,"manage_servers":true,"manage_themes":true,"view_audit_log":false}'],3=>['Moderator','#3399ff','●',1,1,'{"manage_content":true,"manage_media":true,"manage_gallery":true}'],4=>['Gracz','#ffffff','',0,1,'{}']];
  foreach($roles as $id=>$r)$pdo->prepare('INSERT IGNORE INTO roles(id,name,color,badge,can_access_admin,is_system,permissions) VALUES(?,?,?,?,?,?,?)')->execute([$id,...$r]);
  $servers=[]; // Add real servers in the main portal; never seed fake addresses or player counts.
  $hub=['name'=>$site,'short'=>mb_substr($site,0,16),'tagline'=>$tagline,'color'=>$theme,'hero_title'=>$site,'hero_modes'=>$tagline];
  $modules=lgh_public_modules();$sections=lgh_public_sections();
  if(isset($_POST['display_options'])){
      foreach($modules as $k=>$_)$modules[$k]=isset($_POST['mod_'.$k]);
      foreach($sections as $k=>$_)$sections[$k]=isset($_POST['home_'.$k]);
  }
  $defaults=['site_language'=>$siteLanguage,'public_url'=>$publicUrl,'site_name'=>$site,'tagline'=>$tagline,
      'meta_description'=>$tagline,'theme_color'=>$theme,'footer_text'=>$footer,'footer_links'=>$links,
      'site_profile'=>'network','branding_preset'=>'generic','schema_version'=>'6','active_theme'=>'default','navigation_menu'=>'[]','levelbridge_protocol'=>'2','engine_version'=>'1.1.0','public_version'=>'1.1.0',
      'release_build'=>'2026102004','smtp_enabled'=>'0','lgh_discord_enabled'=>'0','forum_title'=>'Forum '.$site,
      'levelgamehub'=>json_encode($hub+$modules,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
      'home_sections'=>json_encode($sections,JSON_THROW_ON_ERROR)];
  $st=$pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
  foreach($defaults as $k=>$v)$st->execute([$k,$v]);
  $pdo->prepare('INSERT INTO users(username,email,password_hash,role_id,avatar,status) VALUES(?,?,?,?,?,?)')->execute([$username,$email,password_hash($adminpass,PASSWORD_DEFAULT),1,'default.png','active']);
  $pdo->commit();$installTx=false;
  lgh_install_schema($pdo);
  require_once __DIR__.'/network-schema.php';
  install_network_extensions($pdo);
  require_once __DIR__.'/../lib/minecraft-linking.php';
  mc_install($pdo);
  $st->execute(['engine_version','1.4.8']);
  $st->execute(['release_build','2026112804']);
  foreach(['20261207_01_levelhub_draws.php','20261207_03_web_code_daily_draws.php','20261207_04_survival_draws.php'] as $step)
      (require __DIR__.'/../upgrade/migrations/'.$step)($pdo);
  (require __DIR__.'/../upgrade/migrations/20261214_02_crews.php')($pdo);
  (require __DIR__.'/../upgrade/migrations/20261214_03_saves.php')($pdo);
  (require __DIR__.'/../upgrade/migrations/20261214_04_campaigns.php')($pdo);
  (require __DIR__.'/../upgrade/migrations/20261214_05_campaign_design.php')($pdo);
  (require __DIR__.'/../upgrade/migrations/20261214_06_levelheart.php')($pdo);
  $st->execute(['engine_version','1.6.0']);
  $st->execute(['release_build','2026121406']);
  foreach(['20261218_01_game_badges.php','20261218_02_badge_pins.php','20261218_03_crew_calendar.php',
      '20261218_04_community_badges.php','20261218_05_team_roles.php','20261218_06_adminchat.php'] as $step)
      (require __DIR__.'/../upgrade/migrations/'.$step)($pdo);
  $st->execute(['engine_version','1.6.7']);
  $st->execute(['release_build','2026121807']);
  (require __DIR__.'/../upgrade/migrations/20261218_07_forum_rebuild.php')($pdo);
  $pdo->beginTransaction();$installTx=true;
  foreach(['engine_version'=>COMMUNITY_VERSION,'public_version'=>COMMUNITY_VERSION,'release_build'=>(string)COMMUNITY_BUILD] as $key=>$value)$st->execute([$key,$value]);
  $cfg=['public_url'=>$publicUrl,'default_locale'=>$siteLanguage,'db'=>['host'=>$host,'socket'=>$socket,'port'=>$port,'name'=>$name,'user'=>$dbuser,'pass'=>$dbpass,'charset'=>'utf8mb4'],'site_name'=>$site,'timezone'=>'Europe/Berlin','engine_version'=>COMMUNITY_VERSION,'edition'=>'public-community'];
  foreach(glob(__DIR__.'/../upgrade/migrations/*.php')?:[] as $migration){$pdo->prepare('INSERT IGNORE INTO cms_migrations(migration_key,version)VALUES(?,?)')->execute([basename($migration),COMMUNITY_VERSION]);}
  $configTarget=__DIR__.'/../config.php';le_atomic_write($configTarget,"<?php\nreturn ".var_export($cfg,true).";\n");
  try{$pdo->commit();$installTx=false;}catch(Throwable $commitError){if(is_file($configTarget))unlink($configTarget);throw $commitError;}
  require_once __DIR__.'/../lib/integrations.php';le_vault_init();
  header('Location: /login?installed=1',true,303); exit;
 }catch(Throwable $ex){if($pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();$error=$ex instanceof PDOException?'Instalacja bazy nie powiodła się. Sprawdź dane połączenia i dziennik PHP; przy ponownej próbie wybierz pustą bazę.':$ex->getMessage();if($ex instanceof PDOException)error_log('LevelEngine installer: '.$ex->getMessage());}finally{if(isset($lock)&&is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}}
}
$packageProfiles=require __DIR__.'/package-profile.php';$c=checks();
?><!doctype html><html lang="<?=e(le_locale())?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e(le_text('LevelEngine 1.6.12 · Instalator'))?></title><link rel="stylesheet" href="/assets/css/app.css"><style>body{background:#080a0e}.installer{max-width:1050px;margin:40px auto;padding:20px}.card{background:#11151d;border:1px solid #252b36;border-radius:24px;padding:30px;margin-bottom:18px}.checks{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}.check{padding:12px;border-radius:12px;background:#0b0e13}.ok{color:#73e6a0}.bad{color:#ff7272}.muted{color:#9da5b4}.brand{font-size:28px;font-weight:900}.brand span{color:#fb842d}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.grid>*{min-width:0}@media(max-width:700px){.grid{grid-template-columns:1fr}}</style><?php le_i18n_assets(); ?></head><body><?php le_language_switcher(); ?><main class="installer"><section class="card"><div class="brand">LevelGame<span>Hub</span> <small>1.6.0</small></div><p class="muted"><?=e(le_text('Portal społeczności graczy. LevelFeed, forum, profile, wiadomości i powiadomienia.'))?></p><h2><?=e(le_text('Kontrola środowiska'))?></h2><div class="checks"><?php foreach($c as $k=>$v):?><div class="check <?=$v?'ok':'bad'?>">● <?=e($k)?> — <?=$v?'OK':'BRAK'?></div><?php endforeach;?></div></section><?php if($error):?><section class="card bad"><b><?=e(le_text('Instalacja nie powiodła się:'))?></b><br><?=e($error)?></section><?php endif;?><form method="post"><input type="hidden" name="install_csrf" value="<?=e($_SESSION['install_csrf'])?>"><section class="card"><h2><?=e(le_text('Profil instalacji'))?></h2><label><?=e(le_text('Język strony'))?><select class="input" name="site_language" required><?php foreach(['pl'=>'Polski','en'=>'English','de'=>'Deutsch'] as $code=>$label):?><option value="<?=$code?>" <?=$siteLanguage===$code?'selected':''?>><?=$label?></option><?php endforeach;?></select></label><p class="muted"><?=e(le_text('Wybrany język pozostanie językiem strony po instalacji.'))?></p><label>Profil witryny<select class="input" name="site_profile"><?php foreach(array_intersect_key(['network'=>'Portal społeczności gamingowej','minecraft'=>'LevelGameMC — wszystkie serwery Minecraft','mta'=>'LevelGameMTA — wszystkie serwery MTA','product'=>'LevelEngine — strona LevelStudio'],array_flip($packageProfiles)) as $key=>$label):?><option value="<?=e($key)?>" <?=($_POST['site_profile']??$packageProfiles[0])===$key?'selected':''?>><?=e($label)?></option><?php endforeach;?></select></label><div class="grid" hidden><label><input type="radio" name="preset" value="generic" <?=($_POST['preset']??'generic')==='generic'?'checked':''?>> Uniwersalny LevelEngineCMS</label><label><input type="radio" name="preset" value="levelgame" <?=($_POST['preset']??'')==='levelgame'?'checked':''?>> Preset LevelGame</label></div></section><section class="card"><h2><?=e(le_text('Baza danych'))?></h2><div class="grid"><label>Host<input class="input" name="host" value="<?=e($_POST['host']??'localhost')?>"></label><label>Port<input class="input" name="port" value="<?=e($_POST['port']??'3306')?>"></label><label>Nazwa bazy<input class="input" name="name" value="<?=e($_POST['name']??'levelengine')?>"></label><label>Użytkownik DB<input class="input" name="dbuser" value="<?=e($_POST['dbuser']??'')?>" required></label><label><?=e(le_text('Hasło DB'))?><input class="input" type="password" name="dbpass"></label></div></section><section class="card"><h2>Branding</h2><label>Publiczny adres strony<input class="input" name="public_url" type="url" value="<?=e($_POST['public_url']??'https://')?>" required></label><div class="grid"><label>Nazwa strony<input class="input" name="site_name" value="<?=e($_POST['site_name']??'Moja społeczność')?>" required></label><label>Kolor akcentu<input class="input" type="color" name="theme_color" value="<?=e($_POST['theme_color']??'#ff923e')?>"></label></div><label>Tagline<input class="input" name="tagline" value="<?=e($_POST['tagline']??'')?>"></label><label>Własna część stopki<input class="input" name="footer_text" value="<?=e($_POST['footer_text']??'')?>"></label><label>Linki stopki JSON<input class="input" name="footer_links" value="<?=e($_POST['footer_links']??'[]')?>"></label><p class="muted"><?=e(le_text('Stały podpis'))?> <b>LevelEngine · by LevelStudio</b> <?=e(le_text('jest częścią rdzenia i zawsze prowadzi do cms.levelgame.pl.'))?></p></section><section class="card"><h2>Head Admin</h2><div class="grid"><label>Login<input class="input" name="username" value="<?=e($_POST['username']??'admin')?>" required></label><label>E-mail<input class="input" type="email" name="email" value="<?=e($_POST['email']??'')?>" required></label></div><label><?=e(le_text('Hasło Head Admina'))?><input class="input" type="password" name="adminpass" minlength="10" required></label><fieldset class="card"><legend>Co ma być widoczne na starcie</legend><p class="muted">Wszystko możesz później zmienić w Panelu Administracyjnym → Ustawienia Huba.</p>
<input type="hidden" name="display_options" value="1">
<div class="checks"><?php foreach(lgh_display_modules() as $key=>$label):?><label><input type="checkbox" name="mod_<?=e($key)?>" <?= (isset($_POST['display_options'])?isset($_POST['mod_'.$key]):lgh_public_modules()[$key])?'checked':''?>> <?=e($label)?></label><?php endforeach;?>
<?php foreach(lgh_display_sections() as $key=>$label):?><label><input type="checkbox" name="home_<?=e($key)?>" <?= (isset($_POST['display_options'])?isset($_POST['home_'.$key]):lgh_public_sections()[$key])?'checked':''?>> <?=e($label)?></label><?php endforeach;?></div></fieldset>
<button class="btn primary wide"><?=e(le_text('Zainstaluj LevelEngine 1.6.12'))?></button></section></form></main></body></html>
