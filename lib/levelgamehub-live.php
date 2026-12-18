<?php
declare(strict_types=1);

function lgh_live_frame(string $event,string $data): void {
    echo 'event: '.$event."\n".'data: '.$data."\n\n";
    flush();
}

function lgh_live_stream(): bool {
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    if($method!=='GET'){http_response_code(405);header('Allow: GET');return true;}
    $viewer=current_user();
    if(!$viewer){http_response_code(401);return true;}
    $uid=(int)$viewer['id'];
    $channel=$_GET['channel']??null;
    $peer=filter_var($_GET['peer']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
    $config=lgh_config();
    if(!is_string($channel)||($channel==='dm'
        ? (!$config['dm']||$peer===$uid||!lgh_user($peer)||lgh_blocked($uid,$peer))
        : (!$config['chat']||!isset(lgh_channels()[$channel])))){
        http_response_code(404);
        return true;
    }

    // Short leases let hosted PHP workers return to other requests quickly.
    $lock='lgh_live_'.substr(hash('sha256',(string)lgh_db('SELECT DATABASE()')->fetchColumn().':'.$uid),0,40);
    if((int)lgh_db('SELECT GET_LOCK(?,0)',[$lock])->fetchColumn()!==1){http_response_code(409);return true;}
    session_write_close();
    header('Content-Type: text/event-stream; charset=utf-8');
    header('Cache-Control: private, no-store, no-transform');
    header('X-Accel-Buffering: no');
    ini_set('zlib.output_compression','0');
    while(ob_get_level()>0&&@ob_end_flush()){}
    try {
        // Pad the first frame past common low-level output buffers.
        echo ': '.str_repeat(' ',4096)."\n\n";
        lgh_live_frame('ready','{}');
        $previous='';$unread=-1;$deadline=microtime(true)+7.0;
        do {
            if(connection_aborted())break;
            if($channel==='dm'&&(!lgh_user($peer)||lgh_blocked($uid,$peer))){
                lgh_live_frame('unavailable','{}');
                return true;
            }
            $messages=lgh_messages($uid,$channel,$peer);
            $json=json_encode(['messages'=>$messages],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
            if($json!==$previous){
                if($channel==='dm')lgh_mark_read($uid,$peer,$messages);
                lgh_live_frame('messages',$json);
                $previous=$json;
            }
            $count=lgh_notification_count($uid);
            if($count!==$unread){lgh_live_frame('notices',json_encode(['unread'=>$count],JSON_THROW_ON_ERROR));$unread=$count;}
            usleep(850000);
        }while(microtime(true)<$deadline);
        lgh_live_frame('renew','{}');
    }catch(Throwable $error){
        levelengine_log('error','Nie udało się odświeżyć strumienia LevelChat.');
        lgh_live_frame('retry_later','{}');
    }finally{
        lgh_db('SELECT RELEASE_LOCK(?)',[$lock]);
    }
    return true;
}
