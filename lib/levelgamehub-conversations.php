<?php
declare(strict_types=1);

function lgh_channel_data(): array {
    static $channels=null;
    if($channels===null)$channels=array_column(lgh_db('SELECT slug,title,description FROM lgh_channels WHERE enabled=1 ORDER BY position,slug')->fetchAll(),null,'slug');
    return $channels;
}

function lgh_chat_scope(string $channel,int $uid,int $peer): array {
    return $channel==='dm'
        ? ['((m.sender_id=? AND m.recipient_id=?) OR (m.sender_id=? AND m.recipient_id=?))',[$uid,$peer,$peer,$uid]]
        : ['m.recipient_id IS NULL AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE b.user_id=? AND b.peer_id=m.sender_id)',[$uid]];
}
function lgh_chat_quotes(int $uid,string $channel,int $peer,array $messages): array {
    $ids=array_values(array_unique(array_filter(array_column($messages,'reply_to'))));
    if(!$ids)return $messages;
    [$scope,$params]=lgh_chat_scope($channel,$uid,$peer);
    $in=implode(',',array_fill(0,count($ids),'?'));
    $quotes=lgh_db("SELECT m.id,m.sender_id,u.username,u.display_name,LEFT(m.body,150) body FROM lgh_messages m JOIN users u ON u.id=m.sender_id WHERE m.channel=? AND m.hidden=0 AND $scope AND m.id IN ($in)",[$channel,...$params,...$ids])->fetchAll();
    $byId=array_column($quotes,null,'id');
    foreach($messages as &$message)$message['reply']=$byId[$message['reply_to']??0]??null;
    unset($message);
    return $messages;
}
function lgh_post_message(int $uid,string $channel,int $peer,string $body,?int $quote,?string $key): int {
    if($quote!==null) {
        [$scope,$params]=lgh_chat_scope($channel,$uid,$peer);
        if(!lgh_db("SELECT 1 FROM lgh_messages m WHERE m.id=? AND m.channel=? AND m.hidden=0 AND $scope",[$quote,$channel,...$params])->fetchColumn())
            throw new InvalidArgumentException('Wiadomość, na którą odpowiadasz, jest niedostępna.');
    }
    $target=$channel==='dm'?$peer:null;
    try {
        lgh_db('INSERT INTO lgh_messages(channel,sender_id,recipient_id,body,reply_to,client_key) VALUES(?,?,?,?,?,?)',[$channel,$uid,$target,$body,$quote,$key]);
        return (int)db()->lastInsertId();
    }catch(PDOException $e) {
        if($key===null||$e->getCode()!=='23000')throw $e;
        $sent=lgh_db('SELECT id,channel,recipient_id,body,reply_to FROM lgh_messages WHERE sender_id=? AND client_key=?',[$uid,$key])->fetch();
        if(!$sent||$sent['channel']!==$channel||($sent['recipient_id']!==null?(int)$sent['recipient_id']:null)!==$target||$sent['body']!==$body||($sent['reply_to']!==null?(int)$sent['reply_to']:null)!==$quote)
            throw new InvalidArgumentException('Odśwież formularz wiadomości i spróbuj ponownie.');
        return (int)$sent['id'];
    }
}
function lgh_chat_request_key(mixed $input): ?string {
    if($input===null||$input==='')return null;
    if(!is_string($input)||!preg_match('/^[a-f0-9]{32}$/D',$input))throw new InvalidArgumentException('Odśwież formularz wiadomości.');
    return $input;
}
function lgh_feed_term(mixed $term): string {
    if(!is_string($term)||strlen($term)>320||!mb_check_encoding($term,'UTF-8'))return '';
    return mb_substr(trim($term),0,80);
}
function lgh_feed_link(array $changes=[]): string {
    $game=$_GET['game']??'';
    $state=['game'=>is_string($game)&&isset(lgh_categories()[$game])?$game:'','f'=>lgh_feed_term($_GET['f']??''),
        'feed_view'=>in_array($_GET['feed_view']??'',['pinned','mine','saved','friends'],true)?$_GET['feed_view']:'','before'=>''];
    $query=http_build_query(array_filter(array_replace($state,$changes),static fn($value)=>$value!==''&&$value!==0));
    return '/'.($query?'?'.$query:'').(!empty($changes['comments'])?'#post-'.(int)$changes['comments']:'#feed');
}
function lgh_inline_endpoint(): bool {
    header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    if(!in_array($method,['GET','POST'],true)){http_response_code(405);header('Allow: GET, POST');echo '{}';return true;}
    $viewer=current_user();$uid=(int)($viewer['id']??0);$id=max(0,(int)($_GET['id']??0));$before=max(0,(int)($_GET['before']??0));
    if(!lgh_config()['feed']||!($post=lgh_post($id,$uid))){http_response_code(404);echo json_encode(['error'=>'Post jest niedostępny.']);return true;}
    if($method==='POST') {
        if(!$viewer){http_response_code(401);echo json_encode(['error'=>'Zaloguj się ponownie.']);return true;}
        try {
            if(!csrf_ok())throw new InvalidArgumentException('Sesja formularza wygasła. Odśwież stronę.');
            $action=$_POST['action']??'';
            if(!is_string($action))throw new InvalidArgumentException('Nieznana akcja.');
            if(in_array($action,['react','unreact'],true)){
                lgh_feed_react($uid,$id,(int)$post['user_id'],$action==='react');
                $fresh=lgh_post($id,$uid);
                if(!$fresh)throw new InvalidArgumentException('Post jest niedostępny.');
                echo json_encode(['reacted'=>(bool)$fresh['reacted'],'reactions'=>(int)$fresh['reactions']],JSON_THROW_ON_ERROR);
                return true;
            }
            if($action==='comment') {
                engine_rate('lgh_comment',(string)$uid,25);
                lgh_comment_add($uid,$id,(int)$post['user_id'],lgh_text('body',1200),lgh_quote_id($_POST['quote_comment']??null));$before=0;
            }elseif($action==='report') {
                engine_rate('lgh_report',(string)$uid,25);
                $item=(int)($_POST['item']??0);
                if(!lgh_db('SELECT 1 FROM lgh_comments WHERE id=? AND post_id=?',[$item,$id])->fetchColumn())throw new InvalidArgumentException('Komentarz jest niedostępny.');
                lgh_report($uid,'comment',$item,lgh_text('reason',300),lgh_config());
                echo json_encode(['status'=>'Zgłoszenie trafiło do moderacji.'],JSON_UNESCAPED_UNICODE);return true;
            }elseif(!in_array($action,['edit_comment','delete_comment'],true)||!lgh_own_content($uid,$id,$action,false))throw new InvalidArgumentException('Nieznana akcja.');
        }catch(Throwable $e){if(http_response_code()!==429)http_response_code(400);echo json_encode(['error'=>$e instanceof PDOException?'Nie udało się zapisać komentarza.':$e->getMessage()],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);return true;}
    }
    require_once dirname(__DIR__).'/templates/default/levelgamehub-parts.php';
    require_once dirname(__DIR__).'/templates/default/levelgamehub-activity.php';
    require_once dirname(__DIR__).'/templates/default/levelgamehub-inline.php';
    ob_start();lgh_inline_thread($id,$viewer,$before);$html=ob_get_clean();
    $count=(int)(lgh_post($id,$uid)['replies']??0);
    echo json_encode(['html'=>$html,'count'=>$count,'before'=>$before],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);return true;
}
