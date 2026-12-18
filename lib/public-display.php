<?php
declare(strict_types=1);

function lgh_display_modules(): array {
    return ['feed'=>'LevelFeed','chat'=>'LevelChat','dm'=>'Prywatne wiadomości','events'=>'Wydarzenia','forum'=>'Forum',
        'crew'=>'Szukam ekipy','draws'=>'Losowania','levelheart'=>'LevelHeart','badges'=>'Odznaki graczy',
        'pwa'=>'Aplikacja PWA','install_button'=>'Przycisk instalacji PWA','friends_only'=>'Wiadomości tylko od znajomych'];
}
function lgh_display_sections(): array {
    return ['hero'=>'Baner główny','shortcuts'=>'Skróty pod banerem','campaigns'=>'Akcje społecznościowe','servers'=>'Serwery',
        'news'=>'Aktualności','gallery'=>'Galeria','sidebar'=>'Prawa kolumna','presence'=>'Licznik i znajomi online','footer'=>'Stopka Huba'];
}
function lgh_public_modules(): array {
    return ['feed'=>true,'chat'=>true,'dm'=>true,'events'=>true,'forum'=>true,'crew'=>true,'draws'=>false,'levelheart'=>false,
        'badges'=>true,'pwa'=>true,'install_button'=>true,'friends_only'=>false];
}
function lgh_public_sections(): array {
    return ['hero'=>true,'shortcuts'=>true,'campaigns'=>false,'servers'=>true,'news'=>true,'gallery'=>true,'sidebar'=>true,'presence'=>true,'footer'=>true];
}
function lgh_display_asset(mixed $path): string {
    return is_string($path)&&preg_match('~^/uploads/media/[a-zA-Z0-9_-]+\.(?:png|jpe?g|webp)$~Di',$path)?$path:'';
}
function lgh_display_https(string $url): string {
    if($url==='')return '';
    $p=parse_url($url);
    if(!is_array($p)||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])||!filter_var($url,FILTER_VALIDATE_URL))
        throw new InvalidArgumentException('Podaj pełny adres HTTPS lub zostaw pole puste.');
    return $url;
}
function lgh_public_host(string $origin): string {
    $host=(string)parse_url($origin,PHP_URL_HOST);
    return $host!==''?$host:'Strona główna';
}

function lgh_display_custom_links(array $config,array $sections): void {
    $items=le_menu_config();
    usort($items,static fn(array $a,array $b):int=>($a['order']??0)<=>($b['order']??0));
    foreach($items as $item){
        if(empty($item['enabled'])||!($url=le_menu_target($item)))continue;
        if(!lgh_display_link_visible($url,$config,$sections))continue;
        echo '<a class="hub-custom-link" href="'.e($url).'"'.(!empty($item['new_tab'])?' target="_blank" rel="noopener noreferrer"':'').'><span>'.e((string)$item['label']).'</span></a>';
    }
}
function lgh_display_link_visible(string $url,array $config,array $sections): bool {
    if(!str_starts_with($url,'/'))return true;
    $path=rtrim((string)parse_url($url,PHP_URL_PATH),'/');
    $module=match(true){
        $path==='/forum'=>'forum',in_array($path,['/losowania','/losowania.php'],true)=>'draws',
        $path==='/wydarzenia'||$path==='/hub/wydarzenia'||str_starts_with($path,'/hub/wydarzenia/')=>'events',
        $path==='/hub/levelheart'=>'levelheart',$path==='/hub/odznaki'=>'badges',
        $path==='/hub/czat'=>'chat',$path==='/hub/wiadomosci'=>'dm',
        str_starts_with($path,'/hub/post/')=>'feed',
        ($path===''&&parse_url($url,PHP_URL_QUERY)==='ekipy=1')=>'crew',default=>null};
    return $module===null||!empty($config[$module]);
}
