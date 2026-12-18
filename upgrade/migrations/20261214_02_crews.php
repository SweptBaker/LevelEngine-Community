<?php
declare(strict_types=1);
return static function(PDO $pdo):void {
    if (function_exists('setting') && !defined('COMMUNITY_VERSION')) {
        $builds=['1.4.14'=>2026120802,'1.5.0'=>2026121401];
        if(setting('site_profile','')!=='network'||($builds[setting('engine_version','')]??-1)!==(int)setting('release_build','0'))
            throw new RuntimeException('Wymagany LevelGameHub 1.4.14 lub 1.5.0.');
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_crews (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, host_id BIGINT UNSIGNED NOT NULL UNIQUE,
      mode VARCHAR(20) NOT NULL, goal VARCHAR(20) NOT NULL, starts BIGINT NOT NULL, seats TINYINT UNSIGNED NOT NULL,
      INDEX (starts)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_crew_members (
      crew_id BIGINT UNSIGNED NOT NULL, player_id BIGINT UNSIGNED NOT NULL,
      PRIMARY KEY(crew_id,player_id), INDEX(player_id),
      FOREIGN KEY(crew_id) REFERENCES lgh_crews(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
};
