<?php
declare(strict_types=1);

function lgh_account_tabs(int $uid,bool $settings): void {
    ?>
    <nav class="panel account-tabs" aria-label="Profil i ustawienia">
        <a href="/hub/gracz/<?=$uid?>" <?=$settings?'':'aria-current="page"'?>>Profil</a>
        <a href="/hub/profil/ustawienia" <?=$settings?'aria-current="page"':'data-profile-settings'?>>Ustawienia profilu</a>
    </nav>
    <?php
}

function lgh_profile_header(array $player,array $social,array $stats,int $score,?array $forum,bool $editFace=false): void {
    $cover=(string)$social['cover'];
    $coverOk=preg_match('~^/uploads/media/[a-f0-9]+\.(?:jpg|png|webp|gif)$~D',$cover);
    $rank=lf_rank($player);
    ?>
    <header class="panel player-profile player-card">
        <div class="player-cover"<?=$coverOk?' data-custom-cover':''?>>
            <?php if($coverOk):?><img src="<?=e($cover)?>" alt="" fetchpriority="high"><?php endif;?>
        </div>
        <div class="player-card-inner">
            <div class="player-identity">
                <?php if($editFace):?><a class="player-face-edit" href="/hub/profil/ustawienia#avatar-podpis" aria-label="Zmień LevelFace" data-levelface-link><?=lgh_avatar_markup($player)?><span aria-hidden="true">+</span></a>
                <?php else:?><?=lgh_avatar_markup($player)?><?php endif;?>
                <div class="player-name">
                    <h1><?=e(lgh_name($player))?></h1>
                    <?=lh_strip((int)$player['id'])?>
                    <div class="player-meta"><span>@<?=e($player['username'])?></span>
                        <?php if($stats['online']):?><span class="player-online"><i aria-hidden="true"></i>Online w Hubie</span><?php endif;?>
                    </div>
                </div>
                <?php if($rank):?><?=$rank?>
                <?php elseif(!empty($player['role_name'])):?><span class="player-role"><?=e($player['role_name'])?></span><?php endif;?>
            </div>
            <?php if($social['playing_games']!==''):?>
            <dl class="player-games"><div><dt>Gram w grę:</dt><dd><?=e($social['playing_games'])?></dd></div></dl>
            <?php endif;?>
            <div class="player-metrics">
                <div><strong><?=number_format($score,0,',',' ')?></strong><span>Reputacja</span></div>
                <div><strong><?=(int)$stats['friends']?></strong><span>Znajomi</span></div>
                <?php if($forum!==null):?><div><strong><?=(int)$forum['posts']?></strong><span>Posty na forum</span></div><?php endif;?>
                <?php if(isset(lgh_categories()[$social['favourite_game']])):?><div><strong><?=e(lgh_categories()[$social['favourite_game']])?></strong><span>Ulubiona gra</span></div><?php endif;?>
            </div>
        </div>
    </header>
    <?php
}

function lgh_player_about(array $player): void {
    $site=(string)($player['website']??'');
    $hasSite=preg_match('~^https?://~i',$site)&&le_url($site,'')!=='';
    ?>
    <section class="panel profile-block card-about">
        <div class="section-heading"><h2>O graczu</h2></div>
        <?php if(!empty($player['bio'])):?><div class="body-text"><?=le_profile_content($player['bio'])?></div><?php endif;?>
        <dl>
            <?php if(!empty($player['location'])):?><div><dt>Lokalizacja</dt><dd><?=e($player['location'])?></dd></div><?php endif;?>
            <?php if($hasSite):?><div><dt>Strona WWW</dt><dd><a href="<?=e($site)?>" rel="nofollow noopener noreferrer"><?=e($site)?></a></dd></div><?php endif;?>
            <?php if(!empty($player['created_at'])):?><div><dt>W społeczności od</dt><dd><?=e(date('d.m.Y',strtotime($player['created_at'])))?></dd></div><?php endif;?>
        </dl>
        <?php if(!empty($player['signature'])):?><div class="card-signature"><small>Podpis na forum</small><div><?=le_profile_content($player['signature'])?></div></div><?php endif;?>
    </section>
    <?php
}

function lgh_profile_posts(int $id,?array $viewer): void {
    $viewerId=(int)($viewer['id']??0);
    $before=filter_var($_GET['przed_wpisem']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
    $limit=10;
    $posts=lgh_feed($viewerId,'all',$before,'',null,$limit+1,$id);
    $hasMore=count($posts)>$limit;
    $posts=array_slice($posts,0,$limit);
    $path='/hub/gracz/'.$id;
    ?>
    <section class="card-feed" id="wpisy">
        <div class="panel section-heading card-feed-title"><h2>Wpisy w LevelFeed</h2><?php if($before):?><a href="<?=e($path)?>#wpisy">Najnowsze wpisy</a><?php endif;?></div>
        <?php lh_pins(array_column($posts,'user_id'));foreach($posts as $post)lgh_post_markup($post,$viewer,false,true);if(!$posts):?><p class="panel muted">Brak wpisów do wyświetlenia.</p><?php endif;?>
        <?php if($hasMore):?><a class="button secondary" href="<?=e($path)?>?przed_wpisem=<?=(int)end($posts)['id']?>#wpisy">Starsze wpisy</a><?php endif;?>
    </section>
    <?php
}

function lgh_profile_forum(int $id,array $forum,?array $viewer): void {
    ?>
    <section class="panel profile-block" id="aktywnosc-forum">
        <div class="section-heading"><h2>Ostatnie tematy na forum</h2><a href="/forum">Forum</a></div>
        <?php foreach($forum['topics'] as $topic):?>
            <a class="player-post" href="/forum?topic=<?=(int)$topic['id']?>"><strong><?=e($topic['title'])?></strong><small><?=e($topic['board_name'])?> · <?=e(lf_date($topic['updated_at']))?></small></a>
        <?php endforeach;if(!$forum['topics']):?><p class="muted">Brak tematów do wyświetlenia.</p><?php endif;?>
        <?php if(lf_admin($viewer)):?><a class="button secondary" href="/admin/?tab=forum&amp;section=reputation&amp;player=<?=$id?>">Przyznaj nagrodę konkursową</a><?php endif;?>
    </section>
    <?php
}

function lgh_player_edit(array $player,array $social,string $notice,string $error): void {
    $id=(int)$player['id'];
    $prefs=lgh_preferences($id);
    $contact=lgid_email_view($player,lgid_email_record($id));
    $central=str_ends_with(strtolower((string)$player['email']),'@accounts.levelgame.invalid');
    $submitted=in_array($_POST['action']??'',['profile_save','profile_update'],true)&&csrf_ok();
    $combined=$submitted&&($_POST['profile_scope']??null)==='all';
    $fields=$player;
    if($submitted){
        foreach(['display_name','bio','location','website','signature'] as $field){
            if(is_string($_POST[$field]??null))$fields[$field]=$_POST[$field];
        }
    }
    if($combined){
        foreach(array_keys($prefs) as $key)$prefs[$key]=($_POST[$key]??null)==='1';
        foreach(['favourite_game','dm_policy'] as $key)if(is_string($_POST[$key]??null))$social[$key]=$_POST[$key];
        $social['show_activity']=($_POST['show_activity']??null)==='1';
        if(is_string($_POST['playing_games']??null))$social['playing_games']=$_POST['playing_games'];
    }
    ?>
    <section class="card-settings" id="ustawienia">
        <header class="panel settings-heading" id="edycja">
            <div class="settings-identity"><?=lgh_avatar_markup($player)?><div>
                <h1>Ustawienia profilu</h1><p>@<?=e($player['username'])?></p>
            </div></div>
            <form action="/logout" method="post"><?=csrf_field()?><button class="button secondary" type="submit">Wyloguj się</button></form>
        </header>
        <?php if($notice):?><p class="notice" role="status"><?=e($notice)?></p><?php endif;?>
        <?php if($error):?><p class="notice problem" role="alert"><?=e($error)?></p><?php endif;?>
        <div class="settings-layout">
        <nav class="panel card-settings-nav" aria-label="Sekcje ustawień">
            <a href="#dane-gracza">Informacje</a><a href="#avatar-podpis">LevelFace i tło</a>
            <a href="#prywatnosc">Prywatność</a><a href="#powiadomienia">Powiadomienia</a>
            <a href="#polaczone-konta">Połączone konta</a><a href="#bezpieczenstwo">Bezpieczeństwo</a>
        </nav>
        <form id="player-settings" method="post" action="/hub/profil/ustawienia#ustawienia" enctype="multipart/form-data" class="stack">
            <?=lgh_form('profile_save')?><input type="hidden" name="profile_scope" value="all">
            <fieldset id="dane-gracza">
                <legend>Informacje o graczu</legend>
                <div class="profile-fields">
                    <label>Nazwa wyświetlana<input name="display_name" maxlength="80" value="<?=e($fields['display_name']??'')?>"></label>
                    <label>Lokalizacja<input name="location" maxlength="100" value="<?=e($fields['location']??'')?>"></label>
                </div>
                <label>Strona WWW<input name="website" type="url" maxlength="255" value="<?=e($fields['website']??'')?>"></label>
                <div><label for="player-bio">O mnie</label><div class="le-editor" data-le-editor="basic"><?php le_editor_toolbar('basic');?><textarea id="player-bio" name="bio" maxlength="1000" rows="4"><?=e($fields['bio']??'')?></textarea></div></div>
                <div><label for="player-signature">Podpis pod postami na forum</label><div class="le-editor" data-le-editor="basic"><?php le_editor_toolbar('basic');?><textarea id="player-signature" name="signature" maxlength="500" rows="3"><?=e($fields['signature']??'')?></textarea></div></div>
                <label>Gram w grę
                    <input name="playing_games" maxlength="180" value="<?=e($social['playing_games'])?>" placeholder="Minecraft, MTA, Stardew Valley">
                    <small class="muted">Możesz wpisać kilka tytułów. Zobaczą je inni gracze na Twoim profilu.</small>
                </label>
                <label>Ulubiona gra
                    <select name="favourite_game"><?php foreach([''=>'Bez wyboru','minecraft'=>'Minecraft','mta'=>'MTA'] as $key=>$label):?><option value="<?=e($key)?>" <?=$key===$social['favourite_game']?'selected':''?>><?=e($label)?></option><?php endforeach;?></select>
                </label>
            </fieldset>
            <fieldset id="avatar-podpis">
                <legend>LevelFace i zdjęcie w tle</legend>
                <div class="profile-fields">
                    <div data-avatar-crop><label>LevelFace<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif"></label><?php require __DIR__.'/avatar-crop.php'; ?></div>
                    <label>Zdjęcie w tle<input type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif"></label>
                </div>
                <p class="muted">Nowy LevelFace pojawi się także w Twojej galerii. Zdjęcia mogą mieć do 3 MB.</p>
                <div class="profile-fields">
                    <label class="check-field"><input type="checkbox" name="remove_avatar" value="1"> Przywróć domyślny LevelFace</label>
                    <label class="check-field"><input type="checkbox" name="remove_cover" value="1"> Usuń zdjęcie w tle</label>
                </div>
            </fieldset>
            <fieldset id="prywatnosc">
                <legend>Prywatność</legend>
                <label>Kto może wysyłać mi prywatne wiadomości
                    <select name="dm_policy"><?php foreach(lgh_profile_policies() as $key=>$label):?><option value="<?=e($key)?>" <?=$key===$social['dm_policy']?'selected':''?>><?=e($label)?></option><?php endforeach;?></select>
                </label>
                <label class="check-field"><input type="checkbox" name="show_activity" value="1" <?=$social['show_activity']?'checked':''?>> Pokazuj innym wpisy z LevelFeed i zdjęcia na mojej karcie</label>
                <label class="check-field"><input type="checkbox" name="show_online" value="1" <?=$prefs['show_online']?'checked':''?>> <?=e(lgh_preference_labels()['show_online'])?></label>
            </fieldset>
            <fieldset id="powiadomienia">
                <legend>Powiadomienia</legend>
                <input type="hidden" name="notification_settings" value="136">
                <?php require __DIR__.'/levelgamehub-push-control.php'; ?>
                <?php foreach(lgh_preference_labels() as $key=>$label):if($key==='show_online')continue;?>
                    <label class="check-field"><input type="checkbox" name="<?=e($key)?>" value="1" <?=$prefs[$key]?'checked':''?>> <?=e($label)?></label>
                <?php endforeach;?>
            </fieldset>
            <fieldset id="polaczone-konta">
                <legend>Połączone konta</legend>
                <div class="card-account-line"><div><strong>Minecraft</strong><p class="muted">Połącz postać z profilem jednorazowym kodem.</p></div><a class="button secondary" href="/index.php?levelbridge_account=1">Zarządzaj połączeniem</a></div>
                <?php if($central||lgid_config()):?><div class="card-account-line"><div><strong>LevelGame ID</strong><p class="muted">Konto do logowania przez LevelGame ID.</p></div><a class="button secondary" href="/account/securityaccount">Otwórz LevelGame ID</a></div><?php endif;?>
            </fieldset>
            <fieldset id="bezpieczenstwo">
                <legend>Bezpieczeństwo</legend>
                <div class="card-account-line"><div><strong><?=e($player['username'])?></strong><?php if($contact['email']!==null):?><p class="muted"><?=e($contact['email'])?></p><?php endif;?>
                    <small class="muted"><?=e(lgid_email_status($contact))?><?=$contact['central']&&$contact['email']!==null?' · LevelGame ID':''?></small></div>
                    <a class="button secondary" href="/account/security"><?=$player['twofa_enabled']?'Zarządzaj 2FA':'Skonfiguruj 2FA'?></a>
                </div>
                <?php if(!$central):?>
                    <details <?=$submitted&&!empty($_POST['password'])?'open':''?>><summary>Zmień hasło</summary><div class="profile-fields">
                        <label>Obecne hasło<input type="password" name="current_password" autocomplete="current-password"></label>
                        <label>Nowe hasło<input type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password"></label>
                    </div></details>
                <?php endif;?>
            </fieldset>
            <div class="card-settings-save"><button class="button" type="submit">Zapisz ustawienia</button></div>
        </form>
        </div>
    </section>
    <?php
}
