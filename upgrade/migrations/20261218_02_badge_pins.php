<?php
declare(strict_types=1);
return static function(PDO $pdo):void{
    $installed=[(string)setting('engine_version',''),(int)setting('release_build','0')];
    if(setting('site_profile','')!=='network'||!in_array($installed,[['1.6.0',2026121406],['1.6.1',2026121801]],true))
        throw new RuntimeException('Ta aktualizacja wymaga sieciowego LevelGameHub 1.6.0 lub 1.6.1.');
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_game_badge_pins (
        user_id INT UNSIGNED PRIMARY KEY,
        badge_code VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        INDEX (user_id,badge_code),
        FOREIGN KEY(user_id,badge_code) REFERENCES lgh_game_badge_awards(user_id,badge_code) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // A manually added badge with this name keeps its icon, ID and awards.
    $lookup=$pdo->prepare("SELECT code FROM lgh_game_badges WHERE title=? AND code LIKE 'custom-%' ORDER BY code LIMIT 2");
    $lookup->execute(['Od samego początku']);
    $existing=$lookup->fetchAll(PDO::FETCH_COLUMN);
    if($existing){
        if(count($existing)===1){
            $update=$pdo->prepare("UPDATE lgh_game_badges SET game_mode='community',is_featured=1,sort_order=0,revision=revision+1 WHERE code=? AND is_featured=0");
            $update->execute([$existing[0]]);
        }
        return;
    }
    if(defined('COMMUNITY_VERSION'))return;
    $insert=$pdo->prepare("INSERT INTO lgh_game_badges(code,title,criteria,game_mode,is_featured,sort_order) VALUES(?,?,?,?,1,0) ON DUPLICATE KEY UPDATE code=code");
    $insert->execute(['od-samego-poczatku','Od samego początku','Dla graczy, którzy byli z nami od pierwszych dni LevelGame.pl i razem z nami rozkręcali serwer.','community']);
};
