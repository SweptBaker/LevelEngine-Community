<?php
declare(strict_types=1);
return static function(PDO $pdo): void {
 $q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');
 $q->execute(['site_profile']);if($q->fetchColumn()!=='network')throw new RuntimeException('Ta paczka jest wyłącznie dla LevelEngine Network (główna strona).');
 $q->execute(['engine_version']);if(!in_array($q->fetchColumn(),['1.1.0','1.2.0','1.2.1'],true))throw new RuntimeException('Wymagany Network 1.1.0.');
 $col=$pdo->query("SHOW COLUMNS FROM roles LIKE 'forum_rank_image'")->fetch();if(!$col)$pdo->exec('ALTER TABLE roles ADD COLUMN forum_rank_image VARCHAR(255) NULL');
 $ddl=[
 "CREATE TABLE IF NOT EXISTS lf_categories (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,position INT NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
 "CREATE TABLE IF NOT EXISTS lf_boards (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,category_id INT UNSIGNED NOT NULL,name VARCHAR(100) NOT NULL,description VARCHAR(500) NOT NULL DEFAULT '',position INT NOT NULL DEFAULT 0,staff_only TINYINT NOT NULL DEFAULT 0,posting_locked TINYINT NOT NULL DEFAULT 0,FOREIGN KEY(category_id) REFERENCES lf_categories(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
 "CREATE TABLE IF NOT EXISTS lf_topics (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,board_id INT UNSIGNED NOT NULL,user_id INT UNSIGNED NULL,title VARCHAR(160) NOT NULL,pinned TINYINT NOT NULL DEFAULT 0,locked TINYINT NOT NULL DEFAULT 0,deleted TINYINT NOT NULL DEFAULT 0,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(board_id) REFERENCES lf_boards(id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,INDEX lf_board_order(board_id,deleted,pinned,updated_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
 "CREATE TABLE IF NOT EXISTS lf_posts (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,topic_id INT UNSIGNED NOT NULL,user_id INT UNSIGNED NULL,body TEXT NOT NULL,deleted TINYINT NOT NULL DEFAULT 0,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,edited_at DATETIME NULL,FOREIGN KEY(topic_id) REFERENCES lf_topics(id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,INDEX lf_topic_posts(topic_id,deleted,id),INDEX lf_user_posts(user_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
 "CREATE TABLE IF NOT EXISTS lf_reports (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,post_id INT UNSIGNED NOT NULL,user_id INT UNSIGNED NULL,reason VARCHAR(500) NOT NULL,resolved TINYINT NOT NULL DEFAULT 0,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(post_id) REFERENCES lf_posts(id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,INDEX lf_open_reports(resolved,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
 "CREATE TABLE IF NOT EXISTS lf_reads (user_id INT UNSIGNED NOT NULL,topic_id INT UNSIGNED NOT NULL,last_post_id INT UNSIGNED NOT NULL DEFAULT 0,PRIMARY KEY(user_id,topic_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(topic_id) REFERENCES lf_topics(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
 ];foreach($ddl as $sql)$pdo->exec($sql);
 if(!defined('COMMUNITY_VERSION')&&!(int)$pdo->query('SELECT COUNT(*) FROM lf_boards')->fetchColumn()){
  $pdo->exec("INSERT INTO lf_categories(name,position) VALUES('LevelGame — społeczność',10),('Strefy gier',20)");
  $cats=$pdo->query('SELECT id FROM lf_categories ORDER BY position,id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
  $s=$pdo->prepare('INSERT INTO lf_boards(category_id,name,description,position,posting_locked) VALUES(?,?,?,?,?)');
  foreach([[$cats[0],'Ogłoszenia','Informacje od ekipy LevelGame.',10,1],[$cats[0],'Społeczność','Rozmowy, przywitania i wspólne granie.',20,0],[$cats[1],'Minecraft','Dyskusje o LevelGameMC.',30,0],[$cats[1],'Multi Theft Auto','Dyskusje o LevelGameMTA.',40,0],[$cats[0],'Pomoc i propozycje','Pytania, pomysły i zgłoszenia błędów.',50,0]] as $row)$s->execute($row);
 }
 $s=$pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');$s->execute(['forum_version','1.0.0']);
 foreach([1=>'head',2=>'admin',3=>'moderator',4=>'player'] as $id=>$slug)$pdo->prepare("UPDATE roles SET forum_rank_image=? WHERE id=? AND (forum_rank_image IS NULL OR forum_rank_image='')")->execute(['/assets/ranks/'.$slug.'.svg',$id]);
 foreach([2,3] as $role){$r=$pdo->query('SELECT permissions FROM roles WHERE id='.$role)->fetchColumn();if($r!==false){$permissions=json_decode($r,true)?:[];$permissions['moderate_forum']=true;if($role===2)$permissions['manage_forum']=true;$pdo->prepare('UPDATE roles SET permissions=? WHERE id=?')->execute([json_encode($permissions),$role]);}}
};
