<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/lib/bootstrap.php';
le_request_lock();
try {
    // Deliver LevelFeed independently of the old CMS/SMTP worker and reminders.
    $hubDiscord=null;
    if(lg_site_profile()==='network'&&table_exists(db(),'lgh_discord_messages')){
        require_once dirname(__DIR__).'/lib/levelgamehub.php';
        try{$hubDiscord=lgh_discord_worker();}
        catch(Throwable $error){$hubDiscord=['error'=>true];levelengine_log('error','Nie udało się uruchomić harmonogramu Discord LevelFeed.');}
    }
    $result=le_worker();
    if($hubDiscord!==null)$result['hub_discord']=$hubDiscord;
    if(lg_site_profile()==='network'&&table_exists(db(),'lgh_notifications')) {
        require_once dirname(__DIR__).'/lib/levelgamehub.php';
        require_once dirname(__DIR__).'/lib/levelgamehub-activity.php';
        $result['hub_reminders']=lgh_queue_due_reminders();
        require_once dirname(__DIR__).'/lib/levelgamehub-push.php';
        $result['hub_push_sent']=lgh_push_dispatch();
    }
    try{$result['lgid_emails']=lgid_email_sync_due();}
    catch(Throwable $error){levelengine_log('error','Nie udało się odświeżyć danych e-mail LevelGame ID.');$result['lgid_emails']='error';}
    echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
