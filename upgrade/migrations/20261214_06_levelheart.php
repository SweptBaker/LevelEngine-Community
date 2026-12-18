<?php
declare(strict_types=1);
return static function(PDO $pdo):void{
    if(!defined('COMMUNITY_VERSION') && (setting('site_profile','')!=='network' ||
        setting('engine_version','')!=='1.5.4' || (int)setting('release_build','0')!==2026121405)){
        throw new RuntimeException('LevelHeart wymaga LevelGameHub 1.5.4 (2026121405).');
    }
    $options=' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_heart_badges (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(32) NULL UNIQUE, campaign_id INT UNSIGNED NULL UNIQUE,
        goal SMALLINT UNSIGNED NULL UNIQUE, title VARCHAR(72) NOT NULL,
        description VARCHAR(220) NOT NULL, icon VARCHAR(20) NOT NULL,
        revision INT UNSIGNED NOT NULL DEFAULT 1,
        FOREIGN KEY (campaign_id) REFERENCES lgh_campaigns(id) ON DELETE RESTRICT
    )".$options);
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_heart_awards (
        user_id INT UNSIGNED NOT NULL, badge_id INT UNSIGNED NOT NULL,
        earned BIGINT UNSIGNED NOT NULL, pin TINYINT UNSIGNED NULL,
        PRIMARY KEY(user_id,badge_id), UNIQUE KEY user_pin(user_id,pin),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (badge_id) REFERENCES lgh_heart_badges(id) ON DELETE RESTRICT
    )".$options);
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_heart_profiles (
        user_id INT UNSIGNED PRIMARY KEY, show_all TINYINT UNSIGNED NOT NULL DEFAULT 0,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )".$options);
    $q=$pdo->prepare("INSERT INTO lgh_heart_badges(code,campaign_id,goal,title,description,icon)
        VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id");
    foreach([
        ['first',null,1,'Pierwszy Dobry Uczynek','Za pierwszą wspólną akcję społeczności.','sprout'],
        ['help',null,3,'Pomocna Dłoń','Za udział w 3 różnych akcjach LevelHeart.','hand'],
        ['hero',null,5,'Bohater Społeczności','Za udział w 5 różnych akcjach LevelHeart.','hero'],
        ['legend',null,10,'Legenda LevelHeart','Za udział w 10 różnych akcjach LevelHeart.','crown']
    ] as $row)$q->execute($row);
};
