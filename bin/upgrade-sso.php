<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../lib/bootstrap.php';
lgid_schema();
if(function_exists('lg_site_profile')&&lg_site_profile()==='network'){
    lg_services_seed(db());
    foreach(['hero_badge'=>['Tworzone z pasji • Zero Pay-To-Win','LEVELGAME.PL / GRAMY RAZEM'],'hero_header'=>['Oficjalny Hub Społeczności','W co dziś gramy?'],'hero_sub'=>['Wybierz serwer, poznaj społeczność i sprawdzaj najnowsze informacje.','Minecraft czy MTA? Wybierz grę, znajdź serwer i graj z nami.']] as $key=>[$old,$new])if(setting($key)===$old)set_setting($key,$new);
}
$version=defined('LEVELENGINE_CMS_VERSION')?LEVELENGINE_CMS_VERSION:'2.5.0-rc.1';
set_setting('engine_version',$version);set_setting('public_version',$version);
echo 'Przygotowano integrację LevelGame ID. Wersja: '.$version."\n";
echo "Skonfiguruj osobnego klienta w /admin/levelgame-id.php. Konta i uprawnienia nie zostały zmienione.\n";
