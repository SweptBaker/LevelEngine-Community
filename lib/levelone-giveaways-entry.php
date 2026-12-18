<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';require_once __DIR__.'/levelbridge-v2.php';require_once __DIR__.'/levelone-giveaways.php';require_once __DIR__.'/levelone-auto-draws.php';
require_once __DIR__.'/levelgamehub.php';
if(!lgh_config()['draws']){http_response_code(404);exit('Losowania są wyłączone.');}
$viewer=require_login();header('Cache-Control: private, no-store');$ready=lhr_ready(db())&&lhr_identity_ready(db());$error=null;$title='Losowania';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try {
        if(!csrf_ok()){http_response_code(403);throw new InvalidArgumentException('Sesja formularza wygasła. Odśwież stronę.');}
        if(($_POST['action']??'')!=='join'){http_response_code(403);throw new InvalidArgumentException('Zarządzanie losowaniami jest dostępne w panelu administracyjnym.');}
        if(!$ready)throw new RuntimeException('Losowania są przygotowywane.');
        $id=is_string($_POST['id']??null)?$_POST['id']:'';lhr_join(db(),(int)$viewer['id'],$id);flash('Bierzesz udział w losowaniu. Powodzenia!');redirect('/losowania');
    }catch(Throwable $e){if($e instanceof PDOException){error_log('LevelHub giveaway: '.get_class($e));$error='Nie udało się zapisać zgłoszenia. Spróbuj ponownie.';}else $error=$e->getMessage();}
}
if($ready)lhr_auto_poll(db());
$draws=$ready?lhr_query(db(),'SELECT d.*,s.name server_name,(SELECT COUNT(*) FROM lhr_entries e WHERE e.draw_id=d.id) entrants,(SELECT COUNT(*) FROM lhr_entries e WHERE e.draw_id=d.id AND e.user_id=?) joined FROM lhr_draws d JOIN servers s ON s.id=d.server_id ORDER BY d.created_at DESC,d.id DESC LIMIT 50',[(int)$viewer['id']])->fetchAll(PDO::FETCH_ASSOC):[];
require dirname(__DIR__).'/templates/default/header.php';
?>
<link rel="stylesheet" href="/assets/css/levelone-giveaways.css?v=149">
<main class="lhr-page"><header class="lhr-heading"><span>LEVELHUB × SURVIVAL / ONEBLOCK</span><h1>Losowania</h1><p>Osobne losowania na Survivalu i OneBlocku. Trzech zwycięzców otrzyma po jednym kluczu LevelHub na konto w wybranym trybie.</p><a class="btn" href="/?levelbridge_account=1">Połącz konto Minecraft</a></header>
<?php if($notice=flash()):?><p class="lhr-notice" role="status"><?=e($notice)?></p><?php endif;if($error):?><p class="lhr-error" role="alert"><?=e($error)?></p><?php endif;?>
<p class="lhr-rules">Udział jest bezpłatny. Zapisz się raz swoim powiązanym kontem Minecraft na tej stronie. Po zakończeniu zapisów administrator lub włączony automat losuje trzech różnych graczy. Każdy wygrywa jeden taki sam klucz LevelHub. Do losowania potrzeba co najmniej trzech aktywnych uczestników. Konto musi pozostać aktywne i powiązane do wyboru zwycięzców. Jedno powiązanie konta działa w całej sieci. Do losowań Survival i OneBlock zapisujesz się osobno; klucze wykorzystasz wyłącznie w trybie wskazanym w danej rundzie. Odłączenie konta usuwa zgłoszenia do niezakończonych losowań w obu trybach.</p>
<?php if(!$ready):?><section class="panel"><h2>Losowania są przygotowywane</h2><p>Zajrzyj ponownie później.</p></section><?php else:?>
<section class="lhr-grid" aria-label="Losowania">
<?php if(!$draws):?><article class="panel lhr-card"><h2>Pierwsze losowanie przed nami</h2><p>Po publikacji pojawi się tutaj przycisk zapisu.</p></article><?php endif;?>
<?php foreach($draws as $draw):$open=$draw['status']==='open'&&(int)$draw['ends_at']>time();$label=$draw['status']==='drawn'?'Wyniki':($draw['status']==='cancelled'?'Anulowane':($open?'Zapisy otwarte':'Zapisy zakończone'));?>
<article class="panel lhr-card"><span class="lhr-status"><?=e($label)?></span><h2><?=e($draw['title'])?></h2><p><strong><?=e(lhr_mode((int)$draw['server_id']))?></strong> — <?=e($draw['server_name'])?></p><strong class="lhr-prize">3 graczy × 1 klucz LevelHub</strong><p>Zgłoszenia: <?=(int)$draw['entrants']?></p><p>Koniec zapisów: <?=e((new DateTimeImmutable('@'.$draw['ends_at']))->setTimezone(new DateTimeZone('Europe/Berlin'))->format('d.m.Y H:i'))?> (Europe/Berlin)</p>
<?php if($open):if((int)$draw['joined']):?><p class="lhr-notice">Bierzesz udział</p><?php else:?><form method="post"><?=csrf_field()?><input type="hidden" name="id" value="<?=e($draw['id'])?>"><button class="btn primary" name="action" value="join">Zgłaszam się</button></form><?php endif;endif;?>
<?php if($draw['status']==='drawn'):$winners=lhr_query(db(),'SELECT a.user_id,a.state,u.username FROM lhr_awards a JOIN users u ON u.id=a.user_id WHERE a.draw_id=? ORDER BY u.username',[$draw['id']])->fetchAll(PDO::FETCH_ASSOC);?><h3>Zwycięzcy</h3><ul><?php foreach($winners as $winner):?><li><?=e($winner['username'])?><?php if((int)$winner['user_id']===(int)$viewer['id']):?> — <?=$winner['state']==='delivered'?'klucz przypisany do konta '.e(lhr_mode((int)$draw['server_id'])).' — /klucze':'klucz oczekuje na połączenie z '.e(lhr_mode((int)$draw['server_id']))?><?php endif;?></li><?php endforeach;?></ul><?php endif;?>
</article><?php endforeach;?></section><?php endif;?></main>
<?php require dirname(__DIR__).'/templates/default/footer.php';?>
