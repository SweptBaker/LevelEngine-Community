<?php
declare(strict_types=1);

return static function(PDO $pdo): void {
    $columns=$pdo->query('SHOW COLUMNS FROM lgh_posts')->fetchAll(PDO::FETCH_COLUMN);
    if(!in_array('shared_topic_id',$columns,true))$pdo->exec('ALTER TABLE lgh_posts ADD COLUMN shared_topic_id BIGINT UNSIGNED NULL');
};
