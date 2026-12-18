<?php
declare(strict_types=1);
$crewViewer=$viewer??null;
$crews=lg_crew_rows($uid,$crewViewer);
$crewGoals=lg_crew_goals($crewViewer);
$crewZone=new DateTimeZone(LG_CREW_TIMEZONE);
$crewNow=new DateTimeImmutable('now',$crewZone);
$crewMin=$crewNow->modify('+1 minute')->format('Y-m-d\TH:i');
$crewMax=$crewNow->modify('+'.LG_CREW_MAX_DAYS.' days')->format('Y-m-d\TH:i');
$hosting=false;
foreach($crews as $group)if((int)$group['host_id']===$uid)$hosting=true;
?>
<section id="ekipy" class="crew-board">
<div class="section-heading"><h2>Szukam ekipy</h2><a href="/#feed">Wróć do LevelFeed</a></div>
<?php if(!$uid):?>
<div class="panel crew-intro"><h3>Kto dziś gra?</h3><p>Zaloguj się, żeby zobaczyć składy, dołączyć do gry lub zebrać własną ekipę.</p><a class="button" href="/login">Zaloguj się</a></div>
<?php else:?>
<?php if(!$hosting):?>
<details class="panel crew-create" <?=!$crews?'open':''?>><summary>Załóż ekipę</summary>
<form method="post" action="/?ekipy=1#ekipy" data-crew-schedule><?=csrf_field()?><input type="hidden" name="action" value="crew_create">
<label>Tryb<select name="mode"><?php foreach(LG_MODES as $k=>$label):?><option value="<?=$k?>"><?=$label?></option><?php endforeach;?></select></label>
<label>Co robimy?
<select name="goal">
    <?php foreach($crewGoals as $k=>$label):if($k===LG_CREW_TECHNICAL)continue;?>
    <option value="<?=e($k)?>"><?=e($label)?></option>
    <?php endforeach;?>
    <?php if(isset($crewGoals[LG_CREW_TECHNICAL])):?>
    <optgroup label="Publikacja tylko dla administracji i moderacji">
        <option value="<?=e(LG_CREW_TECHNICAL)?>"><?=e($crewGoals[LG_CREW_TECHNICAL])?></option>
    </optgroup>
    <?php endif;?>
</select></label>
<label>Osoby razem z Tobą<select name="seats"><?php foreach(range(2,8) as $n):?><option><?=$n?></option><?php endforeach;?></select></label>
<fieldset class="crew-timing">
    <legend>Kiedy gramy?</legend>
    <div class="crew-time-options">
        <label><input type="radio" name="time_mode" value="now" checked> <span>Teraz</span></label>
        <label><input type="radio" name="time_mode" value="scheduled"> <span>Wybierz termin</span></label>
    </div>
    <div class="crew-date" data-crew-date>
        <label for="crew-start-local">Data i godzina startu</label>
        <input id="crew-start-local" name="starts_at_local" type="datetime-local"
            min="<?=e($crewMin)?>" max="<?=e($crewMax)?>" step="60" aria-describedby="crew-time-help">
        <p id="crew-time-help">Czas polski. Możesz planować do <?=LG_CREW_MAX_DAYS?> dni do przodu.</p>
    </div>
</fieldset>
<p class="muted crew-privacy-note">Zapisy zamkną się godzinę po starcie. Skład widzą zalogowani gracze.</p>
<button class="button">Opublikuj</button>
</form></details>
<?php endif;?>
<div class="crew-title"><strong>Aktualne ekipy</strong><a href="/?ekipy=1#ekipy">Odśwież</a></div>
<?php if(!$crews):?><div class="panel empty">Nie ma jeszcze otwartych ekip. Zaproś innych do gry powyżej.</div><?php endif;?>
<?php foreach($crews as $id=>$row):
$host=(int)$row['host_id'];$players=$row['players']??[];$mine=$host===$uid;$joined=isset($players[$uid]);$full=count($players)>=(int)$row['seats'];$start=(int)$row['starts'];
$crewStart=(new DateTimeImmutable('@'.$start))->setTimezone($crewZone);
$crewStatus=$start<=$crewNow->getTimestamp()?'W trakcie':'Zaplanowana';
$crewTechnical=$row['goal']===LG_CREW_TECHNICAL;
?>
<article class="panel crew-card">
<div class="crew-title crew-card-head">
    <div class="crew-tags">
        <span class="crew-tag"><?=e(LG_MODES[$row['mode']]??'LevelGame')?></span>
        <?php if($crewTechnical):?><span class="crew-tag crew-tag-technical">Techniczne</span><?php endif;?>
    </div>
    <div class="crew-start">
        <span class="crew-start-state"><?=e($crewStatus)?></span>
        <time datetime="<?=e($crewStart->format(DATE_ATOM))?>"><?=e($crewStart->format('d.m.Y · H:i'))?></time>
    </div>
</div>
<h3><?=e(lg_crew_goal_label((string)$row['goal']))?></h3>
<div class="crew-list"><?php foreach($players as $pid=>$player):?><a href="/hub/gracz/<?=(int)$pid?>"><?=lgh_avatar_markup($player)?><?=e(lgh_name($player))?><?=$pid===$host?' · lider':''?></a><?php endforeach;?></div>
<div class="crew-title"><span><?=count($players)?> / <?=(int)$row['seats']?> osób</span>
<?php if(!$joined&&$full):?><span>Pełny skład</span><?php else:?>
<form method="post" action="/?ekipy=1#ekipy"><?=csrf_field()?><input type="hidden" name="crew" value="<?=(int)$id?>">
<?php if($mine):?><details><summary>Zamknij ekipę</summary><button class="button secondary" name="action" value="crew_close">Potwierdź zamknięcie</button></details>
<?php else:?><button name="action" value="<?=$joined?'crew_leave':'crew_join'?>" class="button <?=$joined?'secondary':''?>"><?=$joined?'Opuść ekipę':'Dołącz'?></button><?php endif;?></form>
<?php endif;?></div></article>
<?php endforeach;endif;?>
</section>
