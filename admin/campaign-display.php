<?php
if(empty($hubSettings)||empty($admin)||!has_permission('manage_settings',$admin)){http_response_code(403);exit;}
$display=lg_cause_section();
?>
<link rel="stylesheet" href="/assets/hub/campaigns.css?v=153">
<script defer src="/assets/hub/campaign-design.js?v=153"></script>
<details class="panel">
<summary><strong>Ustawienia całej sekcji · <?=e($display['title'])?><?=$display['visible']?'':' (ukryta)'?></strong></summary>
<form method="post" class="form-grid" action="/admin/?tab=levelgamehub#akcje">
<?=csrf_field()?><input type="hidden" name="action" value="campaign_display">
<label><input name="visible" type="checkbox" <?=$display['visible']?'checked':''?>> Pokazuj sekcję na stronie głównej</label>
<label>Nazwa sekcji<input class="input" name="section_title" maxlength="48" value="<?=e($display['title'])?>" required></label>
<div class="two"><label>Etykieta zapowiedzi<input class="input" name="badge" maxlength="24" value="<?=e($display['badge'])?>"></label>
<label>Tekst rozwijania listy<input class="input" name="more" maxlength="48" value="<?=e($display['more'])?>" required></label></div>
<label>Ile akcji pokazać od razu?<select class="input" name="count"><?php foreach([1,2,3,4,5,0] as $n):?><option value="<?=$n?>" <?=$n===$display['count']?'selected':''?>><?=$n?:'Wszystkie'?></option><?php endforeach;?></select></label>
<button class="btn primary">Zapisz ustawienia sekcji</button>
</form></details>
