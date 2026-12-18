<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_levelfaces (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        image VARCHAR(190) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY user_image (user_id,image),
        KEY gallery_order (user_id,created_at,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("INSERT INTO lgh_levelfaces(user_id,image)
        SELECT id,avatar FROM users WHERE avatar REGEXP '^/uploads/avatars/[A-Za-z0-9._-]+[.](jpg|jpeg|png|gif|webp)$'
        ON DUPLICATE KEY UPDATE image=VALUES(image)");
};
