<?php
declare(strict_types=1);

function lgh_relationship(int $uid,int $peer,string $action): void {
    if($peer===$uid||!lgh_user($peer))throw new InvalidArgumentException('Nie znaleziono gracza.');
    $pdo=db();$pair=lgh_pair($uid,$peer);$pdo->beginTransaction();
    try {
        lgh_db('SELECT id FROM users WHERE id IN (?,?) ORDER BY id FOR UPDATE',$pair)->fetchAll();
        $relation=lgh_relation($uid,$peer);
        if($action==='block') {
            lgh_db('INSERT IGNORE INTO lgh_blocks(user_id,peer_id) VALUES(?,?)',[$uid,$peer]);
            lgh_db('DELETE FROM lgh_friends WHERE low_id=? AND high_id=?',$pair);
        }elseif($action==='unblock') {
            lgh_db('DELETE FROM lgh_blocks WHERE user_id=? AND peer_id=?',[$uid,$peer]);
        }elseif($action==='remove_friend') {
            lgh_db('DELETE FROM lgh_friends WHERE low_id=? AND high_id=?',$pair);
        }elseif(lgh_blocked($uid,$peer)) {
            throw new InvalidArgumentException('Zaproszenie jest niedostępne.');
        }elseif(!$relation) {
            lgh_db('INSERT INTO lgh_friends(low_id,high_id,requester_id) VALUES(?,?,?)',[...$pair,$uid]);
            lgh_notify($peer,'friend',$uid,$uid,'friend:'.$uid.':'.bin2hex(random_bytes(8)));
        }elseif((int)$relation['requester_id']!==$uid&&!(bool)$relation['accepted']) {
            lgh_db('UPDATE lgh_friends SET accepted=1 WHERE low_id=? AND high_id=?',$pair);
            lgh_notify($peer,'friend_accepted',$uid,$uid,'friend-accepted:'.$uid.':'.bin2hex(random_bytes(8)));
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function lgh_send(int $uid,string $channel,int $peer,string $body,array $config,?int $quote=null,?string $key=null): void {
    if($channel!=='dm') {
        if(!$config['chat']||!isset(lgh_channels()[$channel]))throw new InvalidArgumentException('Kanał jest niedostępny.');
        $pdo=db();$pdo->beginTransaction();
        try {
            $id=lgh_post_message($uid,$channel,$peer,$body,$quote,$key);
            $mentioned=lgh_notify_mentions($uid,'mention_chat',$id,$id,$body);
            lgh_notify_chat($id,$uid,$quote,$mentioned);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        return;
    }
    if(!$config['dm']||$peer===$uid||!lgh_user($peer))throw new InvalidArgumentException('Rozmowa jest niedostępna.');
    $pdo=db();$pdo->beginTransaction();
    try {
        lgh_db('SELECT id FROM users WHERE id IN (?,?) ORDER BY id FOR UPDATE',lgh_pair($uid,$peer))->fetchAll();
        if(!lgh_dm_available($uid,$peer,$config))
            throw new InvalidArgumentException('Wysyłanie do tego gracza jest niedostępne.');
        $msg=lgh_post_message($uid,$channel,$peer,$body,$quote,$key);lgh_notify($peer,'message',$uid,$uid,'message:'.$msg,$msg);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function lgh_report(int $uid,string $kind,int $id,string $reason,array $config): void {
    $evidence=false;
    if($kind==='post'&&$config['feed']) {
        $post=lgh_post($id,$uid);$evidence=$post['body']??false;
    }elseif($kind==='comment'&&$config['feed']) {
        $comment=lgh_db('SELECT post_id,body FROM lgh_comments WHERE id=? AND hidden=0 AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE b.user_id=? AND b.peer_id=lgh_comments.user_id)',[$id,$uid])->fetch();
        if($comment&&lgh_post((int)$comment['post_id'],$uid))$evidence=$comment['body'];
    }elseif($kind==='message') {
        $evidence=lgh_db("SELECT m.body FROM lgh_messages m WHERE m.id=? AND m.hidden=0 AND ((m.channel='dm' AND ?=1 AND (m.sender_id=? OR m.recipient_id=?)) OR (m.channel<>'dm' AND ?=1 AND m.recipient_id IS NULL)) AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE b.user_id=? AND b.peer_id=m.sender_id)",[$id,(int)$config['dm'],$uid,$uid,(int)$config['chat'],$uid])->fetchColumn();
    }
    if($evidence===false)throw new InvalidArgumentException('Treść jest niedostępna.');
    lgh_db('INSERT IGNORE INTO lgh_reports(user_id,kind,item_id,reason,evidence) VALUES(?,?,?,?,?)',[$uid,$kind,$id,$reason,$evidence]);
}

function lgh_feed_react(int $uid,int $id,int $author,bool $activate): void {
    if(!$activate){
        lgh_db('DELETE FROM lgh_reactions WHERE post_id=? AND user_id=?',[$id,$uid]);
        return;
    }
    $pdo=db();$pdo->beginTransaction();
    try{
        $added=lgh_db('INSERT IGNORE INTO lgh_reactions(post_id,user_id) VALUES(?,?)',[$id,$uid])->rowCount();
        if($added)lgh_notify($author,'reaction',$id,$uid,'reaction:'.$id.':'.$uid,$id);
        $pdo->commit();
    }catch(Throwable $error){if($pdo->inTransaction())$pdo->rollBack();throw $error;}
}

function lgh_action(int $uid,array $config,string $screen,string $channel,int $peer,int $post): void {
    if(!csrf_ok())throw new InvalidArgumentException('Sesja formularza wygasła. Odśwież stronę.');
    $action=$_POST['action']??'';
    if(!is_string($action))throw new InvalidArgumentException('Nieznana akcja.');
    if(in_array($action,['post','profile_photo','comment','report','send','friend','block','unblock','remove_friend'],true))
        engine_rate('lgh_'.($action==='profile_photo'?'post':$action),(string)$uid,$action==='send'?100:25);
    switch($action) {
        case 'game_badge_visibility':
            if($screen!=='profile')break;
            lgb_save_visibility($uid);flash('Zapisano ustawienia odznak gracza.');return;
        case 'heart_pins':
            if($screen!=='profile')break;
            lh_showcase($uid);flash('Zapisano gablotę LevelHeart.');return;
        case 'profile_avatar':
            if($screen!=='profile')break;
            lgh_save_player_profile($uid,$action);flash('LevelFace został zmieniony.');return;
        case 'profile_photo':
        case 'post':
            $profilePhoto=$action==='profile_photo';
            if(!$config['feed']||$screen!==($profilePhoto?'profile':'home'))break;
            $category=$profilePhoto?'community':($_POST['category']??'');
            if(!is_string($category)||!isset(lgh_categories()[$category]))throw new InvalidArgumentException('Wybierz kategorię.');
            $image=null;
            $quote=$profilePhoto?0:lgh_quote_id($_POST['quote_post']??null);
            if($quote&&!lgh_quote_source($quote,$uid))throw new InvalidArgumentException('Cytowany wpis jest niedostępny.');
            $shareInput=$profilePhoto?'':($_POST['share_topic']??'');
            $share=null;
            if($shareInput!==''){
                $topicId=filter_var($shareInput,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$topicId||!($share=lgh_share_topic($topicId,$uid)))throw new InvalidArgumentException('Możesz udostępnić tylko własny, publiczny wątek z forum.');
            }
            if($profilePhoto){
                if(($_FILES['image']['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)throw new InvalidArgumentException('Wybierz zdjęcie do galerii.');
                $body=lgh_optional_field('body',2400)?:'Zdjęcie z galerii';
            }else $body=lgh_text('body',2400,$share!==null);
            if(($_FILES['image']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE)$image=upload_image($_FILES['image'],'posts')['path'];
            $pdo=db();
            try {
                $pdo->beginTransaction();
                lgh_db('INSERT INTO lgh_posts(user_id,category,body,image,quoted_post_id,shared_topic_id) VALUES(?,?,?,?,?,?)',[$uid,$category,$body,$image,$quote?:null,$share['id']??null]);
                $id=(int)$pdo->lastInsertId();
                lgh_discord_enqueue($id);
                lgh_notify_mentions($uid,'mention_post',$id,$id,$body);
                $pdo->commit();
            }catch(Throwable $e){
                if($pdo->inTransaction())$pdo->rollBack();
                if($image!==null)@unlink(dirname(__DIR__).$image);
                throw $e;
            }
            lgh_discord_schedule($id);
            return;
        case 'pin_post':
        case 'unpin_post':
            if(!$config['feed']||$screen!=='post')break;
            $moderator=current_user();
            if(!$moderator||!lg_team_feed_pin($moderator))throw new InvalidArgumentException('Brak uprawnień do przypinania wpisów.');
            $pinned=$action==='pin_post';
            lgh_set_feed_pin($post,$pinned);
            flash($pinned?'Przypięto wpis w LevelFeed.':'Odpięto wpis w LevelFeed.');
            redirect('/#feed');
        case 'comment':
        case 'react':
        case 'unreact':
            $id=$post?: (int)($_POST['item']??0);
            if(!$config['feed']||!($visiblePost=lgh_post($id,$uid)))break;
            if($action==='comment')lgh_comment_add($uid,$id,(int)$visiblePost['user_id'],lgh_text('body',1200),lgh_quote_id($_POST['quote_comment']??null));
            else lgh_feed_react($uid,$id,(int)$visiblePost['user_id'],$action==='react');
            return;
        case 'send':
            if(!in_array($screen,['chat','inbox'],true))break;
            $quote=max(0,(int)($_POST['reply_to']??0));lgh_send($uid,$channel,$peer,lgh_text('body',2000),$config,$quote?:null,lgh_chat_request_key($_POST['client_key']??null));return;
        case 'friend':
        case 'remove_friend':
        case 'block':
        case 'unblock':
            if(!$peer||!in_array($screen,['person','inbox'],true))break;
            lgh_relationship($uid,$peer,$action);return;
        case 'report':
            if(!is_string($_POST['kind']??null))break;
            lgh_report($uid,$_POST['kind'],(int)($_POST['item']??0),lgh_text('reason',300),$config);
            flash('Zgłoszenie trafiło do moderacji.');return;
    }
    throw new InvalidArgumentException('Ta akcja jest niedostępna.');
}

function lgh_manifest(array $config): void {
    if(!$config['pwa']){http_response_code(404);return;}
    header('Content-Type: application/manifest+json; charset=utf-8');header('Cache-Control: no-cache');
    echo json_encode(['id'=>'/','name'=>$config['name'],'short_name'=>$config['short'],'start_url'=>$config['start'],'scope'=>'/',
        'display'=>'standalone','lang'=>'pl','background_color'=>'#111117','theme_color'=>$config['color'],
        'icons'=>array_map(static fn(int $size):array=>['src'=>lgh_icon($config,$size),'sizes'=>"{$size}x{$size}",'type'=>'image/png','purpose'=>'any'],[192,512])],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
}

function lgh_route(string $route): bool {
    if(lg_site_profile()!=='network')return false;
    if($route==='hub/adminchat'){require_once __DIR__.'/admin-chat.php';return lgh_adminchat_route();}
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    if($route==='hub/api/push')return lgh_push_api();
    if($route==='hub/api/rozmowa/live')return lgh_live_stream();
    if($route==='hub/powiadomienia/wlacz'){
        $viewer=require_login();header('Cache-Control: private, no-store');
        require dirname(__DIR__).'/templates/default/levelgamehub-push-welcome.php';
        return true;
    }
    if(in_array($route,['profile','hub/profil'],true)){
        $account=require_login();
        if(in_array($method,['GET','HEAD'],true)){
            $push=(int)($_SESSION['lgh_push_open']??0);
            unset($_SESSION['lgh_push_open']);
            if($method==='GET'&&$push>0)redirect('/hub/powiadomienia?push='.$push);
            $query=array_intersect_key($_GET,array_flip(['zdjecia','strona_zdjec','przed_wpisem']));
            redirect('/hub/gracz/'.(int)$account['id'].($query?'?'.http_build_query($query):''));
        }
        $route='hub/gracz/'.(int)$account['id'];
    }
    if($route==='hub/api/komentarze')return lgh_inline_endpoint();
    if($route==='hub/api/oznaczenia')return lgh_mention_suggestions();
    $routes=[''=>'home','index.php'=>'home','hub'=>'home','hub/levelheart'=>'levelheart','hub/odznaki'=>'game_badges','hub/czat'=>'chat','hub/wiadomosci'=>'inbox',
        'hub/profil/ustawienia'=>'settings','hub/znajomi'=>'friends','hub/szukaj'=>'search','wydarzenia'=>'events','hub/wydarzenia'=>'events','hub/powiadomienia'=>'notifications','hub/api/powiadomienia'=>'notice_poll','hub/manifest.webmanifest'=>'manifest','hub-worker.js'=>'worker','hub/api/rozmowa'=>'poll'];
    $screen=$routes[$route]??null;$peer=0;$post=0;$gameKey='';$eventId=0;$event=null;
    if(!$screen&&preg_match('~^hub/wydarzenia/([1-9][0-9]{0,9})$~D',$route,$eventMatch)){$screen='event';$eventId=(int)$eventMatch[1];$event=lgh_event_details($eventId);}
    if(!$screen&&preg_match('~^hub/gry/(minecraft|mta)$~D',$route,$match)){$screen='game';$gameKey=$match[1];}
    if(!$screen&&preg_match('~^hub/(gracz|post)/([1-9][0-9]{0,17})$~D',$route,$match)) {
        if($match[1]==='gracz'){$screen='person';$peer=(int)$match[2];}
        else{$screen='post';$post=(int)$match[2];}
    }
    if(!$screen)return false;
    require_once __DIR__.'/crews.php';
    $config=lgh_config();
    if((in_array($screen,['event','events'],true)&&!$config['events'])||($screen==='levelheart'&&!$config['levelheart'])||($screen==='game_badges'&&!$config['badges'])||($screen==='home'&&($_GET['ekipy']??'')==='1'&&!$config['crew'])){
        http_response_code(404);echo 'Ta sekcja jest wyłączona.';return true;
    }
    if($screen==='manifest'){lgh_manifest($config);return true;}
    if($screen==='worker') {
        header('Content-Type: application/javascript; charset=utf-8');header('Cache-Control: no-cache');
        echo "'use strict';const lghOffline=".($config['pwa']?'true':'false').";\n";
        readfile(dirname(__DIR__).'/assets/hub/worker.js');return true;
    }
    $viewer=current_user();$uid=(int)($viewer['id']??0);
    if($screen==='person'&&$uid>0&&$peer===$uid){$screen='profile';$peer=0;}
    if($screen==='profile'&&$method==='POST'&&in_array($_POST['action']??null,['profile_save','profile_update','preferences_save'],true))$screen='settings';
    if(in_array($screen,['poll','notice_poll'],true)) {
        header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');
        if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);header('Allow: GET');echo '{}';return true;}
        if(!$viewer){http_response_code(401);echo '{}';return true;}
    }
    if($screen==='notifications'&&$method==='GET'&&isset($_GET['push'])){
        $push=filter_var($_GET['push'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$push)redirect('/hub/powiadomienia');
        if(!$viewer){$_SESSION['lgh_push_open']=$push;redirect('/login');}
        redirect(lgh_open_notice($uid,$push)??'/hub/powiadomienia');
    }
    if($screen==='notice_poll'){
        lgh_presence($uid);
        lgh_event_reminders($uid);
        session_write_close();
        $state=['unread'=>lgh_notification_count($uid)];
        if(($_GET['obecnosc']??null)==='1'){
            require_once dirname(__DIR__).'/templates/default/levelgamehub-parts.php';
            $state['online']=lgh_online_count();
            ob_start();
            lgh_online_friends_markup($uid);
            $state['friends_html']=ob_get_clean();
        }
        echo json_encode($state,JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
        return true;
    }
    $ajax=($_SERVER['HTTP_ACCEPT']??'')==='application/json'&&($_POST['action']??'')==='send';
    if(!$viewer&&$ajax&&in_array($screen,['chat','inbox'],true)){
        http_response_code(401);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');
        echo json_encode(['error'=>'Zaloguj się ponownie, aby wysłać wiadomość.'],JSON_UNESCAPED_UNICODE);return true;
    }
    if(in_array($screen,['profile','settings','friends','chat','inbox','notifications'],true)&&!$viewer)redirect('/login');
    if($viewer){header('Cache-Control: private, no-store');lgh_presence($uid);if($screen!=='poll')lgh_event_reminders($uid);}
    $available=($screen==='chat'||$screen==='poll')?lgh_channels():[];$requested=is_string($_GET['channel']??null)?$_GET['channel']:'';
    $channel=$requested!==''?$requested:(array_key_first($available)??'');$invalidChannel=!isset($available[$channel]);
    if($screen==='inbox'||($screen==='poll'&&($_GET['channel']??'')==='dm')) {
        $channel='dm';$peer=max(0,(int)($_GET['peer']??0));
        if($peer===$uid)$peer=0;
    }
    $before=max(0,(int)($_GET['before']??0));
    $unavailable=($screen==='post'&&!$config['feed'])||($screen==='chat'&&(!$config['chat']||$invalidChannel))||($screen==='inbox'&&!$config['dm']);
    $person=$peer?lgh_user($peer):null;$entry=$post&&$config['feed']?lgh_post($post,$uid):null;
    if($screen==='poll') {
        if($channel==='dm'?(!$config['dm']||!$person||lgh_blocked($uid,$peer)):(!$config['chat']||$invalidChannel)){http_response_code(404);echo '{}';return true;}
        session_write_close();
        $messages=lgh_messages($uid,$channel,$peer);
        if($channel==='dm')lgh_mark_read($uid,$peer,$messages);
        echo json_encode(['messages'=>$messages],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);return true;
    }
    if($unavailable||($screen==='event'&&!$event)||($screen==='person'&&!$person)||($screen==='post'&&!$entry)||($screen==='inbox'&&$peer&&!$person)) {
        http_response_code(404);$screen='missing';
    }
    $link=match($screen){'chat'=>'/hub/czat?channel='.$channel,'inbox'=>'/hub/wiadomosci'.($peer?'?peer='.$peer:''),
        'person'=>'/hub/gracz/'.$peer,'post'=>'/hub/post/'.$post,'profile'=>'/hub/gracz/'.$uid,'settings'=>'/hub/profil/ustawienia','friends'=>'/hub/znajomi','event'=>lgh_event_url($eventId),'notifications'=>'/hub/powiadomienia','home'=>isset($_GET['game'])||isset($_GET['f'])||isset($_GET['feed_view'])?lgh_feed_link(): '/',default=>'/'};
    $inlineTool=$screen==='post'&&in_array($_POST['action']??null,['edit_post','save_post','unsave_post'],true)
        &&($_SERVER['HTTP_ACCEPT']??'')==='application/json';
    $error='';
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
        if(!$viewer)redirect('/login');
        try {
            if($screen==='post'&&$entry&&($inlineTool||in_array($_POST['action']??null,['save_post','unsave_post'],true))){
                if(!csrf_ok())throw new InvalidArgumentException('Sesja wygasła. Odśwież stronę.');
                if($_POST['action']==='edit_post'){
                    if(!is_string($_POST['revision']??null))throw new InvalidArgumentException('Odśwież stronę.');
                    lgh_own_content($uid,$post,'edit_post',false);
                    $updated=lgh_post($post,$uid);
                    if(!$updated)throw new InvalidArgumentException('Wpis jest niedostępny.');
                    $body=$updated['body'];
                    $result=['message'=>'Zapisano zmiany.','body'=>$body,'html'=>lgh_feed_text_markup($body,$uid),'revision'=>hash('sha256',$body)];
                }else{
                    engine_rate('lgh_save',(string)$uid,80);
                    $saved=$_POST['action']==='save_post';
                    lgh_db($saved?'INSERT IGNORE INTO lgh_saves(user_id,post_id) VALUES(?,?)':'DELETE FROM lgh_saves WHERE user_id=? AND post_id=?',[$uid,$post]);
                    $result=['message'=>$saved?'Dodano do zapisanych.':'Usunięto z zapisanych.','saved'=>$saved];
                }
                if(!$inlineTool){flash($result['message']);redirect('/hub/post/'.$post);}
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok'=>true]+$result,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);return true;
            }
            if($screen==='home'&&is_string($_POST['action']??null)&&str_starts_with($_POST['action'],'crew_')){
                if(!$config['crew'])throw new InvalidArgumentException('Ekipy są wyłączone.');
                if(!csrf_ok())throw new InvalidArgumentException('Sesja wygasła. Odśwież stronę.');
                engine_rate('lgh_crew',(string)$uid,20);
                flash(lg_crew_action($uid,substr($_POST['action'],5),$viewer));
                redirect('/?ekipy=1#ekipy');
            }
            if($screen==='missing')throw new InvalidArgumentException('Nie znaleziono strony.');
            $inline=$screen==='home'?max(0,(int)($_POST['return_comments']??0)):0;
            if($inline&&in_array($_POST['action']??'',['edit_comment','delete_comment'],true)){
                if(!$config['feed']||!lgh_post($inline,$uid))throw new InvalidArgumentException('Post jest niedostępny.');
                lgh_activity_action($uid,'post',0,$inline);
            }elseif(!lgh_activity_action($uid,$screen,$eventId,$post))lgh_action($uid,$config,$screen,$channel,$peer,$post);
            if($ajax){header('Content-Type: application/json; charset=utf-8');echo json_encode(['messages'=>lgh_messages($uid,$channel,$peer),'client_key'=>bin2hex(random_bytes(16))],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);return true;}
            if($screen==='post'&&in_array($_POST['action']??null,['comment','edit_comment','delete_comment','report'],true))redirect($link.'#komentarze');
            if($screen==='home'&&($_POST['action']??null)==='post'){
                $selected=(string)$_POST['category'];
                $filtered=is_string($_GET['game']??null)&&isset(lgh_categories()[$_GET['game']]);
                redirect(lgh_feed_link(['game'=>$filtered?$selected:'','f'=>'','feed_view'=>'']));
            }
            if($screen==='profile'&&($_POST['action']??null)==='game_badge_visibility')redirect($link.'#odznaki-gracza');
            if($screen==='profile'&&($_POST['action']??null)==='heart_pins')redirect($link.'#levelheart');
            if($screen==='profile'&&($_POST['action']??null)==='profile_photo')redirect($link.'#zdjecia');
            if($screen==='settings')redirect($link.(($_POST['action']??null)==='preferences_save'?'#powiadomienia':'#ustawienia'));
            redirect($inline?lgh_feed_link(['comments'=>$inline,'before'=>$before]):$link);
        }catch(Throwable $e) {
            $error=$e instanceof PDOException?'Nie udało się zapisać zmian.':$e->getMessage();
            if($e instanceof PDOException)levelengine_log('error','Nie udało się zapisać akcji LevelGameHub');
            if($screen!=='missing'&&http_response_code()!==429)http_response_code(400);
            if($ajax||$inlineTool){header('Content-Type: application/json; charset=utf-8');echo json_encode(['error'=>$error],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);return true;}
        }
    }
    $blocked=$viewer&&$peer?lgh_blocked($uid,$peer):false;
    $friends=$viewer?lgh_connections($uid):[];
    $messages=$screen==='chat'||($screen==='inbox'&&$person&&!$blocked)?lgh_messages($uid,$channel,$peer,$before):[];
    if($screen==='inbox'&&$peer&&!$blocked&&!$before)lgh_mark_read($uid,$peer,$messages);
    $inbox=$viewer&&$config['dm']?lgh_inbox($uid):[];
    require dirname(__DIR__).'/templates/default/levelgamehub.php';return true;
}
