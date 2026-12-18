<?php declare(strict_types=1); ?>
<section class="panel messenger-inbox" aria-label="Skrzynka odbiorcza">
    <div class="messenger-inbox-header">
        <h2>Rozmowy</h2>
        <a class="button secondary" href="/hub/znajomi">Znajdź gracza</a>
    </div>
    <?php if($inbox):?>
        <div class="messenger-search" data-inbox-search hidden>
            <label class="messenger-sr-only" for="inbox-filter">Szukaj rozmowy po nazwie gracza</label>
            <input id="inbox-filter" type="search" placeholder="Szukaj rozmowy" maxlength="80" autocomplete="off">
        </div>
        <ul class="messenger-inbox-list" aria-label="Ostatnie rozmowy">
            <?php $today=date('Y-m-d');foreach($inbox as $row):
                $lastAt=(string)$row['last_at'];
                $day=substr($lastAt,0,10);
                $timeLabel=$day===$today?substr($lastAt,11,5):substr($lastAt,8,2).'.'.substr($lastAt,5,2).'.'.substr($lastAt,0,4);
                $rowUnread=(bool)$row['unread'];
            ?>
                <li data-inbox-player="<?=e($row['username'].' '.lgh_name($row))?>">
                    <a class="messenger-inbox-row<?=$rowUnread?' is-unread':''?>" href="/hub/wiadomosci?peer=<?=(int)$row['id']?>">
                        <?=lgh_avatar_markup($row)?>
                        <div class="messenger-row-copy">
                            <strong><?=e(lgh_name($row))?></strong>
                            <span class="messenger-row-preview"><?=(int)$row['last_sender']===$uid?'Ty: ':''?><?=e($row['preview'])?></span>
                        </div>
                        <time datetime="<?=e(str_replace(' ','T',$lastAt))?>"><?=e($timeLabel)?></time>
                        <?php if($rowUnread):?><span class="messenger-unread"><span class="messenger-sr-only">Nieprzeczytana rozmowa</span></span><?php endif;?>
                    </a>
                </li>
            <?php endforeach;?>
        </ul>
        <p class="empty" data-inbox-empty role="status" hidden>Brak rozmów pasujących do wyszukiwania.</p>
    <?php else:?>
        <p class="empty">Nie masz jeszcze rozmów. Znajdź gracza i napisz pierwszą wiadomość.</p>
    <?php endif;?>
</section>
