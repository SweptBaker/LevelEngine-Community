<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_adminchat_messages (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        author_id INT UNSIGNED NULL,
        body VARCHAR(1500) NOT NULL,
        sent_at BIGINT UNSIGNED NOT NULL,
        CONSTRAINT fk_lgh_adminchat_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
