<?php
declare(strict_types=1);
return static function(PDO $pdo):void {
    $q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute(['site_profile']);
    if($q->fetchColumn()!=='network')throw new RuntimeException('Paczka jest przeznaczona dla HUB-a Network 1.4.6/1.4.7.');
    $root=function_exists('up_root')?up_root():dirname(__DIR__,2);
    $accepted=json_decode(<<<'JSON'
{
  "lib/bootstrap.php": [
    "dad2fa682dc5eba1ad26d35dcc8a08ee283d7382bc904c16e36415f2a6a192a3",
    "8f818624b753a4ef7c7c715ddb4c1888506d5a01b8e3e22315412e5a13429094",
    "7ba3703fef047c41f28e24b13b86684ef1ed9f798db59303887b84052568604e"
  ],
  "lib/levelgamehub-discord.php": [
    "36e079bd286e83b277c148112f869d03340868e6a59f8c752b3d72a1a581ca58",
    "cea25d1eb69cf97759db46338caadbe153939c9c3b47e34ebb0ed22cc096ff23",
    "c6416c18271e98f114c20050b5685259f306483774fee49cc6f37d36c7fd1dac"
  ],
  "lib/levelgamehub-discord-youtube.php": [
    "ee3e0520b743a4505a4e35b6aad54a487639d1878313d9d6c17a4d8a306daf70"
  ]
}
JSON,true,512,JSON_THROW_ON_ERROR);
    foreach($accepted as $name=>$hashes){
        if(!is_file($root.'/'.$name)){if(count($hashes)===1)continue;throw new RuntimeException('Brak pliku HUB-a: '.$name);}
        if(!in_array(hash_file('sha256',$root.'/'.$name),$hashes,true))throw new RuntimeException('Plik różni się od zweryfikowanej wersji: '.$name);
    }
    if(!$pdo->query("SHOW COLUMNS FROM lgh_posts LIKE 'shared_topic_id'")->fetch())throw new RuntimeException('Brak obsługi udostępniania tematów forum w LevelFeed.');
    $pdo->exec("CREATE TABLE IF NOT EXISTS lgh_discord_youtube_cache (
        video_id CHAR(11) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
        title VARCHAR(512) NULL,
        expires_at DATETIME NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY expiry(expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("UPDATE lgh_discord_messages SET next_check_at=NOW() WHERE state='sent'");
};
