<?php
declare(strict_types=1);

return static function(PDO $pdo): void {
    foreach(['lgh_posts'=>'quoted_post_id','lgh_comments'=>'quoted_comment_id'] as $table=>$column){
        $columns=$pdo->query('SHOW COLUMNS FROM '.$table)->fetchAll(PDO::FETCH_COLUMN);
        if(!in_array($column,$columns,true))$pdo->exec('ALTER TABLE '.$table.' ADD COLUMN '.$column.' BIGINT UNSIGNED NULL');
    }
};
