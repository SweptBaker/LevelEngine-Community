<?php
declare(strict_types=1);
return static function(PDO $pdo): void {
    $q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute(['site_profile']);
    if($q->fetchColumn()!=='network')throw new RuntimeException('Ta poprawka jest przeznaczona dla HUB-a Network 1.4.5.');
    if(!$pdo->query("SHOW TABLES LIKE 'lgh_discord_messages'")->fetchColumn())throw new RuntimeException('Najpierw zainstaluj integrację z paczki 1.4.5.');
    $root=function_exists('up_root')?up_root():dirname(__DIR__,2);
    $accepted=json_decode(<<<'JSON'
{
  "lib/levelgamehub-discord.php": [
    "9ca15f622a44a67e89b28fe4f370bdbecbb4876ec484d8d6f90eab0377506b9f",
    "36e079bd286e83b277c148112f869d03340868e6a59f8c752b3d72a1a581ca58"
  ],
  "lib/levelgamehub-route.php": [
    "420722b1e8a200bd7f4f1859cc8e61e19226e6aa22cd2242a84ab5c9c3dfcaf4",
    "91b9325b8c1ed8a40aab64f957d61e81d250a74d3781f528578c9f74a9a3c237"
  ],
  "lib/levelgamehub-activity.php": [
    "d958d90528a24758a4ff023108ebe6c9e18b496296226341afb7f3353ffffbc1",
    "0427ad5598a211beb5947e0e078fc390f219a1538efac1713e126419ae4a6c33"
  ],
  "admin/levelgamehub-actions.php": [
    "97666a94aa1bb8211dd9278ef2e6eabf3d4495fc0d1e3fbd9f017a965b82a78d",
    "668a4a2f5d8fe1cc92990f32aa11f8a3e2f79a0fb0e652e561e7e48e46f1d552"
  ],
  "lib/levelgamehub-discord-admin.php": [
    "49d68cbf9f1cfeea466397c8f6122043e67b595a6e5e6a260de13ff928ae4d51",
    "f882d615908082884787aaeaa98ff79fab6289248cbef81da1ab2ce1e7984834"
  ],
  "admin/discord-view.php": [
    "8ecf0e3ddc924de5d0fbc5967b15fd97bdab4b682bff1c575c6349b8fd8e8822",
    "ae289df15b57867ad7ad4cc1fcc48e60e3bf02763fdac07cbccf165710124aef"
  ],
  "bin/worker.php": [
    "dff14bc5eeca86d22ed2cfb99531cf3286ec260dd4da7fd755fe7027ca9f12b6",
    "4d91bb9838a8359e565dba646e868cf0f0aa651b93f0ea142b795e75ce723663"
  ],
  "lib/bootstrap.php": [
    "25aef32a9e42bf688c950cef676b79b689290bfab5dc4c282c1e9d4e28b230cf",
    "dad2fa682dc5eba1ad26d35dcc8a08ee283d7382bc904c16e36415f2a6a192a3"
  ],
  "index.php": [
    "4baff1c290a9ec0e4a2a26da7b81ea49c6e074f913b79968864c25d8491c5995",
    "a3e71468286418ee629c53b1f8ecf0ed81ec8e54e0b49603050583ce5716cf64"
  ],
  "lib/levelgame-id.php": [
    "569302d54c672b44c91d213c328a6c21f516e68463c4a49a59c34b72a200f5c1",
    "69ebeaad663d0362952e0bf8635136a8d64ddca7fd33dec73f9f476b6abe2c33"
  ],
  "templates/default/login.php": [
    "c6b7994dcb3742f9a1a927242fc16d41b621062ccf7321c6bc9db53a9ddedfa7",
    "d4889a409769c9bce5550bd679b14f67a24d7ec09805404930b60b55b5f15700"
  ],
  "templates/default/cookies.php": [
    "7affcf5e36ae9533fa28f38fb9ba60ab126fc0b483cc9dc19d68e274a1c45baa",
    "cb32994509325e0b997367cf87477557092158dbcd673a47fcc2c268e225f2ea"
  ],
  "bin/levelfeed-discord-worker.php": [
    "80bc912fb891ca2b5d771391b98d8401df454fb68fdb0b2e9bd10ef8c5ca14be"
  ],
  "lib/remember-login.php": [
    "218f173e7f0d2423f9ccb5b29df30d84560e774ec41813d603fbfab1e0159058"
  ],
  "upgrade/migrations/20261128_02_remember_login.php": [
    "55bf30de7a4ace86aec9af473d8c6eed6b5627159137dc6b8ecd29b156faab07"
  ]
}
JSON,true,512,JSON_THROW_ON_ERROR);
    foreach($accepted as $name=>$hashes){
        $path=$root.'/'.$name;
        if(!is_file($path)){if(count($hashes)===1)continue;throw new RuntimeException('Brak wymaganego pliku: '.$name);}
        if(!in_array(hash_file('sha256',$path),$hashes,true))throw new RuntimeException('Plik różni się od zweryfikowanej wersji 1.4.5: '.$name.'. Przerwano przed zmianą danych.');
    }
};
