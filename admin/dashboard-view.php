<?php
declare(strict_types=1);
if(!isset($admin,$tabData)){http_response_code(404);exit;}
require_once dirname(__DIR__).'/lib/levelgamehub.php';
require_once dirname(__DIR__).'/lib/levelgamehub-activity.php';
$hub=lg_site_profile()==='network';
$publish=has_permission('manage_content',$admin);
$moderator=$hub&&lgh_can_moderate($admin);
$serverAccess=has_permission('manage_servers',$admin);
$events=$hub&&$publish?lgh_upcoming_events(null,5):[];
$reports=$moderator?(int)lgh_db('SELECT COUNT(*) FROM lgh_reports r WHERE r.resolved=0'.lg_team_report_filter($admin))->fetchColumn():null;
$stats=$tabData['metrics'];
if($hub&&$publish)$stats[]=['label'=>'Nadchodzące wydarzenia','value'=>(int)lgh_db("SELECT COUNT(*) FROM lgh_events WHERE status='published' AND starts_at>=?",[time()])->fetchColumn(),'tab'=>'hub_events'];
if($moderator)$stats[]=['label'=>'Otwarte zgłoszenia','value'=>$reports,'tab'=>'levelgamehub'];
?>
<section class="pa-welcome"><div><h2>Panel LevelGameHub</h2><p><?=e(date('d.m.Y'))?> · <?=e($admin['display_name']?:$admin['username'])?></p></div><div class="pa-welcome-actions"><?php if($hub&&$publish):?><a class="btn primary" href="<?=e(admin_url('hub_events'))?>#event-editor">Nowe wydarzenie</a><?php endif;if($publish):?><a class="btn" href="<?=e(admin_url('post_edit'))?>">Nowy wpis</a><?php endif;?></div></section>
<?php if($stats):?><section class="pa-stat-grid" aria-label="Stan serwisu"><?php foreach($stats as $stat):?><a class="pa-stat" href="<?=e(admin_url($stat['tab']))?>"><span><?=e(le_text($stat['label']))?></span><strong><?=number_format((int)$stat['value'],0,',',' ')?></strong></a><?php endforeach;?></section><?php endif;?>
<div class="pa-dashboard-grid"><div class="pa-dashboard-stack">
<?php if($hub&&$publish):?><section class="panel"><div class="panel-head"><h2>Najbliższe wydarzenia</h2><a class="btn" href="<?=e(admin_url('hub_events'))?>">Zarządzaj</a></div><div class="pa-records"><?php foreach($events as $event):?><a class="pa-record" href="<?=e(admin_url('hub_events',['event'=>$event['id']]))?>"><div><strong><?=e($event['title'])?></strong><small><?=e(lgh_event_games()[$event['game']])?></small></div><time><?=e(lgh_event_times((int)$event['starts_at'])->format('d.m, H:i'))?></time></a><?php endforeach;if(!$events):?><p class="pa-empty">Brak opublikowanych przyszłych terminów.</p><?php endif;?></div></section><?php endif;?>
<?php if($publish):?><section class="panel"><div class="panel-head"><h2>Ostatnie wpisy</h2><a class="btn" href="<?=e(admin_url('posts'))?>">Wszystkie wpisy</a></div><div class="pa-records"><?php foreach($tabData['recent'] as $row):?><a class="pa-record" href="<?=e(admin_url('post_edit',['id'=>$row['id']]))?>"><div><strong><?=e($row['title'])?></strong><small><?=e($row['username']??'System')?> · <?=e(substr($row['updated_at'],0,16))?></small></div><span class="pa-chip <?=$row['status']==='published'?'is-live':''?>"><?=e(le_admin_status($row['status']))?></span></a><?php endforeach;if(!$tabData['recent']):?><p class="pa-empty">Brak wpisów.</p><?php endif;?></div></section><?php endif;?>
<?php if($tabData['activity']):?><section class="panel"><div class="panel-head"><h2>Dziennik administracyjny</h2><a class="btn" href="<?=e(admin_url('audit'))?>">Otwórz dziennik</a></div><div class="pa-records"><?php foreach(array_slice($tabData['activity'],0,7) as $entry):?><div class="pa-record"><div><strong><?=e($entry['action'])?></strong><small><?=e($entry['username']??'System')?></small></div><time><?=e(substr($entry['created_at'],0,16))?></time></div><?php endforeach;?></div></section><?php endif;?>
</div><aside class="pa-dashboard-stack">
<?php if($serverAccess):?><section class="panel"><div class="panel-head"><h2>Stan serwerów</h2><a class="btn" href="<?=e(admin_url('servers'))?>">LevelBridge</a></div><div class="pa-records"><?php foreach(array_slice($tabData['servers'],0,6) as $s):?><div class="pa-record"><div><strong><?=e($s['name'])?></strong><small><?=e($s['address'])?></small></div><span class="pa-chip <?=$s['status']==='online'?'is-live':''?>"><?=e($s['status']==='online'?(int)$s['players'].' / '.(int)$s['max_players']:($s['status_label']?:'Brak danych'))?></span></div><?php endforeach;if(!$tabData['servers']):?><p class="pa-empty">Katalog serwerów jest pusty.</p><?php endif;?></div></section><?php endif;?>
<?php if($moderator):?><section class="panel"><div class="panel-head"><h2>Moderacja Huba</h2></div><p class="pa-empty"><?=$reports===0?'Kolejka zgłoszeń jest pusta.':'Otwarte zgłoszenia: '.$reports?></p><a class="btn" href="<?=e(admin_url('levelgamehub'))?>#moderacja">Przejdź do zgłoszeń</a></section><?php endif;?>
<?php if($tabData['checks']):?><section class="panel"><div class="panel-head"><h2>Kontrola konfiguracji</h2></div><div class="pa-records"><?php foreach($tabData['checks'] as $check):?><a class="pa-record" href="<?=e($check['url'])?>"><div><strong><?=e(le_text($check['label']))?></strong><small><?=e(le_text($check['text']))?></small></div><span class="pa-chip <?=$check['ok']?'is-live':''?>"><?=$check['ok']?'OK':'Sprawdź'?></span></a><?php endforeach;?></div></section><?php endif;?>
</aside></div>
