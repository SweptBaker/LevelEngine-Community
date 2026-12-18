<?php
declare(strict_types=1);
if(!isset($profileId,$isSelf)||!$showActivity)return;
$earned=lh_earned($profileId);
$showAll=!empty($earned[0]['show_all']);
if(!$isSelf&&!$showAll)$earned=array_filter($earned,fn($b)=>$b['pin']!==null);
if(!$isSelf&&!$earned)return;
?>
<section id="levelheart" class="panel profile-block lh-case">
<div class="section-heading"><h2>LevelHeart</h2><a href="/hub/levelheart">Zobacz akcje</a></div>
<?php if(!$earned):?><p>Tu pojawią się Twoje odznaki za udział w akcjach Twojej społeczności.</p>
<?php else:?>
<p><?=$isSelf?'Moje dobre uczynki':($showAll?'Kolekcja gracza':'Przypięte odznaki')?> · <?=count($earned)?></p>
<div class="lh-grid">
<?php foreach($earned as $b):?>
<details class="lh-tile" title="<?=e(lh_details($b))?>">
<summary><span class="lh-icon"><?=lh_icon($b['icon'])?></span>
<strong><?=e($b['title'])?></strong><small><?=lh_date($b)?><?=$b['pin']?' · Przypięta':''?></small></summary>
<p><?=e($b['description'])?></p></details>
<?php endforeach;?></div>
<?php if($isSelf):?>
<details class="lh-edit" <?=(($_POST['action']??'')==='heart_pins'&&$error)?'open':''?>>
<summary>Wybierz odznaki i widoczność</summary>
<form method="post" class="stack" action="<?=e($profilePath)?>#levelheart">
<?=lgh_form('heart_pins')?>
<p>Przypnij do 3 odznak. Pojawią się przy nicku na profilu, na forum i w LevelFeed. Pozostałe widzisz tylko Ty, chyba że udostępnisz gablotę.</p>
<?php foreach($earned as $b):?><label class="lh-check"><input type="checkbox" name="pins[]" value="<?=(int)$b['id']?>" <?=$b['pin']?'checked':''?>><span class="lh-mini"><?=lh_icon($b['icon'])?></span><?=e($b['title'])?></label><?php endforeach;?>
<label class="lh-check"><input type="checkbox" name="show_all" value="yes" <?=$showAll?'checked':''?>>Pokaż też całą gablotę na profilu osobom widzącym moją aktywność</label>
<button class="button">Zapisz gablotę</button></form></details>
<?php endif;endif;?></section>
