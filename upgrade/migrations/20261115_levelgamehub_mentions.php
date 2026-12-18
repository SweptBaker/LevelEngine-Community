<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $column=$pdo->query("SHOW COLUMNS FROM lgh_preferences LIKE 'mentions'")->fetchColumn();
    if(!$column)$pdo->exec('ALTER TABLE lgh_preferences ADD COLUMN mentions TINYINT(1) NOT NULL DEFAULT 1');
};
