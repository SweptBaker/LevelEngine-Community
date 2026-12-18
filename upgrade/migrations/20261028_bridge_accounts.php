<?php
declare(strict_types=1);
return static function(PDO $pdo):void {
 $q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute(['site_profile']);if($q->fetchColumn()!=='network')throw new RuntimeException('Paczka dotyczy głównego portalu Network.');$q->execute(['engine_version']);if(!in_array($q->fetchColumn(),['1.1.0','1.2.0','1.2.1'],true))throw new RuntimeException('Wymagany Network 1.1.0–1.2.1.');
 // The UM runs migrations before copying files. This loader is also present in the source release.
 if(!function_exists('lb2_install'))require_once dirname(__DIR__,2).'/lib/levelbridge-v2.php';lb2_install($pdo);
 $q=$pdo->prepare("INSERT IGNORE INTO settings(setting_key,setting_value) VALUES('smtp_enabled',?)");$host=$pdo->query("SELECT setting_value FROM settings WHERE setting_key='smtp_host'")->fetchColumn();$q->execute([$host?'1':'0']);
};
