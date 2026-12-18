<?php
declare(strict_types=1);
return static function(PDO $pdo):void{
    if(!defined('COMMUNITY_VERSION')){
        $builds=['1.4.14'=>2026120802,'1.5.0'=>2026121401,'1.5.1'=>2026121402];
        if(setting('site_profile','')!=='network'||($builds[setting('engine_version','')]??-1)!==(int)setting('release_build','0'))
            throw new RuntimeException('Wymagany LevelGameHub 1.4.14, 1.5.0 lub 1.5.1.');
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_campaigns (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(72) NOT NULL,
        description VARCHAR(220) NOT NULL, url VARCHAR(600) NOT NULL, cta VARCHAR(36) NOT NULL,
        palette VARCHAR(12) NOT NULL, stage VARCHAR(12) NOT NULL, priority SMALLINT UNSIGNED NOT NULL,
        show_from BIGINT NULL, hide_at BIGINT NULL, revision INT UNSIGNED NOT NULL DEFAULT 1,
        seed_key VARCHAR(60) NULL UNIQUE, INDEX campaign_order(priority,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
