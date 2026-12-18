<?php
declare(strict_types=1);
return static function(PDO $pdo):void{
    $installed=[(string)setting('engine_version',''),(int)setting('release_build','0')];
    $from=[['1.6.0',2026121406],['1.6.1',2026121801],['1.6.2',2026121802],['1.6.3',2026121803],['1.6.4',2026121804]];
    if(setting('site_profile','')!=='network'||!in_array($installed,$from,true))
        throw new RuntimeException('Rangi ekipy wymagają sieciowego LevelGameHub 1.6.0–1.6.4.');
    // Never edit existing roles, existing users, or the user's assigned roles.
    $q=$pdo->prepare('INSERT INTO roles(name,color,badge,can_access_admin,is_system,permissions,forum_rank_image)
        VALUES(?,?,?,?,0,?,?) ON DUPLICATE KEY UPDATE id=id');
    foreach([
        ['Junior Admin','#f5a464','JA',1,['team_scoped','team_adminchat','moderate_hub_public','pin_hub_feed','publish_technical_crews'],'junioradmin'],
        ['Forum Admin','#c9a8ff','FA',1,['team_scoped','team_adminchat','forum_pa_only','manage_forum','moderate_forum'],'forumadmin'],
        ['Mod-Team','#83cfff','MOD',1,['team_scoped','team_adminchat','moderate_forum','moderate_hub_public','publish_technical_crews'],'modteam'],
        ['Support-Team','#b2e88e','SUP',0,['team_scoped','team_adminchat'],'supportteam']
    ] as [$name,$color,$badge,$panel,$perms,$icon]){
        $q->execute([$name,$color,$badge,$panel,json_encode(array_fill_keys($perms,true),JSON_THROW_ON_ERROR),'/assets/ranks/'.$icon.'.svg']);
    }
};
