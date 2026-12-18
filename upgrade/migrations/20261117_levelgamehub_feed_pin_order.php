<?php
declare(strict_types=1);

return static function(PDO $pdo): void {
    $columns=$pdo->query('SHOW COLUMNS FROM lgh_posts')->fetchAll(PDO::FETCH_COLUMN);
    if(!in_array('pinned_at',$columns,true))$pdo->exec('ALTER TABLE lgh_posts ADD COLUMN pinned_at DATETIME(6) NULL');
};
