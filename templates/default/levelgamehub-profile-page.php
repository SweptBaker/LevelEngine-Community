<?php
declare(strict_types=1);
$isSelf=$screen==='profile';
$profile=$isSelf?(lgh_user($uid)??$viewer):$person;
$profileId=(int)$profile['id'];
$profilePath='/hub/gracz/'.$profileId;
$relation=$viewer&&!$isSelf?lgh_relation($uid,$profileId):null;
$canUnblock=$viewer&&$blocked&&(bool)lgh_db('SELECT 1 FROM lgh_blocks WHERE user_id=? AND peer_id=?',[$uid,$peer])->fetchColumn();
$social=lgh_social_profile($profileId);
$showActivity=!$blocked&&($isSelf||$social['show_activity']);
$showFeed=$config['feed']&&$showActivity;
$forumStats=$blocked?null:lgh_player_forum($profileId,$viewer);
$photosOnly=$showActivity&&($_GET['zdjecia']??'')==='1';
$badgeProfile=$config['badges']&&$showActivity&&!$photosOnly?lgb_profile($profileId,$isSelf):null;
$showBadgeSection=$badgeProfile!==null&&($isSelf||!empty($badgeProfile['awards']));

lgh_profile_header($profile,$social,lgh_profile_stats($profileId,$uid),lf_rep_score($profileId),$forumStats,$isSelf);
if($isSelf)lgh_account_tabs($uid,false);
?>
<?php if($notice):?><p class="notice" role="status"><?=e($notice)?></p><?php endif;?>
<?php if($error):?><p class="notice problem" role="alert"><?=e($error)?></p><?php endif;?>
<?php if($isSelf)require __DIR__.'/levelgamehub-levelface-dialog.php';?>
<?php if($showBadgeSection)require __DIR__.'/levelbadges-profile.php';?>
<?php if($showActivity||$forumStats!==null||$viewer):?>
<div class="panel card-nav">
    <nav class="card-section-links" aria-label="Sekcje profilu">
        <?php if($photosOnly):?><a href="<?=e($profilePath)?>">Wróć do profilu</a>
        <?php else:?>
            <?php if($showBadgeSection):?><a href="#odznaki-gracza">Odznaki gracza</a><?php endif;?>
            <?php if($isSelf&&$showActivity&&$config['levelheart']):?><a href="#levelheart">LevelHeart</a><?php endif;?>
            <?php if($showFeed):?><a href="#wpisy">Wpisy</a><?php endif;?>
            <?php if($showActivity):?><a href="<?=e($profilePath)?>?zdjecia=1#zdjecia">Zdjęcia</a><?php endif;?>
            <?php if($forumStats!==null):?><a href="#aktywnosc-forum">Forum</a><?php endif;?>
        <?php endif;?>
        <?php if($isSelf):?><a href="/hub/znajomi">Znajomi</a><?php endif;?>
    </nav>
    <?php if($viewer&&!$isSelf):?>
    <div class="card-social-actions">
        <?php if(!$blocked&&lgh_dm_available($uid,$peer,$config)):?><a class="button" href="/hub/wiadomosci?peer=<?=$peer?>">Napisz wiadomość</a><?php endif;?>
        <?php if(!$blocked):
            $incoming=$relation&&!$relation['accepted']&&(int)$relation['requester_id']!==$uid;
            $action=!$relation||$incoming?'friend':'remove_friend';
            $label=match(true){!$relation=>'Dodaj znajomego',(bool)$relation['accepted']=>'Usuń ze znajomych',$incoming=>'Przyjmij zaproszenie',default=>'Anuluj zaproszenie'};
        ?>
            <form method="post" action="<?=e($profilePath)?>"><?=lgh_form($action)?><button class="button secondary"><?=e($label)?></button></form>
        <?php endif;?>
        <?php if(!$blocked||$canUnblock):?><form method="post" action="<?=e($profilePath)?>"><?=lgh_form($canUnblock?'unblock':'block')?><button class="button secondary"><?=$canUnblock?'Odblokuj':'Zablokuj gracza'?></button></form><?php endif;?>
    </div>
    <?php endif;?>
</div>
<?php endif;?>
<?php if($photosOnly):?>
    <?php lgh_player_photos($profile,$isSelf,(bool)$config['feed']);?>
<?php else:?>
    <div class="card-columns">
        <aside class="card-details" aria-label="Informacje o graczu">
            <?php if($showActivity&&$config['levelheart'])require __DIR__.'/levelheart-profile.php';?>
            <?php lgh_player_about($profile);?>
            <?php if($showActivity)lgh_player_photos($profile,$isSelf,(bool)$config['feed']);?>
            <?php if($isSelf)lgh_player_activity($uid);?>
        </aside>
        <?php if($showFeed||$forumStats!==null):?>
        <div class="card-timeline">
            <?php if($showFeed)lgh_profile_posts($profileId,$viewer);?>
            <?php if($forumStats!==null)lgh_profile_forum($profileId,$forumStats,$viewer);?>
        </div>
        <?php endif;?>
    </div>
<?php endif;?>
