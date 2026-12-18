<?php
declare(strict_types=1);

function lgh_event_games(): array {return ['network'=>'Cała sieć','minecraft'=>'Minecraft','mta'=>'MTA'];}
function lgh_event_url(int $id): string {return '/hub/wydarzenia/'.$id;}
function lgh_event_timezone(): DateTimeZone {return new DateTimeZone(date_default_timezone_get());}
function lgh_event_parse_time(string $input): int {
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$input,lgh_event_timezone());
    if(!$date||$date->format('Y-m-d\TH:i')!==$input||$date->getTimestamp()<1)throw new InvalidArgumentException('Wpisz prawidłową datę i godzinę.');
    return $date->getTimestamp();
}
function lgh_event_times(int $timestamp): DateTimeImmutable {return (new DateTimeImmutable('@'.$timestamp))->setTimezone(lgh_event_timezone());}
function lgh_event_details(int $id): ?array {
    $row=lgh_db("SELECT e.*,(SELECT COUNT(*) FROM lgh_event_signups s WHERE s.event_id=e.id) signups FROM lgh_events e WHERE e.id=? AND e.status IN ('published','cancelled')",[$id])->fetch();
    return $row?:null;
}
function lgh_upcoming_events(?string $game=null,int $limit=5): array {
    $params=[time()];$gameFilter='';
    if($game!==null){$gameFilter=" AND (game=? OR game='network')";$params[]=$game;}
    return lgh_db("SELECT * FROM lgh_events WHERE status='published' AND starts_at>=?".$gameFilter.' ORDER BY starts_at,id LIMIT '.max(1,min(20,$limit)),$params)->fetchAll();
}
function lgh_calendar_month(mixed $month): DateTimeImmutable {
    $now=new DateTimeImmutable('first day of this month midnight',lgh_event_timezone());
    if(!is_string($month)||!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$month))return $now;
    return DateTimeImmutable::createFromFormat('!Y-m',$month,lgh_event_timezone())?:$now;
}
function lgh_calendar_events(DateTimeImmutable $month,string $game): array {
    $params=[$month->getTimestamp(),$month->modify('first day of next month')->getTimestamp()];
    $where='';if(isset(lgh_event_games()[$game])){$where=' AND game=?';$params[]=$game;}
    return lgh_db("SELECT * FROM lgh_events WHERE status IN ('published','cancelled') AND starts_at>=? AND starts_at<?".$where.' ORDER BY starts_at,id LIMIT 240',$params)->fetchAll();
}
function lgh_my_events(int $uid): array {
    return lgh_db("SELECT e.* FROM lgh_event_signups s JOIN lgh_events e ON e.id=s.event_id WHERE s.user_id=? AND e.status IN ('published','cancelled') AND e.starts_at>=? ORDER BY e.starts_at,e.id LIMIT 15",[$uid,time()-86400])->fetchAll();
}
function lgh_event_signup(int $uid,int $eventId,bool $join): void {
    $pdo=db();$pdo->beginTransaction();
    try {
        $event=lgh_db('SELECT status,starts_at,capacity FROM lgh_events WHERE id=? FOR UPDATE',[$eventId])->fetch();
        if(!$event||($join&&($event['status']!=='published'||(int)$event['starts_at']<=time())))throw new InvalidArgumentException('Zapisy na to wydarzenie są zamknięte.');
        if(!$join)lgh_db('DELETE FROM lgh_event_signups WHERE event_id=? AND user_id=?',[$eventId,$uid]);
        elseif(!lgh_event_joined($uid,$eventId)) {
            if($event['capacity']!==null&&(int)lgh_db('SELECT COUNT(*) FROM lgh_event_signups WHERE event_id=?',[$eventId])->fetchColumn()>=(int)$event['capacity'])throw new InvalidArgumentException('Wszystkie miejsca zostały zajęte.');
            lgh_db('INSERT INTO lgh_event_signups(event_id,user_id) VALUES(?,?)',[$eventId,$uid]);
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lgh_event_joined(int $uid,int $eventId): bool {
    return $uid>0&&(bool)lgh_db('SELECT 1 FROM lgh_event_signups WHERE event_id=? AND user_id=?',[$eventId,$uid])->fetchColumn();
}
function lgh_preference_defaults(): array {
    return ['messages'=>true,'friends'=>true,'comments'=>true,'reactions'=>true,'mentions'=>true,'events'=>true,
        'forum'=>true,'channel_messages'=>false,'chat_replies'=>true,'show_online'=>true];
}
function lgh_preference_labels(): array {
    return ['messages'=>'Prywatne wiadomości','friends'=>'Zaproszenia i dodanie do znajomych',
        'comments'=>'Komentarze pod moimi wpisami','reactions'=>'Polubienia moich wpisów',
        'mentions'=>'Oznaczenia @nick','events'=>'Ekipy, przypomnienia i zmiany wydarzeń',
        'forum'=>'Odpowiedzi na forum','channel_messages'=>'Każda nowa wiadomość na kanałach LevelChat',
        'chat_replies'=>'Odpowiedzi na moje wiadomości w LevelChat','show_online'=>'Pokazuj znajomym, kiedy jestem w Hubie'];
}
function lgh_preferences(int $uid): array {
    $defaults=lgh_preference_defaults();
    $row=lgh_db('SELECT '.implode(',',array_keys($defaults)).' FROM lgh_preferences WHERE user_id=?',[$uid])->fetch();
    return $row?array_map('boolval',$row):$defaults;
}
function lgh_save_preferences(int $uid,array $input): void {
    $defaults=lgh_preference_defaults();
    // Forms loaded before 1.3.6 only edit the original settings.
    $keys=($input['notification_settings']??null)==='136'?array_keys($defaults):['events','friends','comments','messages','show_online','mentions'];
    $values=array_map(static fn($key)=>(int)(($input[$key]??null)==='1'),$keys);
    $columns=implode(',',$keys);
    $placeholders=implode(',',array_fill(0,count($keys)+1,'?'));
    $updates=implode(',',array_map(static fn($key)=>$key.'=VALUES('.$key.')',$keys));
    lgh_db("INSERT INTO lgh_preferences(user_id,$columns) VALUES($placeholders) ON DUPLICATE KEY UPDATE $updates",[$uid,...$values]);
}
function lgh_notification_types(): array {
    return [
        'message'=>'messages','friend'=>'friends','friend_accepted'=>'friends','comment'=>'comments','reaction'=>'reactions',
        'mention_post'=>'mentions','mention_comment'=>'mentions','mention_chat'=>'mentions','forum_reply'=>'forum',
        'crew_join'=>'events','crew_closed'=>'events','chat'=>'channel_messages','chat_reply'=>'chat_replies','event_reminder'=>'events','event_changed'=>'events','event_cancelled'=>'events',
    ];
}

function lgh_notify(int $uid,string $kind,int $target,int $actor,string $reference,?int $source=null): bool {
    if($actor===$uid||lgh_blocked($uid,$actor))return false;
    $preference=lgh_notification_types()[$kind]??null;
    if($preference===null)throw new InvalidArgumentException('Nieznany typ powiadomienia.');
    $created=lgh_db("INSERT IGNORE INTO lgh_notifications(user_id,kind,target_id,actor_id,dedupe,source_id)
        SELECT u.id,?,?,?,?,? FROM users u LEFT JOIN lgh_preferences p ON p.user_id=u.id WHERE u.id=? AND u.status='active' AND COALESCE(p.$preference,1)=1",[$kind,$target,$actor,$reference,$source,$uid])->rowCount()>0;
    if($created)lgh_schedule_notice_delivery($uid);
    return $created;
}
function lgh_notify_chat(int $id,int $actor,?int $quote,array $mentioned): void {
    if($quote!==null){
        $author=(int)lgh_db('SELECT sender_id FROM lgh_messages WHERE id=? AND hidden=0',[$quote])->fetchColumn();
        if($author>0&&!in_array($author,$mentioned,true)){
            lgh_notify($author,'chat_reply',$id,$actor,'chat_reply:'.$id,$id);
        }
    }
    $created=lgh_db("INSERT IGNORE INTO lgh_notifications(user_id,kind,target_id,actor_id,dedupe,source_id)
        SELECT u.id,'chat',?,?,?,? FROM lgh_preferences p JOIN users u ON u.id=p.user_id AND u.status='active'
        WHERE p.channel_messages=1 AND u.id<>?
        AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE (b.user_id=u.id AND b.peer_id=?) OR (b.peer_id=u.id AND b.user_id=?))
        AND NOT EXISTS(SELECT 1 FROM lgh_notifications n WHERE n.user_id=u.id AND n.actor_id=? AND n.kind IN ('mention_chat','chat_reply') AND n.source_id=?)",
        [$id,$actor,'chat:'.$id,$id,$actor,$actor,$actor,$actor,$id])->rowCount()>0;
    if($created)lgh_schedule_notice_delivery();
}
function lgh_schedule_notice_delivery(?int $uid=null): void {
    if(function_exists('lgh_push_after_response')){
        try{lgh_push_after_response($uid);}
        catch(Throwable $error){levelengine_log('error','Nie udało się zaplanować wysyłki Web Push.');}
    }
}

function lgh_notify_event_change(int $id,string $kind,int $revision): void {
    $changed=lgh_db("INSERT IGNORE INTO lgh_notifications(user_id,kind,target_id,dedupe)
        SELECT s.user_id,?,s.event_id,? FROM lgh_event_signups s LEFT JOIN lgh_preferences p ON p.user_id=s.user_id WHERE s.event_id=? AND COALESCE(p.events,1)=1",[$kind,'event:'.$id.':'.$revision,$id])->rowCount();
    if($changed)lgh_schedule_notice_delivery();
}
function lgh_event_reminders(int $uid): void {
    $now=time();
    if($now-(int)($_SESSION['lgh_reminders_at']??0)<60)return;
    lgh_queue_due_reminders($uid);
    $_SESSION['lgh_reminders_at']=$now;
}
function lgh_queue_due_reminders(?int $uid=null): int {
    $now=time();$scope=$uid===null?'':' AND s.user_id=?';
    $params=[$now,$now+1800];if($uid!==null)$params[]=$uid;
    return lgh_db("INSERT IGNORE INTO lgh_notifications(user_id,kind,target_id,dedupe)
        SELECT s.user_id,'event_reminder',e.id,CONCAT('reminder:',e.id,':',e.starts_at) FROM lgh_event_signups s JOIN lgh_events e ON e.id=s.event_id
        JOIN users u ON u.id=s.user_id AND u.status='active' LEFT JOIN lgh_preferences p ON p.user_id=s.user_id
        WHERE e.status='published' AND e.starts_at>? AND e.starts_at<=? AND COALESCE(p.events,1)=1".$scope,$params)->rowCount();
}
function lgh_notification_count(int $uid): int {
    return (int)lgh_db('SELECT COUNT(*) FROM lgh_notifications WHERE user_id=? AND read_at IS NULL',[$uid])->fetchColumn();
}
function lgh_notification_rows(int $uid,int $before): array {
    $params=[$uid];if($before>0)$params[]=$before;
    return lgh_db('SELECT n.*,u.username,u.display_name,e.title,e.starts_at FROM lgh_notifications n LEFT JOIN users u ON u.id=n.actor_id LEFT JOIN lgh_events e ON n.kind LIKE \'event_%\' AND e.id=n.target_id WHERE n.user_id=?'.($before>0?' AND n.id<?':'').' ORDER BY n.id DESC LIMIT 30',$params)->fetchAll();
}
function lgh_open_notice(int $uid,int $id): ?string {
        $row=lgh_db("SELECT n.*,u.username,u.display_name,e.title,e.starts_at FROM lgh_notifications n LEFT JOIN users u ON u.id=n.actor_id LEFT JOIN lgh_events e ON n.kind LIKE 'event_%' AND e.id=n.target_id WHERE n.user_id=? AND n.id=?",[$uid,$id])->fetch();
        if(!$row)return null;
        lgh_db('UPDATE lgh_notifications SET read_at=COALESCE(read_at,NOW()) WHERE user_id=? AND id=?',[$uid,$id]);
        [, $url]=lgh_notification_destination($row);
        return $url;
}
function lgh_notification_destination(array $n): array {
    $actor=$n['username']?lgh_name($n):'Gracz';$target=(int)$n['target_id'];$event=$n['title']??'Wydarzenie';
    return match($n['kind']){
       'message'=>[$actor.' wysłał(a) wiadomość','/hub/wiadomosci?peer='.$target],
       'crew_join'=>[$actor.' dołącza do Twojej ekipy','/?ekipy=1#ekipy'],
       'crew_closed'=>[$actor.' zamyka ogłoszenie ekipy','/?ekipy=1#ekipy'],
       'friend'=>[$actor.' zaprasza Cię do znajomych','/hub/gracz/'.$target],
       'friend_accepted'=>[$actor.' przyjął/przyjęła zaproszenie','/hub/gracz/'.$target],
       'comment'=>[$actor.' skomentował(a) Twój post','/hub/post/'.$target],
       'mention_post'=>[$actor.' oznaczył(a) Cię w LevelFeed','/hub/post/'.$target],
       'mention_comment'=>[$actor.' oznaczył(a) Cię w komentarzu','/hub/post/'.$target.'?before='.((int)$n['source_id']+1).'#komentarz-'.(int)$n['source_id']],
       'mention_chat'=>[$actor.' oznaczył(a) Cię w LevelChat',lgh_chat_mention_url($target,(int)$n['user_id'])],
       'reaction'=>[$actor.' polubił(a) Twój wpis w LevelFeed','/hub/post/'.$target],
       'chat'=>['Nowa wiadomość w LevelChat',lgh_chat_mention_url($target,(int)$n['user_id'])],
       'chat_reply'=>[$actor.' odpowiedział(a) Ci w LevelChat',lgh_chat_mention_url($target,(int)$n['user_id'])],
       'forum_reply'=>[$actor.' odpowiedział(a) na forum','/forum?topic='.$target.'&post='.(int)$n['source_id'].'#post-'.(int)$n['source_id']],
       'event_reminder'=>[$event.' · '.(!empty($n['starts_at'])?lgh_event_times((int)$n['starts_at'])->format('d.m, H:i'):'przypomnienie'),lgh_event_url($target)],
       'event_changed'=>[$event.' · zmieniono termin lub miejsce',lgh_event_url($target)],
       'event_cancelled'=>[$event.' · odwołano',lgh_event_url($target)],
       default=>['Powiadomienie','/hub/powiadomienia'],
    };
}
function lgh_activity_action(int $uid,string $screen,int $eventId,int $post): bool {
    $action=$_POST['action']??'';
    if(!in_array($action,['event_join','event_leave','notice_open','notice_read_all','preferences_save','profile_save','profile_update','edit_post','delete_post','edit_comment','delete_comment'],true))return false;
    if(!csrf_ok())throw new InvalidArgumentException('Sesja formularza wygasła. Odśwież stronę.');
    if($screen==='post'&&lgh_own_content($uid,$post,$action))return true;
    if($screen==='event'&&in_array($action,['event_join','event_leave'],true)) {
        engine_rate('lgh_event_signup',(string)$uid,40);
        lgh_event_signup($uid,$eventId,$action==='event_join');
        unset($_SESSION['lgh_reminders_at']);
        flash($action==='event_join'?'Zapisano Cię na wydarzenie.':'Wypisano Cię z wydarzenia.');return true;
    }
    if($screen==='notifications'&&$action==='notice_read_all'){
        lgh_db('UPDATE lgh_notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL',[$uid]);return true;
    }
    if($screen==='notifications'&&$action==='notice_open') {
        $id=(int)($_POST['item']??0);
        $url=lgh_open_notice($uid,$id);
        if($url===null)throw new InvalidArgumentException('Powiadomienie jest niedostępne.');
        redirect($url);
    }
    if($screen==='settings'&&$action==='preferences_save') {
        lgh_save_preferences($uid,$_POST);unset($_SESSION['lgh_reminders_at']);
        flash('Zapisano ustawienia powiadomień.');return true;
    }
    if($screen==='settings'&&in_array($action,['profile_save','profile_update'],true)) {
        lgh_save_player_profile($uid,$action);
        flash('Zapisano ustawienia profilu.');return true;
    }
    throw new InvalidArgumentException('Ta akcja jest niedostępna.');
}
function lgh_linked_games(int $uid): array {
    require_once __DIR__.'/levelbridge-v2.php';
    if(mc_ready(db())){
        $links=lgh_db('SELECT network_id,player FROM mc_links WHERE user_id=?',[$uid])->fetchAll();
        $players=[];foreach($links as $link)$players[$link['network_id']]=$link['player'];
        if(!$players)return [];
        $games=lgh_db("SELECT id,name,address,port,version,game_key FROM servers WHERE enabled=1 AND game_key IN ('minecraft','custom') ORDER BY sort_order,id")->fetchAll();
        $result=[];foreach($games as $game){$network=mc_network((int)$game['id']);if(isset($players[$network])){$game['player']=$players[$network];$result[]=$game;}}
        return $result;
    }
    if(!table_exists(db(),'lb2_links'))return [];
    return lgh_db("SELECT s.name,s.address,s.port,s.version,s.game_key,l.player FROM lb2_links l JOIN servers s ON s.id=l.server_id WHERE l.user_id=? AND s.enabled=1 ORDER BY s.sort_order,s.id",[$uid])->fetchAll();
}
function lgh_comment_add(int $uid,int $post,int $author,string $body,int $quote=0): void {
    $pdo=db();$pdo->beginTransaction();
    try {
        $source=$quote?lgh_quote_source($quote,$uid,$post):null;
        if($quote&&!$source)throw new InvalidArgumentException('Cytowany komentarz jest niedostępny.');
        lgh_db('INSERT INTO lgh_comments(post_id,user_id,body,quoted_comment_id) VALUES(?,?,?,?)',[$post,$uid,$body,$quote?:null]);
        $id=(int)$pdo->lastInsertId();
        $mentioned=lgh_notify_mentions($uid,'mention_comment',$post,$id,$body);
        $recipients=array_unique([$author,(int)($source['user_id']??0)]);
        foreach($recipients as $recipient){
            if($recipient>0&&!in_array($recipient,$mentioned,true))lgh_notify($recipient,'comment',$post,$uid,'comment:'.$id,$id);
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lgh_own_content(int $uid,int $post,string $action,bool $notify=true): bool {
    $isPost=in_array($action,['edit_post','delete_post'],true);
    $isComment=in_array($action,['edit_comment','delete_comment'],true);
    if(!$isPost&&!$isComment)return false;
    engine_rate('lgh_edit_content',(string)$uid,40);
    $id=$isPost?$post:(int)($_POST['item']??0);
    $table=$isPost?'lgh_posts':'lgh_comments';
    $where=$isPost?'id=? AND user_id=? AND hidden=0':'id=? AND user_id=? AND hidden=0 AND post_id=?';
    $params=$isPost?[$id,$uid]:[$id,$uid,$post];
    if(!$id||!lgh_db("SELECT 1 FROM $table WHERE $where",$params)->fetchColumn())throw new InvalidArgumentException('Możesz zmienić tylko własną treść.');
    if(str_starts_with($action,'delete_')) {
        lgh_db("UPDATE $table SET hidden=1 WHERE $where",$params);
        if($isPost)lgh_discord_schedule($id);
        if($notify)flash($isPost?'Usunięto post.':'Usunięto komentarz.');
        if($isPost){
            $return=($_POST['return_to']??null)==='profile'?'/hub/gracz/'.$uid.'#wpisy':'/#feed';
            redirect($return);
        }
    }else{
        $pdo=db();$pdo->beginTransaction();
        try {
            $columns=$isPost?'body,shared_topic_id':'body';
            $prior=lgh_db("SELECT $columns FROM $table WHERE $where FOR UPDATE",$params)->fetch();
            if($prior===false)throw new InvalidArgumentException('Treść jest niedostępna.');
            if($isPost&&isset($_POST['revision'])&&(!is_string($_POST['revision'])||!hash_equals(hash('sha256',$prior['body']),$_POST['revision'])))
                throw new InvalidArgumentException('Wpis zmienił się w innej karcie. Skopiuj swój tekst i odśwież stronę.');
            $allowEmpty=!empty($prior['shared_topic_id'])&&lgh_share_topic((int)$prior['shared_topic_id'],$uid)!==null;
            $body=lgh_text('body',$isPost?2400:1200,$allowEmpty);
            lgh_db("UPDATE $table SET body=? WHERE $where",[$body,...$params]);
            lgh_notify_mentions($uid,$isPost?'mention_post':'mention_comment',$post,$id,$body,lgh_mention_names($prior['body'],true));
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        if($isPost)lgh_discord_schedule($id);
        if($notify)flash('Zapisano zmiany.');
    }
    return true;
}
