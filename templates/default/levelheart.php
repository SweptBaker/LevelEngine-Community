<?php
declare(strict_types=1);
if(!isset($screen)||$screen!=='levelheart')exit;
$earned=lh_earned($uid);
$mine=array_column($earned,null,'id');
$score=count(array_filter($earned,fn($b)=>$b['campaign_id']!==null));
$catalog=lh_badges();
$byCampaign=array_column(array_filter($catalog,fn($b)=>$b['campaign_id']!==null),null,'campaign_id');
$now=time();
$active=array_filter(lg_campaign_public(),fn($c)=>isset($byCampaign[$c['id']]));
$archive=lgh_db("SELECT c.* FROM lgh_campaigns c JOIN lgh_heart_badges b ON b.campaign_id=c.id
    WHERE c.stage='archived' OR (c.stage='live' AND c.hide_at<=? AND (c.show_from IS NULL OR c.show_from<=?))
    ORDER BY c.hide_at DESC,c.id DESC",[$now,$now])->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="lh-page">
<section class="panel lh-intro">
<div><small>LEVELGAME.PL</small><h2>Bo pomaganie też jest osiągnięciem.</h2>
<p>Wesprzyj akcję lub pomóż ją nagłośnić. Daj znać ekipie, w której akcji bierzesz udział. Po potwierdzeniu dostaniesz pamiątkową odznakę. Liczy się udział, bez względu na kwotę.</p>
<a class="button" href="<?=$uid?'/hub/gracz/'.$uid.'#levelheart':'/login'?>"><?=$uid?'Moja gablota · '.count($earned):'Zaloguj się do Hubu'?></a></div>
<span class="lh-mascot" title="Padzik"><?=lh_icon('padzik')?></span>
</section>
<section class="panel"><h2>Nasze akcje</h2>
<?php if(!$active):?><p>W tej chwili nie ma zapowiedzianych ani aktywnych akcji z odznaką.</p><?php endif;?>
<?php foreach($active as $c):$b=$byCampaign[$c['id']];?>
<article class="lh-action"><span class="lh-icon" title="<?=e(lh_details($b))?>"><?=lh_icon($b['icon'])?></span>
<div><small><?=$c['stage']==='soon'?'Zapowiedź':'Trwa akcja'?> · <?=e($b['title'])?><?=isset($mine[$b['id']])?' · Zdobyta':''?></small>
<h3><?=e($c['title'])?></h3><p><?=e($c['description'])?></p>
<a class="button secondary" href="<?=e($c['url'])?>" target="_blank" rel="noopener noreferrer"><?=e($c['stage']==='soon'?$c['soon_cta']:$c['cta'])?> ↗</a></div></article>
<?php endforeach;?></section>
<section class="panel"><h2>Odznaki za udział</h2><p>Każda akcja liczy się raz.<?=$uid?' Twój wynik to '.$score.'.':''?></p>
<div class="lh-grid">
<?php foreach($catalog as $b):if(!$b['goal'])continue;$got=$mine[$b['id']]??null;?>
<div class="lh-tile <?=$got?'lh-won':''?>" title="<?=e(lh_details($got??$b))?>">
<span class="lh-icon"><?=lh_icon($b['icon'])?></span><strong><?=e($b['title'])?></strong>
<small><?=$got?'Zdobyta · '.lh_date($got):($uid?$score.' / '.$b['goal']:e($b['description']))?></small>
<?php if($uid&&!$got):?><progress aria-label="<?=e($b['title'])?>" max="<?=(int)$b['goal']?>" value="<?=$score?>"></progress><?php endif;?></div>
<?php endforeach;?></div></section>
<section class="panel" id="archiwum"><h2>Archiwum akcji</h2>
<?php if(!$archive):?><p>Tutaj zostaną pamiątki po zakończonych akcjach.</p><?php endif;?>
<?php foreach($archive as $c):$b=$byCampaign[$c['id']];?>
<article class="lh-action"><span class="lh-icon"><?=lh_icon($b['icon'])?></span><div><small><?=e($b['title'])?><?=isset($mine[$b['id']])?' · Zdobyta '.lh_date($mine[$b['id']]):''?></small>
<h3><?=e($c['title'])?></h3><p><?=e($b['description'])?></p></div></article>
<?php endforeach;?></section></div>
