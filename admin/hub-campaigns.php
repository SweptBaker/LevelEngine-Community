<?php
declare(strict_types=1);
if(empty($hubSettings)||empty($admin)||!has_permission('manage_settings',$admin)){http_response_code(403);exit;}
require_once dirname(__DIR__).'/lib/hub-campaigns.php';
$campaigns=lgh_db('SELECT * FROM lgh_campaigns ORDER BY priority,id DESC')->fetchAll(PDO::FETCH_ASSOC);
array_unshift($campaigns,['id'=>0,'revision'=>0,'soon_cta'=>'Zobacz akcję','icon'=>'logo','logo'=>null,'title'=>'','description'=>'','url'=>'','cta'=>'Zobacz akcję','stage'=>'live','palette'=>'orange','priority'=>20,'show_from'=>null,'hide_at'=>null]);
?>
<section class="panel" id="akcje">
<div class="panel-head"><div><h2>Nasze akcje</h2><p>Karty wyświetlają się pod banerem. Niższa liczba oznacza wyższą pozycję.</p></div><a class="btn" href="/#nasze-akcje">Zobacz w Hubie</a></div>
<?php require __DIR__.'/campaign-display.php';foreach($campaigns as $c):
$cid=(int)$c['id'];$stage=LG_CAMPAIGN_STAGES[$c['stage']];
if(in_array($c['stage'],['soon','live'],true)){
 if($c['hide_at']!==null&&time()>=(int)$c['hide_at'])$stage='Po terminie';
 elseif($c['show_from']!==null&&time()<(int)$c['show_from'])$stage='Zaplanowana';
}
$retry=($_POST['action']??'')==='campaign'&&($_POST['campaign_op']??'')==='save'&&(int)($_POST['campaign_id']??-1)===$cid;
foreach(['show_from','hide_at'] as $dateKey)$c[$dateKey]=lg_campaign_date($c[$dateKey]===null?null:(int)$c[$dateKey]);
if($retry)foreach(['title','description','cta','url','icon','soon_cta','priority','show_from','hide_at','palette','stage'] as $field)
 if(is_string($_POST[$field]??null))$c[$field]=$_POST[$field];
?>
<details class="panel" <?=$retry?'open':''?>>
<summary><strong><?=$cid?e($c['title']).' · '.e($stage):'+ Dodaj akcję'?></strong></summary>
<form method="post" data-campaign data-title="<?=e($display['title'])?>" data-badge="<?=e($display['badge'])?>" data-logo="<?=e($c['logo']??'')?>" enctype="multipart/form-data" class="form-grid" action="/admin/?tab=levelgamehub#akcje">
<?=csrf_field()?>
<input type="hidden" name="action" value="campaign"><input type="hidden" name="campaign_id" value="<?=$cid?>"><input type="hidden" name="revision" value="<?=(int)$c['revision']?>">
<fieldset class="lg-picker"><legend>Ikona akcji</legend>
<div class="lg-picks">
<?php foreach(LG_ICONS+['logo'=>'Własny plik'] as $key=>$name):?>
<label><input type="radio" name="icon" value="<?=$key?>" <?=$c['icon']===$key?'checked':''?> required>
<span><?=($key==='logo'?lg_symbol('cube'):lg_cause_icon($key))?><b><?=e($name)?></b></span></label>
<?php endforeach;?></div>
<label data-logo-row>PNG, JPG lub WebP do 2 MB, maks. 2048 × 2048 px<input type="file" class="input" accept="image/png,image/jpeg,image/webp" name="logo_upload"></label>
</fieldset>
<label>Link HTTPS<input class="input" type="url" name="url" maxlength="600" required placeholder="https://" value="<?=e($c['url'])?>"></label>
<label>Nazwa akcji<input class="input" name="title" maxlength="72" required value="<?=e($c['title'])?>"></label>
<label>Krótki opis<textarea class="input" name="description" rows="2" maxlength="220" required><?=e($c['description'])?></textarea></label>
<div><strong>Podgląd karty</strong><div class="lg-causes"><?php lg_cause_card($c,$display,true);?></div></div>
<?php if(!$cid):?><p>Nowa akcja domyślnie pojawi się od razu. Możesz zmienić status i termin poniżej.</p><?php endif;?>
<details><summary>Więcej ustawień · kolor, przyciski, status i terminy</summary>
<label>Przycisk zapowiedzi<input class="input" name="soon_cta" maxlength="36" required value="<?=e($c['soon_cta'])?>"></label>
<label>Przycisk aktywnej akcji<input class="input" name="cta" maxlength="36" required value="<?=e($c['cta'])?>"></label>
<div class="two">
<?php foreach(['stage'=>['Status',LG_CAMPAIGN_STAGES],'palette'=>['Kolor',LG_CAMPAIGN_COLORS]] as $key=>[$label,$choices]):?>
<label><?=$label?><select class="input" name="<?=$key?>"><?php foreach($choices as $value=>$option):?><option value="<?=$value?>" <?=$c[$key]===$value?'selected':''?>><?=e($option)?></option><?php endforeach;?></select></label>
<?php endforeach;?></div>
<p>Podgląd pokazuje także ukryte karty. Po rozpoczęciu akcji zmień status na „Aktywna”.</p>
<label>Kolejność (0–999)<input class="input" name="priority" type="number" min="0" max="999" value="<?=e((string)$c['priority'])?>" required></label>
<div class="two"><label>Pokaż od<input class="input" type="datetime-local" name="show_from" value="<?=e($c['show_from'])?>"></label><label>Ukryj od<input class="input" type="datetime-local" name="hide_at" value="<?=e($c['hide_at'])?>"></label></div>
<p>Czas polski. Puste daty oznaczają brak ograniczenia. Daty sterują widocznością, status ustalasz ręcznie.</p>
</details><div class="actions"><button class="btn primary" name="campaign_op" value="save"><?=$cid?'Zapisz zmiany':'Dodaj akcję'?></button>
<?php if($cid):?><button class="btn" name="campaign_op" value="hide" formnovalidate>Ukryj teraz</button><?php endif;?></div>
</form>
<?php if($cid):?><details><summary>Usuń akcję</summary>
<form method="post" action="/admin/?tab=levelgamehub#akcje" class="actions"><?=csrf_field()?><input type="hidden" name="action" value="campaign"><input type="hidden" name="campaign_id" value="<?=$cid?>"><input type="hidden" name="revision" value="<?=(int)$c['revision']?>">
<label><input type="checkbox" name="confirm" value="yes" required> Potwierdzam trwałe usunięcie tej akcji</label><button class="btn" name="campaign_op" value="delete">Usuń</button></form></details><?php endif;?>
</details>
<?php endforeach;?></section>
