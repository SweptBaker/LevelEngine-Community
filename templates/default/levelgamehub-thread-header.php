<?php declare(strict_types=1); ?>
<header class="messenger-thread-header">
    <a class="messenger-back" href="/hub/wiadomosci"><span aria-hidden="true">←</span> Wróć do rozmów</a>
    <a class="messenger-peer" href="/hub/gracz/<?=$peer?>">
        <?=lgh_avatar_markup($person)?>
        <h1><?=e(lgh_name($person))?></h1>
    </a>
</header>
