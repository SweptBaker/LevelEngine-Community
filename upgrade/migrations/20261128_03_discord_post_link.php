<?php
declare(strict_types=1);
return static function(PDO $pdo): void {
    $q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute(['site_profile']);
    if($q->fetchColumn()!=='network')throw new RuntimeException('Paczka jest przeznaczona dla HUB-a Network 1.4.6.');
    $root=function_exists('up_root')?up_root():dirname(__DIR__,2);
    $accepted=json_decode(<<<'JSON'
{
  "lib/bootstrap.php": [
    "dad2fa682dc5eba1ad26d35dcc8a08ee283d7382bc904c16e36415f2a6a192a3",
    "8f818624b753a4ef7c7c715ddb4c1888506d5a01b8e3e22315412e5a13429094"
  ],
  "lib/levelgamehub-discord.php": [
    "36e079bd286e83b277c148112f869d03340868e6a59f8c752b3d72a1a581ca58",
    "cea25d1eb69cf97759db46338caadbe153939c9c3b47e34ebb0ed22cc096ff23"
  ]
}
JSON,true,512,JSON_THROW_ON_ERROR);
    foreach($accepted as $name=>$hashes){
        if(!is_file($root.'/'.$name)||!in_array(hash_file('sha256',$root.'/'.$name),$hashes,true))throw new RuntimeException('Plik różni się od zweryfikowanej wersji 1.4.6: '.$name);
    }
    // Existing confirmed messages are edited by their saved IDs, never reposted.
    $pdo->exec("UPDATE lgh_discord_messages SET next_check_at=NOW() WHERE state='sent'");
};
