<?php
declare(strict_types=1);

require_once __DIR__.'/levelgamehub-webpush.php';

function lgh_push_available(): bool {
    return extension_loaded('openssl')&&extension_loaded('curl')&&function_exists('openssl_pkey_derive')
        &&table_exists(db(),'lgh_push_devices');
}

function lgh_push_key(bool $create=false): ?OpenSSLAsymmetricKey {
    $sql="SELECT setting_value FROM settings WHERE setting_key='lgh_push_vapid'";
    $saved=lgh_db($sql)->fetchColumn();
    if($saved===false&&$create){
        if(!openssl_pkey_export(lgh_push_generate(),$pem))throw new RuntimeException('Nie udało się zapisać klucza Web Push.');
        lgh_db("INSERT IGNORE INTO settings(setting_key,setting_value) VALUES('lgh_push_vapid',?)",[le_encrypt($pem)]);
        $saved=lgh_db($sql)->fetchColumn();
    }
    if($saved===false)return null;
    $key=openssl_pkey_get_private(le_decrypt($saved));
    if(!$key)throw new RuntimeException('Nie można odczytać klucza Web Push.');
    return $key;
}

function lgh_push_device_token(): string {
    $token=$_COOKIE['lgh_push_device']??'';
    return is_string($token)&&preg_match('/^[a-f0-9]{64}$/D',$token)?$token:'';
}

function lgh_push_forget(int $uid): void {
    $token=lgh_push_device_token();
    if($uid>0&&$token!==''&&table_exists(db(),'lgh_push_devices')){
        lgh_db('DELETE FROM lgh_push_devices WHERE user_id=? AND device_hash=?',[$uid,hash('sha256',$token)]);
    }
}

function lgh_push_subscribe(int $uid,array $subscription): void {
    $endpoint=$subscription['endpoint']??null;
    if(!is_string($endpoint))throw new InvalidArgumentException('Brak adresu usługi powiadomień.');
    lgh_push_audience($endpoint);
    $keys=$subscription['keys']??null;
    if(!is_array($keys))throw new InvalidArgumentException('Brak kluczy urządzenia.');
    lgh_push_peer(lgh_push_decode($keys['p256dh']??null,65));
    lgh_push_decode($keys['auth']??null,16);

    $token=lgh_push_device_token();
    if($token==='')$token=bin2hex(random_bytes(32));
    $device=hash('sha256',$token);$endpointHash=hash('sha256',$endpoint);
    $source=($_SESSION['lgh_push_registration']??false)?'register':'profile';
    $pdo=db();$pdo->beginTransaction();
    try {
        $existing=lgh_db('SELECT id,user_id,device_hash,endpoint_hash,client_key,auth_key FROM lgh_push_devices WHERE endpoint_hash=? OR device_hash=? FOR UPDATE',[$endpointHash,$device])->fetchAll();
        $same=count($existing)===1&&(int)$existing[0]['user_id']===$uid&&$existing[0]['device_hash']===$device&&
            $existing[0]['endpoint_hash']===$endpointHash&&$existing[0]['client_key']===$keys['p256dh']&&$existing[0]['auth_key']===$keys['auth'];
        if(!$same){
            lgh_db('DELETE FROM lgh_push_devices WHERE endpoint_hash=? OR device_hash=?',[$endpointHash,$device]);
            lgh_db('INSERT INTO lgh_push_devices(user_id,device_hash,endpoint_hash,endpoint,client_key,auth_key,start_id,consent_source)
                SELECT ?,?,?,?,?,?,COALESCE(MAX(id),0),? FROM lgh_notifications WHERE user_id=?',[$uid,$device,$endpointHash,$endpoint,$keys['p256dh'],$keys['auth'],$source,$uid]);
        }
        $pdo->commit();
    }catch(Throwable $error){
        if($pdo->inTransaction())$pdo->rollBack();
        throw $error;
    }

    setcookie('lgh_push_device',$token,[
        'expires'=>time()+60*60*24*365,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict',
    ]);
    unset($_SESSION['lgh_push_registration']);
}

function lgh_push_api(): bool {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    $viewer=current_user();
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    $code=200;
    try {
        if(!$viewer||!le_https()){
            $code=403;throw new InvalidArgumentException('Zaloguj się przez HTTPS, aby zmienić ustawienia.');
        }
        if(!lgh_push_available()){
            $code=503;throw new InvalidArgumentException('Powiadomienia systemowe są chwilowo niedostępne.');
        }
        $uid=(int)$viewer['id'];
        if($method==='GET'){
            $token=lgh_push_device_token();
            $device=$token!==''?lgh_db('SELECT last_status,last_attempt_at FROM lgh_push_devices WHERE user_id=? AND device_hash=?',[$uid,hash('sha256',$token)])->fetch():false;
            $key=lgh_push_key(true);
            $result=['enabled'=>(bool)$device,'key'=>lgh_push_base64(lgh_push_public($key)),
                'last_status'=>$device&&$device['last_status']!==null?(int)$device['last_status']:null];
        }elseif($method==='POST'){
            if(!csrf_ok()){$code=403;throw new InvalidArgumentException('Sesja formularza wygasła. Odśwież stronę.');}
            engine_rate('lgh_push_device',(string)$uid,20);
            $action=$_POST['action']??null;
            if($action==='subscribe'){
                $json=$_POST['subscription']??null;
                if(!is_string($json)||strlen($json)>4096)throw new InvalidArgumentException('Nieprawidłowa subskrypcja.');
                $subscription=json_decode($json,true,8);
                if(!is_array($subscription))throw new InvalidArgumentException('Nieprawidłowa subskrypcja.');
                lgh_push_subscribe($uid,$subscription);
                $result=['enabled'=>true];
            }elseif($action==='test'){
                $result=lgh_push_test($uid);
            }elseif($action==='unsubscribe'){
                lgh_push_forget($uid);
                unset($_SESSION['lgh_push_registration']);
                $result=['enabled'=>false];
            }else{
                throw new InvalidArgumentException('Nieznana operacja.');
            }
        }else{
            header('Allow: GET, POST');$code=405;throw new InvalidArgumentException('Nieobsługiwana metoda.');
        }
    }catch(InvalidArgumentException $error){
        http_response_code($code===200?400:$code);$result=['error'=>$error->getMessage()];
    }catch(Throwable $error){
        if(http_response_code()!==429)http_response_code(503);
        levelengine_log('error','Nie udało się zmienić ustawień Web Push.');
        $result=['error'=>'Nie udało się zmienić ustawień. Spróbuj ponownie.'];
    }
    echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    return true;
}

function lgh_push_notice(int $id,string $kind): array {
    $body=match($kind){
        'message'=>'Masz nową wiadomość prywatną.',
        'friend','friend_accepted'=>'Masz nowe powiadomienie dotyczące znajomych.',
        'comment'=>'Ktoś skomentował Twój wpis w LevelFeed.',
        'reaction'=>'Ktoś polubił Twój wpis w LevelFeed.',
        'forum_reply'=>'Masz nową odpowiedź na forum.',
        'chat'=>'Nowa wiadomość w LevelChat.',
        'chat_reply'=>'Ktoś odpowiedział na Twoją wiadomość w LevelChat.',
        'mention_post','mention_comment','mention_chat'=>'Ktoś Cię oznaczył.',
        'event_reminder'=>'Zbliża się wydarzenie, na które masz zapis.',
        'event_changed','event_cancelled'=>'Zmieniły się informacje o wydarzeniu.',
        default=>'Masz nowe powiadomienie.',
    };
    return ['title'=>setting('site_name','Portal społeczności'),'body'=>$body,'url'=>'/hub/powiadomienia?push='.$id];
}

function lgh_push_contact(): string {
    try{$url=le_origin();}catch(Throwable $error){$url='';}
    if(!str_starts_with($url,'https://'))throw new RuntimeException('Web Push wymaga publicznego adresu HTTPS.');
    return $url;
}

function lgh_push_result(array $device,array $notice,OpenSSLAsymmetricKey $key,int $budget): int {
    $deviceId=(int)$device['id'];
    try{
        $status=lgh_push_send($device,$notice,$key,lgh_push_contact(),$budget);
    }catch(InvalidArgumentException $error){
        $status=410;
    }catch(Throwable $error){
        $status=0;
        levelengine_log('error','Nie udało się przygotować wysyłki Web Push.');
    }
    lgh_db('UPDATE lgh_push_devices SET last_status=?,last_attempt_at=NOW() WHERE id=?',[$status,$deviceId]);
    return $status;
}

function lgh_push_test(int $uid): array {
    $token=lgh_push_device_token();
    $device=$token!==''?lgh_db('SELECT * FROM lgh_push_devices WHERE user_id=? AND device_hash=?',[$uid,hash('sha256',$token)])->fetch():false;
    if(!$device)throw new InvalidArgumentException('Najpierw włącz powiadomienia na tym urządzeniu.');
    $key=lgh_push_key();
    if(!$key)throw new RuntimeException('Brak klucza Web Push.');
    $status=lgh_push_result($device,['body'=>'To jest test powiadomień z '.setting('site_name','portalu').'.','url'=>'/hub/powiadomienia'],$key,3000);
    return ['enabled'=>true,'last_status'=>$status];
}

function lgh_push_queue(array $users): array {
    $scope=$users?' AND d.user_id IN ('.implode(',',array_fill(0,count($users),'?')).')':'';
    $cases=[];
    foreach(lgh_notification_types() as $kind=>$setting){
        $fallback=$setting==='channel_messages'?0:1;
        $cases[]="WHEN '$kind' THEN COALESCE(p.$setting,$fallback)";
    }
    $preference='CASE n.kind '.implode(' ',$cases).' ELSE 0 END';
    return lgh_db("SELECT d.*,n.id notice_id,n.kind,COALESCE(q.attempts,0) attempts
        FROM lgh_push_devices d
        JOIN users u ON u.id=d.user_id AND u.status='active'
        JOIN lgh_notifications n ON n.user_id=d.user_id AND n.id>d.start_id AND n.created_at>=NOW()-INTERVAL 12 HOUR
        LEFT JOIN lgh_preferences p ON p.user_id=d.user_id
        LEFT JOIN lgh_push_deliveries q ON q.notice_id=n.id AND q.device_id=d.id
        WHERE (q.device_id IS NULL OR (q.sent=0 AND q.attempts<5 AND q.retry_at<=NOW()))
        AND (d.last_status IS NULL OR d.last_status NOT IN (404,410))
        AND ($preference)=1
        AND (n.actor_id IS NULL OR NOT EXISTS (
            SELECT 1 FROM lgh_blocks b WHERE (b.user_id=n.user_id AND b.peer_id=n.actor_id)
              OR (b.user_id=n.actor_id AND b.peer_id=n.user_id)
        ))".$scope." ORDER BY CASE WHEN n.kind='message' THEN 0 ELSE 1 END,n.id,d.id LIMIT 35",$users)->fetchAll();
}

function lgh_push_dispatch(array $users=[],int $budgetMs=24000): int {
    if(!lgh_push_available()||!($key=lgh_push_key()))return 0;
    $database=(string)lgh_db('SELECT DATABASE()')->fetchColumn();
    $sent=0;$deadline=microtime(true)+$budgetMs/1000;
    foreach(lgh_push_queue($users) as $device){
        $remaining=(int)(($deadline-microtime(true))*1000);
        if($remaining<200)break;
        $deviceId=(int)$device['id'];$noticeId=(int)$device['notice_id'];
        $lock='lgh_push_'.substr(hash('sha256',$database.':'.$deviceId.':'.$noticeId),0,40);
        if((int)lgh_db('SELECT GET_LOCK(?,0)',[$lock])->fetchColumn()!==1)continue;
        try{
            if(!lgh_db('SELECT 1 FROM lgh_push_devices WHERE id=?',[$deviceId])->fetchColumn())continue;
            // Another request might have sent this notice while this worker fetched its queue.
            if(lgh_db('SELECT 1 FROM lgh_push_deliveries WHERE device_id=? AND notice_id=? AND (sent=1 OR attempts>=5 OR retry_at>NOW())',
                [$deviceId,$noticeId])->fetchColumn())continue;
            $status=lgh_push_result($device,lgh_push_notice($noticeId,$device['kind']),$key,min(3000,$remaining));
            $delivered=$status>=200&&$status<300;
            $attempts=in_array($status,[404,410],true)?5:(int)$device['attempts']+1;
            $retry=date('Y-m-d H:i:s',time()+60*(2**min($attempts,5)));
            lgh_db('INSERT INTO lgh_push_deliveries(device_id,notice_id,sent,attempts,retry_at)
                SELECT id,?,?,?,? FROM lgh_push_devices WHERE id=?
                ON DUPLICATE KEY UPDATE sent=VALUES(sent),attempts=VALUES(attempts),retry_at=VALUES(retry_at)',
                [$noticeId,(int)$delivered,$attempts,$retry,$deviceId]);
            $sent+=(int)$delivered;
        }finally{
            lgh_db('SELECT RELEASE_LOCK(?)',[$lock]);
        }
    }
    return $sent;
}

function lgh_push_after_response(?int $uid=null): void {
    if(!lgh_push_available())return;
    $query=$uid===null?'SELECT 1 FROM lgh_push_devices LIMIT 1':'SELECT 1 FROM lgh_push_devices WHERE user_id=? LIMIT 1';
    if(!lgh_db($query,$uid===null?[]:[$uid])->fetchColumn())return;
    static $recipients=[];
    if(!$recipients){
        register_shutdown_function(static function()use(&$recipients): void {
            if(db()->inTransaction()||http_response_code()>=500)return;
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            ignore_user_abort(true);
            $flushed=function_exists('fastcgi_finish_request')&&fastcgi_finish_request();
            try{
                $targets=isset($recipients[0])?[]:array_keys($recipients);
                lgh_push_dispatch($targets,$flushed?7500:2200);
            }catch(Throwable $error){levelengine_log('error','Nie udało się wysłać powiadomienia Web Push.');}
        });
    }
    $recipients[$uid??0]=true;
}
