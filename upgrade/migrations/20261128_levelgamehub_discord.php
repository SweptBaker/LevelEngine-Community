<?php
declare(strict_types=1);
return static function(PDO $pdo): void {
    if(!$pdo->query("SHOW TABLES LIKE 'lgh_posts'")->fetchColumn())throw new RuntimeException('Ta aktualizacja wymaga LevelGameHub 1.4.4.');
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_discord_messages (
        post_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
        webhook TEXT NOT NULL,
        message_id VARCHAR(20) NULL,
        payload_hash CHAR(64) NULL,
        state VARCHAR(16) NOT NULL DEFAULT 'pending',
        attempts INT UNSIGNED NOT NULL DEFAULT 0,
        last_error VARCHAR(255) NULL,
        next_check_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY due_messages(state,next_check_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $q=$pdo->prepare('INSERT IGNORE INTO settings(setting_key,setting_value) VALUES(?,?)');
    foreach(['lgh_discord_enabled'=>'0','lgh_discord_images'=>'1'] as $key=>$value)$q->execute([$key,$value]);
};
