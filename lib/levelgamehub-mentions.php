<?php
declare(strict_types=1);
require_once __DIR__.'/youtube.php';

const LGH_MENTION_PATTERN='~(?<![\pL\pN_.%+@-])(@[a-z0-9_]{3,50})(?![a-z0-9_])~iu';

const LGH_FEED_LINK_PATTERN='~(?<![\pL\pN_@./-])((?:https?://|www\.)[^\s<>"\'…„”«»]+)~iu';

function lgh_feed_text_markup(string $body,int $viewer): string {
    $body=preg_replace_callback('~\[youtube\]([^\r\n]{1,2048}?)\[/youtube\]~i',static function(array $m):string{
        $v=le_youtube_video($m[1]);return $v?'https://www.youtube.com/watch?v='.$v['id'].($v['start']?'&t='.$v['start']:''):$m[0];
    },$body)??$body;
    $players=0;
    $parts=preg_split(LGH_FEED_LINK_PATTERN,$body,-1,PREG_SPLIT_DELIM_CAPTURE);
    if($parts===false)return e($body);
    $ids=lgh_mention_ids(lgh_mention_names($body,true),$viewer);
    $html='';
    foreach($parts as $index=>$part){
        if($index%2===0){
            $html.=lgh_mention_markup($part,$viewer,$ids);
            continue;
        }

        // Keep sentence punctuation and unmatched closing brackets outside the link.
        $url=$part;
        $pairs=[')'=>'(',']'=>'[','}'=>'{'];
        while($url!==''){
            $last=substr($url,-1);
            if(!str_contains('.,;:!?',$last)
                &&(!isset($pairs[$last])||substr_count($url,$last)<=substr_count($url,$pairs[$last])))break;
            $url=substr($url,0,-1);
        }
        $href=strncasecmp($url,'www.',4)===0?'https://'.$url:$url;
        $parsed=parse_url($href);
        if(str_contains($href,'\\')||preg_match('~[\x00-\x20\x7f]~',$href)||empty($parsed['host'])
            ||isset($parsed['user'])||isset($parsed['pass'])){
            $html.=e($part);
            continue;
        }
        $video=le_youtube_video($href);
        if($video&&$players<3){$html.=le_youtube_markup($video).e(substr($part,strlen($url)));$players++;continue;}
        $html.='<a class="feed-link" href="'.e($href).'" rel="ugc nofollow">'.e($url).'</a>'.e(substr($part,strlen($url)));
    }
    return $html;
}

function lgh_mention_names(string $body,bool $ignoreLinks=false): array {
    if($ignoreLinks)$body=preg_replace(LGH_FEED_LINK_PATTERN,' ',$body)??$body;
    preg_match_all(LGH_MENTION_PATTERN,$body,$matches);
    return array_values(array_unique(array_map(static fn(string $token): string=>strtolower(substr($token,1)),$matches[1]??[])));
}

function lgh_mention_ids(array $names,int $viewer): array {
    static $cache=[];
    $cache[$viewer]??=[];
    $known=&$cache[$viewer];
    $missing=array_diff_key(array_fill_keys($names,0),$known);
    if($missing){
        $placeholders=implode(',',array_fill(0,count($missing),'?'));
        $rows=lgh_db("SELECT u.id,u.username FROM users u WHERE u.status='active' AND u.username IN ($placeholders)
            AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE (b.user_id=? AND b.peer_id=u.id) OR (b.peer_id=? AND b.user_id=u.id))",
            [...array_keys($missing),$viewer,$viewer])->fetchAll();
        $known+=$missing;
        foreach($rows as $row)$known[strtolower($row['username'])]=(int)$row['id'];
    }
    return array_filter(array_intersect_key($known,array_fill_keys($names,0)));
}

function lgh_mention_markup(string $body,int $viewer,?array $ids=null): string {
    $ids??=lgh_mention_ids(lgh_mention_names($body),$viewer);
    if(!$ids)return e($body);
    $html='';
    foreach(preg_split(LGH_MENTION_PATTERN,$body,-1,PREG_SPLIT_DELIM_CAPTURE) as $i=>$part){
        $id=$i%2?($ids[strtolower(substr($part,1))]??0):0;
        $html.=$id?'<a class="player-mention" href="/hub/gracz/'.$id.'">'.e($part).'</a>':e($part);
    }
    return $html;
}

function lgh_chat_mentions(array $messages,int $viewer): array {
    $byMessage=array_map(static fn(array $message): array=>lgh_mention_names($message['body']),$messages);
    $ids=lgh_mention_ids(array_merge(...$byMessage),$viewer);
    foreach($messages as $i=>&$message)$message['mentions']=array_intersect_key($ids,array_fill_keys($byMessage[$i],0));
    return $messages;
}

function lgh_notify_mentions(int $actor,string $kind,int $target,int $source,string $body,array $prior=[]): array {
    $notified=[];
    $names=array_slice(array_diff(lgh_mention_names($body,in_array($kind,['mention_post','mention_comment'],true)),$prior),0,10);
    foreach(lgh_mention_ids($names,$actor) as $id){
        if($id===$actor||($kind==='mention_comment'&&!lgh_post($target,$id)))continue;
        if(lgh_notify($id,$kind,$target,$actor,$kind.':'.$source,$source))$notified[]=$id;
    }
    return $notified;
}

function lgh_mention_suggestions(): bool {
    header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');
    if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);header('Allow: GET');echo '{}';return true;}
    $viewer=current_user();
    if(!$viewer){http_response_code(401);echo '{}';return true;}
    $prefix=$_GET['q']??'';
    $rows=[];
    if(is_string($prefix)&&preg_match('~^[a-z0-9_]{2,50}$~iD',$prefix)){
        $uid=(int)$viewer['id'];
        $matches=lgh_db("SELECT u.username,u.display_name FROM users u WHERE u.status='active' AND u.id<>?
            AND u.username LIKE ? ESCAPE '!' AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE (b.user_id=? AND b.peer_id=u.id) OR (b.peer_id=? AND b.user_id=u.id))
            ORDER BY u.username LIMIT 6",[$uid,str_replace('_','!_',$prefix).'%',$uid,$uid])->fetchAll();
        foreach($matches as $user)$rows[]=['nick'=>$user['username'],'name'=>lgh_name($user)];
    }
    echo json_encode(['players'=>$rows],JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);return true;
}

function lgh_chat_mention_url(int $id,int $viewer): string {
    if(!lgh_config()['chat'])return '/hub/powiadomienia';
    $channel=lgh_db("SELECT m.channel FROM lgh_messages m JOIN lgh_channels c ON c.slug=m.channel AND c.enabled=1
        WHERE m.id=? AND m.hidden=0 AND m.recipient_id IS NULL AND m.channel<>'dm'
        AND NOT EXISTS (SELECT 1 FROM lgh_blocks b WHERE b.user_id=? AND b.peer_id=m.sender_id)",[$id,$viewer])->fetchColumn();
    return $channel?'/hub/czat?channel='.rawurlencode($channel).'&before='.($id+1).'#wiadomosc-'.$id:'/hub/powiadomienia';
}
