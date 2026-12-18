<?php
declare(strict_types=1);
if(($screen??'')!=='game_badges')return;
$badgeRows=lgb_catalog();
?>
<section class="panel lgb-panel">
 <div class="section-heading"><h2>Odznaki graczy</h2>
 <?php if($uid):?><a href="/hub/gracz/<?=(int)$uid?>#odznaki-gracza">Moja kolekcja</a><?php endif;?></div>
 <p>Za odkrywanie wioski, wspólną grę i budowanie. Odznaki są kosmetyczne i nie dają przewagi na serwerze. Ekipa przyznaje je po sprawdzeniu osiągnięcia.</p>
 <?php if($badgeRows):require __DIR__.'/levelbadges-cards.php';else:?><p>Nie ma teraz dostępnych odznak.</p><?php endif;?>
</section>
