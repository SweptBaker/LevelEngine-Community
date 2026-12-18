<?php
declare(strict_types=1);
return static function(PDO $pdo): void {
    if(setting('engine_version','')!=='1.4.8'||(int)setting('release_build','0')!==2026112804)throw new RuntimeException('Ta aktualizacja wymaga LevelGameHub 1.4.8, build 2026112804.');
    require_once up_root().'/lib/levelbridge-v2.php';
    lb2_install($pdo);
    require_once dirname(__DIR__,2).'/lib/levelone-giveaways.php';
    lhr_install($pdo);
};
