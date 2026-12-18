<?php
declare(strict_types=1);

return static function(PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS sso_identities (
        subject CHAR(36) NOT NULL PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_sso_local_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $columns=$pdo->query('SHOW COLUMNS FROM sso_identities')->fetchAll(PDO::FETCH_COLUMN);
    foreach([
        'id_email'=>'VARCHAR(190) NULL',
        'id_email_verified'=>'TINYINT(1) NULL',
        'id_email_synced_at'=>'DATETIME NULL',
    ] as $name=>$sql){
        if(!in_array($name,$columns,true))$pdo->exec('ALTER TABLE sso_identities ADD COLUMN '.$name.' '.$sql);
    }
};
