<?php
declare(strict_types=1);
require_once __DIR__.'/levelgamehub-discord.php';
function lgh_discord_admin_action(array $admin,?callable $transport=null): void {
    if((int)($admin['role_id']??0)!==1||lg_site_profile()!=='network')throw new RuntimeException('Konfiguracja Discord jest dostępna tylko dla Head Admina HUB-a.');
    if(!csrf_ok())throw new RuntimeException('Sesja formularza wygasła.');
    engine_rate('lgh_discord_admin',(string)$admin['id'],8);
    if(($_POST['action']??'')==='lgh_discord_sync'){
        $stats=lgh_discord_worker($transport);
        if(!lgh_discord_enabled())throw new RuntimeException('Najpierw włącz udostępnianie LevelFeedów.');
        if(!empty($stats['busy']))throw new RuntimeException('Trwa wysyłanie. Spróbuj za chwilę.');
        $pause=(int)setting('lgh_discord_pause_until','0');
        if($pause>time())throw new RuntimeException('Discord ograniczył tempo wysyłania. Spróbuj za '.max(1,$pause-time()).' s.');
        flash('Synchronizacja: wysłano '.$stats['sent'].', zmieniono '.$stats['edited'].', usunięto '.$stats['deleted'].', błędy '.$stats['errors'].'.');
        audit_log('hub.discord.sync','integration','levelfeed',$stats);return;
    }
    if(!lgh_discord_lock(1))throw new RuntimeException('Trwa synchronizacja. Spróbuj za chwilę.');
    try {
        unset($GLOBALS['le_settings_cache']);$action=$_POST['action']??'';
        if($action==='lgh_discord_save'){
            $raw=$_POST['webhook']??'';if(!is_string($raw)||strlen($raw)>512)throw new RuntimeException('Nieprawidłowy adres webhooka.');
            $raw=trim($raw);$sealed=setting('lgh_discord_webhook','');
            if($raw!==''){lgh_discord_url($raw);le_vault_init();$sealed=le_encrypt($raw);}
            $enabled=isset($_POST['enabled']);
            if($enabled){if($sealed==='')throw new RuntimeException('Najpierw podaj webhook.');lgh_discord_url(le_decrypt($sealed));lgh_discord_base();if(!extension_loaded('curl'))throw new RuntimeException('Hosting wymaga rozszerzenia PHP cURL.');}
            db()->beginTransaction();
            try {
                lgh_discord_query("SELECT setting_key FROM settings WHERE setting_key IN ('lgh_discord_enabled','lgh_discord_webhook') ORDER BY setting_key FOR UPDATE")->fetchAll();
                set_setting('lgh_discord_webhook',$sealed);set_setting('lgh_discord_images',isset($_POST['images'])?'1':'0');set_setting('lgh_discord_enabled',$enabled?'1':'0');
                if(!$enabled)lgh_discord_query("UPDATE lgh_discord_messages SET state='skipped',webhook='' WHERE message_id IS NULL AND state IN ('pending','failed')");
                db()->commit();
            }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
            audit_log('hub.discord.settings','integration','levelfeed',['enabled'=>$enabled]);flash('Zapisano ustawienia Discord.');
        }elseif($action==='lgh_discord_test'){
            $sealed=setting('lgh_discord_webhook','');if($sealed==='')throw new RuntimeException('Najpierw zapisz webhook.');
            if((int)setting('lgh_discord_pause_until','0')>time())throw new RuntimeException('Discord ograniczył tempo wysyłania. Poczekaj przed kolejnym testem.');
            $r=lgh_discord_request($sealed,'POST',null,['content'=>'Test integracji LevelFeed — połączenie z HUB-em działa.','allowed_mentions'=>['parse'=>[],'users'=>[],'roles'=>[],'replied_user'=>false]]);
            if($r['status']===429)set_setting('lgh_discord_pause_until',(string)(time()+(int)ceil(max(1,min(86400,(float)($r['json']['retry_after']??60))))+1));
            if($r['status']<200||$r['status']>=300||!preg_match('/^[0-9]{17,20}$/D',(string)($r['json']['id']??'')))throw new RuntimeException('Discord nie potwierdził testu (HTTP '.(int)$r['status'].'). Przed ponowieniem sprawdź kanał.');
            audit_log('hub.discord.test','integration','levelfeed');flash('Discord potwierdził wiadomość testową. Sprawdź kanał.');
        }elseif($action==='lgh_discord_retry'){
            $id=filter_var($_POST['post_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $row=$id?lgh_discord_query("SELECT * FROM lgh_discord_messages WHERE post_id=? AND state IN ('failed','uncertain')",[$id])->fetch():false;
            if(!$row)throw new RuntimeException('Nie znaleziono operacji do wznowienia.');
            $remote=$_POST['message_id']??'';if(!is_string($remote))throw new RuntimeException('Nieprawidłowy identyfikator.');$remote=trim($remote);
            if($remote!==''&&!preg_match('/^[0-9]{17,20}$/D',$remote))throw new RuntimeException('ID wiadomości Discord powinno zawierać 17–20 cyfr.');
            $remote=$row['message_id']?:($remote?:null);
            if(!$remote&&!isset($_POST['confirmed_absent']))throw new RuntimeException('Sprawdź kanał: podaj ID istniejącej wiadomości albo potwierdź, że jej nie ma.');
            lgh_discord_query('UPDATE lgh_discord_messages SET state=?,message_id=?,payload_hash=NULL,last_error=NULL,next_check_at=NOW() WHERE post_id=?',[$remote?'sent':'pending',$remote,$id]);
            audit_log('hub.discord.retry','feed',(string)$id);flash('Operacja wróciła do synchronizacji.');
            lgh_discord_schedule((int)$id);
        }else throw new RuntimeException('Nieznana operacja Discord.');
    }finally{lgh_discord_unlock();}
}
