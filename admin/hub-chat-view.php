<?php
declare(strict_types=1);
if(!isset($admin)||!has_permission('manage_settings',$admin)){http_response_code(404);exit;}
$channels=lgh_db('SELECT * FROM lgh_channels ORDER BY position,slug')->fetchAll();
$selected=is_string($_GET['channel']??null)?$_GET['channel']:'';
$current=array_column($channels,null,'slug')[$selected]??null;
?>
<div class="pa-page-intro"><div><h2>Kanały LevelChat</h2><p>Widoczne kanały pojawiają się w nawigacji czatu w kolejności ustawionej poniżej.</p></div><a class="btn" href="/hub/czat">Otwórz LevelChat</a></div>
<div class="pa-event-layout"><section class="panel"><div class="panel-head"><h2>Lista kanałów</h2><a class="btn primary" href="<?=e(admin_url('hub_chat'))?>#channel-editor">Nowy kanał</a></div><div class="pa-records">
<?php foreach($channels as $channel):?><a class="pa-record" href="<?=e(admin_url('hub_chat',['channel'=>$channel['slug']]))?>#channel-editor"><div><strong><?=e($channel['title'])?></strong><small><?=e($channel['slug'])?> · Pozycja <?=(int)$channel['position']?></small></div><span class="pa-chip <?=$channel['enabled']?'is-live':''?>"><?=$channel['enabled']?'Widoczny':'Ukryty'?></span></a><?php endforeach;?></div></section>
<section class="panel" id="channel-editor"><div class="panel-head"><h2><?=$current?'Edytuj kanał':'Nowy kanał'?></h2></div>
<form method="post" class="form-grid"><?=csrf_field()?><input name="action" type="hidden" value="channel_save"><input name="revision" type="hidden" value="<?=(int)($current['edit_version']??0)?>">
<label>Identyfikator<input class="input" name="slug" maxlength="16" value="<?=e($current['slug']??'')?>" <?=$current?'readonly':'required'?> placeholder="np. budowanie"></label>
<label>Nazwa<input class="input" name="title" maxlength="48" value="<?=e($current['title']??'')?>" required></label>
<label>Opis kanału<textarea class="input" name="description" maxlength="220" rows="3"><?=e($current['description']??'')?></textarea></label>
<label>Pozycja<input type="number" class="input" name="position" min="0" max="9999" value="<?=(int)($current['position']??40)?>" required></label>
<label><input name="enabled" value="1" type="checkbox" <?=($current['enabled']??true)?'checked':''?>> Widoczny w LevelChat</label>
<button class="btn primary">Zapisz kanał</button></form></section></div>
