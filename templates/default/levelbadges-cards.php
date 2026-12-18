<?php
declare(strict_types=1);
if(!isset($badgeRows))return;
$badgeModes=lgb_modes();
?>
<ul class="lgb-grid"><?php foreach($badgeRows as $badge):?>
<li class="lgb-card<?=$badge['is_featured']?' lgb-featured':''?>">
    <img src="<?=e(lgb_icon($badge))?>" width="58" height="58" alt="" loading="lazy">
    <div><small><?=e($badgeModes[$badge['game_mode']]??'LevelGame')?><?=$badge['is_featured']?' · Odznaka specjalna':''?></small>
    <h3><?=e($badge['title'])?></h3><p><?=e($badge['criteria'])?></p>
    <?php if(isset($badge['awarded_at'])):
        $badgeDate=(new DateTimeImmutable('@'.$badge['awarded_at']))->setTimezone(new DateTimeZone('Europe/Warsaw'));?>
        <time datetime="<?=e($badgeDate->format('c'))?>">Zdobyto <?=e($badgeDate->format('d.m.Y'))?></time>
    <?php endif;?></div>
</li>
<?php endforeach;?></ul>
