<?php
declare(strict_types=1);
return static function(PDO $pdo):void {
 $s=$pdo->prepare('INSERT IGNORE INTO settings(setting_key,setting_value) VALUES(?,?)');foreach(['forum_title'=>'Forum LevelGame','forum_intro'=>'Jedna sieć. Wiele gier. Twoja społeczność.','forum_notice'=>'','forum_readonly'=>'0','forum_per_page'=>'20'] as $k=>$v)$s->execute([$k,$v]);
 $pdo->prepare("INSERT INTO settings(setting_key,setting_value) VALUES('forum_version','1.1.0') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)")->execute();
};
