<?php
declare(strict_types=1);

return static function(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_push_devices (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        device_hash CHAR(64) CHARACTER SET ascii NOT NULL,
        endpoint_hash CHAR(64) CHARACTER SET ascii NOT NULL,
        endpoint TEXT NOT NULL,
        client_key VARCHAR(90) CHARACTER SET ascii NOT NULL,
        auth_key VARCHAR(24) CHARACTER SET ascii NOT NULL,
        start_id BIGINT UNSIGNED NOT NULL,
        consent_source ENUM('register','profile') NOT NULL,
        consent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY push_device (device_hash),
        UNIQUE KEY push_endpoint (endpoint_hash),
        KEY push_user (user_id,id),
        CONSTRAINT lgh_push_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_push_deliveries (
        device_id BIGINT UNSIGNED NOT NULL,
        notice_id BIGINT UNSIGNED NOT NULL,
        sent TINYINT(1) NOT NULL DEFAULT 0,
        attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        retry_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (device_id,notice_id),
        KEY push_delivery_notice (notice_id),
        CONSTRAINT lgh_push_delivery_device FOREIGN KEY (device_id) REFERENCES lgh_push_devices(id) ON DELETE CASCADE,
        CONSTRAINT lgh_push_delivery_notice FOREIGN KEY (notice_id) REFERENCES lgh_notifications(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
