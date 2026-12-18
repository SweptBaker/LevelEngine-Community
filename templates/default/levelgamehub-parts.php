<?php
declare(strict_types=1);

function lgh_avatar_markup(array $player): string {
    $avatar=lgh_avatar($player);
    return '<span class="avatar" aria-hidden="true">'.($avatar?'<img src="'.e($avatar).'" alt="" loading="lazy">':e(mb_strtoupper(mb_substr(lgh_name($player),0,1)))).'</span>';
}
function lgh_feed_rank_markup(array $row): string {
    $rank=trim((string)($row['feed_rank_name']??''));
    if($rank==='')return '';
    $path=(string)($row['feed_rank_image']??'');
    // Match the gallery/forum allowlist; do not make a per-author filesystem or database lookup.
    if(!preg_match('~\A(?:/uploads/media/[A-Za-z0-9._-]+|/assets/ranks/[a-z]+\.(?:svg|png))\z~',$path) ||
       in_array(basename($path),['.','..'],true)){
        $content='<span class="feed-author-rank-text">'.e($rank).'</span>';
    }else{
        $src=$path.(str_starts_with($path,'/assets/ranks/')?'?v=165':'');
        $content='<img src="'.e($src).'" alt="'.e($rank).'" loading="lazy" decoding="async">';
    }
    return '<div class="feed-author-rank">'.$content.'</div>';
}
function lgh_byline(array $row,int $uid,bool $badges=false): string {
    return '<div class="byline">'.lgh_avatar_markup($row).'<div><a href="/hub/gracz/'.$uid.'">'.e(lgh_name($row)).'</a>'.($badges?lh_strip($uid):'').lgb_pin_markup($row['game_badge']??null).lgh_feed_rank_markup($row).'<time>'.e(substr((string)($row['created_at']??''),0,16)).'</time></div></div>';
}
function lgh_form(string $action,?int $id=null): string {
    return csrf_field().'<input type="hidden" name="action" value="'.e($action).'">'.($id?'<input type="hidden" name="item" value="'.$id.'">':'');
}
function lgh_nav_link(string $key,array $item,string $screen,int $unread,bool $compact=false): void {
    $current=($screen===$key||($key==='home'&&$screen==='post')||($key==='friends'&&$screen==='person'))?' aria-current="page"':'';
    $name=$compact?(['home'=>'Start','chat'=>'Czat','inbox'=>'Wiadomości','admin'=>'Panel'][$key]??$item[1]):$item[1];
    ?><a href="<?=e($item[0])?>"<?=$current?>><span class="nav-icon" aria-hidden="true"><?=function_exists('lg_symbol')?lg_symbol($key):e($item[2])?></span><span><?=e($name)?></span><?php if($key==='inbox'&&$unread):?><span class="unread" aria-label="Nieprzeczytane rozmowy: <?=$unread?>"><?=$unread?></span><?php endif;?></a><?php
}
function lgh_report_markup(string $kind,int $id): void {
    ?><details class="report"><summary>Zgłoś</summary><form method="post" class="stack"><?=lgh_form('report',$id)?><input type="hidden" name="kind" value="<?=e($kind)?>"><input type="text" name="reason" placeholder="Powód zgłoszenia" aria-label="Powód zgłoszenia" maxlength="300" required><button class="button secondary">Wyślij zgłoszenie</button></form></details><?php
}
function lgh_quote_draft(?array $quote): void {
    ?>
    <div class="feed-quote-draft" data-quote-draft <?=$quote?'':'hidden'?>>
        <blockquote class="feed-quote">
            <strong data-quote-author><?=$quote?e(lgh_name($quote)):''?></strong>
            <p data-quote-text><?=$quote?e(mb_substr($quote['body'],0,240)):''?></p>
        </blockquote>
        <button class="text-action" type="button" data-clear-quote>Usuń cytat</button>
    </div>
    <?php
}

function lgh_saved_quote(array $row,bool $comment=false): void {
    if(empty($row[$comment?'quoted_comment_id':'quoted_post_id']))return;
    ?>
    <blockquote class="feed-quote">
        <?php if(empty($row['quote_visible'])):?><span class="muted">Cytowana treść jest niedostępna.</span>
        <?php else:
            $name=trim((string)($row['quote_display_name']??''))?:$row['quote_username'];
            $source=(int)$row['quote_visible'];
            $link=$comment?'/hub/post/'.(int)$row['post_id'].'?before='.($source+1).'#komentarz-'.$source:'/hub/post/'.$source;
        ?>
            <a href="<?=e($link)?>"><?=e($name)?></a>
            <p><?=e((string)$row['quote_body'])?></p>
        <?php endif;?>
    </blockquote>
    <?php
}
function lgh_topic_card(int $id,string $title,string $board): void {
    ?>
    <a class="feed-topic-card" href="/forum?topic=<?=$id?>">
        <span><small>Forum · <?=e($board)?></small><strong><?=e($title)?></strong></span>
        <span class="feed-topic-open" aria-hidden="true">↗</span>
    </a>
    <?php
}

function lgh_post_markup(array $row,?array $viewer,bool $detail,bool $fromProfile=false): void {
    $id=(int)$row['id'];$image=(string)($row['image']??'');$reacted=(bool)$row['reacted'];
    $url='/hub/post/'.$id;$commentsId=$detail?'komentarze':'komentarze-'.$id;
    $owner=$viewer&&(int)$viewer['id']===(int)$row['user_id'];
    ?>
    <article class="panel feed-post" id="post-<?=$id?>" data-feed-post="<?=$id?>">
        <header><?=lgh_byline($row,(int)$row['user_id'],true)?><span class="category">
        <?php if(!empty($row['pinned'])):?><span class="feed-pinned">Przypięty</span><?php endif;?>
        <?=e(lgh_categories()[$row['category']]??'Społeczność')?></span></header>
        <?php if($owner&&!$detail)require __DIR__.'/post-tools.php';?><p class="body-text" data-feed-entry-body <?=$row['body']===''?'hidden':''?>><?=lgh_feed_text_markup($row['body'],(int)($viewer['id']??0))?></p>
        <?php if(!empty($row['shared_topic_visible'])):
            lgh_topic_card((int)$row['shared_topic_visible'],$row['shared_topic_title'],$row['shared_topic_board']);
        elseif(!empty($row['shared_topic_id'])):?><p class="muted">Wątek z forum jest niedostępny.</p><?php endif;?>
        <?php lgh_saved_quote($row);?>
        <?php if(preg_match('~^/uploads/posts/[a-f0-9]+\.(?:jpg|png|webp|gif)$~D',$image)):?>
        <img class="post-image" src="<?=e($image)?>" alt="Zdjęcie dołączone do wpisu" loading="lazy">
        <?php endif;?>
        <div class="feed-interactions" aria-label="Akcje wpisu">
            <?php if($viewer):?>
            <form method="post" action="<?=e($url)?>#post-<?=$id?>" data-feed-like>
                <?=lgh_form($reacted?'unreact':'react',$id)?>
                <button type="submit" class="feed-action" aria-pressed="<?=$reacted?'true':'false'?>">
                    <span data-like-label><?=$reacted?'Polubiono':'Polub'?></span><span class="feed-action-count" data-likes><?=(int)$row['reactions']?></span>
                </button>
            </form>
            <?php else:?><a class="feed-action" href="/login">Polub <span class="feed-action-count"><?=(int)$row['reactions']?></span></a><?php endif;?>
            <a class="feed-action" href="<?=e($url)?>#komentarze" data-open-comments aria-controls="<?=$commentsId?>" aria-expanded="<?=$detail||(int)($_GET['comments']??0)===$id?'true':'false'?>">
                Skomentuj <span class="feed-action-count" data-comments-count><?=(int)($row['replies']??0)?></span>
            </a>
            <?php if($viewer):?><a class="feed-action" href="/?cytuj=<?=$id?>#nowy-wpis" data-quote-post>Cytuj</a><?php endif;?>
            <?php if($viewer):$saved=!empty($row['saved']);?>
            <form method="post" action="<?=e($url)?>" data-lg-action="save"><?=lgh_form($saved?'unsave_post':'save_post',$id)?><button class="feed-action" type="submit" aria-pressed="<?=$saved?'true':'false'?>"><?=$saved?'Zapisano':'Zapisz'?></button></form>
            <?php endif;?>
            <div class="feed-secondary-actions">
                <button class="text-action" type="button" data-copy="<?=e(le_origin().$url)?>">Kopiuj link</button>
                <?php if($viewer)lgh_report_markup('post',$id);?>
                <?php if($viewer&&lgh_can_moderate($viewer)):?>
                <form method="post" action="<?=e($url)?>">
                    <?=lgh_form(!empty($row['pinned'])?'unpin_post':'pin_post',$id)?>
                    <button class="text-action" type="submit"><?=!empty($row['pinned'])?'Odepnij wpis':'Przypnij wpis'?></button>
                </form>
                <?php endif;?>
                <?php if($owner):?>
                <details class="feed-delete">
                    <summary>Usuń wpis</summary>
                    <form class="stack" method="post" action="<?=e($url)?>">
                        <?=lgh_form('delete_post',$id)?>
                        <?php if($fromProfile):?><input type="hidden" name="return_to" value="profile"><?php endif;?>
                        <p>Usunąć ten wpis z LevelFeed?</p>
                        <button type="submit" class="button secondary">Potwierdź usunięcie</button>
                    </form>
                </details>
                <?php endif;?>
            </div>
        </div>
        <p class="muted" role="status" data-feed-feedback hidden></p>
        <?php lgh_inline_controls($row,$viewer,$detail);?>
        <?php if($detail&&$owner)lgh_own_editor('post',$id,$row['body'],!empty($row['shared_topic_visible']));?>
    </article>
    <?php
}
function lgh_message_markup(array $row,int $uid,bool $canReply=true): void {
    $sender=(int)$row['sender_id'];?>
    <article class="message <?=$sender===$uid?'mine':''?>" id="wiadomosc-<?=(int)$row['id']?>" data-message="<?=(int)$row['id']?>" data-quote="<?=(int)($row['reply']['id']??0)?>" data-game-pin="<?=e($row['game_badge']['version']??'')?>"><?=lgh_byline($row,$sender)?><?php if(!empty($row['reply'])):?><blockquote class="message-quote"><b><?=e(lgh_name($row['reply']))?></b><?=e($row['reply']['body'])?></blockquote><?php endif;?><p class="body-text message-text"><?=lgh_mention_markup($row['body'],$uid,$row['mentions']??[])?></p><div class="message-tools"><?php if($canReply):?><button type="button" class="text-action" data-reply>Odpowiedz</button><?php endif;if($uid!==$sender)lgh_report_markup('message',(int)$row['id']);?></div></article><?php
}
function lgh_players(array $players,int $uid): void {
    foreach($players as $player):?><a class="player-row" href="/hub/gracz/<?=(int)$player['id']?>"><?=lgh_avatar_markup($player)?><strong><?=e(lgh_name($player))?></strong>
    <?php if(isset($player['accepted'])):if(!$player['accepted']):?><small><?=(int)$player['requester_id']===$uid?'Oczekuje':'Zaproszenie'?></small><?php elseif((int)$player['last_seen']>=time()-150):?><small class="live">Online w Hubie</small><?php endif;endif;?></a><?php endforeach;
}
function lgh_online_friends_markup(int $uid): void {
    $friends=lgh_connections($uid,true);
    if($friends)lgh_players($friends,$uid);
    else echo '<p class="muted">Żaden znajomy nie jest teraz online.</p>';
}
function lgh_server_markup(array $server,bool $showGame=true): void {
    $online=$server['status']==='online';$address=$server['address'].((int)$server['port']>0?':'.$server['port']:'');
    $url=$showGame&&in_array($server['game_key'],['minecraft','mta'],true)?'/hub/gry/'.$server['game_key']:'';
    ?><article class="panel server" data-hub-server="<?=(int)$server['id']?>"><div><span class="status-dot <?=$online?'online':''?>" data-dot></span><small data-status><?=e($server['status_label']?:'Brak danych')?></small></div><h3><?=e($server['name'])?></h3>
    <p><?=e($server['game_label'])?><span data-players><?=$online?' · '.(int)$server['players'].' / '.(int)$server['max_players']:''?></span><?php if(!empty($server['version'])):?><span> · <?=e($server['version'])?></span><?php endif;?></p><code><?=e($address)?></code><div class="profile-links"><button class="button secondary" type="button" data-copy="<?=e($address)?>">Kopiuj adres</button><?php if($url):?><a href="<?=e($url)?>">Strona serwera</a><?php endif;?></div></article><?php
}
function lgh_updates(array $items): void {
    if(!$items){echo '<p class="muted">Brak wpisów do wyświetlenia.</p>';return;}
    foreach($items as $item):?><a class="update" href="/post/<?=e($item['slug'])?>"><?php if(!empty($item['thumbnail'])):?><img src="<?=e(le_url($item['thumbnail']))?>" alt="" loading="lazy"><?php endif;?><div><strong><?=e($item['title'])?></strong><small><?=e(category_label($item['category']))?> · <?=e(substr($item['created_at'],0,10))?></small></div></a><?php endforeach;
}
