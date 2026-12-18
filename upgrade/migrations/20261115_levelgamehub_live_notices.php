<?php
declare(strict_types=1);

return static function(PDO $pdo): void {
    foreach([
        'lgh_preferences'=>[
            'reactions'=>'TINYINT(1) NOT NULL DEFAULT 1',
            'forum'=>'TINYINT(1) NOT NULL DEFAULT 1',
            'channel_messages'=>'TINYINT(1) NOT NULL DEFAULT 0',
            'chat_replies'=>'TINYINT(1) NOT NULL DEFAULT 1',
        ],
        'lgh_push_devices'=>[
            'last_status'=>'SMALLINT UNSIGNED DEFAULT NULL',
            'last_attempt_at'=>'DATETIME DEFAULT NULL',
        ],
    ] as $table=>$columns){
        $existing=$pdo->query('SHOW COLUMNS FROM '.$table)->fetchAll(PDO::FETCH_COLUMN);
        foreach($columns as $name=>$type){
            if(!in_array($name,$existing,true))$pdo->exec('ALTER TABLE '.$table.' ADD COLUMN '.$name.' '.$type);
        }
    }
};
