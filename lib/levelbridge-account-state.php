<?php
declare(strict_types=1);
require_once __DIR__.'/levelbridge-v2.php';
/** Derive readiness from the authenticated capability heartbeat, not the status feed. */
function lb2_account_state(array $s,?int $now=null):array {
 $now??=time();
 if(!(int)$s['enabled'])return ['ready'=>false,'state'=>'disabled','label'=>'Serwer wyłączony w portalu','hint'=>'Włącz ten serwer w PA → Serwery.'];
 if(!(int)$s['bridge_configured'])return ['ready'=>false,'state'=>'key','label'=>'Brak konfiguracji LevelBridge','hint'=>'Skonfiguruj LevelBridge dla tego serwera w PA → Serwery.'];
 if(!(int)$s['schema_ready'])return ['ready'=>false,'state'=>'schema','label'=>'Brak tabel łączenia kont','hint'=>'Przygotuj tabele w centrum LevelBridge lub zainstaluj aktualizację przez UM.'];
 if($s['account_seen']===null)return ['ready'=>false,'state'=>'no_sync','label'=>'Brak synchronizacji łączenia kont','hint'=>'Sam status serwera nie wystarcza. Sprawdź LevelBridge 1.2.1, adres głównego portalu i wynik /levelbridge doctor.'];
 if((int)$s['account_seen']<$now-75||(int)$s['account_seen']>$now+5)return ['ready'=>false,'state'=>'stale','label'=>'Brak aktualnej synchronizacji','hint'=>'Sprawdź połączenie rozszerzenia LevelBridge; uruchom /levelbridge sync i /levelbridge doctor.'];
 if((int)($s['link_version']??0)!==4)return ['ready'=>false,'state'=>'upgrade','label'=>'Wymagany LevelBridge 1.2.1','hint'=>'Pobierz plugin z tego panelu i zaktualizuj go na serwerze.'];
 if(!(int)$s['links_enabled'])return ['ready'=>false,'state'=>'off','label'=>'Łączenie kont wyłączone w pluginie','hint'=>'Ustaw account-linking.enabled: true w plugins/LevelBridge/config.yml i sprawdź /levelbridge doctor.'];
 return ['ready'=>true,'state'=>'ready','label'=>'Gotowy do połączenia','hint'=>'Wygeneruj kod na WWW, potem wklej /link KOD w grze po zalogowaniu w AuthMe.'];
}
function lb2_account_servers(PDO $pdo,bool $all=false):array {
 $ready=lb2_ready($pdo)&&mc_ready($pdo);
 $fields=$ready?'b.last_seen account_seen,b.links_enabled,c.link_version,1 schema_ready':'NULL account_seen,0 links_enabled,0 link_version,0 schema_ready';
 $sql='SELECT s.id,s.name,s.game_key,s.enabled,CASE WHEN k.server_id IS NULL THEN 0 ELSE 1 END bridge_configured,k.last_seen status_seen,'.$fields.' FROM servers s LEFT JOIN levelbridge_servers k ON k.server_id=s.id '.($ready?'LEFT JOIN lb2_servers b ON b.server_id=s.id LEFT JOIN mc_capabilities c ON c.server_id=s.id ':'')."WHERE s.game_key='minecraft'".($all?'':' AND s.enabled=1').' ORDER BY s.sort_order,s.id';
 $rows=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);foreach($rows as &$s)$s+=lb2_account_state($s);unset($s);return $rows;
}
