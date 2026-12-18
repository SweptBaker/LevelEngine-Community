<?php
declare(strict_types=1);

/** Free giveaways. Identity comes only from the portal's verified mc_links. */
function lhr_query(PDO $pdo,string $sql,array $args=[]): PDOStatement {
    $q=$pdo->prepare($sql);$q->execute($args);return $q;
}
function lhr_lock(PDO $pdo): string {return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';}
final class LhrNotEnoughPlayers extends InvalidArgumentException {}
function lhr_install(PDO $pdo): void {
    $tail=$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci':'';
    foreach([
        'lhr_draws'=>'id VARCHAR(32) PRIMARY KEY,request_key VARCHAR(32) NOT NULL UNIQUE,title VARCHAR(120) NOT NULL,server_id INTEGER NOT NULL,winner_count INTEGER NOT NULL,key_count INTEGER NOT NULL,ends_at BIGINT NOT NULL,status VARCHAR(12) NOT NULL,created_by INTEGER NOT NULL,created_at BIGINT NOT NULL,drawn_at BIGINT NULL',
        'lhr_entries'=>'draw_id VARCHAR(32) NOT NULL,user_id INTEGER NOT NULL,uuid VARCHAR(36) NOT NULL,joined_at BIGINT NOT NULL,PRIMARY KEY(draw_id,user_id),UNIQUE(draw_id,uuid)',
        'lhr_awards'=>'id VARCHAR(32) PRIMARY KEY,draw_id VARCHAR(32) NOT NULL,user_id INTEGER NOT NULL,server_id INTEGER NOT NULL,uuid VARCHAR(36) NOT NULL,key_count INTEGER NOT NULL,state VARCHAR(12) NOT NULL,created_at BIGINT NOT NULL,delivered_at BIGINT NULL,UNIQUE(draw_id,uuid)',
        'lhr_consumers'=>'server_id INTEGER PRIMARY KEY,instance VARCHAR(36) NOT NULL,last_seen BIGINT NOT NULL',
        'lhr_auto_schedule'=>"id INTEGER PRIMARY KEY,enabled INTEGER NOT NULL,server_id INTEGER NOT NULL,time_of_day VARCHAR(5) NOT NULL,draw_id VARCHAR(32) NOT NULL,next_run_at BIGINT NOT NULL,last_run_at BIGINT NOT NULL,created_by INTEGER NOT NULL,config_revision INTEGER NOT NULL"
    ] as $table=>$columns)$pdo->exec("CREATE TABLE IF NOT EXISTS $table ($columns)$tail");
    $insert=$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE';
    $pdo->exec("$insert INTO lhr_auto_schedule(id,enabled,server_id,time_of_day,draw_id,next_run_at,last_run_at,created_by,config_revision) VALUES(1,0,4,'15:00','',0,0,0,0)");
    $pdo->exec("$insert INTO lhr_auto_schedule(id,enabled,server_id,time_of_day,draw_id,next_run_at,last_run_at,created_by,config_revision) VALUES(2,0,1,'15:00','',0,0,0,0)");
}
function lhr_ready(PDO $pdo): bool {
    try {foreach(['lhr_draws','lhr_entries','lhr_awards','lhr_consumers'] as $table)$pdo->query('SELECT * FROM '.$table.' LIMIT 0');return true;}
    catch(PDOException $e){return false;}
}
function lhr_id(mixed $id): bool {return is_string($id)&&preg_match('/^[a-f0-9]{32}$/D',$id)===1;}
function lhr_uuid(mixed $id): bool {return is_string($id)&&preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D',$id)===1;}
function lhr_modern_links(PDO $pdo): bool {return function_exists('mc_ready')&&mc_ready($pdo);}
function lhr_identity_ready(PDO $pdo): bool {return lhr_modern_links($pdo)||(function_exists('lb2_ready')&&lb2_ready($pdo));}
function lhr_linked_account(PDO $pdo,int $user,int $server): array|false {
    if(lhr_modern_links($pdo))return lhr_query($pdo,"SELECT l.uuid FROM mc_links l JOIN users u ON u.id=l.user_id WHERE l.user_id=? AND l.network_id=? AND u.status='active'",[$user,mc_network($server)])->fetch(PDO::FETCH_ASSOC);
    return lhr_query($pdo,"SELECT l.uuid FROM lb2_links l JOIN users u ON u.id=l.user_id WHERE l.user_id=? AND l.server_id=? AND u.status='active'",[$user,$server])->fetch(PDO::FETCH_ASSOC);
}
function lhr_lock_draw_network(PDO $pdo,string $id): void {
    if(!lhr_modern_links($pdo))return;
    $server=lhr_query($pdo,'SELECT server_id FROM lhr_draws WHERE id=?',[$id])->fetchColumn();if($server!==false)mc_mutex($pdo,mc_network((int)$server));
}
function lhr_remove_entries_for_unlink(PDO $pdo,int $user,string $network): void {
    $entries=lhr_query($pdo,"SELECT e.draw_id,d.server_id FROM lhr_entries e JOIN lhr_draws d ON d.id=e.draw_id WHERE e.user_id=? AND d.status='open'",[$user])->fetchAll(PDO::FETCH_ASSOC);
    foreach($entries as $entry)if(mc_network((int)$entry['server_id'])===$network)lhr_query($pdo,'DELETE FROM lhr_entries WHERE draw_id=? AND user_id=?',[$entry['draw_id'],$user]);
}
function lhr_server(PDO $pdo,int $server): bool {
    return (bool)lhr_query($pdo,"SELECT s.id FROM servers s JOIN levelbridge_servers b ON b.server_id=s.id WHERE s.id=? AND s.enabled=1 AND s.game_key='minecraft'",[$server])->fetchColumn();
}
function lhr_create(PDO $pdo,int $admin,string $request,string $title,int $server,int $winners,int $keys,int $ends): string {
    $title=trim($title);
    if(!lhr_id($request)||$title===''||!mb_check_encoding($title,'UTF-8')||mb_strlen($title)>120||$winners!==3||$keys!==1||$ends<=time()||$ends>time()+31*86400||!lhr_server($pdo,$server))throw new InvalidArgumentException('Sprawdź tytuł, serwer i termin (do 31 dni). Losowanie przyznaje po jednym kluczu trzem różnym graczom.');
    $owns=!$pdo->inTransaction();if($owns)$pdo->beginTransaction();
    try {
        // Same lock for concurrent submissions of the creation form.
        lhr_query($pdo,'SELECT id FROM servers WHERE id=?'.lhr_lock($pdo),[$server])->fetch();
        $existing=lhr_query($pdo,'SELECT id,created_by FROM lhr_draws WHERE request_key=?',[$request])->fetch(PDO::FETCH_ASSOC);
        if($existing){if((int)$existing['created_by']!==$admin)throw new InvalidArgumentException('Formularz został już wykorzystany.');if($owns)$pdo->commit();return $existing['id'];}
        $id=bin2hex(random_bytes(16));
        lhr_query($pdo,"INSERT INTO lhr_draws(id,request_key,title,server_id,winner_count,key_count,ends_at,status,created_by,created_at) VALUES(?,?,?,?,?,?,?,'open',?,?)",[$id,$request,$title,$server,$winners,$keys,$ends,$admin,time()]);
        if($owns)$pdo->commit();return $id;
    }catch(Throwable $e){if($owns&&$pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lhr_join(PDO $pdo,int $user,string $id): void {
    if(!lhr_id($id))throw new InvalidArgumentException('Nieprawidłowe losowanie.');
    $pdo->beginTransaction();
    try {
        lhr_lock_draw_network($pdo,$id);
        $draw=lhr_query($pdo,'SELECT * FROM lhr_draws WHERE id=?'.lhr_lock($pdo),[$id])->fetch(PDO::FETCH_ASSOC);
        if(!$draw||$draw['status']!=='open'||(int)$draw['ends_at']<=time()||!lhr_server($pdo,(int)$draw['server_id']))throw new InvalidArgumentException('Zapisy do tego losowania są zamknięte.');
        $link=lhr_linked_account($pdo,$user,(int)$draw['server_id']);
        if(!$link||!lhr_uuid($link['uuid']))throw new InvalidArgumentException('Najpierw połącz konto Minecraft w ustawieniach profilu.');
        $old=lhr_query($pdo,'SELECT user_id FROM lhr_entries WHERE draw_id=? AND (user_id=? OR uuid=?)',[$id,$user,$link['uuid']])->fetchColumn();
        if($old!==false){$pdo->commit();return;}
        $count=(int)lhr_query($pdo,'SELECT COUNT(*) FROM lhr_entries WHERE draw_id=?',[$id])->fetchColumn();
        if($count>=10000)throw new InvalidArgumentException('Osiągnięto limit 10000 zgłoszeń.');
        lhr_query($pdo,'INSERT INTO lhr_entries(draw_id,user_id,uuid,joined_at) VALUES(?,?,?,?)',[$id,$user,$link['uuid'],time()]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lhr_draw(PDO $pdo,string $id): int {
    if(!lhr_id($id))throw new InvalidArgumentException('Nieprawidłowe losowanie.');
    $owns=!$pdo->inTransaction();if($owns)$pdo->beginTransaction();
    try {
        lhr_lock_draw_network($pdo,$id);
        $draw=lhr_query($pdo,'SELECT * FROM lhr_draws WHERE id=?'.lhr_lock($pdo),[$id])->fetch(PDO::FETCH_ASSOC);
        if(!$draw)throw new InvalidArgumentException('Losowanie nie istnieje.');
        if($draw['status']==='drawn'){$n=(int)lhr_query($pdo,'SELECT COUNT(*) FROM lhr_awards WHERE draw_id=?',[$id])->fetchColumn();if($owns)$pdo->commit();return $n;}
        if($draw['status']!=='open'||(int)$draw['ends_at']>time())throw new InvalidArgumentException('Losowanie można wykonać dopiero po zakończeniu zapisów.');
        if((int)$draw['winner_count']!==3||(int)$draw['key_count']!==1)throw new InvalidArgumentException('To losowanie ma inne zasady. Utwórz nowe: trzech graczy po jednym kluczu.');
        $modern=lhr_modern_links($pdo);$linkTable=$modern?'mc_links':'lb2_links';$scope=$modern?'network_id':'server_id';$scopeValue=$modern?mc_network((int)$draw['server_id']):(int)$draw['server_id'];
        $entrants=lhr_query($pdo,"SELECT e.user_id,e.uuid FROM lhr_entries e JOIN users u ON u.id=e.user_id AND u.status='active' JOIN $linkTable l ON l.user_id=e.user_id AND l.uuid=e.uuid AND l.$scope=? WHERE e.draw_id=? ORDER BY e.uuid",[$scopeValue,$id])->fetchAll(PDO::FETCH_ASSOC);
        if(count($entrants)<3)throw new LhrNotEnoughPlayers('Potrzeba co najmniej trzech aktywnych uczestników z aktualnym powiązaniem Minecraft.');
        $count=3;$now=time();
        // Uniform sample without replacement, using the platform CSPRNG.
        for($i=0;$i<$count;$i++){
            $j=random_int($i,count($entrants)-1);[$entrants[$i],$entrants[$j]]=[$entrants[$j],$entrants[$i]];$winner=$entrants[$i];
            lhr_query($pdo,"INSERT INTO lhr_awards(id,draw_id,user_id,server_id,uuid,key_count,state,created_at) VALUES(?,?,?,?,?,?,'pending',?)",[bin2hex(random_bytes(16)),$id,$winner['user_id'],$draw['server_id'],$winner['uuid'],$draw['key_count'],$now]);
        }
        lhr_query($pdo,"UPDATE lhr_draws SET status='drawn',drawn_at=? WHERE id=?",[$now,$id]);if($owns)$pdo->commit();return $count;
    }catch(Throwable $e){if($owns&&$pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lhr_cancel(PDO $pdo,string $id): void {
    if(!lhr_id($id))throw new InvalidArgumentException('Nieprawidłowe losowanie.');
    lhr_query($pdo,"UPDATE lhr_draws SET status='cancelled' WHERE id=? AND status='open'",[$id]);
}
/** Only cancelled rounds without awards can be permanently removed in PA. */
function lhr_delete_cancelled(PDO $pdo,string $id): void {
    if(!lhr_id($id))throw new InvalidArgumentException('Nieprawidłowe losowanie.');
    $pdo->beginTransaction();
    try {
        lhr_lock_draw_network($pdo,$id);
        $draw=lhr_query($pdo,'SELECT status FROM lhr_draws WHERE id=?'.lhr_lock($pdo),[$id])->fetchColumn();
        if($draw!=='cancelled')throw new InvalidArgumentException('Można usuwać wyłącznie anulowane losowania.');
        if((int)lhr_query($pdo,'SELECT COUNT(*) FROM lhr_awards WHERE draw_id=?',[$id])->fetchColumn()>0)throw new InvalidArgumentException('Losowanie ma zapisane nagrody i musi pozostać w historii.');
        lhr_query($pdo,'DELETE FROM lhr_entries WHERE draw_id=?',[$id]);lhr_query($pdo,'DELETE FROM lhr_draws WHERE id=?',[$id]);$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
/** Authenticated pull and acknowledgements, always scoped to one configured server. */
function lhr_sync(PDO $pdo,array $packet,string $key): array {
    $server=$packet['server_id']??null;$instance=$packet['instance']??null;$acks=$packet['acknowledged']??null;
    if(($packet['protocol']??null)!==1||!is_int($server)||$server<1||!lhr_uuid($instance)||!is_array($acks)||!array_is_list($acks)||count($acks)>50||!preg_match('/^[a-f0-9]{64}$/D',$key))throw new InvalidArgumentException('Nieprawidłowy protokół.');
    foreach($acks as $ack)if(!lhr_id($ack))throw new InvalidArgumentException('Nieprawidłowe potwierdzenie.');
    $pdo->beginTransaction();
    try {
        $hash=lhr_query($pdo,'SELECT key_hash FROM levelbridge_servers WHERE server_id=?'.lhr_lock($pdo),[$server])->fetchColumn();
        if(!is_string($hash)||!hash_equals($hash,hash('sha256',$key))||!lhr_server($pdo,$server))throw new UnexpectedValueException('Nieprawidłowy serwer lub klucz.');
        $consumer=lhr_query($pdo,'SELECT * FROM lhr_consumers WHERE server_id=?',[$server])->fetch(PDO::FETCH_ASSOC);$now=time();
        if($consumer&&$consumer['instance']!==$instance&&(int)$consumer['last_seen']>$now-90)throw new LogicException('Inny odbiorca nagród jest aktywny.');
        if(!$consumer)lhr_query($pdo,'INSERT INTO lhr_consumers(server_id,instance,last_seen) VALUES(?,?,?)',[$server,$instance,$now]);
        else lhr_query($pdo,'UPDATE lhr_consumers SET instance=?,last_seen=? WHERE server_id=?',[$instance,$now,$server]);
        foreach($acks as $ack)lhr_query($pdo,"UPDATE lhr_awards SET state='delivered',delivered_at=? WHERE server_id=? AND id=? AND state='pending'",[$now,$server,$ack]);
        $awards=lhr_query($pdo,"SELECT id,uuid,key_count FROM lhr_awards WHERE server_id=? AND state='pending' ORDER BY created_at,id LIMIT 20",[$server])->fetchAll(PDO::FETCH_ASSOC);
        foreach($awards as &$award)$award['key_count']=(int)$award['key_count'];unset($award);
        $pdo->commit();return ['ok'=>true,'protocol'=>1,'acknowledged'=>$acks,'awards'=>$awards];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
