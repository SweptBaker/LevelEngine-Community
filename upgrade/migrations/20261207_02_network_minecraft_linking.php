<?php
declare(strict_types=1);
return static function(PDO $pdo): void {
    $from=setting('engine_version','');$build=(int)setting('release_build','0');
    if(!($from==='1.4.8'&&$build===2026112804)&&!($from==='1.4.9'&&$build===2026120701))throw new RuntimeException('Wymagana wersja 1.4.8 build 2026112804 albo 1.4.9 build 2026120701.');
    require_once up_root().'/lib/levelbridge-v2.php';lb2_install($pdo);
    require_once dirname(__DIR__,2).'/lib/minecraft-linking.php';mc_install($pdo);
    require_once dirname(__DIR__,2).'/lib/levelone-giveaways.php';lhr_install($pdo);
};
