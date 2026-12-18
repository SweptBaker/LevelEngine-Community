<?php
declare(strict_types=1);
return static function(PDO $pdo):void{
    if(setting('site_profile','')!=='network'||setting('engine_version','')!=='1.6.0'||(int)setting('release_build','0')!==2026121406)
        throw new RuntimeException('Odznaki graczy wymagają LevelGameHub 1.6.0 (build 2026121406).');
    $options=' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_game_badges (
        code VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
        title VARCHAR(72) NOT NULL, criteria VARCHAR(220) NOT NULL,
        game_mode VARCHAR(20) NOT NULL, is_featured TINYINT UNSIGNED NOT NULL DEFAULT 0,
        available TINYINT UNSIGNED NOT NULL DEFAULT 1, sort_order SMALLINT UNSIGNED NOT NULL,
        icon_path VARCHAR(128) NULL, revision INT UNSIGNED NOT NULL DEFAULT 1
    )".$options);
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_game_badge_awards (
        user_id INT UNSIGNED NOT NULL,
        badge_code VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        awarded_at BIGINT UNSIGNED NOT NULL, awarded_by INT UNSIGNED NULL,
        PRIMARY KEY(user_id,badge_code),
        FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY(awarded_by) REFERENCES users(id) ON DELETE SET NULL,
        FOREIGN KEY(badge_code) REFERENCES lgh_game_badges(code) ON DELETE RESTRICT
    )".$options);
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_game_badge_profiles (
        user_id INT UNSIGNED PRIMARY KEY, is_public TINYINT UNSIGNED NOT NULL DEFAULT 0,
        FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
    )".$options);
    if(defined('COMMUNITY_VERSION'))return; // Do not seed network-specific game quests.
    $query=$pdo->prepare('INSERT INTO lgh_game_badges(code,title,criteria,game_mode,is_featured,sort_order)
        VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE code=code');
    foreach([
        ['zimowy-odkrywca','Zimowy Odkrywca','Znajdź 3 prezenty na Lobby i ukończ rundę curlingu u Hanki. Nie musisz trafić w tarczę.','lobby',1,10],
        ['mistrz-lodu','Mistrz Lodu','Zatrzymaj kamień nie dalej niż 1 m od środka tarczy u Hanki.','lobby',0,20],
        ['duet-kotlowni','Duet Kotłowni','Ukończ grę u Bruna w obu rolach: przeczytaj kolejność i obsłuż zawory.','lobby',0,30],
        ['budowniczy-levelgame','Budowniczy LevelGame','Pokaż swoją działkę z Survivalu we wpisie na LevelFeedzie.','survival',0,40],
        ['od-jednego-bloku','Od Jednego Bloku','Pokaż swoją wyspę z OneBlocka we wpisie na LevelFeedzie.','oneblock',0,50]
    ] as $row)$query->execute($row);
};
