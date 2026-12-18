<?php
declare(strict_types=1);
return static function(PDO $pdo): void {
    $q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute(['site_profile']);
    if($q->fetchColumn()!=='network')throw new RuntimeException('Paczka jest przeznaczona dla głównego HUB-a Network.');
    $root=function_exists('up_root')?up_root():dirname(__DIR__,2);
    $accepted=json_decode(<<<'JSON'
{
  "admin/index.php": [
    "083001e35d3df038f2bd7dd3a6e4702976ea7ead38bfe2ffc41966c700e50eff",
    "3b3b0107a5fe847229084416856c67c90fe2b197d0b358eed047a8f574cc3ba0"
  ],
  "bin/worker.php": [
    "9d128cac7187d67d5c4457773367e9cf464de7ed251cd4829581b5791f82e69a",
    "dff14bc5eeca86d22ed2cfb99531cf3286ec260dd4da7fd755fe7027ca9f12b6"
  ],
  "lib/admin-workspace.php": [
    "91c57c9195fc2c0ed5d8fceaef0386effe8df963464b54401993f81cb14558ff",
    "0e2ea8e33332ebd7db764b5ac9a8b7cb57724a5992a8afd7ab83ee108ef9f174"
  ],
  "lib/bootstrap.php": [
    "598775bfeef898b391a9dc36d0f51118fab7e88dba275358f036f20f384b3687",
    "25aef32a9e42bf688c950cef676b79b689290bfab5dc4c282c1e9d4e28b230cf"
  ],
  "lib/forum-bbcode.php": [
    "9b871d3fc87b9bc6d850423affa8a8dc1676e89f8c67548df57920a54222cec2",
    "449bb630580113b78bffa8ebc3eebe0c557161a2587b76bbaa9d9719a881ad43"
  ],
  "lib/levelgamehub-mentions.php": [
    "a5430a33a04e650bf5fe08ef0a162a5ddf469d4cc7b91c3246ac857d95f8c93e",
    "bc5c1ee9ba397b949ddccad6d4da5ce07c7e313d68f6183227b93bdbff45df88"
  ],
  "lib/levelgamehub-route.php": [
    "332ad03803dc88b6cb78be9c3c9d5f26dae40b580dad1e4d1e67c34ab257cd7a",
    "420722b1e8a200bd7f4f1859cc8e61e19226e6aa22cd2242a84ab5c9c3dfcaf4"
  ],
  "lib/levelgamehub.php": [
    "fec198daf9df8a4c788716a4b8421a5871f72fa76f91a4b55974892621eb1b36",
    "3ce57726695bb3b851b3e2a64e5a30002dfc7e2db055bcca800a161697b33860"
  ],
  "templates/default/header.php": [
    "b213ac8976817e708d24b99c60be3181102b258c4206ac7256bffb6b4a418208",
    "099dc571e2cf5092d3985b641ae858567bdd027149b05d2958feb3b2bd9a55cc"
  ],
  "templates/default/levelgamehub-feed-composer.php": [
    "ad79f789314113d935e989fcdccc745710aa6ac300d286631dc9985c7bdf4b98",
    "1be0be42c6928e7a6c200c13279baae28dbb64d9bd528d1d2441b5b65424dc35"
  ],
  "templates/default/levelgamehub-photos.php": [
    "01b9acde97388cf347795b804f362660bb6bfe12a16a78c8f72aef4e420f42d6",
    "0dbeda63706ed7d4f974e0095697d7d432e0ff9c746e2872d81893d2bfb8278b"
  ],
  "templates/default/levelgamehub.php": [
    "9c12cad3a58735372306294b0993a231bca889bced2ed433dc0d1c1d1974a983",
    "667bb7e9bff45c16d839b60518501add488206a6001ccbd8afd608e3f1590090"
  ],
  "admin/discord-view.php": [
    "8ecf0e3ddc924de5d0fbc5967b15fd97bdab4b682bff1c575c6349b8fd8e8822"
  ],
  "lib/levelgamehub-discord.php": [
    "9ca15f622a44a67e89b28fe4f370bdbecbb4876ec484d8d6f90eab0377506b9f"
  ],
  "lib/levelgamehub-discord-admin.php": [
    "49d68cbf9f1cfeea466397c8f6122043e67b595a6e5e6a260de13ff928ae4d51"
  ],
  "lib/youtube.php": [
    "af020fb2a372a3388b58c31cfe6a498bc742635c26a1bf655eef2252a5011348"
  ],
  "assets/js/youtube.js": [
    "c154031b00c4152a944119ace12270eb3600c26720b792fc7a23bbda9aa03069"
  ],
  "assets/css/youtube.css": [
    "77ffb57e8f5fa7f781f88841491a3f42b4dd40bb4e0a7766959422bc3d6958cf"
  ],
  "upgrade/migrations/20261128_levelgamehub_discord.php": [
    "4e12c52a01f321faf2d2365cfd283493e2018d3516bea71cca9c92df09a2068c"
  ]
}
JSON,true,512,JSON_THROW_ON_ERROR);
    foreach($accepted as $path=>$hashes){
        $file=$root.'/'.$path;
        if(!is_file($file)){if(count($hashes)===1)continue;throw new RuntimeException('Brak wymaganego pliku HUB-a: '.$path);}
        if(!in_array(hash_file('sha256',$file),$hashes,true))throw new RuntimeException('Plik różni się od zweryfikowanego HUB-a 1.4.4: '.$path.'. Zachowano pliki i dane; wymagana zgodna paczka.');
    }
};
