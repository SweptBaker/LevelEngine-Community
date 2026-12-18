<?php
declare(strict_types=1);

/** Linking is independent of task delivery. A portal database is an isolation boundary. */
function mc_name_key(string $name):string{return hash('sha256',mb_strtolower($name,'UTF-8'));}
function mc_network(int $server): string {
    $map=function_exists('cfg')?cfg('minecraft_networks',[]):[];
    $network=(string)($map[$server]??'community');
    if(!preg_match('/^[a-z0-9_-]{1,40}$/D',$network))throw new LogicException('Nieprawidłowa sieć w konfiguracji portalu.');
    return $network; // Never accept a network identifier from a plugin or form.
}
function mc_install(PDO $pdo): void {
    $tail=$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin':'';
    foreach([
        'mc_networks'=>'network_id VARCHAR(40) PRIMARY KEY',
        'mc_capabilities'=>'server_id INTEGER PRIMARY KEY,link_version INTEGER NOT NULL,code_expiration INTEGER NOT NULL',
        'mc_features'=>'server_id INTEGER PRIMARY KEY,status_enabled INTEGER NOT NULL,players_enabled INTEGER NOT NULL,metrics_enabled INTEGER NOT NULL',
        'mc_codes'=>'code_hash VARCHAR(64) PRIMARY KEY,network_id VARCHAR(40) NOT NULL,server_id INTEGER NOT NULL,instance VARCHAR(36) NOT NULL,key_hash VARCHAR(64) NOT NULL,uuid VARCHAR(36) NOT NULL,player VARCHAR(64) NOT NULL,name_key VARCHAR(64) NOT NULL,edition VARCHAR(8) NOT NULL,xuid VARCHAR(20) NULL,expires_at BIGINT NOT NULL,UNIQUE(network_id,uuid),UNIQUE(network_id,name_key),UNIQUE(network_id,xuid)',
        'mc_web_codes'=>'code_hash VARCHAR(64) PRIMARY KEY,network_id VARCHAR(40) NOT NULL,user_id INTEGER NOT NULL,server_id INTEGER NOT NULL,instance VARCHAR(36) NOT NULL,key_hash VARCHAR(64) NOT NULL,expires_at BIGINT NOT NULL,UNIQUE(network_id,user_id)',
        'mc_links'=>'network_id VARCHAR(40) NOT NULL,user_id INTEGER NOT NULL,server_id INTEGER NOT NULL,uuid VARCHAR(36) NOT NULL,player VARCHAR(64) NOT NULL,name_key VARCHAR(64) NOT NULL,edition VARCHAR(8) NOT NULL,xuid VARCHAR(20) NULL,linked_at BIGINT NOT NULL,PRIMARY KEY(network_id,user_id),UNIQUE(network_id,uuid),UNIQUE(network_id,name_key),UNIQUE(network_id,xuid)',
        'mc_limits'=>'bucket VARCHAR(64) PRIMARY KEY,window_id BIGINT NOT NULL,attempts INTEGER NOT NULL',
        'mc_meta'=>'name VARCHAR(40) PRIMARY KEY,value INTEGER NOT NULL',
    ] as $table=>$columns)$pdo->exec("CREATE TABLE IF NOT EXISTS $table ($columns)$tail");
    if(lb2_query($pdo,"SELECT value FROM mc_meta WHERE name='legacy-v2'")->fetchColumn())return;
    $pdo->beginTransaction();
    try {
        // Preserve old links. Conflicting legacy accounts abort migration for manual review.
        foreach($pdo->query('SELECT * FROM lb2_links ORDER BY linked_at DESC,server_id')->fetchAll(PDO::FETCH_ASSOC) as $row){
            $net=mc_network((int)$row['server_id']);mc_mutex($pdo,$net);
            $old=lb2_query($pdo,'SELECT * FROM mc_links WHERE network_id=? AND user_id=?',[$net,$row['user_id']])->fetch(PDO::FETCH_ASSOC);
            if($old&&$old['uuid']===strtolower($row['uuid']))continue;
            lb2_query($pdo,'INSERT INTO mc_links(network_id,user_id,server_id,uuid,player,name_key,edition,xuid,linked_at) VALUES(?,?,?,?,?,?,?,?,?)',[$net,$row['user_id'],$row['server_id'],strtolower($row['uuid']),$row['player'],mc_name_key($row['player']),'legacy',null,$row['linked_at']]);
        }
        lb2_query($pdo,"INSERT INTO mc_meta(name,value) VALUES('legacy-v2',1)");$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw new RuntimeException('Migracja powiązań nie powiodła się. Sprawdź konflikty kont w jednej sieci; stare dane pozostają zachowane.',0,$e);}
}
function mc_ready(PDO $pdo): bool {
    try{foreach(['mc_codes','mc_web_codes','mc_links','mc_limits','mc_capabilities','mc_networks'] as $t)$pdo->query('SELECT * FROM '.$t.' LIMIT 0');return (bool)lb2_query($pdo,"SELECT value FROM mc_meta WHERE name='legacy-v2'")->fetchColumn();}catch(PDOException $e){return false;}
}
function mc_features(PDO $pdo,int $server,array $p): void {
    foreach(['status_enabled','players_enabled','metrics_enabled'] as $field)if(isset($p[$field])&&!is_bool($p[$field]))throw new InvalidArgumentException('Nieprawidłowy przełącznik funkcji.');
    lb2_query($pdo,'DELETE FROM mc_features WHERE server_id=?',[$server]);
    lb2_query($pdo,'INSERT INTO mc_features(server_id,status_enabled,players_enabled,metrics_enabled) VALUES(?,?,?,?)',[$server,($p['status_enabled']??true)?1:0,($p['players_enabled']??true)?1:0,($p['metrics_enabled']??true)?1:0]);
}
function mc_mutex(PDO $pdo,string $network): void {
    $insert=$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE';
    lb2_query($pdo,$insert.' INTO mc_networks(network_id) VALUES(?)',[$network]);
    lb2_query($pdo,'SELECT network_id FROM mc_networks WHERE network_id=?'.lb2_lock($pdo),[$network])->fetch();
}
/** Counters are committed even on failure; do not throw for an ordinary invalid code. */
function mc_limit(PDO $pdo,string $scope,int $maximum,int $seconds=60): bool {
    $bucket=hash('sha256',$scope);$window=intdiv(time(),$seconds);
    $row=lb2_query($pdo,'SELECT * FROM mc_limits WHERE bucket=?'.lb2_lock($pdo),[$bucket])->fetch(PDO::FETCH_ASSOC);
    if(!$row){lb2_query($pdo,'INSERT INTO mc_limits(bucket,window_id,attempts) VALUES(?,?,1)',[$bucket,$window]);return true;}
    $attempts=(int)$row['window_id']===$window?min($maximum+1,(int)$row['attempts']+1):1;
    lb2_query($pdo,'UPDATE mc_limits SET window_id=?,attempts=? WHERE bucket=?',[$window,$attempts,$bucket]);return $attempts<=$maximum;
}
function mc_server_ready(PDO $pdo,int $server,?string $instance=null): array|false {
    if(!mc_ready($pdo))return false;
    $row=lb2_query($pdo,'SELECT s.enabled,s.game_key,b.links_enabled,b.last_seen,b.instance,k.key_hash,c.link_version,c.code_expiration FROM servers s JOIN levelbridge_servers k ON k.server_id=s.id JOIN lb2_servers b ON b.server_id=s.id JOIN mc_capabilities c ON c.server_id=s.id WHERE s.id=?',[$server])->fetch(PDO::FETCH_ASSOC);
    if(!$row||!(int)$row['enabled']||$row['game_key']!=='minecraft'||!(int)$row['links_enabled']||!in_array((int)$row['link_version'],[3,4],true)||(int)$row['last_seen']<time()-75||(int)$row['last_seen']>time()+5||($instance!==null&&$instance!==$row['instance']))return false;
    return $row;
}
/** Called inside the existing authenticated, server-locked v2 transaction. */
function mc_issue(PDO $pdo,array $p): array {
    if(!mc_ready($pdo))return ['ok'=>false,'error'=>'Wymagana migracja powiązań.'];
    $server=$p['server_id'];$network=mc_network($server);mc_mutex($pdo,$network);
    $error=['ok'=>false,'error'=>'Nie można teraz utworzyć kodu.'];
    if(!mc_limit($pdo,'issue-server:'.$server,30))return $error;
    $caps=mc_server_ready($pdo,$server,$p['instance']);
    if(isset($p['code_expiration'])&&(!$caps||!is_int($p['code_expiration'])||$p['code_expiration']!==(int)$caps['code_expiration']))return $error;
    $uuid=$p['uuid']??null;$name=$p['player']??null;$edition=$p['edition']??null;$hash=$p['code_hash']??null;$xuid=$p['xuid']??null;
    if(!$caps||($p['auth_source']??null)!=='authme'||!is_string($uuid)||!lb2_uuid($uuid)||!is_string($name)||!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash))return $error;
    if($edition==='java'){
        if(!preg_match('/^[A-Za-z0-9_]{3,16}$/D',$name)||$xuid!==null)return $error;
    }elseif($edition==='bedrock'){
        // Floodgate prefixes and gamertags may contain Unicode. This value is display-only;
        // the existing command queue retains its strict Java-name validation.
        if(!mb_check_encoding($name,'UTF-8')||mb_strlen($name,'UTF-8')<1||mb_strlen($name,'UTF-8')>64||preg_match('/[\p{C}]/u',$name)||!is_string($xuid)||!preg_match('/^[1-9][0-9]{0,19}$/D',$xuid))return $error;
    }else return $error;
    $nameKey=mc_name_key($name);
    if(!mc_limit($pdo,'issue-player:'.$network.':'.$nameKey,3))return $error;
    if(lb2_query($pdo,'SELECT user_id FROM mc_links WHERE network_id=? AND (uuid=? OR name_key=? OR xuid=?)',[$network,$uuid,$nameKey,$xuid])->fetchColumn())return $error;
    lb2_query($pdo,'DELETE FROM mc_codes WHERE expires_at<=? OR (network_id=? AND (uuid=? OR name_key=? OR xuid=?))',[time(),$network,$uuid,$nameKey,$xuid]);
    lb2_query($pdo,'INSERT INTO mc_codes(code_hash,network_id,server_id,instance,key_hash,uuid,player,name_key,edition,xuid,expires_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$hash,$network,$server,$p['instance'],$caps['key_hash'],$uuid,$name,$nameKey,$edition,$xuid,time()+(int)$caps['code_expiration']]);
    return ['ok'=>true,'protocol'=>2,'expires_in'=>(int)$caps['code_expiration']];
}
function mc_claim(PDO $pdo,int $user,int $server,string $code,string $ip): bool {
    if(!mc_ready($pdo))return false;
    $network=mc_network($server);$pdo->beginTransaction();
    try {
        // Same order as the game API: server key, network, counters, portal user.
        lb2_query($pdo,'SELECT key_hash FROM levelbridge_servers WHERE server_id=?'.lb2_lock($pdo),[$server])->fetch();
        mc_mutex($pdo,$network);
        // Lock the shared IP bucket before the account bucket for consistent ordering across networks.
        $ipOk=mc_limit($pdo,'claim-ip:'.$ip,30);$userOk=mc_limit($pdo,'claim-user:'.$user,10);
        $active=lb2_query($pdo,"SELECT id FROM users WHERE id=? AND status='active'".lb2_lock($pdo),[$user])->fetchColumn();
        $code=strtoupper(trim($code));$row=false;
        if($ipOk&&$userOk&&$active&&preg_match('/^[A-F0-9]{20}$/D',$code)){
            $row=lb2_query($pdo,'SELECT * FROM mc_codes WHERE network_id=? AND server_id=? AND code_hash=? AND expires_at>?'.lb2_lock($pdo),[$network,$server,hash('sha256',$code),time()])->fetch(PDO::FETCH_ASSOC);
        }
        $caps=$row?mc_server_ready($pdo,$server,$row['instance']):false;
        if(!$row||!$caps||!hash_equals($caps['key_hash'],$row['key_hash'])||lb2_query($pdo,'SELECT user_id FROM mc_links WHERE network_id=? AND (user_id=? OR uuid=? OR name_key=? OR xuid=?)',[$network,$user,$row['uuid'],$row['name_key'],$row['xuid']])->fetchColumn()){$pdo->commit();return false;}
        lb2_query($pdo,'INSERT INTO mc_links(network_id,user_id,server_id,uuid,player,name_key,edition,xuid,linked_at) VALUES(?,?,?,?,?,?,?,?,?)',[$network,$user,$server,$row['uuid'],$row['player'],$row['name_key'],$row['edition'],$row['xuid'],time()]);
        $q=lb2_query($pdo,'DELETE FROM mc_codes WHERE code_hash=? AND expires_at>?',[$row['code_hash'],time()]);
        if($q->rowCount()!==1)throw new LogicException('Kod wygasł.');
        $pdo->commit();return true;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function mc_unlink(PDO $pdo,int $user,int $server): void {
    $network=mc_network($server);$pdo->beginTransaction();
    try{
        mc_mutex($pdo,$network);
        $row=lb2_query($pdo,'SELECT * FROM mc_links WHERE network_id=? AND user_id=?'.lb2_lock($pdo),[$network,$user])->fetch(PDO::FETCH_ASSOC);
        if($row){
            require_once __DIR__.'/levelone-giveaways.php';
            if(lhr_ready($pdo))lhr_remove_entries_for_unlink($pdo,$user,$network);
            lb2_query($pdo,'DELETE FROM mc_web_codes WHERE network_id=? AND user_id=?',[$network,$user]);
            lb2_query($pdo,'DELETE FROM mc_codes WHERE network_id=? AND (uuid=? OR name_key=? OR xuid=?)',[$network,$row['uuid'],$row['name_key'],$row['xuid']]);
            lb2_query($pdo,'DELETE FROM mc_links WHERE network_id=? AND user_id=?',[$network,$user]);
            // Prevent the old protocol from restoring a disconnected legacy link.
            foreach(lb2_query($pdo,'SELECT server_id FROM lb2_links WHERE user_id=? AND uuid=?',[$user,$row['uuid']])->fetchAll(PDO::FETCH_COLUMN) as $legacyServer){
                if(mc_network((int)$legacyServer)===$network)lb2_query($pdo,'DELETE FROM lb2_links WHERE server_id=? AND user_id=? AND uuid=?',[(int)$legacyServer,$user,$row['uuid']]);
            }
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function mc_web_server_ready(PDO $pdo,int $server,?string $instance=null): array|false {
    $caps=mc_server_ready($pdo,$server,$instance);return $caps&&(int)$caps['link_version']===4?$caps:false;
}
/** Generate on the website; only its hash is stored. The authenticated game session supplies the Minecraft identity later. */
function mc_web_generate(PDO $pdo,int $user,int $server,string $ip): string {
    if(!mc_ready($pdo))throw new InvalidArgumentException('Linkowanie wymaga aktualizacji.');
    $network=mc_network($server);$pdo->beginTransaction();
    try {
        lb2_query($pdo,'SELECT key_hash FROM levelbridge_servers WHERE server_id=?'.lb2_lock($pdo),[$server])->fetch();mc_mutex($pdo,$network);
        $allowed=mc_limit($pdo,'web-code-ip:'.$ip,30)&&mc_limit($pdo,'web-code-user:'.$user,3);
        $active=lb2_query($pdo,"SELECT id FROM users WHERE id=? AND status='active'".lb2_lock($pdo),[$user])->fetchColumn();$caps=mc_web_server_ready($pdo,$server);
        if(!$allowed||!$active||!$caps){$pdo->commit();throw new InvalidArgumentException('Serwer nie jest gotowy lub przekroczono limit. Sprawdź LevelBridge 1.2.1 i odczekaj minutę.');}
        if(lb2_query($pdo,'SELECT uuid FROM mc_links WHERE network_id=? AND user_id=?',[$network,$user])->fetchColumn()){$pdo->commit();throw new InvalidArgumentException('Twoje konto Minecraft jest już połączone w tej sieci.');}
        $code=strtoupper(bin2hex(random_bytes(10)));lb2_query($pdo,'DELETE FROM mc_web_codes WHERE expires_at<=? OR (network_id=? AND user_id=?)',[time(),$network,$user]);
        lb2_query($pdo,'INSERT INTO mc_web_codes(code_hash,network_id,user_id,server_id,instance,key_hash,expires_at) VALUES(?,?,?,?,?,?,?)',[hash('sha256',$code),$network,$user,$server,$caps['instance'],$caps['key_hash'],time()+(int)$caps['code_expiration']]);
        $pdo->commit();return $code;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
/** Called under the authenticated server key and network mutex in lb2_handle. */
function mc_web_claim(PDO $pdo,array $p): array {
    $error=['ok'=>false,'error'=>'Kod jest nieprawidłowy, wygasł albo konto jest już połączone. Wygeneruj nowy kod na WWW.'];
    if(!mc_ready($pdo))return $error;$server=$p['server_id'];$network=mc_network($server);
    if(!mc_limit($pdo,'web-claim-server:'.$server,30))return $error;
    $caps=mc_web_server_ready($pdo,$server,$p['instance']);$uuid=$p['uuid']??null;$name=$p['player']??null;$edition=$p['edition']??null;$hash=$p['code_hash']??null;$xuid=$p['xuid']??null;
    if(!$caps||($p['auth_source']??null)!=='authme'||!is_string($uuid)||!lb2_uuid($uuid)||!is_string($name)||!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash))return $error;
    if($edition==='java'){if(!preg_match('/^[A-Za-z0-9_]{3,16}$/D',$name)||$xuid!==null)return $error;}
    elseif($edition==='bedrock'){if(!mb_check_encoding($name,'UTF-8')||mb_strlen($name,'UTF-8')<1||mb_strlen($name,'UTF-8')>64||preg_match('/[\p{C}]/u',$name)||!is_string($xuid)||!preg_match('/^[1-9][0-9]{0,19}$/D',$xuid))return $error;}
    else return $error;
    if(!mc_limit($pdo,'web-claim-player:'.$network.':'.$uuid,10))return $error;
    $row=lb2_query($pdo,'SELECT * FROM mc_web_codes WHERE network_id=? AND server_id=? AND code_hash=? AND expires_at>?'.lb2_lock($pdo),[$network,$server,$hash,time()])->fetch(PDO::FETCH_ASSOC);
    if(!$row||$row['instance']!==$p['instance']||!hash_equals($caps['key_hash'],$row['key_hash']))return $error;
    if(!lb2_query($pdo,"SELECT id FROM users WHERE id=? AND status='active'".lb2_lock($pdo),[$row['user_id']])->fetchColumn())return $error;
    $nameKey=mc_name_key($name);if(lb2_query($pdo,'SELECT user_id FROM mc_links WHERE network_id=? AND (user_id=? OR uuid=? OR name_key=? OR xuid=?)',[$network,$row['user_id'],$uuid,$nameKey,$xuid])->fetchColumn())return $error;
    lb2_query($pdo,'INSERT INTO mc_links(network_id,user_id,server_id,uuid,player,name_key,edition,xuid,linked_at) VALUES(?,?,?,?,?,?,?,?,?)',[$network,$row['user_id'],$server,$uuid,$name,$nameKey,$edition,$xuid,time()]);
    lb2_query($pdo,'DELETE FROM mc_web_codes WHERE network_id=? AND user_id=?',[$network,$row['user_id']]);
    lb2_query($pdo,'DELETE FROM mc_codes WHERE network_id=? AND (uuid=? OR name_key=? OR xuid=?)',[$network,$uuid,$nameKey,$xuid]);
    return ['ok'=>true,'protocol'=>2];
}
