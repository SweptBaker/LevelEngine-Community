<?php
declare(strict_types=1);
return static function(PDO $pdo):void {
 $q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute(['site_profile']);if($q->fetchColumn()!=='network')throw new RuntimeException('Ta aktualizacja jest tylko dla głównej strony Network.');
 $q->execute(['engine_version']);if(!in_array($q->fetchColumn(),['1.1.0','1.2.0','1.2.1'],true))throw new RuntimeException('Wymagany Network 1.1.0 lub 1.2.0.');
};
