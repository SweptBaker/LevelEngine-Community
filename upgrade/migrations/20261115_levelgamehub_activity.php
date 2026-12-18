<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $tables = [
        'lgh_events' => "id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, game VARCHAR(16) NOT NULL, description TEXT NOT NULL, location VARCHAR(180) NOT NULL, starts_at BIGINT UNSIGNED NOT NULL, ends_at BIGINT UNSIGNED DEFAULT NULL, capacity INT UNSIGNED DEFAULT NULL, status VARCHAR(16) NOT NULL DEFAULT 'draft', edit_version INT UNSIGNED NOT NULL DEFAULT 1, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, KEY calendar (status,starts_at), KEY game_calendar (game,status,starts_at)",
        'lgh_event_signups' => "event_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (event_id,user_id), KEY my_events (user_id,event_id), CONSTRAINT lgh_signup_event FOREIGN KEY (event_id) REFERENCES lgh_events(id) ON DELETE CASCADE, CONSTRAINT lgh_signup_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
        'lgh_preferences' => "user_id INT UNSIGNED NOT NULL PRIMARY KEY, events TINYINT(1) NOT NULL DEFAULT 1, friends TINYINT(1) NOT NULL DEFAULT 1, comments TINYINT(1) NOT NULL DEFAULT 1, messages TINYINT(1) NOT NULL DEFAULT 1, show_online TINYINT(1) NOT NULL DEFAULT 1, show_activity TINYINT(1) NOT NULL DEFAULT 1, favourite_game VARCHAR(16) NOT NULL DEFAULT '', cover VARCHAR(255) NOT NULL DEFAULT '', dm_policy VARCHAR(16) NOT NULL DEFAULT 'all', CONSTRAINT lgh_preferences_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
        'lgh_notifications' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, kind VARCHAR(24) NOT NULL, target_id BIGINT UNSIGNED NOT NULL, source_id BIGINT UNSIGNED DEFAULT NULL, actor_id INT UNSIGNED DEFAULT NULL, dedupe VARCHAR(100) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, read_at TIMESTAMP NULL DEFAULT NULL, UNIQUE KEY notification_once (user_id,dedupe), KEY notification_box (user_id,id), KEY notification_unread (user_id,read_at,id), KEY notification_message (user_id,actor_id,kind,source_id), CONSTRAINT lgh_notification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT lgh_notification_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL",
        'lgh_channels' => "slug VARCHAR(16) NOT NULL PRIMARY KEY, title VARCHAR(48) NOT NULL, description VARCHAR(220) NOT NULL DEFAULT '', position INT UNSIGNED NOT NULL DEFAULT 0, enabled TINYINT(1) NOT NULL DEFAULT 1, edit_version INT UNSIGNED NOT NULL DEFAULT 1, KEY visible_channels (enabled,position,slug)",
    ];
    foreach ($tables as $name => $columns) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS $name ($columns) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $columns=['lgh_reports'=>['evidence'=>'TEXT NULL'],'lgh_posts'=>['pinned'=>'TINYINT(1) NOT NULL DEFAULT 0'],'lgh_messages'=>['reply_to'=>'BIGINT UNSIGNED DEFAULT NULL','client_key'=>'CHAR(32) DEFAULT NULL']];
    $exists=$pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
    foreach($columns as $table=>$fields)foreach($fields as $field=>$definition){$exists->execute([$table,$field]);if(!$exists->fetchColumn())$pdo->exec("ALTER TABLE $table ADD COLUMN $field $definition");}
    $index=$pdo->query("SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lgh_messages' AND INDEX_NAME='lgh_chat_request' LIMIT 1");
    if(!$index->fetchColumn())$pdo->exec('CREATE UNIQUE INDEX lgh_chat_request ON lgh_messages(sender_id,client_key)');
    $channel=$pdo->prepare('INSERT IGNORE INTO lgh_channels(slug,title,position) VALUES(?,?,?)');
    foreach([['general','Ogólny',10],['minecraft','Minecraft',20],['mta','MTA',30]] as $entry)$channel->execute($entry);
};
