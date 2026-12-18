<?php
declare(strict_types=1);

// Separate from the existing CMS news webhook and delivery_queue.
require_once __DIR__.'/integrations.php';
require_once __DIR__.'/levelgamehub-discord-youtube.php';

function lgh_discord_query(string $sql,array $params=[]): PDOStatement {
    $q=db()->prepare($sql);$q->execute($params);return $q;
}
function lgh_discord_enabled(): bool {return setting('lgh_discord_enabled','0')==='1';}
function lgh_discord_url(string $url): string {
    $url=trim($url);
    if(!preg_match('~^https://discord\.com/api/(?:v10/)?webhooks/[0-9]{17,20}/[A-Za-z0-9_-]{50,200}$~D',$url))
        throw new InvalidArgumentException('Wklej adres HTTPS webhooka z discord.com, bez parametrów i dodatkowych ścieżek.');
    return $url;
}
function lgh_discord_base(): string {
    $url=rtrim(le_public_base(),'/');$p=parse_url($url);
    if(!$p||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['query'])||isset($p['fragment'])||isset($p['port'])||!empty($p['path'])||!filter_var($url,FILTER_VALIDATE_URL))
        throw new RuntimeException('Ustaw publiczny adres HUB-a jako https://twoja-domena.pl w konfiguracji CMS.');
    return $url;
}
function lgh_discord_text(string $text,int $units): string {
    $text=str_replace(['@','<','>'],["@\u{200B}",'‹','›'],$text);
    $text=preg_replace('/([\\\\`*_{}\[\]()~|])/u','\\\\$1',$text)??'';
    // Discord limits count UTF-16 units, including two units for emoji.
    $utf=mb_convert_encoding($text,'UTF-16LE','UTF-8');
    if(strlen($utf)>$units*2){$utf=substr($utf,0,($units-1)*2);$last=unpack('v',substr($utf,-2))[1];if($last>=0xD800&&$last<=0xDBFF)$utf=substr($utf,0,-2);return mb_convert_encoding($utf,'UTF-8','UTF-16LE').'…';}
    return $text;
}
function lgh_discord_payload(array $post,?callable $youtubeLookup=null): array {
    $base=lgh_discord_base();$id=(int)$post['id'];
    $name=trim((string)($post['display_name']??''))?:$post['username'];
    $author=['name'=>lgh_discord_text($name,200),'url'=>$base.'/hub/gracz/'.(int)$post['user_id']];
    if(preg_match('~^/uploads/avatars/[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp|gif)$~Di',(string)($post['avatar']??'')))$author['icon_url']=$base.$post['avatar'];
    $details=[];
    if(!empty($post['shared_topic_visible'])){
        $title=trim(preg_replace('/\s+/u',' ',(string)$post['shared_topic_title'])??'');
        $topic='Udostępniony temat z forum:' . "\n[".lgh_discord_text($title,320).']('.$base.'/forum?topic='.(int)$post['shared_topic_visible'].')';
        $board=trim(preg_replace('/\s+/u',' ',(string)($post['shared_topic_board']??''))??'');
        if($board!=='')$topic.="\nDział: ".lgh_discord_text($board,160);
        $details[]=$topic;
    }elseif(!empty($post['shared_topic_id']))$details[]='Udostępniony temat z forum jest niedostępny.';
    $deadline=microtime(true)+4;
    foreach(lgh_discord_youtube_videos((string)$post['body']) as $video){
        $title=$youtubeLookup?$youtubeLookup($video['id'],$deadline):lgh_discord_youtube_title($video['id'],$deadline);
        $label=is_string($title)&&$title!==''?lgh_discord_text($title,320):'Otwórz film na YouTube';
        $details[]="Film YouTube:\n[".$label.']('.$video['url'].')';
    }
    $details[]='-# [Przejdź do wpisu]('.$base.'/hub/post/'.$id.')';
    $tail=implode("\n\n",$details);
    $units=intdiv(strlen(mb_convert_encoding($tail,'UTF-16LE','UTF-8')),2);
    $raw=lgh_discord_youtube_body((string)$post['body']);
    $body=trim($raw)!==''?lgh_discord_text($raw,max(64,4096-$units-2)):'';
    $embed=['description'=>($body!==''?$body."\n\n":'').$tail,
        'color'=>0xFF8800,'author'=>$author];
    if(setting('lgh_discord_images','1')==='1'&&preg_match('~^/uploads/posts/[a-f0-9]+\.(?:jpg|png|webp|gif)$~D',(string)($post['image']??'')))$embed['image']=['url'=>$base.$post['image']];
    return ['content'=>'','embeds'=>[$embed],'allowed_mentions'=>['parse'=>[],'users'=>[],'roles'=>[],'replied_user'=>false]];
}
function lgh_discord_notice(): string {
    return lgh_discord_enabled()?'Publiczne wpisy LevelFeed (także zdjęcia z galerii) są udostępniane na Discordzie: nick, awatar, treść, link'.(setting('lgh_discord_images','1')==='1'?' i dołączone zdjęcie':'').'. Kopie i zrzuty ekranu wykonane przez odbiorców mogą pozostać po usunięciu wpisu.':'';
}
function lgh_discord_enqueue(int $post): void {
    $values=lgh_discord_query("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ('lgh_discord_enabled','lgh_discord_webhook') ORDER BY setting_key FOR UPDATE")->fetchAll(PDO::FETCH_KEY_PAIR);
    if(($values['lgh_discord_enabled']??'0')!=='1')return;
    $sealed=$values['lgh_discord_webhook']??'';if($sealed==='')return;
    // Called in the same transaction as INSERT lgh_posts. No body or plaintext token in the queue.
    lgh_discord_query('INSERT IGNORE INTO lgh_discord_messages(post_id,webhook) VALUES(?,?)',[$post,$sealed]);
}
function lgh_discord_schedule(int $post): void {
    if($post<1)return;
    try {
        // A committed edit/delete must bypass the ordinary 60-second poll delay.
        lgh_discord_query("UPDATE lgh_discord_messages SET next_check_at=NOW() WHERE post_id=? AND state='sent'",[$post]);
        $GLOBALS['lgh_discord_after_response'][$post]=$post;
        if(PHP_SAPI==='cli'||!empty($GLOBALS['lgh_discord_shutdown_registered']))return;
        $GLOBALS['lgh_discord_shutdown_registered']=true;
        register_shutdown_function(static function():void{
            try {
                if(db()->inTransaction())return;
                ignore_user_abort(true);
                if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
                if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();
                lgh_discord_flush_after_response();
            }catch(Throwable $error){levelengine_log('error','Nie udało się uruchomić wysyłania LevelFeed po publikacji.');}
        });
    }catch(Throwable $error){levelengine_log('error','Nie udało się zaplanować wysyłania LevelFeed. Wpis pozostał zapisany.');}
}
function lgh_discord_flush_after_response(?callable $transport=null): array {
    $ids=array_values($GLOBALS['lgh_discord_after_response']??[]);
    $GLOBALS['lgh_discord_after_response']=[];
    if(!$ids)return ['sent'=>0,'edited'=>0,'deleted'=>0,'errors'=>0];
    // Only records changed by this request; never send somebody else's backlog here.
    return lgh_discord_worker($transport,array_slice($ids,0,3),3,1);
}
function lgh_discord_lock(int $timeout=0): bool {
    return (bool)lgh_discord_query('SELECT GET_LOCK(?,?)',['lgh_discord_'.substr(hash('sha256',(string)(cfg('db',[])['name']??'')),0,32),$timeout])->fetchColumn();
}
function lgh_discord_unlock(): void {
    lgh_discord_query('SELECT RELEASE_LOCK(?)',['lgh_discord_'.substr(hash('sha256',(string)(cfg('db',[])['name']??'')),0,32)]);
}
function lgh_discord_request(string $sealed,string $method,?string $id,array $payload=[]): array {
    $url=lgh_discord_url(le_decrypt($sealed));
    if(!in_array($method,['POST','PATCH','DELETE'],true)||($method!=='POST'&&!preg_match('/^[0-9]{17,20}$/D',(string)$id)))throw new RuntimeException('Nieprawidłowa operacja Discord.');
    $url.=$method==='POST'?'?wait=true':'/messages/'.$id;
    $ch=curl_init($url);$body='';
    curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>['Content-Type: application/json','User-Agent: LevelGameHub/1.4.8'],
        CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
        CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$body):int{if(strlen($body)+strlen($chunk)>65536)return 0;$body.=$chunk;return strlen($chunk);}]);
    if($method!=='DELETE')curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
    try{$ok=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);}finally{curl_close($ch);}
    $json=json_decode($body,true);return ['status'=>$ok===false?0:$code,'json'=>is_array($json)?$json:[]];
}
function lgh_discord_post(int $id): ?array {
    // Use the same forum visibility/ownership rules as the public LevelFeed card.
    return lgh_discord_query('SELECT p.id,p.user_id,p.body,p.image,p.shared_topic_id,u.username,u.display_name,u.avatar,
        t.id AS shared_topic_visible,t.title AS shared_topic_title,b.name AS shared_topic_board
        FROM lgh_posts p JOIN users u ON u.id=p.user_id
        LEFT JOIN lf_topics t ON t.id=p.shared_topic_id AND t.deleted=0 AND t.user_id=p.user_id
            AND EXISTS(SELECT 1 FROM lf_boards public_board WHERE public_board.id=t.board_id AND public_board.staff_only=0)
        LEFT JOIN lf_boards b ON b.id=t.board_id
        WHERE p.id=? AND p.hidden=0',[$id])->fetch()?:null;
}
function lgh_discord_worker(?callable $transport=null,array $onlyPosts=[],int $limit=20,int $lockWait=0): array {
    require_once __DIR__.'/levelgamehub.php';
    $stats=['sent'=>0,'edited'=>0,'deleted'=>0,'errors'=>0];
    if(!lgh_discord_enabled())return $stats;
    if(db()->inTransaction())throw new RuntimeException('Wysyłanie Discord wymaga zatwierdzonego wpisu.');
    if(!lgh_discord_lock(max(0,min(1,$lockWait))))return $stats+['busy'=>true];
    try {
        unset($GLOBALS['le_settings_cache']);
        if(!lgh_discord_enabled())return $stats;
        set_setting('lgh_discord_worker_at',date('c'));
        if((int)setting('lgh_discord_pause_until','0')>time())return $stats;
        lgh_discord_query("UPDATE lgh_discord_messages SET state=IF(message_id IS NULL,'uncertain','sent'),last_error='Przerwana operacja. Publikacja bez potwierdzenia wymaga sprawdzenia kanału.',next_check_at=NOW() WHERE state='sending' AND updated_at<DATE_SUB(NOW(),INTERVAL 5 MINUTE)");
        $params=[];$filter='';
        if($onlyPosts){
            $params=array_slice(array_values(array_unique(array_filter(array_map('intval',$onlyPosts),static fn(int $id):bool=>$id>0))),0,20);
            if(!$params)return $stats;
            $filter=' AND post_id IN ('.implode(',',array_fill(0,count($params),'?')).')';
        }
        $rows=lgh_discord_query("SELECT * FROM lgh_discord_messages WHERE state IN ('pending','sent') AND next_check_at<=NOW()".$filter.' ORDER BY next_check_at,post_id LIMIT '.max(1,min(20,$limit)),$params)->fetchAll();
        $deadline=microtime(true)+20;$transport??='lgh_discord_request';
        foreach($rows as $row){
            if(microtime(true)>$deadline)break;
            $id=(int)$row['post_id'];$message=$row['message_id'];$post=lgh_discord_post($id);
            $feed=lgh_config()['feed'];
            if((!$post||!$feed)&&!$message){lgh_discord_query("UPDATE lgh_discord_messages SET state='skipped',webhook='' WHERE post_id=?",[$id]);continue;}
            $method=(!$post||!$feed)?'DELETE':($message?'PATCH':'POST');
            try {
                $payload=$method==='DELETE'?[]:lgh_discord_payload($post);$hash=hash('sha256',json_encode($payload,JSON_THROW_ON_ERROR));
                if($method==='PATCH'&&hash_equals((string)$row['payload_hash'],$hash)){
                    lgh_discord_query('UPDATE lgh_discord_messages SET next_check_at=DATE_ADD(NOW(),INTERVAL 60 SECOND) WHERE post_id=?',[$id]);continue;
                }
                lgh_discord_query("UPDATE lgh_discord_messages SET state='sending',attempts=attempts+1 WHERE post_id=?",[$id]);
                $result=$transport($row['webhook'],$method,$message,$payload);$code=(int)$result['status'];$json=$result['json'];
                if($code===429){
                    $delay=(int)ceil(max(1,min(86400,(float)($json['retry_after']??60))))+1;
                    set_setting('lgh_discord_pause_until',(string)(time()+$delay));
                    lgh_discord_query('UPDATE lgh_discord_messages SET state=?,next_check_at=DATE_ADD(NOW(),INTERVAL ? SECOND),last_error=? WHERE post_id=?',[$message?'sent':'pending',$delay,'Discord ograniczył tempo wysyłania (HTTP 429).',$id]);break;
                }
                if(($code>=200&&$code<300)||($code===404&&$method!=='POST')){
                    if($method==='DELETE'||$code===404){
                        lgh_discord_query("UPDATE lgh_discord_messages SET state='deleted',webhook='',last_error=NULL WHERE post_id=?",[$id]);$stats['deleted']++;continue;
                    }
                    $remote=$message?:($json['id']??'');
                    if(!is_string($remote)||!preg_match('/^[0-9]{17,20}$/D',$remote))throw new RuntimeException('Brak potwierdzonego ID wiadomości.');
                    lgh_discord_query("UPDATE lgh_discord_messages SET state='sent',message_id=?,payload_hash=?,attempts=0,last_error=NULL,next_check_at=DATE_ADD(NOW(),INTERVAL 60 SECOND) WHERE post_id=?",[$remote,$hash,$id]);
                    $stats[$method==='POST'?'sent':'edited']++;continue;
                }
                $retry=$message&&($code===0||$code>=500);
                $state=$retry?'sent':(($code===0||$code>=500)?'uncertain':'failed');
                lgh_discord_query('UPDATE lgh_discord_messages SET state=?,last_error=?,next_check_at=DATE_ADD(NOW(),INTERVAL 300 SECOND) WHERE post_id=?',[$state,'Niepotwierdzona operacja Discord (HTTP '.$code.').',$id]);$stats['errors']++;
            }catch(Throwable $error){
                // Never persist an exception message: network errors may contain the secret URL.
                lgh_discord_query('UPDATE lgh_discord_messages SET state=?,last_error=?,next_check_at=DATE_ADD(NOW(),INTERVAL 300 SECOND) WHERE post_id=?',[$message?'sent':'uncertain','Operacja Discord wymaga sprawdzenia. Zweryfikuj konfigurację, klucz sekretów i kanał.',$id]);$stats['errors']++;
            }
        }
        return $stats;
    }finally{lgh_discord_unlock();}
}
