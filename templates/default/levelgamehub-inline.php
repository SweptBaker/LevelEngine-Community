<?php
declare(strict_types=1);

function lgh_inline_controls(array $post,?array $viewer,bool $detail=false): void {
    $pid=(int)$post['id'];$expanded=$detail||(int)($_GET['comments']??0)===$pid;
    $before=filter_var($_GET['before']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
    $retry=$detail&&($_SERVER['REQUEST_METHOD']??'GET')==='POST'&&($_POST['action']??null)==='comment';
    $draft=$retry&&is_string($_POST['body']??null)?$_POST['body']:'';
    $quote=filter_var(($retry?($_POST['quote_comment']??null):($_GET['cytuj_komentarz']??null)),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
    ?>
    <details class="inline-comments" id="<?=$detail?'komentarze':'komentarze-'.$pid?>" data-comments="<?=$pid?>" <?=$expanded?'open':''?>>
        <summary>Komentarze</summary>
        <div data-comment-content data-comments-ready="<?=$expanded?'1':'0'?>" data-before="<?=$detail?$before:0?>">
            <?php if($expanded):lgh_inline_thread($pid,$viewer,$detail?$before:0,$detail?$quote:0,$draft);else:?>
            <p class="muted" aria-live="polite">Wczytywanie komentarzy…</p>
            <?php endif;?>
        </div>
    </details>
    <?php
}
function lgh_inline_thread(int $pid,?array $viewer,int $before=0,int $quoteId=0,string $draft=''): void {
    $uid=(int)($viewer['id']??0);$rows=lgh_comments($pid,$uid,$before,21);
    $hasMore=count($rows)>20;
    if($hasMore)array_shift($rows);
    $url='/hub/post/'.$pid;
    $quote=$viewer&&$quoteId?lgh_quote_source($quoteId,$uid,$pid):null;
    ?>
    <?php if($hasMore):?><a class="button secondary" data-comment-page="<?=(int)$rows[0]['id']?>" href="<?=e($url)?>?before=<?=(int)$rows[0]['id']?>#komentarze">Starsze komentarze</a><?php endif;?>
    <?php if($before):?><a class="button secondary" data-comment-page="0" href="<?=e($url)?>#komentarze">Najnowsze komentarze</a><?php endif;?>
    <div class="inline-thread">
        <?php foreach($rows as $row):$comment=(int)$row['id'];?>
        <article class="inline-comment" id="komentarz-<?=$comment?>" data-feed-comment="<?=$comment?>">
            <?=lgh_byline($row,(int)$row['user_id'])?>
            <?php lgh_saved_quote($row,true);?>
            <p class="body-text" data-feed-entry-body><?=lgh_feed_text_markup($row['body'],$uid)?></p>
            <?php if($viewer):?>
            <div class="feed-comment-actions">
                <a class="text-action" href="<?=e($url)?>?cytuj_komentarz=<?=$comment?>#komentarze" data-quote-comment>Cytuj komentarz</a>
                <details class="report"><summary>Zgłoś</summary>
                    <form data-inline-form method="post" action="<?=e($url)?>#komentarze" class="stack">
                        <?=lgh_form('report',$comment)?><input type="hidden" name="kind" value="comment">
                        <input name="reason" aria-label="Powód zgłoszenia" maxlength="300" required>
                        <button class="button secondary">Wyślij zgłoszenie</button>
                    </form>
                </details>
                <?php if($uid===(int)$row['user_id']):?>
                <details class="report"><summary>Edytuj lub usuń</summary>
                    <form data-inline-form method="post" action="<?=e($url)?>#komentarze" class="stack">
                        <?=lgh_form('edit_comment',$comment)?>
                        <textarea name="body" data-mention maxlength="1200" required aria-label="Treść komentarza"><?=e($row['body'])?></textarea>
                        <button class="button secondary">Zapisz komentarz</button>
                    </form>
                    <form data-inline-form method="post" action="<?=e($url)?>#komentarze"><?=lgh_form('delete_comment',$comment)?><button class="text-action" type="submit">Usuń komentarz</button></form>
                </details>
                <?php endif;?>
            </div>
            <?php endif;?>
        </article>
        <?php endforeach;if(!$rows):?><p class="muted">Jeszcze bez komentarzy.</p><?php endif;?>
    </div>
    <?php if($viewer):?>
    <form data-inline-form method="post" action="<?=e($url)?>#komentarze" class="inline-compose">
        <?=lgh_form('comment',$pid)?>
        <input type="hidden" name="quote_comment" value="<?=(int)($quote['id']??0)?>">
        <?php lgh_quote_draft($quote);?>
        <textarea name="body" data-mention aria-label="Treść komentarza" maxlength="1200" required placeholder="Napisz komentarz…"><?=e($draft)?></textarea>
        <button class="button" type="submit">Opublikuj komentarz</button>
    </form>
    <?php else:?><p class="muted"><a href="/login">Zaloguj się</a>, żeby skomentować.</p><?php endif;?>
    <p data-comment-feedback class="muted" role="status" hidden></p>
    <?php
}
