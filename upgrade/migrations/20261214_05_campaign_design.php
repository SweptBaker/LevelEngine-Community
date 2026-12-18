<?php
declare(strict_types=1);
return static function(PDO $pdo):void{
    if(!defined('COMMUNITY_VERSION')){
        $builds=['1.4.14'=>2026120802,'1.5.0'=>2026121401,'1.5.1'=>2026121402,'1.5.2'=>2026121403];
        if(setting('site_profile','')!=='network'||($builds[setting('engine_version','')]??-1)!==(int)setting('release_build','0'))
            throw new RuntimeException('Wymagany LevelGameHub 1.4.14, 1.5.0, 1.5.1 lub 1.5.2.');
    }
    $columns=$pdo->query("SHOW COLUMNS FROM lgh_campaigns")->fetchAll(PDO::FETCH_COLUMN);
    foreach(['icon'=>'VARCHAR(20)','logo'=>'VARCHAR(120)','soon_cta'=>'VARCHAR(36)'] as $name=>$type)
        if(!in_array($name,$columns,true))$pdo->exec("ALTER TABLE lgh_campaigns ADD COLUMN $name $type NULL");
    $pdo->exec("UPDATE lgh_campaigns SET icon=CASE WHEN seed_key='wosp35' OR palette='heart' THEN 'heart' WHEN palette='purple' THEN 'crew' WHEN palette='mint' THEN 'events' ELSE 'game' END WHERE icon IS NULL");
    $pdo->exec("UPDATE lgh_campaigns SET soon_cta=CASE WHEN url LIKE 'https://eskarbonka.wosp.org.pl/%' THEN 'Zobacz eSkarbonkę' ELSE 'Zobacz akcję' END WHERE soon_cta IS NULL");
};
