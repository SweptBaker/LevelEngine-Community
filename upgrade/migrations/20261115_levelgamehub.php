<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $tables = [
        'lgh_posts' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, category VARCHAR(16) NOT NULL, body TEXT NOT NULL, image VARCHAR(255) DEFAULT NULL, hidden TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY feed (hidden,id), KEY category_feed (category,hidden,id), KEY author_posts (user_id,id)",
        'lgh_comments' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, post_id BIGINT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, body TEXT NOT NULL, hidden TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY replies (post_id,hidden,id)",
        'lgh_reactions' => "post_id BIGINT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, PRIMARY KEY (post_id,user_id)",
        'lgh_friends' => "low_id INT UNSIGNED NOT NULL, high_id INT UNSIGNED NOT NULL, requester_id INT UNSIGNED NOT NULL, accepted TINYINT(1) NOT NULL DEFAULT 0, PRIMARY KEY (low_id,high_id), KEY high_user (high_id,accepted)",
        'lgh_blocks' => "user_id INT UNSIGNED NOT NULL, peer_id INT UNSIGNED NOT NULL, PRIMARY KEY (user_id,peer_id)",
        'lgh_presence' => "user_id INT UNSIGNED NOT NULL PRIMARY KEY, last_seen BIGINT UNSIGNED NOT NULL",
        'lgh_messages' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, channel VARCHAR(16) NOT NULL, sender_id INT UNSIGNED NOT NULL, recipient_id INT UNSIGNED DEFAULT NULL, body TEXT NOT NULL, hidden TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY channel_messages (channel,recipient_id,hidden,id), KEY outgoing (sender_id,recipient_id,id), KEY incoming (recipient_id,sender_id,id)",
        'lgh_reads' => "user_id INT UNSIGNED NOT NULL, peer_id INT UNSIGNED NOT NULL, last_id BIGINT UNSIGNED NOT NULL, PRIMARY KEY (user_id,peer_id)",
        'lgh_reports' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, kind VARCHAR(16) NOT NULL, item_id BIGINT UNSIGNED NOT NULL, reason VARCHAR(300) NOT NULL, resolved TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY once_per_user (user_id,kind,item_id), KEY pending (resolved,id)",
    ];
    foreach ($tables as $name => $columns) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS $name ($columns) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
};
