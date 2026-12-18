<?php
declare(strict_types=1);
function install_network_extensions(PDO $pdo):void {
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
    $pdo->exec("CREATE TABLE IF NOT EXISTS le_remember_logins (
        selector CHAR(32) NOT NULL PRIMARY KEY,
        validator_hash CHAR(64) NOT NULL,
        previous_hash CHAR(64) NULL,
        previous_until DATETIME NULL,
        user_id INT UNSIGNED NOT NULL,
        session_version INT UNSIGNED NOT NULL,
        sso_session LONGTEXT NULL,
        expires_at DATETIME NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_used_at DATETIME NULL,
        KEY user_tokens(user_id),KEY expiry(expires_at),
        CONSTRAINT remember_local_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_discord_youtube_cache (
        video_id CHAR(11) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
        title VARCHAR(512) NULL,
        expires_at DATETIME NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY expiry(expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    require_once __DIR__.'/../lib/levelone-giveaways.php';
    lhr_install($pdo);
}
