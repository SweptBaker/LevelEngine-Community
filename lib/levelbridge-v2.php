<?php
declare(strict_types=1);
require_once __DIR__.'/minecraft-linking.php';
/** LevelBridge v2 protocol/storage. All task delivery is scoped to an authenticated server. */
function lb2_install(PDO $pdo): void {
    $mysql=$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
    $tail=$mysql?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci':'';
    $queries=[
      "CREATE TABLE IF NOT EXISTS lb2_servers (server_id INTEGER PRIMARY KEY,instance VARCHAR(36) NOT NULL,last_seen BIGINT NOT NULL,templates TEXT NOT NULL,tasks_enabled INTEGER NOT NULL,links_enabled INTEGER NOT NULL,uptime BIGINT NOT NULL,memory_mb BIGINT NOT NULL,link_window BIGINT NOT NULL DEFAULT 0,link_attempts INTEGER NOT NULL DEFAULT 0)",
      "CREATE TABLE IF NOT EXISTS lb2_tasks (id VARCHAR(32) PRIMARY KEY,server_id INTEGER NOT NULL,dedupe_key VARCHAR(120) NOT NULL,template VARCHAR(40) NOT NULL,player VARCHAR(16) NOT NULL,uuid VARCHAR(36) NOT NULL,status VARCHAR(16) NOT NULL,owner VARCHAR(36) NOT NULL DEFAULT '',created_at BIGINT NOT NULL,expires_at BIGINT NOT NULL,available_at BIGINT NOT NULL,detail VARCHAR(500) NOT NULL DEFAULT '',updated_at BIGINT NOT NULL,UNIQUE(server_id,dedupe_key))",
      "CREATE TABLE IF NOT EXISTS lb2_codes (code_hash VARCHAR(64) PRIMARY KEY,user_id INTEGER NOT NULL,server_id INTEGER NOT NULL,expires_at BIGINT NOT NULL,UNIQUE(user_id,server_id))",
      "CREATE TABLE IF NOT EXISTS lb2_links (server_id INTEGER NOT NULL,user_id INTEGER NOT NULL,uuid VARCHAR(36) NOT NULL,player VARCHAR(16) NOT NULL,linked_at BIGINT NOT NULL,PRIMARY KEY(server_id,user_id),UNIQUE(server_id,uuid))"
    ];
    foreach($queries as $q)$pdo->exec($q.$tail);
    // Idempotent index creation across MySQL/SQLite.
    try{$pdo->exec('CREATE INDEX lb2_delivery_idx ON lb2_tasks(server_id,status,available_at)');}catch(PDOException $e){
        $duplicate=$mysql?(($e->errorInfo[1]??0)===1061):str_contains($e->getMessage(),'already exists');
        if(!$duplicate)throw $e;
    }
    mc_install($pdo);
}
function lb2_ready(PDO $pdo): bool {try{foreach(['lb2_servers','lb2_tasks','lb2_codes','lb2_links'] as $table)$pdo->query('SELECT server_id FROM '.$table.' LIMIT 1');return true;}catch(PDOException $e){return false;}}
function lb2_lock(PDO $pdo): string {return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';}
function lb2_uuid(string $s): bool {return preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D',$s)===1;}
function lb2_query(PDO $pdo,string $sql,array $args=[]): PDOStatement {$q=$pdo->prepare($sql);$q->execute($args);return $q;}
/** LevelShop integration: the caller must verify the paid order and choose a local product mapping. */
function lb2_enqueue_linked(PDO $pdo,int $user,int $server,string $template,string $orderKey,int $ttl=86400): string {
    $link=lb2_query($pdo,"SELECT l.uuid,l.player FROM mc_links l JOIN users u ON u.id=l.user_id WHERE l.user_id=? AND l.network_id=? AND u.status='active'",[$user,mc_network($server)])->fetch(PDO::FETCH_ASSOC);
    if(!$link)throw new InvalidArgumentException('Gracz musi najpierw połączyć konto Minecraft z tym serwerem.');
    return lb2_enqueue($pdo,$server,$template,$link['player'],$link['uuid'],$orderKey,$ttl);
}
function lb2_enqueue(PDO $pdo,int $server,string $template,string $player,string $uuid,string $dedupe,int $ttl=86400): string {
    $game=lb2_query($pdo,'SELECT game_key FROM servers WHERE id=?',[$server])->fetchColumn();if(!in_array($game,['minecraft','custom'],true))throw new InvalidArgumentException('Ta kolejka obsługuje tylko Minecraft.');
    if(!preg_match('/^[a-z0-9_-]{1,40}$/D',$template)||!preg_match('/^[A-Za-z0-9_]{3,16}$/D',$player)||($uuid!==''&&!lb2_uuid($uuid))||!preg_match('/^[A-Za-z0-9:_.-]{1,120}$/D',$dedupe)||$ttl<60||$ttl>604800)throw new InvalidArgumentException('Nieprawidłowe dane zadania.');
    $pdo->beginTransaction();
    try {
        $serverRow=lb2_query($pdo,'SELECT server_id FROM levelbridge_servers WHERE server_id=?'.lb2_lock($pdo),[$server])->fetch();
        if(!$serverRow)throw new InvalidArgumentException('Serwer nie ma klucza LevelBridge.');
        $existing=lb2_query($pdo,'SELECT * FROM lb2_tasks WHERE server_id=? AND dedupe_key=?',[$server,$dedupe])->fetch(PDO::FETCH_ASSOC);
        if($existing){if($existing['template']!==$template||$existing['player']!==$player||$existing['uuid']!==$uuid)throw new InvalidArgumentException('Ten identyfikator zamówienia dotyczy innego zadania.');$pdo->commit();return $existing['id'];}
        $caps=lb2_query($pdo,'SELECT * FROM lb2_servers WHERE server_id=?',[$server])->fetch(PDO::FETCH_ASSOC);
        if(!$caps||!(int)$caps['tasks_enabled']||!in_array($template,json_decode($caps['templates'],true,32,JSON_THROW_ON_ERROR),true))throw new InvalidArgumentException('Akcja nie jest włączona w konfiguracji serwera.');
        $id=bin2hex(random_bytes(16));$now=time();
        lb2_query($pdo,'INSERT INTO lb2_tasks(id,server_id,dedupe_key,template,player,uuid,status,created_at,expires_at,available_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$id,$server,$dedupe,$template,$player,$uuid,'queued',$now,$now+$ttl,$now,$now]);
        $pdo->commit();return $id;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lb2_handle(PDO $pdo,array $p,string $key): array {
    $server=$p['server_id']??0;$instance=$p['instance']??'';$action=$p['action']??'';
    if(($p['protocol']??null)!==2||!is_int($server)||$server<1||!is_string($instance)||!lb2_uuid($instance)||!in_array($action,['sync','link_issue','link_claim'],true))throw new InvalidArgumentException('Nieprawidłowy protokół.');
    $pdo->beginTransaction();
    try {
        $hash=lb2_query($pdo,'SELECT key_hash FROM levelbridge_servers WHERE server_id=?'.lb2_lock($pdo),[$server])->fetchColumn();
        if(!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$key)||!hash_equals($hash,hash('sha256',$key)))throw new UnexpectedValueException('Nieprawidłowy klucz lub serwer.');
        $game=lb2_query($pdo,'SELECT game_key FROM servers WHERE id=?',[$server])->fetchColumn();if(!in_array($game,['minecraft','custom'],true))throw new InvalidArgumentException('Protokół akcji Minecraft nie jest dostępny dla tej gry.');
        mc_mutex($pdo,mc_network($server));
        $now=time();$state=lb2_query($pdo,'SELECT * FROM lb2_servers WHERE server_id=?',[$server])->fetch(PDO::FETCH_ASSOC);
        if($state&&$state['instance']!==$instance&&(int)$state['last_seen']>$now-75)throw new LogicException('Inna instancja LevelBridge jest aktywna.');
        if($action==='link_issue'){$reply=mc_issue($pdo,$p);$pdo->commit();return $reply;}
        if($action==='link_claim'){$reply=mc_web_claim($pdo,$p);$pdo->commit();return $reply;}
        $templates=$p['templates']??null;$receipts=$p['receipts']??null;
        if(!is_array($templates)||!array_is_list($templates)||count($templates)>30||!is_array($receipts)||!array_is_list($receipts)||count($receipts)>50||!is_bool($p['tasks_enabled']??null)||!is_bool($p['links_enabled']??null))throw new InvalidArgumentException('Nieprawidłowe możliwości serwera.');
        foreach($templates as $template)if(!is_string($template)||!preg_match('/^[a-z0-9_-]{1,40}$/D',$template))throw new InvalidArgumentException('Nieprawidłowy szablon.');
        foreach(['uptime','memory_used_mb'] as $field)if(!is_int($p[$field]??null)||$p[$field]<0||$p[$field]>PHP_INT_MAX/2)throw new InvalidArgumentException('Nieprawidłowe metryki.');
        if($state&&$state['instance']!==$instance)lb2_query($pdo,"UPDATE lb2_tasks SET status='review',detail='Restart lub zmiana instancji podczas realizacji. Sprawdź dziennik serwera.',updated_at=? WHERE server_id=? AND status='leased'",[$now,$server]);
        if(!$state)lb2_query($pdo,"INSERT INTO lb2_servers(server_id,instance,last_seen,templates,tasks_enabled,links_enabled,uptime,memory_mb) VALUES(?,?,?,'[]',0,0,0,0)",[$server,$instance,$now]);
        lb2_query($pdo,'UPDATE lb2_servers SET instance=?,last_seen=?,templates=?,tasks_enabled=?,links_enabled=?,uptime=?,memory_mb=? WHERE server_id=?',[$instance,$now,json_encode(array_values(array_unique($templates))),$p['tasks_enabled']?1:0,$p['links_enabled']?1:0,$p['uptime'],$p['memory_used_mb'],$server]);
        $linkVersion=$p['link_version']??0;$ttl=$p['code_expiration']??300;
        if(!is_int($linkVersion)||!is_int($ttl)||$ttl<30||$ttl>900)throw new InvalidArgumentException('Nieprawidłowa konfiguracja kodów.');
        lb2_query($pdo,'DELETE FROM mc_capabilities WHERE server_id=?',[$server]);
        lb2_query($pdo,'INSERT INTO mc_capabilities(server_id,link_version,code_expiration) VALUES(?,?,?)',[$server,$linkVersion,$ttl]);
        if(!$p['links_enabled']||($state&&$state['instance']!==$instance))lb2_query($pdo,'DELETE FROM mc_codes WHERE server_id=?',[$server]);
        mc_features($pdo,$server,$p);
        $accepted=[];
        foreach($receipts as $r) {
            if(!is_array($r)||!is_string($r['id']??null)||!preg_match('/^[a-f0-9]{32}$/D',$r['id'])||!in_array($r['status']??null,['done','review','waiting','rejected','expired'],true)||!is_string($r['detail']??null)||strlen($r['detail'])>500)throw new InvalidArgumentException('Nieprawidłowe potwierdzenie.');
            $task=lb2_query($pdo,'SELECT * FROM lb2_tasks WHERE server_id=? AND id=?',[$server,$r['id']])->fetch(PDO::FETCH_ASSOC);
            // Terminal results are immutable. Unknown/foreign IDs are never acknowledged.
            if(!$task||$task['owner']!==$instance)continue;
            if($task['status']==='leased') {
                $status=$r['status']==='waiting'?'queued':$r['status'];
                lb2_query($pdo,'UPDATE lb2_tasks SET status=?,detail=?,available_at=?,updated_at=? WHERE id=?',[$status,$r['detail'],$now+30,$now,$r['id']]);
            }
            $accepted[]=$r['id'];
        }
        lb2_query($pdo,"UPDATE lb2_tasks SET status='expired',detail='Upłynął czas oczekiwania.',updated_at=? WHERE server_id=? AND status='queued' AND expires_at<?",[$now,$server,$now]);
        lb2_query($pdo,"UPDATE lb2_tasks SET status='review',detail='Brak potwierdzenia przed wygaśnięciem. Sprawdź dziennik.',updated_at=? WHERE server_id=? AND status='leased' AND expires_at<?",[$now,$server,$now]);
        $tasks=[];
        if($p['tasks_enabled']) {
            $rows=lb2_query($pdo,"SELECT * FROM lb2_tasks WHERE server_id=? AND ((status='queued' AND available_at<=?) OR (status='leased' AND owner=? AND available_at<=?)) AND expires_at>=? ORDER BY available_at,created_at,id LIMIT 5",[$server,$now,$instance,$now,$now])->fetchAll(PDO::FETCH_ASSOC);
            foreach($rows as $row) {
                lb2_query($pdo,"UPDATE lb2_tasks SET status='leased',owner=?,available_at=?,updated_at=? WHERE id=?",[$instance,$now+90,$now,$row['id']]);
                $tasks[]=['id'=>$row['id'],'template'=>$row['template'],'player'=>$row['player'],'uuid'=>$row['uuid'],'expires_at'=>(int)$row['expires_at']];
            }
        }
        $pdo->commit();return ['ok'=>true,'protocol'=>2,'accepted'=>$accepted,'tasks'=>$tasks];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
