<?php
declare(strict_types=1);
$crewView=$config['crew']&&($_GET['ekipy']??'')==='1';
$hubIp=e($config['server_address']);
?>
<?php if($config['announcement']!==''):?><div class="lg-alert"><strong>Od ekipy</strong> <?=e($config['announcement'])?></div><?php endif;?>
<?php if($sections['hero']):?><section class="lg-scene" id="gry">
<?php if($hero=lgh_display_asset($config['hero_image'])):?><img src="<?=e($hero)?>" alt="" fetchpriority="high" width="2172" height="724"><?php endif;?>
<div class="lg-copy">
<span class="lg-game"><?=lg_symbol('game')?> <?=e($config['name'])?></span>
<h1><?=e($config['hero_title'])?></h1>
<?php if($config['hero_modes']!==''):?><p><?=e($config['hero_modes'])?></p><?php endif;?>
<?php if($hubIp!==''||$config['crew']):?><div class="lg-actions"><?php if($config['crew']):?><a class="button" href="/?ekipy=1#ekipy"><?=lg_symbol('crew')?> Szukam ekipy</a><?php endif;?>
<?php if($hubIp!==''):?><button type="button" data-copy="<?=$hubIp?>" class="lg-ip" aria-label="Kopiuj adres serwera <?=$hubIp?>"><?=$hubIp?></button><?php endif;?></div><?php endif;?>
</div></section><?php else:?><h1 class="screen-title"><?=e($config['name'])?></h1><?php endif;?>
<?php if(!$crewView&&$sections['campaigns'])require __DIR__.'/campaigns.php';?>
<?php if(!$crewView&&$sections['shortcuts']&&($firstByGame||$config['events']||$config['forum']||$config['discord_link'])):?><nav class="lg-jumps" aria-label="Na skróty">
<?php if(isset($firstByGame['minecraft'])):?><a href="/hub/gry/minecraft"><?=lg_symbol('cube')?>Minecraft</a><?php endif;?>
<?php if(isset($firstByGame['mta'])):?><a href="/hub/gry/mta"><?=lg_symbol('game')?>MTA</a><?php endif;?>
<?php if($config['events']):?><a href="/hub/wydarzenia"><?=lg_symbol('events')?>Wydarzenia</a><?php endif;?>
<?php if($config['forum']):?><a href="/forum"><?=lg_symbol('forum')?>Forum</a><?php endif;?>
<?php if($config['discord_link']!==''):?><a href="<?=e(le_url($config['discord_link']))?>" target="_blank" rel="noopener noreferrer"><?=lg_symbol('game')?>Discord <?=lg_symbol('out')?></a><?php endif;?>
</nav><?php endif;?>
