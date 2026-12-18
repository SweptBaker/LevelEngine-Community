<?php
declare(strict_types=1);
if(!isset($showActivity,$profileId,$isSelf,$profilePath)||!$showActivity)return;
$badgeProfile=$badgeProfile??lgb_profile($profileId,$isSelf);
$badgeAwards=$badgeProfile['awards'];
if(!$isSelf&&!$badgeAwards)return;
$badgePinnedCode=$badgeProfile['pinned']??null;
$badgePinned=null;
$badgeRows=[];
foreach($badgeAwards as $ownedBadge){
    if($badgePinnedCode!==null&&$ownedBadge['code']===$badgePinnedCode)$badgePinned=$ownedBadge;
    else $badgeRows[]=$ownedBadge;
}
$badgeTotal=count($badgeAwards);
$badgeModes=lgb_modes();
?>
<section id="odznaki-gracza" class="panel profile-block lgb-panel lgb-profile-showcase" aria-labelledby="lgb-profile-heading">
    <div class="lgb-profile-heading">
        <div class="lgb-profile-title">
            <p class="lgb-profile-eyebrow">LEVELGAME · KOLEKCJA ZA GRĘ</p>
            <h2 id="lgb-profile-heading">Odznaki gracza <span class="lgb-profile-count"><?=e((string)$badgeTotal)?></span></h2>
            <?php if($isSelf):?>
            <p class="lgb-profile-state"><?=$badgeProfile['visible']?'Kolekcja widoczna na profilu dla osób z dostępem do Twojej aktywności.':'Kolekcję na profilu widzisz tylko Ty.'?></p>
            <?php endif;?>
        </div>
        <a class="lgb-profile-catalog" href="/hub/odznaki">Zobacz katalog <span aria-hidden="true">→</span></a>
    </div>

    <?php if($badgePinned!==null):?>
    <div class="lgb-profile-spotlight">
        <div class="lgb-profile-emblem"><img src="<?=e(lgb_icon($badgePinned))?>" width="58" height="58" alt=""></div>
        <div class="lgb-profile-spotlight-copy">
            <p class="lgb-profile-kicker">Przypięta odznaka <span aria-hidden="true">·</span> <?=e($badgeModes[$badgePinned['game_mode']]??'LevelGame')?><?=$badgePinned['is_featured']?' · Odznaka specjalna':''?></p>
            <h3><?=e($badgePinned['title'])?></h3>
            <p><?=e($badgePinned['criteria'])?></p>
            <?php if(isset($badgePinned['awarded_at'])):
                $pinnedDate=(new DateTimeImmutable('@'.$badgePinned['awarded_at']))->setTimezone(new DateTimeZone('Europe/Warsaw'));?>
            <time class="lgb-profile-awarded" datetime="<?=e($pinnedDate->format('c'))?>">Zdobyto <?=e($pinnedDate->format('d.m.Y'))?></time>
            <?php endif;?>
        </div>
    </div>
    <?php endif;?>

    <?php if($badgeRows):?>
        <?php if($badgePinned!==null):?><h3 class="lgb-profile-collection-heading">Pozostałe odznaki</h3><?php endif;?>
        <?php require __DIR__.'/levelbadges-cards.php';?>
    <?php elseif($badgeTotal===0):?>
        <p class="lgb-profile-empty">Nie masz jeszcze odznak za grę. W katalogu zobaczysz, za co możesz je zdobyć.</p>
    <?php endif;?>

    <?php if($isSelf):?>
    <details class="lgb-profile-settings">
        <summary>Przypnij odznakę lub zmień widoczność</summary>
        <form class="lgb-visibility" method="post" action="<?=e($profilePath)?>#odznaki-gracza">
            <?=lgh_form('game_badge_visibility')?>
            <label class="lgb-profile-checkbox">
                <input type="checkbox" name="game_badges_public" value="yes" <?=$badgeProfile['visible']?'checked':''?>>
                <span>Pokaż kolekcję osobom, które widzą aktywność mojego profilu</span>
            </label>
            <label for="lgb-pin-select">Odznaka przypięta w LevelChat i na forum</label>
            <select id="lgb-pin-select" name="game_badge_pin" aria-describedby="lgb-pin-help">
                <option value="">Brak przypiętej odznaki</option>
                <?php foreach($badgeAwards as $choice):?>
                <option value="<?=e($choice['code'])?>" <?=$choice['code']===$badgePinnedCode?'selected':''?>><?=e($choice['title'])?> (<?=e($badgeModes[$choice['game_mode']]??'LevelGame')?>)</option>
                <?php endforeach;?>
            </select>
            <p id="lgb-pin-help">Przypiętą odznakę widać publicznie przy Twoim nicku w LevelChat i na forum, nawet jeśli kolekcja na profilu jest prywatna.</p>
            <button type="submit" class="button secondary">Zapisz ustawienia</button>
        </form>
    </details>
    <?php endif;?>
</section>
