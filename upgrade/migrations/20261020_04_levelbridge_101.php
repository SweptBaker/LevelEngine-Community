<?php
declare(strict_types=1);
return static function(PDO $pdo): void {
 $q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute(['release_build']);
 if(!in_array((int)$q->fetchColumn(),[2026101601,2026102001,2026102002,2026102003],true))throw new RuntimeException('Paczka wymaga LevelEngine 1.0.0 FINAL.');
 $q->execute(['suite_schema']);if($q->fetchColumn()!=='10')throw new RuntimeException('Najpierw zainstaluj wydanie FINAL.');
 require_once dirname(__DIR__,2).'/lib/levelbridge-v2.php';lb2_install($pdo);
 if(!lb2_ready($pdo))throw new RuntimeException('Niekompletna migracja LevelBridge.');
 $save=$pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
 $save->execute(['levelbridge_version','1.1.1']);$save->execute(['levelbridge_protocol','2']);
};
