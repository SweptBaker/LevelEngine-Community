<?php if(empty($viewer['can_access_admin'])||!lgh_can_moderate($viewer))exit;
$open=(int)lgh_db('SELECT COUNT(*) FROM lgh_reports WHERE resolved=0')->fetchColumn();
?>
<section class="panel lg-mod">
<div class="lg-caption">Dla administracji</div>
<a href="/admin/?tab=levelgamehub#moderacja">Otwarte zgłoszenia <b><?=$open?></b></a>
<a href="/admin/?tab=levelgamehub#feed-moderacja">Moderacja LevelFeed <?=lg_symbol('out')?></a>
<?php if(has_permission('manage_settings',$viewer)):?><a href="/admin/?tab=levelgamehub#akcje">Nasze akcje <?=lg_symbol('out')?></a><a href="/admin/?tab=levelgamehub#wyglad">Ogłoszenie i baner <?=lg_symbol('out')?></a><?php endif;?>
<?php if(has_permission('manage_content',$viewer)):?><a href="/admin/?tab=hub_events">Zarządzaj wydarzeniami <?=lg_symbol('out')?></a><?php endif;?>
</section>
