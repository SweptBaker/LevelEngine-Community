<?php
declare(strict_types=1);
$retry=($_SERVER['REQUEST_METHOD']??'GET')==='POST'&&($_POST['action']??null)==='post';
$draft=$retry&&is_string($_POST['body']??null)?$_POST['body']:'';
$selected=$retry?($_POST['category']??null):$category;
$requestedQuote=$retry?($_POST['quote_post']??null):($_GET['cytuj']??null);
$quoteId=filter_var($requestedQuote,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$quote=$quoteId?lgh_quote_source($quoteId,$uid):null;
$requestedShare=$retry?($_POST['share_topic']??null):($_GET['udostepnij_watek']??null);
$topicId=filter_var($requestedShare,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$sharedTopic=$topicId?lgh_share_topic($topicId,$uid):null;
$categories=lgh_categories();
if(!is_string($selected)||!isset($categories[$selected]))$selected='community';
?>
<details class="panel feed-composer" id="nowy-wpis" data-feed-composer <?=$retry||$quote||$topicId?'open':''?>>
    <summary>
        <?=lgh_avatar_markup($viewer)?>
        <span class="feed-composer-prompt">Napisz coś do LevelFeed…</span>
        <span class="feed-composer-toggle" aria-hidden="true"></span>
    </summary>
    <form method="post" action="<?=e(lgh_feed_link())?>" enctype="multipart/form-data" class="stack feed-composer-form">
        <?=lgh_form('post')?>
        <input type="hidden" name="quote_post" value="<?=(int)($quote['id']??0)?>">
        <?php lgh_quote_draft($quote);?>
        <input type="hidden" name="share_topic" value="<?=e($sharedTopic['id']??'')?>">
        <?php if($sharedTopic):?>
        <div class="feed-topic-draft" data-topic-draft>
            <?php lgh_topic_card((int)$sharedTopic['id'],$sharedTopic['title'],$sharedTopic['board_name']);?>
            <button class="text-action" type="button" data-clear-topic>Usuń wątek z wpisu</button>
        </div>
        <?php elseif($topicId&&!$retry):?><p class="muted">Wątek z forum jest niedostępny.</p><?php endif;?>
        <label for="feed-draft" class="sr">Treść wpisu</label>
        <textarea id="feed-draft" name="body" data-mention maxlength="2400" rows="5" <?=$sharedTopic?'':'required'?> placeholder="<?=$sharedTopic?'Dodaj komentarz do udostępnianego wątku…':'Co słychać? Użyj @nick, aby oznaczyć gracza.'?>"><?=e($draft)?></textarea>
        <div class="feed-composer-preview" data-feed-preview hidden>
            <img alt="Podgląd zdjęcia do wpisu" data-feed-image>
            <button class="button secondary" type="button" data-feed-remove>Usuń zdjęcie</button>
        </div>
        <div class="feed-composer-tools">
            <label>Kategoria<select name="category"><?php foreach($categories as $key=>$label):?>
                <option value="<?=e($key)?>" <?=$selected===$key?'selected':''?>><?=e($label)?></option><?php endforeach;?>
            </select></label>
            <label>Zdjęcie <input name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" aria-describedby="feed-image-limit"><small class="muted" id="feed-image-limit">Opcjonalnie, do 5 MB.</small></label>
        </div>
        <?php if($discordNotice=lgh_discord_notice()):?><p class="muted"><?=e($discordNotice)?></p><?php endif;?>
        <p class="muted">Film YouTube: wklej link do filmu lub użyj [youtube]link[/youtube].</p>
        <p class="muted" data-feed-status role="status" hidden></p>
        <div class="feed-composer-footer">
            <output class="muted" for="feed-draft" data-feed-count hidden>0 / 2400</output>
            <button class="button" type="submit">Opublikuj wpis</button>
        </div>
    </form>
</details>
