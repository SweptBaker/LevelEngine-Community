<?php
declare(strict_types=1);

return static function(PDO $pdo): void {
    if(!$pdo->query("SHOW COLUMNS FROM lgh_preferences LIKE 'playing_games'")->fetchColumn()){
        $pdo->exec("ALTER TABLE lgh_preferences ADD COLUMN playing_games VARCHAR(180) NOT NULL DEFAULT ''");
    }
    $pdo->prepare("INSERT IGNORE INTO roles(name,color,badge,can_access_admin,is_system,permissions)
        VALUES('Ekipa','#55a8ff','',0,0,'{}')")->execute();
    $pdo->prepare("UPDATE roles SET forum_rank_image=? WHERE name='Ekipa'
        AND (forum_rank_image IS NULL OR forum_rank_image='' OR forum_rank_image='/assets/ranks/player.svg')")
        ->execute(['/assets/ranks/ekipa.png']);
};
