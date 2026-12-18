<?php
declare(strict_types=1);
if(empty($hubSettings)||empty($admin)||!has_permission('manage_settings',$admin)){http_response_code(403);exit;}
require_once dirname(__DIR__).'/lib/levelheart.php';
$heartList=lh_badges();
$linked=array_filter($heartList,fn($b)=>$b['campaign_id']!==null);
$heartCampaigns=lgh_db('SELECT id,title,stage FROM lgh_campaigns ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$heartTaken=array_column($linked,'id','campaign_id');
$heartCounts=lgh_db('SELECT badge_id,COUNT(*) n FROM lgh_heart_awards GROUP BY badge_id')->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<link rel="stylesheet" href="/assets/hub/levelheart.css?v=160">
<section class="panel lh-admin" id="levelheart">
<div class="panel-head"><div><h2>LevelHeart</h2><p>Jedna akcja to jedna odznaka. Progi za 1, 3, 5 i 10 akcji naliczają się automatycznie.</p></div>
<a class="btn" href="/hub/levelheart">Otwórz LevelHeart</a></div>
<p>Najpierw dodaj akcję w sekcji <a href="#akcje">Nasze akcje</a>. Połącz ją z odznaką poniżej. Po pierwszym przyznaniu powiązanie będzie zablokowane.</p>
<?php if($linked):?>
<form method="post" class="form-grid" action="/admin/?tab=levelgamehub#levelheart">
<?=csrf_field()?><input type="hidden" name="action" value="levelheart">
<label>Login gracza<input class="input" name="username" maxlength="50" required autocomplete="off" placeholder="Dokładny login bez @"></label>
<label>Odznaka za udział<select class="input" name="badge_id" required><option value="">Wybierz odznakę</option>
<?php foreach($linked as $badge):?><option value="<?=(int)$badge['id']?>"><?=e($badge['title'].' · '.$badge['campaign'].' ('.LG_CAMPAIGN_STAGES[$badge['stage']].')')?></option><?php endforeach;?>
</select></label>
<div class="actions"><button class="btn primary" name="heart_op" value="grant">Przyznaj odznakę</button></div>
<details><summary>Cofnij omyłkowe przyznanie</summary><p>Wybierz powyżej login i odznakę. Cofnięcie przeliczy też progi tej osoby.</p>
<label><input type="checkbox" name="confirm" value="yes"> Potwierdzam cofnięcie</label>
<button class="btn" name="heart_op" value="revoke">Cofnij odznakę</button></details>
</form>
<?php else:?><p>Po połączeniu pierwszej odznaki z akcją pojawi się formularz przyznawania.</p><?php endif;?>
<h3>Odznaki akcji</h3>
<?php foreach(array_merge([['id'=>0,'icon'=>'goldpaw','title'=>'','description'=>'','campaign_id'=>null,'revision'=>0,'goal'=>null]],$heartList) as $hb):
if($hb['goal']!==null)continue;
$bid=(int)$hb['id'];$assigned=(int)($heartCounts[$bid]??0);?>
<details class="lh-editor">
<summary><span class="lh-mini"><?=lh_icon($hb['icon'])?></span>
<strong><?=$bid?e($hb['title']):'+ Nowa odznaka'?></strong>
<?php if($bid):?> · <?=e($hb['campaign']??'Połącz z akcją')?> · Przyznano <?=$assigned?><?php endif;?></summary>
<form method="post" class="form-grid" action="/admin/?tab=levelgamehub#levelheart">
<?=csrf_field()?><input type="hidden" name="action" value="levelheart"><input type="hidden" name="badge_id" value="<?=$bid?>">
<input type="hidden" name="revision" value="<?=(int)$hb['revision']?>">
<label>Nazwa odznaki<input class="input" name="title" maxlength="72" required value="<?=e($hb['title'])?>"></label>
<label>Akcja<select class="input" name="campaign_id">
<?php if(!$assigned):?><option value="0">Bez powiązania · szkic</option><?php endif;?>
<?php foreach($heartCampaigns as $hc):
$chosen=(int)$hb['campaign_id']===(int)$hc['id'];
if(!$chosen&&($assigned||isset($heartTaken[$hc['id']])))continue;?>
<option value="<?=(int)$hc['id']?>" <?=$chosen?'selected':''?>><?=e($hc['title'].' · '.LG_CAMPAIGN_STAGES[$hc['stage']])?></option>
<?php endforeach;?></select></label>
<label>Publiczny opis udziału<textarea class="input" name="description" required maxlength="220"><?=e($hb['description'])?></textarea></label>
<fieldset><legend>Ikona</legend><div class="lh-options">
<?php foreach(lh_icons() as $key=>$label):?><label title="<?=e($label)?>"><input type="radio" name="icon" value="<?=e($key)?>" aria-label="<?=e($label)?>" <?=$hb['icon']===$key?'checked':''?> required><span class="lh-mini"><?=lh_icon($key)?></span></label><?php endforeach;?>
</div></fieldset><div><button class="btn primary" name="heart_op" value="save"><?=$bid?'Zapisz odznakę':'Utwórz odznakę'?></button></div></form></details>
<?php endforeach;?>
<details class="lh-editor"><summary>Automatyczne odznaki za udział</summary>
<?php foreach($heartList as $hb):if($hb['goal']===null)continue;?><p><span class="lh-mini"><?=lh_icon($hb['icon'])?></span> <?=e($hb['title'].' · '.$hb['description'])?></p><?php endforeach;?></details>
<p>Aby zachować zakończoną akcję i jej odznaki, wybierz status „Archiwum” w sekcji Nasze akcje. Do panelu nie wpisuj kwot ani danych z potwierdzeń.</p>
</section>
