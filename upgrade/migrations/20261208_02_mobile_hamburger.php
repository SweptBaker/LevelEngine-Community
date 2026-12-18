<?php
declare(strict_types=1);
return static function(PDO $pdo): void {
    $sources=['1.4.8'=>2026112804,'1.4.9'=>2026120701,'1.4.10'=>2026120702,'1.4.11'=>2026120703,'1.4.12'=>2026120704,'1.4.13'=>2026120801];$from=setting('engine_version','');
    if(!isset($sources[$from])||(int)setting('release_build','0')!==$sources[$from])throw new RuntimeException('Wymagana wersja od 1.4.8 do 1.4.13 z właściwym buildem.');
    require_once up_root().'/lib/levelbridge-v2.php';lb2_install($pdo);
    // UM runs migrations before copying PHP files. Keep this schema independent of already loaded old functions.
    $mysql=$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';$tail=$mysql?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin':'';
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
    $q=static function(string $sql,array $args=[])use($pdo):PDOStatement{$s=$pdo->prepare($sql);$s->execute($args);return $s;};
    if(!$q("SELECT value FROM mc_meta WHERE name='legacy-v2'")->fetchColumn()){
        $pdo->beginTransaction();
        try{
            foreach($q('SELECT * FROM lb2_links ORDER BY linked_at DESC,server_id')->fetchAll(PDO::FETCH_ASSOC) as $row){
                $map=cfg('minecraft_networks',[]);$network=(string)($map[(int)$row['server_id']]??'community');if(!preg_match('/^[a-z0-9_-]{1,40}$/D',$network))throw new RuntimeException('Nieprawidłowa sieć.');
                $insert=$mysql?'INSERT IGNORE':'INSERT OR IGNORE';$q($insert.' INTO mc_networks(network_id) VALUES(?)',[$network]);$q('SELECT network_id FROM mc_networks WHERE network_id=?'.($mysql?' FOR UPDATE':''),[$network])->fetch();
                $old=$q('SELECT * FROM mc_links WHERE network_id=? AND user_id=?',[$network,$row['user_id']])->fetch(PDO::FETCH_ASSOC);if($old&&$old['uuid']===strtolower($row['uuid']))continue;
                $q('INSERT INTO mc_links(network_id,user_id,server_id,uuid,player,name_key,edition,xuid,linked_at) VALUES(?,?,?,?,?,?,?,?,?)',[$network,$row['user_id'],$row['server_id'],strtolower($row['uuid']),$row['player'],hash('sha256',mb_strtolower($row['player'],'UTF-8')),'legacy',null,$row['linked_at']]);
            }
            $q("INSERT INTO mc_meta(name,value) VALUES('legacy-v2',1)");$pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw new RuntimeException('Konflikt dotychczasowych powiązań kont. Stare powiązania pozostają zachowane.',0,$e);}
    }
    foreach([
        'lhr_draws'=>'id VARCHAR(32) PRIMARY KEY,request_key VARCHAR(32) NOT NULL UNIQUE,title VARCHAR(120) NOT NULL,server_id INTEGER NOT NULL,winner_count INTEGER NOT NULL,key_count INTEGER NOT NULL,ends_at BIGINT NOT NULL,status VARCHAR(12) NOT NULL,created_by INTEGER NOT NULL,created_at BIGINT NOT NULL,drawn_at BIGINT NULL',
        'lhr_entries'=>'draw_id VARCHAR(32) NOT NULL,user_id INTEGER NOT NULL,uuid VARCHAR(36) NOT NULL,joined_at BIGINT NOT NULL,PRIMARY KEY(draw_id,user_id),UNIQUE(draw_id,uuid)',
        'lhr_awards'=>'id VARCHAR(32) PRIMARY KEY,draw_id VARCHAR(32) NOT NULL,user_id INTEGER NOT NULL,server_id INTEGER NOT NULL,uuid VARCHAR(36) NOT NULL,key_count INTEGER NOT NULL,state VARCHAR(12) NOT NULL,created_at BIGINT NOT NULL,delivered_at BIGINT NULL,UNIQUE(draw_id,uuid)',
        'lhr_consumers'=>'server_id INTEGER PRIMARY KEY,instance VARCHAR(36) NOT NULL,last_seen BIGINT NOT NULL',
        'lhr_auto_schedule'=>'id INTEGER PRIMARY KEY,enabled INTEGER NOT NULL,server_id INTEGER NOT NULL,time_of_day VARCHAR(5) NOT NULL,draw_id VARCHAR(32) NOT NULL,next_run_at BIGINT NOT NULL,last_run_at BIGINT NOT NULL,created_by INTEGER NOT NULL,config_revision INTEGER NOT NULL'
    ] as $table=>$columns)$pdo->exec("CREATE TABLE IF NOT EXISTS $table ($columns)$tail");
    $insert=$mysql?'INSERT IGNORE':'INSERT OR IGNORE';$pdo->exec("$insert INTO lhr_auto_schedule VALUES(1,0,4,'15:00','',0,0,0,0)");$pdo->exec("$insert INTO lhr_auto_schedule VALUES(2,0,1,'15:00','',0,0,0,0)");
};
