<?php
declare(strict_types=1);
return static function(PDO $pdo):void{
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_saves (
        user_id BIGINT UNSIGNED NOT NULL,post_id BIGINT UNSIGNED NOT NULL,
        PRIMARY KEY(user_id,post_id),INDEX(post_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
};
