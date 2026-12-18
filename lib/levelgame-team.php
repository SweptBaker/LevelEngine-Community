<?php
declare(strict_types=1);

function lg_team_scoped(array $admin):bool {
    return (int)($admin['role_id']??0)!==1 && !empty(role_permissions($admin)['team_scoped']);
}
function lg_team_hub_private(array $admin):bool {
    if((int)($admin['role_id']??0)===1)return true;
    return !lg_team_scoped($admin)&&(has_permission('moderate_forum',$admin)||has_permission('manage_forum',$admin));
}
function lg_team_hub_moderate(array $admin):bool {
    return lg_team_hub_private($admin)||has_permission('moderate_hub_public',$admin);
}
function lg_team_feed_pin(array $admin):bool {
    return lg_team_hub_private($admin)||has_permission('pin_hub_feed',$admin);
}
function lg_team_technical(array $admin):bool {
    if(($admin['status']??'')!=='active')return false;
    if(has_permission('publish_technical_crews',$admin))return true;
    if(lg_team_scoped($admin))return false;
    return in_array((int)($admin['role_id']??0),[1,2,3],true)
        ||has_permission('moderate_forum',$admin)||has_permission('manage_forum',$admin)
        ||(!empty($admin['can_access_admin'])&&(has_permission('manage_settings',$admin)||has_permission('manage_users',$admin)));
}
function lg_team_forum_pa_only(array $admin):bool {
    return (int)($admin['role_id']??0)!==1 && !empty(role_permissions($admin)['forum_pa_only']);
}
function lg_team_role_supervisor(string $name):string {
    return match($name){'Mod-Team'=>'Moderator','Support-Team'=>'Admini',default=>''};
}
function lg_team_adminchat(?array $viewer):bool {
    return $viewer!==null&&(int)($viewer['id']??0)>0&&($viewer['status']??'')==='active'&&
        (in_array((int)($viewer['role_id']??0),[1,2,3],true)||has_permission('team_adminchat',$viewer));
}
// All callers use the fixed alias r for lgh_reports. Fail closed if no permissions.
function lg_team_report_filter(array $admin):string {
    if(lg_team_hub_private($admin))return '';
    if(!has_permission('moderate_hub_public',$admin))return ' AND 1=0';
    return " AND (r.kind IN ('post','comment') OR (r.kind='message' AND EXISTS(
        SELECT 1 FROM lgh_messages pub WHERE pub.id=r.item_id AND pub.channel<>'dm' AND pub.recipient_id IS NULL)))";
}
