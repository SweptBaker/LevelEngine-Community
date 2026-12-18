<?php
declare(strict_types=1);
return static function(PDO $pdo): void {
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
};
