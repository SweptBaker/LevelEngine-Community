<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';require_once __DIR__.'/levelbridge-v2.php';
$user=require_login();$pdo=db();$message='';$ready=lb2_ready($pdo)&&mc_ready($pdo);
header('Cache-Control: no-store, private');header('Referrer-Policy: no-referrer');
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    if(!csrf_ok()){http_response_code(403);exit('Sesja wygasła.');}
    try{
        if(!$ready)throw new InvalidArgumentException('Linkowanie wymaga aktualizacji przez UM.');
        $server=filter_var($_POST['server']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$server)throw new InvalidArgumentException('Wybierz serwer.');
        if(($_POST['action']??'')==='generate'){
            $code=mc_web_generate($pdo,(int)$user['id'],$server,(string)($_SERVER['REMOTE_ADDR']??''));$expires=lb2_query($pdo,'SELECT expires_at FROM mc_web_codes WHERE code_hash=?',[hash('sha256',$code)])->fetchColumn();
            $_SESSION['mc_web_code']=['user'=>(int)$user['id'],'server'=>$server,'code'=>$code,'expires'=>(int)$expires];$message='Kod gotowy. Skopiuj komendę i wklej ją w grze po zalogowaniu.';
        }elseif(($_POST['action']??'')==='unlink'){
            mc_unlink($pdo,(int)$user['id'],$server);unset($_SESSION['mc_web_code']);$message='Odłączono konto Minecraft i usunięto jego zgłoszenia z nierozstrzygniętych losowań.';
        }else throw new InvalidArgumentException('Nieznana operacja.');
        $_SESSION['mc_notice']=$message;header('Location: /index.php?levelbridge_account=1');exit;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$message=$e instanceof InvalidArgumentException?$e->getMessage():'Operacja chwilowo niedostępna.';}
}
$message=(string)($_SESSION['mc_notice']??$message);unset($_SESSION['mc_notice']);
$links=$ready?lb2_query($pdo,'SELECT * FROM mc_links WHERE user_id=?',[(int)$user['id']])->fetchAll(PDO::FETCH_ASSOC):[];$linkedNetworks=array_fill_keys(array_column($links,'network_id'),true);
$servers=$ready?$pdo->query("SELECT id,name FROM servers WHERE enabled=1 AND game_key='minecraft' ORDER BY sort_order,id")->fetchAll(PDO::FETCH_ASSOC):[];
$servers=array_values(array_filter($servers,static fn(array $s):bool=>!isset($linkedNetworks[mc_network((int)$s['id'])])));$hasAvailable=false;
foreach($servers as &$s){$s['available']=(bool)mc_web_server_ready($pdo,(int)$s['id']);$hasAvailable=$hasAvailable||$s['available'];}unset($s);
$issued=$_SESSION['mc_web_code']??null;if(!is_array($issued)||(int)($issued['user']??0)!==(int)$user['id']||(int)($issued['expires']??0)<=time()||isset($linkedNetworks[mc_network((int)($issued['server']??0))])){$issued=null;unset($_SESSION['mc_web_code']);}
$title='Konto Minecraft';require dirname(__DIR__).'/templates/default/header.php';
?>
<link rel="stylesheet" href="/assets/css/levelbridge-account.css?v=1411">
<main class="page container"><section class="card card-pad"><a href="/hub/profil/ustawienia">← Ustawienia profilu</a><h1>Konto Minecraft</h1>
<?php if($links):?><p>Twoje konto Minecraft jest już połączone. Powiązanie działa na Survivalu i OneBlocku w tej samej sieci. Nie musisz ponownie łączyć tej samej postaci.</p><?php else:?><p>Wygeneruj kod tutaj, a potem wklej komendę <code>/link KOD</code> w grze po zalogowaniu przez AuthMe.</p><?php endif;?>
<?php if($message):?><p role="status"><?=e($message)?></p><?php endif;?>
<?php if(!$ready):?><p>Linkowanie wymaga aktualizacji przez UM.</p><?php else:?>
<?php if($issued):$chosen=lb2_query($pdo,'SELECT name FROM servers WHERE id=?',[$issued['server']])->fetchColumn();?><section class="card card-pad lb-code"><h2>Wklej w grze na <?=e($chosen)?></h2><input class="input" readonly aria-label="Komenda łączenia konta" value="/link <?=e($issued['code'])?>"><p>Ważny do <?=e((new DateTimeImmutable('@'.$issued['expires']))->setTimezone(new DateTimeZone('Europe/Berlin'))->format('H:i:s'))?>. Po potwierdzeniu odśwież tę stronę.</p></section><?php endif;?>
<?php if($servers):?><form method="post" class="form-grid"><?=csrf_field()?><input type="hidden" name="action" value="generate"><label>Serwer, na którym potwierdzisz kod<select class="input" name="server" required><option value="">Wybierz serwer</option><?php foreach($servers as $s):?><option value="<?=(int)$s['id']?>" <?=$s['available']?'':'disabled'?>><?=e($s['name'])?><?=$s['available']?'':' — wymagany gotowy LevelBridge 1.2.1'?></option><?php endforeach;?></select></label><button class="btn primary" <?=$hasAvailable?'':'disabled'?>>Wygeneruj kod na stronie</button></form><?php if(!$hasAvailable):?><p>Serwer musi mieć LevelBridge 1.2.1 z włączonym linkowaniem i działającym AuthMe.</p><?php endif;endif;?>
<?php foreach($links as $link):?><section class="card card-pad"><h2><?=e($link['player'])?></h2><p>Konto połączone w sieci LevelGame.</p><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="unlink"><input type="hidden" name="server" value="<?=(int)$link['server_id']?>"><button class="btn">Odłącz konto</button></form></section><?php endforeach;endif;?></section></main>
<?php require dirname(__DIR__).'/templates/default/footer.php';?>
