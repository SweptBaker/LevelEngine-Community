<?php
declare(strict_types=1);

function lgh_player_photos(array $profile,bool $own,bool $feedEnabled): void {
    $id=(int)$profile['id'];
    $path='/hub/gracz/'.$id;
    $full=($_GET['zdjecia']??'')==='1';
    $requested=filter_var($_GET['strona_zdjec']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
    $page=$full&&$requested?$requested:1;
    $limit=$full?24:6;
    $offset=($page-1)*$limit;
    $query="SELECT id,image,'LevelFace' AS caption,created_at,'face' AS kind FROM lgh_levelfaces WHERE user_id=?";
    $args=[$id];
    if($feedEnabled){
        $query.=" UNION ALL SELECT id,image,body AS caption,created_at,'post' AS kind FROM lgh_posts
            WHERE user_id=? AND hidden=0 AND image IS NOT NULL AND image<>''";
        $args[]=$id;
    }
    $photos=lgh_db("SELECT * FROM ($query) AS gallery ORDER BY created_at DESC,kind,id DESC LIMIT ".($limit+1).' OFFSET '.$offset,$args)->fetchAll();
    $hasMore=count($photos)>$limit;
    $photos=array_slice($photos,0,$limit);
    ?>
    <section class="panel profile-block" id="zdjecia">
        <div class="section-heading">
            <h2>Zdjęcia</h2>
            <?php if($full):?><a href="<?=e($path)?>">Wróć do profilu</a>
            <?php elseif($photos):?><a href="<?=e($path)?>?zdjecia=1#zdjecia">Zobacz wszystkie</a><?php endif;?>
        </div>
        <?php if($photos):?>
            <div class="player-photo-grid">
                <?php foreach($photos as $photo):
                    $isFace=$photo['kind']==='face';
                    $image=$photo['image'];
                    if($isFace&&!lgh_avatar(['avatar'=>$image]))continue;
                    if(!$isFace&&!preg_match('~^/uploads/posts/[a-f0-9]+\.(?:jpg|png|webp|gif)$~D',$image))continue;
                    $href=$isFace?$image:'/hub/post/'.(int)$photo['id'];
                    $caption=excerpt($photo['caption'],80);
                    ?>
                    <a href="<?=e($href)?>" aria-label="<?=e($caption)?>">
                        <img src="<?=e($image)?>" alt="<?=e($caption)?>" loading="lazy" width="240" height="240">
                        <?php if($isFace):?><span class="face-tag">LevelFace</span><?php endif;?>
                    </a>
                <?php endforeach;?>
            </div>
        <?php else:?><p class="muted">Brak zdjęć do wyświetlenia.</p><?php endif;?>
        <?php if($full&&($page>1||$hasMore)):?>
            <nav class="player-photo-pages" aria-label="Strony galerii">
                <?php if($page>1):?><a class="button secondary" href="<?=e($path)?>?zdjecia=1&amp;strona_zdjec=<?=$page-1?>#zdjecia">Nowsze zdjęcia</a><?php endif;?>
                <?php if($hasMore):?><a class="button secondary" href="<?=e($path)?>?zdjecia=1&amp;strona_zdjec=<?=$page+1?>#zdjecia">Starsze zdjęcia</a><?php endif;?>
            </nav>
        <?php endif;?>
        <?php if($own&&$feedEnabled):?>
            <details class="player-photo-add" <?=(($_POST['action']??'')==='profile_photo'?'open':'')?>>
                <summary>Dodaj zdjęcie</summary>
                <form class="stack" action="<?=e($path)?><?=($full?'?zdjecia=1':'')?>#zdjecia" method="post" enctype="multipart/form-data">
                    <?=lgh_form('profile_photo')?>
                    <label>Zdjęcie <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" required></label>
                    <label>Podpis <textarea name="body" data-mention maxlength="2400"><?=e(is_string($_POST['body']??null)&&($_POST['action']??'')==='profile_photo'?$_POST['body']:'')?></textarea></label>
                    <p class="muted">Zdjęcie pojawi się również w LevelFeed.</p>
                    <?php if($discordNotice=lgh_discord_notice()):?><p class="muted"><?=e($discordNotice)?></p><?php endif;?>
                    <button class="button" type="submit">Opublikuj zdjęcie</button>
                </form>
            </details>
        <?php endif;?>
    </section>
    <?php
}
