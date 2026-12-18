<?php
declare(strict_types=1);
require_once __DIR__.'/youtube.php';

function lgh_discord_youtube_body(string $body): string {
    return preg_replace_callback('~\[youtube\]([^\r\n]{1,2048}?)\[/youtube\]~i',static function(array $m):string{
        $v=le_youtube_video($m[1]);
        return $v?'https://www.youtube.com/watch?v='.$v['id'].($v['start']?'&t='.$v['start']:''):$m[0];
    },$body)??$body;
}
function lgh_discord_youtube_videos(string $body): array {
    preg_match_all('~(?:https?://|www\.)[^\s<>"\'\[\]]+~iu',lgh_discord_youtube_body($body),$matches);
    $videos=[];
    foreach($matches[0]??[] as $url){
        $video=le_youtube_video(rtrim($url,".,;:!?)]}"));
        if(!$video||isset($videos[$video['id']]))continue;
        $video['url']='https://www.youtube.com/watch?v='.$video['id'].($video['start']?'&t='.$video['start']:'');
        $videos[$video['id']]=$video;
        if(count($videos)===3)break;
    }
    return array_values($videos);
}
function lgh_discord_youtube_fetch(string $id,int $timeoutMs=2000): ?array {
    if(!preg_match('/^[A-Za-z0-9_-]{11}$/D',$id)||!function_exists('curl_init'))return null;
    // Send only a canonical public video ID to YouTube, never the user's post or arbitrary URL.
    $url='https://www.youtube.com/oembed?format=json&url='.rawurlencode('https://www.youtube.com/watch?v='.$id);
    $ch=curl_init($url);$body='';
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT_MS=>min(1000,$timeoutMs),CURLOPT_TIMEOUT_MS=>max(1,$timeoutMs),
        CURLOPT_HTTPHEADER=>['Accept: application/json','User-Agent: LevelGameHub/1.4.8'],
        CURLOPT_WRITEFUNCTION=>static function($ch,string $part)use(&$body):int{if(strlen($body)+strlen($part)>16384)return 0;$body.=$part;return strlen($part);}]);
    try{$ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);}finally{curl_close($ch);}
    if($ok===false||$status!==200)return null;
    $data=json_decode($body,true,16);return is_array($data)?$data:null;
}
function lgh_discord_youtube_title(string $id,float $deadline,?callable $fetch=null): ?string {
    if(!preg_match('/^[A-Za-z0-9_-]{11}$/D',$id))return null;
    try{$row=lgh_discord_query('SELECT title,expires_at>NOW() fresh FROM lgh_discord_youtube_cache WHERE video_id=?',[$id])->fetch();}
    catch(Throwable $error){return null;}
    if($row&&$row['fresh'])return $row['title'];
    $old=$row['title']??null;$remaining=(int)floor(($deadline-microtime(true))*1000);
    if($remaining<50)return $old;
    $title=null;
    try {
        $data=($fetch??'lgh_discord_youtube_fetch')($id,min(2000,$remaining));
        if(is_array($data)&&($data['provider_name']??'')==='YouTube'&&($data['type']??'')==='video'&&is_string($data['title']??null)&&mb_check_encoding($data['title'],'UTF-8')){
            $text=html_entity_decode($data['title'],ENT_QUOTES|ENT_HTML5,'UTF-8');
            $text=trim(preg_replace('/[\s\x00-\x1f\x7f]+/u',' ',$text)??'');
            if($text!=='')$title=mb_substr($text,0,200);
        }
    }catch(Throwable $error){/* Metadata failure must not stop delivery. */}
    try{lgh_discord_query('INSERT INTO lgh_discord_youtube_cache(video_id,title,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL ? SECOND)) ON DUPLICATE KEY UPDATE title=COALESCE(VALUES(title),title),expires_at=VALUES(expires_at)',[$id,$title,$title!==null?86400:300]);}
    catch(Throwable $error){/* The original post and video URL can still be sent. */}
    return $title??$old;
}
