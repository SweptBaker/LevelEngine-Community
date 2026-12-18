<?php
declare(strict_types=1);
require __DIR__.'/../lib/bootstrap.php';require_once __DIR__.'/../lib/levelbridge-v2.php';
$admin=require_permission('manage_servers');$pdo=db();$message='';$error='';
if(($_SERVER['REQUEST_METHOD']??'')==='POST') {
 if(!csrf_ok()){http_response_code(403);exit('Sesja wygasła. Odśwież stronę.');}
 try {
  $action=(string)($_POST['action']??'');
  if($action==='install'){lb2_install($pdo);$message='Tabele LevelBridge 1.1 są gotowe.';audit_log('levelbridge.migrate','system','v2');}
  elseif($action==='enqueue') {
   $id=lb2_enqueue($pdo,(int)($_POST['server']??0),(string)($_POST['template']??''),(string)($_POST['player']??''),strtolower((string)($_POST['uuid']??'')),(string)($_POST['dedupe']??''));
   $message='Dodano zadanie '.$id;audit_log('levelbridge.enqueue','task',$id);
  }elseif($action==='cancel') {
   $id=(string)($_POST['id']??'');$q=lb2_query($pdo,"UPDATE lb2_tasks SET status='cancelled',detail='Anulowane przez administratora.',updated_at=? WHERE id=? AND status='queued'",[time(),$id]);
   $message=$q->rowCount()?'Anulowano oczekujące zadanie.':'Zadanie jest już w realizacji lub zakończone. Nie można go anulować.';audit_log('levelbridge.cancel_attempt','task',$id);
  }else throw new InvalidArgumentException('Nieznana operacja.');
  $_SESSION['lb2_notice']=$message;header('Location: levelbridge-manage.php');exit;
 }catch(Throwable $e){$error=$e instanceof InvalidArgumentException?$e->getMessage():'Operacja nie powiodła się. Sprawdź bazę lub dziennik serwera WWW.';}
}
$message=(string)($_SESSION['lb2_notice']??$message);unset($_SESSION['lb2_notice']);$ready=lb2_ready($pdo);
$servers=$ready?$pdo->query('SELECT b.*,s.name FROM lb2_servers b JOIN servers s ON s.id=b.server_id ORDER BY s.id')->fetchAll(PDO::FETCH_ASSOC):[];
$tasks=$ready?$pdo->query('SELECT t.*,s.name server_name FROM lb2_tasks t JOIN servers s ON s.id=t.server_id ORDER BY t.created_at DESC,t.id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC):[];
$labels=['queued'=>'Oczekuje','leased'=>'W realizacji','done'=>'Polecenia przyjęte','review'=>'Sprawdź ręcznie','rejected'=>'Odrzucone','expired'=>'Wygasło','cancelled'=>'Anulowane'];
?>
<!doctype html><html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>LevelBridge — centrum serwerów</title>
<style>body{margin:0;background:#0c1018;color:#e8edf6;font:15px system-ui}main{max-width:1180px;margin:auto;padding:32px 20px}a{color:#ffae63}h1{font-size:32px}h2{font-size:20px}p,small{color:#a6b3c8;line-height:1.6}.panel{background:#151d2b;border:1px solid #29354b;border-radius:14px;padding:22px;margin:18px 0}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:14px}label{display:block;margin:12px 0}input,select,button{font:inherit;border:1px solid #42516b;border-radius:7px;padding:10px;background:#0d1421;color:#fff;box-sizing:border-box}input,select{width:100%;margin-top:6px}button{cursor:pointer;background:#f48d35;color:#17110b;border:0;font-weight:650}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:12px;border-bottom:1px solid #29354b;vertical-align:top}.scroll{overflow:auto}.notice{border-left:4px solid #4dd8aa}.error{border-left:4px solid #ff7e78}.status{font-weight:650;color:#ffbd80}code{overflow-wrap:anywhere}button.secondary{background:#29354b;color:#fff}summary{cursor:pointer}td{min-width:100px}</style>
<link rel="stylesheet" href="/assets/hub/admin-tools.css?v=131"><main><a href="/admin/?tab=servers">← Serwery</a><h1>LevelBridge <small>1.1</small></h1><p>Statusy Minecraft i MTA są w PA → Serwery. Poniższa kolejka akcji i połączeń kont dotyczy wyłącznie Minecraft. MTA korzysta z osobnego resource’a statusów.</p>
<?php if($message):?><div class="panel notice"><?=e($message)?></div><?php endif;if($error):?><div class="panel error"><?=e($error)?></div><?php endif;?>
<?php require __DIR__.'/levelbridge-account-diagnostics.php';?>
<?php if(!$ready):?><section class="panel"><h2>Włącz rozszerzenie CMS</h2><p>Dodaje osobne tabele kolejki i połączeń kont. Zachowuje obecne dane oraz protokół statusu.</p><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="install"><button>Przygotuj tabele LevelBridge 1.1</button></form></section>
<?php else:?>
<section class="grid"><?php foreach($servers as $s):?><article class="panel"><h2><?=e($s['name'])?> <small>#<?=(int)$s['server_id']?></small></h2><span class="status"><?=time()-(int)$s['last_seen']<=75?'Połączono':'Brak świeżego kontaktu'?></span><p>Ostatni kontakt: <?=e(date('d.m H:i:s',(int)$s['last_seen']))?><br>Pamięć JVM: <?=(int)$s['memory_mb']?> MB<br>Czas działania: <?=(int)floor((int)$s['uptime']/60)?> min<br>Zadania: <?=$s['tasks_enabled']?'włączone':'wyłączone'?><br>Łączenie kont: <?=$s['links_enabled']?'włączone':'wyłączone'?></p><small>Akcje: <?=e(implode(', ',json_decode($s['templates'],true)?:[]))?:'brak'?></small></article><?php endforeach;?></section>
<?php if(!$servers):?><div class="panel"><p>Po instalacji nowego JAR-a serwery pojawią się tutaj automatycznie. Użyj istniejącego adresu i klucza z PA → Serwery.</p></div><?php endif;?>
<section class="panel"><h2>Zleć akcję graczowi</h2><p>Polecenia określasz lokalnie w config.yml pluginu. Witryna przekazuje wyłącznie nazwę akcji i gracza. Wszystkie akcje czekają na obecność gracza na serwerze.</p>
<form method="post"><?=csrf_field()?><input type="hidden" name="action" value="enqueue"><input type="hidden" name="dedupe" value="manual:<?=bin2hex(random_bytes(16))?>">
<div class="grid"><label>Serwer<select name="server" required><?php foreach($servers as $s):?><option value="<?=(int)$s['server_id']?>"><?=e($s['name'])?></option><?php endforeach;?></select></label><label>Nazwa lokalnej akcji<input name="template" required pattern="[a-z0-9_-]{1,40}" placeholder="vip_30d"></label><label>Nick Minecraft Java<input name="player" required pattern="[A-Za-z0-9_]{3,16}" maxlength="16"></label><label>UUID gracza (opcjonalnie)<input name="uuid" maxlength="36" placeholder="Z połączonego konta gracza"></label></div><button>Dodaj do kolejki</button></form></section>
<section class="panel"><h2>Ostatnie 100 zadań</h2><p>„Polecenia przyjęte” oznacza odpowiedź wykonawcy komend. Nie gwarantuje nadania rangi przez inny plugin. Zadań oznaczonych „Sprawdź ręcznie” nie ponawiaj bez sprawdzenia serwera.</p><div class="scroll"><table><thead><tr><th>Gracz / serwer</th><th>Akcja</th><th>Stan</th><th>Szczegóły</th></tr></thead><tbody><?php foreach($tasks as $t):?><tr><td><?=e($t['player'])?><br><small><?=e($t['server_name'])?></small></td><td><?=e($t['template'])?><br><small><?=e(date('d.m H:i',(int)$t['created_at']))?></small></td><td class="status"><?=e($labels[$t['status']]??$t['status'])?></td><td><?=e($t['detail'])?><details><summary>Identyfikatory</summary><code><?=e($t['id'])?></code><br><code><?=e($t['dedupe_key'])?></code></details><?php if($t['status']==='queued'):?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?=e($t['id'])?>"><button class="secondary">Anuluj</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section>
<p>Strona gracza: <a href="/index.php?levelbridge_account=1">łączenie kont Minecraft</a>. Dane odświeżysz, przeładowując stronę.</p>
<?php endif;?></main></html>
