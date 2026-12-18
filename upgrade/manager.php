<?php
declare(strict_types=1);
require dirname(__DIR__).'/lib/bootstrap.php';le_head();require dirname(__DIR__).'/lib/updater.php';
header('Cache-Control: no-store');header('X-Robots-Tag: noindex, nofollow');$u=current_user();$message='';$messageError=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
    $lock=null;$dbLocked=false;
    try{
        if(!csrf_ok())throw new RuntimeException('Sesja formularza wygasła.');
        $lock=fopen(up_storage().'/upgrade.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Inna aktualizacja jest w toku.');
        $lockName='le_upgrade_'.substr(hash('sha256',(string)(cfg('db',[])['name']??'')),0,40);$q=db()->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lockName]);$dbLocked=(bool)$q->fetchColumn();if(!$dbLocked)throw new RuntimeException('Inna aktualizacja używa bazy.');
        $action=(string)($_POST['action']??'');
        if($action==='prepare'){
            if(is_file(up_root().'/storage/maintenance.json'))throw new RuntimeException('Najpierw zakończ odzyskiwanie.');
            $file=$_FILES['package']??[];if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||($file['size']??0)>50*1024*1024||!is_uploaded_file($file['tmp_name']))throw new RuntimeException('Wybierz ZIP do 50 MB.');
            $work=up_storage().'/'.bin2hex(random_bytes(8));mkdir($work,0700,true);if(!move_uploaded_file($file['tmp_name'],$work.'/update.zip'))throw new RuntimeException('Nie można zapisać paczki.');
            $allow=!empty($_POST['trusted_unsigned']);$prepared=up_extract($work.'/update.zip',$work.'/payload',$allow);if(($prepared['manifest']['package_mode']??'')==='renumber'&&empty($_POST['confirm_renumber']))throw new RuntimeException('Potwierdź zmianę numeracji LevelEngine 3.0.0 → 1.0.0.');$_SESSION['suite_upgrade_work']=$work;$_SESSION['suite_upgrade_unsigned']=$allow;$_SESSION['suite_upgrade_hash']=hash_file('sha256',$work.'/update.zip');$message='Paczka zweryfikowana: '.$prepared['manifest']['version'];
        }elseif($action==='apply'){
            $work=(string)($_SESSION['suite_upgrade_work']??'');$base=realpath(up_storage());$resolved=realpath($work);if(!$resolved||dirname($resolved)!==$base||!hash_equals((string)($_SESSION['suite_upgrade_hash']??''),hash_file('sha256',$work.'/update.zip')))throw new RuntimeException('Paczka wygasła lub została zmieniona.');
            $prepared=up_extract($work.'/update.zip',$work.'/payload',(bool)($_SESSION['suite_upgrade_unsigned']??false));$stamp=up_apply_suite($work,$prepared);unset($_SESSION['suite_upgrade_work'],$_SESSION['suite_upgrade_unsigned'],$_SESSION['suite_upgrade_hash']);$message='Aktualizacja zakończona. Backup: '.$stamp;
        }elseif($action==='recover'){$stamp=(string)($_POST['backup']??'');up_recover_suite($stamp);$message='Przywrócono zgodne pliki i bazę. Zaloguj się ponownie.';}
        elseif($action==='safe_mode'){$marker=up_root().'/storage/safe-mode';if(!empty($_POST['enabled']))le_atomic_write($marker,'1');elseif(is_file($marker))unlink($marker);$message='Tryb awaryjny zmieniony.';}
        elseif($action==='clear_preparing'){
            $journal=json_decode((string)file_get_contents(up_storage().'/journal.json'),true)?:[];
            if(($journal['state']??'')!=='preparing')throw new RuntimeException('Nie można zakończyć konserwacji po rozpoczęciu zmian. Użyj odzyskiwania.');
            if(is_file(up_root().'/storage/maintenance.json'))unlink(up_root().'/storage/maintenance.json');up_journal(['state'=>'cancelled']);$message='Anulowano przygotowanie. Rdzeń i baza nie były zmieniane.';
        }else throw new RuntimeException('Nieprawidłowa operacja.');
    }catch(Throwable $e){$message=$e->getMessage();$messageError=true;}
    finally{if($dbLocked){$q=db()->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lockName]);}if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}}
}
$journal=is_file(up_storage().'/journal.json')?json_decode((string)file_get_contents(up_storage().'/journal.json'),true):[];

$journal=is_array($journal)?$journal:[];
$maintenance=is_file(up_root().'/storage/maintenance.json');
$safeMode=is_file(up_root().'/storage/safe-mode');
$preparedZip=!empty($_SESSION['suite_upgrade_work']);
$stage=(string)($journal['state']??'');
$stages=[
  'preparing'=>'Przygotowywanie aktualizacji','backup_ready'=>'Kopia gotowa','copying'=>'Wgrywanie plików',
  'checking'=>'Kontrola instalacji','complete'=>'Aktualizacja zakończona','cancelled'=>'Przygotowanie anulowane',
  'recovered'=>'Kopia przywrócona','recovery_required'=>'Wymagane odzyskanie',
];
$stageLabel=$stages[$stage]??($stage===''?'Brak ostatniej operacji':'Sprawdź dziennik');
$backups=[];
foreach(array_reverse(glob(up_root().'/upgrade/backups/*/manifest.json')?:[]) as $file){
    $meta=json_decode((string)file_get_contents($file),true)?:[];
    if(($meta['format']??0)!==2)continue;
    $backups[]=[basename(dirname($file)),(string)($meta['from']??'—'),(string)($meta['to']??'—')];
}
function um_icon(string $key):string {
    $paths=[
      'back'=>'m12 6-6 6 6 6M6 12h12','layers'=>'m12 3 9 5-9 5-9-5zm-9 9 9 5 9-5M3 16l9 5 9-5',
      'zip'=>'M5 3h10l4 4v14H5zM15 3v5h4M10 9h3m-3 3h3m-3 3h3',
      'shield'=>'m12 3 8 3v5c0 5-4 8-8 10-4-2-8-5-8-10V6zm-3 9 2 2 4-4',
      'pulse'=>'M3 12h4l3-6 4 12 3-6h4','restore'=>'M4 10V4m0 6h6M4 10a8 8 0 1 1 3 9m5-11v5l3 2',
      'tools'=>'m14 7 3 3 4-4v4l-3 3h-4l-7 7-3-3 7-7V6l3-3h4z',
      'warning'=>'M12 3 2 20h20zm0 6v4m0 3h.01',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.($paths[$key]??'').'"/></svg>';
}
?><!doctype html>
<html lang="<?=e(le_locale())?>">
<head>
 <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
 <meta name="theme-color" content="#16101f"><meta name="robots" content="noindex,nofollow">
 <title>Upgrade Manager · LevelEngine</title>
 <link rel="stylesheet" href="/assets/hub/upgrade-manager.css?v=169">
</head>
<body>
<header class="um-top"><div class="um-wrap um-top-inner">
 <a class="um-brand" href="/admin/"><span><?=um_icon('layers')?></span><b>Level<span>Engine</span></b></a>
 <a class="um-back" href="/admin/"><?=um_icon('back')?> Wróć do panelu</a>
</div></header>
<main class="um-wrap um-main" id="glowny">
 <section class="um-hero" aria-labelledby="um-title">
  <div class="um-hero-main"><span class="um-hero-icon"><?=um_icon('layers')?></span><div>
   <div class="um-kicker">LEVELSTUDIO / PANEL SYSTEMOWY</div>
   <h1 id="um-title">Upgrade Manager</h1>
   <p>Sprawdź paczkę, uruchom aktualizację albo przywróć zgodną kopię.</p>
  </div></div>
  <span class="um-top-pill"><?=um_icon('shield')?> Tylko Head Admin</span>
 </section>
 <div class="um-overview" aria-label="Stan instalacji">
  <section class="um-tile"><span>Obecna wersja</span><strong>v<?=e(setting('engine_version'))?></strong><small>Build <?=e(setting('release_build','0'))?></small></section>
  <section class="um-tile"><span>Dostępność strony</span><strong class="<?=$maintenance?'um-warn':'um-ok'?>"><i aria-hidden="true"></i><?=$maintenance?'Konserwacja':'Bez konserwacji'?></strong><small><?=$safeMode?'Tryb awaryjny włączony':'Tryb awaryjny wyłączony'?></small></section>
  <section class="um-tile"><span>Ostatni etap</span><strong class="<?=$stage==='recovery_required'?'um-warn':''?>"><?=e($stageLabel)?></strong><small><?=count($backups)===1?'1 kopia gotowa do wyboru':'Dostępne kopie: '.count($backups)?></small></section>
 </div>
 <nav class="um-nav" aria-label="Sekcje Upgrade Managera">
  <a href="#aktualizacja"><?=um_icon('zip')?> Aktualizacja</a>
  <a href="#stan"><?=um_icon('pulse')?> Stan procesu</a>
  <a href="#odzyskiwanie"><?=um_icon('restore')?> Odzyskiwanie</a>
 </nav>
 <?php if($message!==''):?>
 <p class="um-notice <?=$messageError?'is-error':'is-ok'?>" role="<?=$messageError?'alert':'status'?>"><?=um_icon($messageError?'warning':'shield')?><span><?=e(le_text($message))?></span></p>
 <?php elseif($maintenance):?>
 <p class="um-notice is-error" role="status"><?=um_icon('warning')?><span>Strona jest w konserwacji. Sprawdź stan procesu i sekcję odzyskiwania.</span></p>
 <?php endif;?>
 <div class="um-grid">
  <div class="um-column">
   <section id="aktualizacja" class="um-panel">
    <header class="um-panel-head"><span class="um-icon"><?=um_icon('zip')?></span><div><h2>Aktualizacja</h2><p>Najpierw weryfikacja ZIP-a, potem instalacja.</p></div></header>
    <div class="um-step">
     <span class="um-step-num">01</span><div class="um-step-body">
      <h3>Sprawdź paczkę</h3><p>Sama weryfikacja nie instaluje plików.</p>
      <form method="post" enctype="multipart/form-data">
       <?=csrf_field()?><input type="hidden" name="action" value="prepare">
       <label class="um-file" for="um-package"><strong>Wybierz paczkę UM</strong><small>Format ZIP · maksymalnie 50 MB</small>
        <input id="um-package" type="file" name="package" accept=".zip" required>
       </label>
       <label class="um-toggle"><input type="checkbox" name="trusted_unsigned" value="1"><span>Świadomie ufam paczce bez podpisu wydawcy</span></label>
       <details class="um-advanced"><summary>Opcje zgodności</summary><label class="um-toggle"><input type="checkbox" name="confirm_renumber" value="1"><span>Potwierdzam zmianę numeracji 3.0.0 → 1.0.0 (jeśli dotyczy)</span></label></details>
       <button class="um-button um-primary" type="submit">Sprawdź ZIP</button>
      </form>
     </div>
    </div>
    <div class="um-step">
     <span class="um-step-num <?=$preparedZip?'um-step-ready':''?>">02</span><div class="um-step-body">
      <h3>Wykonaj kopię i aktualizuj</h3>
      <?php if($preparedZip):?>
      <p class="um-ready">Paczka gotowa do ponownej weryfikacji i instalacji.</p>
      <p>Strona przejdzie w konserwację. Zachowaj też niezależny backup hostingu.</p>
      <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="apply"><button class="um-button um-primary" type="submit">Aktualizuj</button></form>
      <?php else:?><p>Ten krok będzie dostępny po pomyślnej weryfikacji ZIP-a.</p><?php endif;?>
     </div>
    </div>
   </section>
  </div>
  <aside class="um-column" aria-label="Stan i odzyskiwanie">
   <section id="stan" class="um-panel um-side">
    <header class="um-panel-head"><span class="um-icon"><?=um_icon('pulse')?></span><div><h2>Stan procesu</h2><p><?=e($stageLabel)?></p></div></header>
    <?php if($stage==='preparing'):?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="clear_preparing"><button class="um-button um-secondary" type="submit">Anuluj przygotowanie</button></form><?php endif;?>
    <details class="um-advanced um-details"><summary>Szczegóły techniczne</summary><pre><?=e($journal?json_encode($journal,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE):'Dziennik jest pusty.')?></pre></details>
   </section>
   <section id="odzyskiwanie" class="um-panel um-side um-recover">
    <header class="um-panel-head"><span class="um-icon"><?=um_icon('restore')?></span><div><h2>Odzyskiwanie</h2><p>Przywrócenie plików i bazy z jednej kopii</p></div></header>
    <p class="um-recover-warning"><?=um_icon('warning')?><span>Zmiany zapisane po dacie wybranej kopii zostaną utracone.</span></p>
    <?php if($backups):?>
    <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="recover">
     <label for="um-backup">Kopia do przywrócenia</label>
     <select id="um-backup" name="backup" required><option value="">Wybierz kopię</option><?php foreach($backups as [$stamp,$from,$to]):?><option value="<?=e($stamp)?>"><?=e($stamp.' · '.$from.' → '.$to)?></option><?php endforeach;?></select>
     <button class="um-button um-danger" type="submit">Przywróć zgodną kopię</button>
    </form>
    <?php else:?><p class="um-muted">Nie ma jeszcze zgodnych kopii do przywrócenia.</p><?php endif;?>
   </section>
   <section id="awaryjny" class="um-panel um-side">
    <header class="um-panel-head"><span class="um-icon"><?=um_icon('tools')?></span><div><h2>Tryb awaryjny</h2><p>Uruchomienie strony bez pluginów</p></div></header>
    <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="safe_mode">
     <label class="um-toggle"><input type="checkbox" name="enabled" <?=$safeMode?'checked':''?>><span>Włącz tryb awaryjny</span></label>
     <button class="um-button um-secondary" type="submit">Zapisz tryb</button>
    </form>
   </section>
  </aside>
 </div>
 <footer class="um-footer">LEVELENGINE / LEVELSTUDIO <span>Centrum aktualizacji</span></footer>
</main>
</body>
</html>
