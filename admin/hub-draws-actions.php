<?php
declare(strict_types=1);
if(!isset($admin)||lg_site_profile()!=='network'||!has_permission('manage_content',$admin)){http_response_code(403);exit('Brak dostępu do losowań.');}
require_once dirname(__DIR__).'/lib/levelbridge-v2.php';require_once dirname(__DIR__).'/lib/levelone-giveaways.php';
require_once dirname(__DIR__).'/lib/levelone-auto-draws.php';
$drawsReady=lhr_ready(db())&&lhr_identity_ready(db());
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try {
        if(!csrf_ok()){http_response_code(403);throw new InvalidArgumentException('Sesja formularza wygasła. Odśwież stronę.');}
        if(!$drawsReady)throw new RuntimeException('Tabele losowań wymagają aktualizacji przez UM.');
        $action=is_string($_POST['action']??null)?$_POST['action']:'';$id=is_string($_POST['id']??null)?$_POST['id']:'';
        if($action==='draw_auto_save'){
            $enabled=($_POST['enabled']??'')==='1';$server=filter_var($_POST['server_id']??null,FILTER_VALIDATE_INT);
            if($server===false||!isset(lhr_modes()[$server]))throw new InvalidArgumentException('Wybierz Survival lub OneBlock.');if($enabled)lhr_auto_tick(db(),null,$server);
            $revision=filter_var($_POST['config_revision']??null,FILTER_VALIDATE_INT);if($revision===false)throw new InvalidArgumentException('Odśwież ustawienia automatu.');
            lhr_auto_save(db(),(int)$admin['id'],$enabled,$server,'15:00',$revision);
            flash(lhr_mode($server).': '.($enabled?'Codzienne Auto Losowania włączone: 15:00.':'Codzienne Auto Losowania wyłączone. Zgłoszenia aktualnej rundy zachowane.'));audit_log('levelhub.auto_draws','giveaway',null,['enabled'=>$enabled,'server_id'=>$server]);redirect(admin_url('hub_draws'));
        }elseif($action==='draw_create'){
            $raw=is_string($_POST['ends_at']??null)?$_POST['ends_at']:'';$end=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,new DateTimeZone('Europe/Berlin'));
            if(!$end||$end->format('Y-m-d\TH:i')!==$raw)throw new InvalidArgumentException('Podaj poprawny termin zakończenia.');
            $server=filter_var($_POST['server_id']??null,FILTER_VALIDATE_INT);if($server===false||!isset(lhr_modes()[$server]))throw new InvalidArgumentException('Wybierz Survival lub OneBlock.');
            $name=is_string($_POST['title']??null)?$_POST['title']:'';$request=is_string($_POST['request_key']??null)?$_POST['request_key']:'';
            $id=lhr_create(db(),(int)$admin['id'],$request,$name,$server,3,1,$end->getTimestamp());flash('Opublikowano losowanie: trzech graczy po jednym kluczu LevelHub.');
        }elseif($action==='draw_run'){lhr_draw(db(),$id);flash('Wybrano trzech zwycięzców. Każdy otrzyma klucz na konto w trybie wskazanym w losowaniu.');}
        elseif($action==='draw_cancel'){lhr_cancel(db(),$id);flash('Anulowano losowanie.');}
        elseif($action==='draw_delete_cancelled'){lhr_delete_cancelled(db(),$id);audit_log('levelhub.draw_delete_cancelled','giveaway',$id);flash('Usunięto anulowane losowanie wraz ze zgłoszeniami.');redirect(admin_url('hub_draws'));}
        else throw new InvalidArgumentException('Nieznana operacja.');
        audit_log('levelhub.'.$action,'giveaway',$id);redirect(admin_url('hub_draws',['draw'=>$id]));
    }catch(Throwable $e){if($e instanceof PDOException){error_log('LevelHub draws PA: '.get_class($e));$error='Nie udało się zapisać operacji. Spróbuj ponownie.';}else $error=$e->getMessage();}
}
