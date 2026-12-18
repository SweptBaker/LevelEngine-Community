<?php
declare(strict_types=1);
require_once __DIR__.'/levelgame-team.php';
require_once __DIR__.'/levelgamehub-discord.php';
require_once __DIR__.'/levelheart.php';
require_once __DIR__.'/public-display.php';
require_once __DIR__.'/levelbadges.php';

function lgh_config(): array {
    $saved = json_decode(setting('levelgamehub', '{}'), true);
    $defaults = ['name'=>setting('site_name','Moja społeczność'),'short'=>'Hub','tagline'=>setting('tagline',''),'color'=>'#fb842d',
        'hero_title'=>'Twoja społeczność','hero_modes'=>'','server_address'=>'','announcement'=>'','start'=>'/',
        'icon192'=>'','icon512'=>'','logo'=>'','hero_image'=>'','discord_link'=>'']+lgh_public_modules();
    $config=is_array($saved)?array_replace($defaults,array_intersect_key($saved,$defaults)):$defaults;
    $config['color']=preg_match('/^#[a-f0-9]{6}$/Di',(string)$config['color'])?$config['color']:$defaults['color'];
    if(!isset(lgh_start_screens()[$config['start']])||($config['start']==='/hub/czat'&&!$config['chat']))$config['start']='/';
    return $config;
}
function lgh_start_screens(): array {return ['/'=>'Strona główna','/hub/czat'=>'LevelChat','/hub/profil'=>'Panel gracza','/hub/gry/minecraft'=>'Minecraft','/hub/gry/mta'=>'MTA'];}
function lgh_icon(array $config,int $size): string {
    $path=(string)($config['icon'.$size]??'');
    return preg_match('~^/uploads/media/[a-f0-9]+\.png$~D',$path)?$path:"/assets/hub/icon-$size.png?v=135";
}
function lgh_can_moderate(array $admin): bool {return lg_team_hub_moderate($admin);}

function lgh_categories(): array {return ['community'=>'Społeczność','minecraft'=>'Minecraft','looking'=>'Kto ze mną pogra?'];}
function lgh_channels(): array {return array_column(lgh_channel_data(),'title','slug');}
function lgh_db(string $sql, array $params=[]): PDOStatement {
    $q = db()->prepare($sql);
    $q->execute($params);
    return $q;
}
function lgh_name(array $u): string {return trim((string)($u['display_name']??'')) ?: (string)$u['username'];}
function lgh_text(string $key,int $max,bool $allowEmpty=false): string {
    $raw=$_POST[$key]??null;
    if(!is_string($raw)||strlen($raw)>$max*4)throw new InvalidArgumentException('Sprawdź długość tekstu.');
    $value=trim($raw);
    if((!$allowEmpty&&$value==='')||!mb_check_encoding($value,'UTF-8')||mb_strlen($value)>$max)throw new InvalidArgumentException('Sprawdź długość tekstu.');
    return $value;
}
function lgh_user(int $id): ?array {
    $user=lgh_db("SELECT u.id,u.username,u.display_name,u.avatar,u.bio,u.website,u.location,u.signature,u.created_at,r.name role_name,r.forum_rank_image FROM users u LEFT JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.status='active'",[$id])->fetch();
    return $user ?: null;
}
function lgh_avatar(array $u): ?string {
    $url=(string)($u['avatar']??'');
    return preg_match('~^/uploads/avatars/[a-zA-Z0-9._-]+$~D',$url) ? $url : null;
}
function lgh_presence(int $id): void {
    $now=time();
    if($now-(int)($_SESSION['lgh_seen']??0)<60)return;
    lgh_db('INSERT INTO lgh_presence(user_id,last_seen) VALUES(?,?) ON DUPLICATE KEY UPDATE last_seen=VALUES(last_seen)',[$id,$now]);
    $_SESSION['lgh_seen']=$now;
}
function lgh_pair(int $uid,int $peer): array {return [min($uid,$peer),max($uid,$peer)];}
function lgh_relation(int $uid,int $peer): ?array {
    return lgh_db('SELECT requester_id,accepted FROM lgh_friends WHERE low_id=? AND high_id=?',lgh_pair($uid,$peer))->fetch() ?: null;
}
function lgh_blocked(int $uid,int $peer): bool {
    return (bool)lgh_db('SELECT 1 FROM lgh_blocks WHERE (user_id=? AND peer_id=?) OR (user_id=? AND peer_id=?) LIMIT 1',[$uid,$peer,$peer,$uid])->fetchColumn();
}
function lgh_connections(int $uid,bool $onlineOnly=false): array {
    $where=$onlineOnly?' AND f.accepted=1 AND p.last_seen>=? AND COALESCE(pr.show_online,1)=1':'';
    $params=[$uid,$uid,$uid];if($onlineOnly)$params[]=time()-150;
    $limit=$onlineOnly?5:100;
    return lgh_db("SELECT u.id,u.username,u.display_name,u.avatar,f.accepted,f.requester_id,CASE WHEN COALESCE(pr.show_online,1)=1 THEN COALESCE(p.last_seen,0) ELSE 0 END last_seen
        FROM lgh_friends f JOIN users u ON u.id=CASE WHEN f.low_id=? THEN f.high_id ELSE f.low_id END
        LEFT JOIN lgh_presence p ON p.user_id=u.id LEFT JOIN lgh_preferences pr ON pr.user_id=u.id WHERE (f.low_id=? OR f.high_id=?) AND u.status='active'
        $where ORDER BY f.accepted DESC, u.username LIMIT $limit",$params)->fetchAll();
}
function lgh_online_count(): int {
    return (int)lgh_db("SELECT COUNT(*) FROM lgh_presence p
        JOIN users u ON u.id=p.user_id AND u.status='active'
        LEFT JOIN lgh_preferences pr ON pr.user_id=p.user_id
        WHERE p.last_seen>=? AND COALESCE(pr.show_online,1)=1",[time()-150])->fetchColumn();
}
function lgh_messages(int $uid,string $channel,int $peer=0,int $before=0): array {
    $range=$before>0?' AND m.id<?':'';
    $sql="SELECT m.id,m.sender_id,m.body,m.created_at,m.reply_to,u.username,u.display_name,u.avatar FROM lgh_messages m JOIN users u ON u.id=m.sender_id
        WHERE m.channel=? AND m.hidden=0";
    if($channel==='dm') {
        $sql.=' AND ((m.sender_id=? AND m.recipient_id=?) OR (m.sender_id=? AND m.recipient_id=?))';
        $params=[$channel,$uid,$peer,$peer,$uid];
    }else {
        $sql.=' AND m.recipient_id IS NULL AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE b.user_id=? AND b.peer_id=m.sender_id)';
        $params=[$channel,$uid];
    }
    if($before>0)$params[]=$before;
    $rows=lgh_chat_quotes($uid,$channel,$peer,array_reverse(lgh_db($sql.$range.' ORDER BY m.id DESC LIMIT 50',$params)->fetchAll()));
    if($channel==='dm')return $rows;
    $pins=lgb_pins(array_column($rows,'sender_id'));
    foreach($rows as &$row)$row['game_badge']=$pins[(int)$row['sender_id']]??null;
    unset($row);
    return lgh_chat_mentions($rows,$uid);
}
function lgh_inbox(int $uid): array {
    return lgh_db("SELECT u.id,u.username,u.display_name,u.avatar,x.latest,
      SUBSTR(tail.body,1,160) AS preview,tail.sender_id AS last_sender,tail.created_at AS last_at,
      IF(x.last_incoming>COALESCE(r.last_id,0),1,0) unread
      FROM (SELECT peer,MAX(latest) latest,MAX(last_incoming) last_incoming FROM (
      SELECT recipient_id peer,MAX(id) latest,0 last_incoming FROM lgh_messages WHERE sender_id=? AND channel='dm' AND hidden=0 GROUP BY recipient_id
      UNION ALL SELECT sender_id peer,MAX(id) latest,MAX(id) last_incoming FROM lgh_messages WHERE recipient_id=? AND channel='dm' AND hidden=0 GROUP BY sender_id
      ) t GROUP BY peer) x JOIN users u ON u.id=x.peer AND u.status='active'
      JOIN lgh_messages tail ON tail.id=x.latest LEFT JOIN lgh_reads r ON r.user_id=? AND r.peer_id=x.peer
      WHERE NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE b.user_id=? AND b.peer_id=x.peer)
        AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE b.peer_id=? AND b.user_id=x.peer)
      ORDER BY x.latest DESC LIMIT 60",[$uid,$uid,$uid,$uid,$uid])->fetchAll();
}
function lgh_mark_read(int $uid,int $peer,array $messages): void {
    if(!$messages)return;
    $last=(int)$messages[array_key_last($messages)]['id'];
    lgh_db('INSERT INTO lgh_reads(user_id,peer_id,last_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE last_id=GREATEST(last_id,VALUES(last_id))',[$uid,$peer,$last]);
    lgh_db("UPDATE lgh_notifications SET read_at=NOW() WHERE user_id=? AND actor_id=? AND kind='message' AND source_id<=? AND read_at IS NULL",[$uid,$peer,$last]);
}
function lgh_share_topic(int $id,int $owner): ?array {
    return lgh_db("SELECT t.id,t.title,b.name AS board_name FROM lf_topics t
        JOIN lf_boards b ON b.id=t.board_id AND b.staff_only=0
        WHERE t.id=? AND t.user_id=? AND t.deleted=0",[$id,$owner])->fetch()?:null;
}

function lgh_set_feed_pin(int $id,bool $pinned): void {
    $pdo=db();
    $pdo->beginTransaction();
    try {
        $prior=lgh_db('SELECT pinned FROM lgh_posts WHERE id=? AND hidden=0 FOR UPDATE',[$id])->fetchColumn();
        if($prior===false)throw new InvalidArgumentException('Post jest niedostępny.');
        if((bool)$prior!==$pinned){
            $pinnedAt=$pinned?'CURRENT_TIMESTAMP(6)':'NULL';
            lgh_db("UPDATE lgh_posts SET pinned=?,pinned_at=$pinnedAt WHERE id=?",[(int)$pinned,$id]);
            audit_log($pinned?'hub.feed_pin':'hub.feed_unpin','post',(string)$id);
        }
        $pdo->commit();
    }catch(Throwable $error){
        if($pdo->inTransaction())$pdo->rollBack();
        throw $error;
    }
}

function lgh_feed_post_select(int $saveViewer=0): string {
    return "SELECT p.*,u.username,u.display_name,u.avatar,author_role.name AS feed_rank_name,author_role.forum_rank_image AS feed_rank_image,EXISTS(SELECT 1 FROM lgh_saves sv WHERE sv.user_id=$saveViewer AND sv.post_id=p.id) saved,
        (SELECT COUNT(*) FROM lgh_reactions r WHERE r.post_id=p.id) reactions,
        (SELECT COUNT(*) FROM lgh_comments c WHERE c.post_id=p.id AND c.hidden=0
            AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE b.user_id=? AND b.peer_id=c.user_id)) replies,
        EXISTS(SELECT 1 FROM lgh_reactions r WHERE r.post_id=p.id AND r.user_id=?) reacted,
        qp.id AS quote_visible,qu.username AS quote_username,qu.display_name AS quote_display_name,
        SUBSTR(qp.body,1,240) AS quote_body,
        ft.id AS shared_topic_visible,ft.title AS shared_topic_title,fb.name AS shared_topic_board
        FROM lgh_posts p JOIN users u ON u.id=p.user_id
        LEFT JOIN roles author_role ON author_role.id=u.role_id
        LEFT JOIN lgh_posts qp ON qp.id=p.quoted_post_id AND qp.hidden=0
            AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE (b.user_id=? AND b.peer_id=qp.user_id)
                OR (b.peer_id=? AND b.user_id=qp.user_id))
        LEFT JOIN users qu ON qu.id=qp.user_id
        LEFT JOIN lf_topics ft ON ft.id=p.shared_topic_id AND ft.deleted=0 AND ft.user_id=p.user_id
            AND EXISTS(SELECT 1 FROM lf_boards visible_board WHERE visible_board.id=ft.board_id AND visible_board.staff_only=0)
        LEFT JOIN lf_boards fb ON fb.id=ft.board_id
        WHERE p.hidden=0 AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE b.user_id=? AND b.peer_id=p.user_id)";
}
function lgh_feed(int $uid,string $category,int $before,string $term='',?bool $pinned=false,int $limit=15,?int $author=null,bool $recentPins=false,string $scope=''): array {
    $filters=[];$params=array_fill(0,5,$uid);
    if($uid&&$scope==='saved'){$filters[]='EXISTS(SELECT 1 FROM lgh_saves s WHERE s.user_id=? AND s.post_id=p.id)';$params[]=$uid;}
    if($uid&&$scope==='friends'){$filters[]='EXISTS(SELECT 1 FROM lgh_friends f WHERE f.accepted=1 AND f.low_id=LEAST(?,p.user_id) AND f.high_id=GREATEST(?,p.user_id))';$params[]=$uid;$params[]=$uid;}
    if($pinned!==null){$filters[]='p.pinned=?';$params[]=(int)$pinned;}
    if($author!==null){$filters[]='p.user_id=?';$params[]=$author;}
    if($term!==''){$filters[]='(LOCATE(?,p.body)>0 OR LOCATE(?,ft.title)>0)';$params[]=$term;$params[]=$term;}
    if($category!=='all'){$filters[]='p.category=?';$params[]=$category;}
    if($before>0){$filters[]='p.id<?';$params[]=$before;}
    $order=$recentPins?'p.pinned_at DESC,p.id DESC':'p.id DESC';
    return lgh_db(lgh_feed_post_select($uid).($filters?' AND '.implode(' AND ',$filters):'').
        ' ORDER BY '.$order.' LIMIT '.max(1,min(15,$limit)),$params)->fetchAll();
}
function lgh_post(int $id,int $uid): ?array {
    return lgh_db(lgh_feed_post_select($uid).' AND p.id=?',[$uid,$uid,$uid,$uid,$uid,$id])->fetch()?:null;
}
function lgh_comments(int $post,int $uid,int $before,int $limit=50): array {
    $sql="SELECT c.*,u.username,u.display_name,u.avatar,author_role.name AS feed_rank_name,author_role.forum_rank_image AS feed_rank_image,
        qc.id AS quote_visible,qu.username AS quote_username,qu.display_name AS quote_display_name,
        SUBSTR(qc.body,1,240) AS quote_body
        FROM lgh_comments c JOIN users u ON u.id=c.user_id
        LEFT JOIN roles author_role ON author_role.id=u.role_id
        LEFT JOIN lgh_comments qc ON qc.id=c.quoted_comment_id AND qc.post_id=c.post_id AND qc.hidden=0
            AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE (b.user_id=? AND b.peer_id=qc.user_id)
                OR (b.peer_id=? AND b.user_id=qc.user_id))
        LEFT JOIN users qu ON qu.id=qc.user_id
        WHERE c.post_id=? AND c.hidden=0 AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE b.user_id=? AND b.peer_id=c.user_id)";
    $params=[$uid,$uid,$post,$uid];
    if($before){$sql.=' AND c.id<?';$params[]=$before;}
    return array_reverse(lgh_db($sql.' ORDER BY c.id DESC LIMIT '.max(1,min(50,$limit)),$params)->fetchAll());
}
function lgh_quote_source(int $id,int $uid,?int $post=null): ?array {
    if($id<1)return null;
    $table=$post===null?'lgh_posts':'lgh_comments';
    $params=[$id,$uid,$uid];
    $scope=$post===null?'':' AND c.post_id=?';
    if($post!==null)$params[]=$post;
    return lgh_db("SELECT c.id,c.user_id,c.body,u.username,u.display_name FROM $table c JOIN users u ON u.id=c.user_id
        WHERE c.id=? AND c.hidden=0 AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE (b.user_id=? AND b.peer_id=c.user_id)
            OR (b.peer_id=? AND b.user_id=c.user_id))".$scope,$params)->fetch()?:null;
}
function lgh_quote_id(mixed $input): int {
    if($input===null||$input===''||$input==='0'||$input===0)return 0;
    $id=filter_var($input,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if($id===false)throw new InvalidArgumentException('Wybierz poprawny cytat.');
    return $id;
}
