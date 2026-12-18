<?php
declare(strict_types=1);

function lgh_event_cards(array $items,bool $compact=false): void {
    if(!$items){echo '<p class="muted">Brak wydarzeń do wyświetlenia.</p>';return;}
    foreach($items as $item) {
        $date=lgh_event_times((int)$item['starts_at']);$cancelled=$item['status']==='cancelled'; ?>
        <a class="event-row <?=$compact?'compact':''?>" href="<?=e(lgh_event_url((int)$item['id']))?>"><span class="calendar-day" aria-hidden="true"><b><?=e($date->format('d'))?></b><small><?=e($date->format('m.Y'))?></small></span><span><strong><?=e($item['title'])?></strong><small><?=e($cancelled?'Odwołane':$date->format('H:i').' · '.(lgh_event_games()[$item['game']]??'LevelGame'))?></small></span></a>
    <?php }
}

function lgh_event_calendar(): void {
    $month=lgh_calendar_month($_GET['m']??null);$game=is_string($_GET['game']??null)&&isset(lgh_event_games()[$_GET['game']])?$_GET['game']:'';
    $items=lgh_calendar_events($month,$game);$byDay=[];$today=date('Y-m-d');
    foreach($items as $event)$byDay[(int)lgh_event_times((int)$event['starts_at'])->format('j')][]=$event;
    $months=['Styczeń','Luty','Marzec','Kwiecień','Maj','Czerwiec','Lipiec','Sierpień','Wrzesień','Październik','Listopad','Grudzień'];
    $qs=static fn(DateTimeImmutable $date,string $key):string=>'/hub/wydarzenia?'.http_build_query(['m'=>$date->format('Y-m'),'game'=>$key]); ?>
    <section class="panel schedule"><div class="section-heading calendar-heading"><a class="button secondary" aria-label="Poprzedni miesiąc" href="<?=e($qs($month->modify('-1 month'),$game))?>">‹</a><h2><?=e($months[(int)$month->format('n')-1].' '.$month->format('Y'))?></h2><a class="button secondary" aria-label="Następny miesiąc" href="<?=e($qs($month->modify('+1 month'),$game))?>">›</a></div>
    <nav class="tabs" aria-label="Filtr wydarzeń"><?php foreach([''=>'Wszystkie']+lgh_event_games() as $key=>$label):?><a href="<?=e($qs($month,$key))?>" <?=$key===$game?'aria-current="page"':''?>><?=e($label)?></a><?php endforeach;?></nav>
    <div class="calendar-grid" aria-label="Kalendarz miesiąca"><?php foreach(['Pn','Wt','Śr','Cz','Pt','So','Nd'] as $label):?><span class="calendar-weekday"><?=e($label)?></span><?php endforeach;?>
    <?php for($space=1;$space<(int)$month->format('N');$space++):?><span class="calendar-space" aria-hidden="true"></span><?php endfor;?>
    <?php for($day=1;$day<=(int)$month->format('t');$day++):$date=$month->setDate((int)$month->format('Y'),(int)$month->format('n'),$day);?><div class="calendar-cell <?=$date->format('Y-m-d')===$today?'is-today':''?>"><strong><?=$day?></strong><?php foreach(array_slice($byDay[$day]??[],0,2) as $event):?><a title="<?=e($event['title'])?>" href="<?=e(lgh_event_url((int)$event['id']))?>"><?=e($event['title'])?></a><?php endforeach;?><?php if(count($byDay[$day]??[])>2):?><a href="#terminy">Pełna lista</a><?php endif;?></div><?php endfor;?></div></section>
    <section class="panel" id="terminy"><div class="section-heading"><h2>Terminy w tym miesiącu</h2></div><?php lgh_event_cards($items);?></section>
    <?php $archive=lgh_db("SELECT slug,title,category,created_at,thumbnail FROM posts WHERE deleted_at IS NULL AND status='published' AND category IN ('event','contest') ORDER BY created_at DESC,id DESC LIMIT 6")->fetchAll();if($archive):?><section class="panel"><div class="section-heading"><h2>Ogłoszenia o wydarzeniach</h2></div><?php lgh_updates($archive);?></section><?php endif;
}

function lgh_event_page(array $event,?array $viewer,string $idUrl): void {
    $id=(int)$event['id'];$date=lgh_event_times((int)$event['starts_at']);$joined=$viewer&&lgh_event_joined((int)$viewer['id'],$id);
    $open=$event['status']==='published'&&time()<(int)$event['starts_at'];$capacity=$event['capacity']!==null?(int)$event['capacity']:null;
    $full=$capacity!==null&&(int)$event['signups']>=$capacity; ?>
    <section class="panel event-detail"><div class="event-when"><span class="category"><?=e(lgh_event_games()[$event['game']]??'LevelGame')?></span><time datetime="<?=e($date->format(DATE_ATOM))?>"><?=e($date->format('d.m.Y · H:i'))?></time>
    <?php if($event['ends_at']!==null):?><span>Koniec <?=e(lgh_event_times((int)$event['ends_at'])->format('d.m.Y, H:i'))?></span><?php endif;?><span><?=e(lgh_event_timezone()->getName())?></span></div>
    <?php if($event['location']!==''):?><p class="event-place"><?=e($event['location'])?></p><?php endif;?>
    <p class="body-text"><?=e($event['description'])?></p>
    <div class="event-rsvp"><strong>Zapisy <span><?=(int)$event['signups']?><?=$capacity!==null?' / '.$capacity:''?></span></strong>
    <?php if($event['status']==='cancelled'):?><span class="notice problem">Wydarzenie odwołane</span>
    <?php elseif(!$open):?><span class="muted">Zapisy zamknięte</span>
    <?php elseif(!$viewer):?><a class="button" href="<?=e($idUrl)?>">Zaloguj się, aby dołączyć</a>
    <?php elseif($joined||!$full):?><form method="post"><?=lgh_form($joined?'event_leave':'event_join')?><button class="button <?=$joined?'secondary':''?>"><?=$joined?'Wypisz mnie':'Wezmę udział'?></button></form>
    <?php else:?><span class="muted">Brak wolnych miejsc</span><?php endif;?></div></section>
    <a class="button secondary" href="/hub/wydarzenia">Wróć do kalendarza</a><?php
}

function lgh_notification_page(int $uid,int $before,int $count): void {
    $list=lgh_notification_rows($uid,$before); ?>
    <section class="panel notification-list"><div class="section-heading"><h2>Ostatnia aktywność</h2><?php if($count):?><form method="post"><?=lgh_form('notice_read_all')?><button class="button secondary">Oznacz wszystkie jako przeczytane</button></form><?php endif;?></div>
    <?php foreach($list as $item):[$label,$url]=lgh_notification_destination($item);?>
    <form class="notice-row <?=$item['read_at']?'':'is-new'?>" method="post"><?=lgh_form('notice_open',(int)$item['id'])?><button type="submit"><span aria-hidden="true" class="notice-dot"></span><strong><?=e($label)?></strong><small><?=e(substr($item['created_at'],0,16))?></small></button></form>
    <?php endforeach;if(!$list):?><p class="muted">Nie masz powiadomień.</p><?php endif;?></section>
    <?php if(count($list)===30):?><a class="button secondary" href="/hub/powiadomosci?before=<?=(int)$list[29]['id']?>">Starsze powiadomienia</a><?php endif;?>
    <a class="button secondary" href="/hub/profil/ustawienia#powiadomienia">Ustawienia powiadomień</a><?php
}

function lgh_player_activity(int $uid): void { $events=lgh_my_events($uid);$games=lgh_linked_games($uid);?>
    <section class="panel profile-block"><div class="section-heading"><h2>Moje wydarzenia</h2><a href="/hub/wydarzenia">Kalendarz</a></div><?php lgh_event_cards($events,true);?></section>
    <section class="panel profile-block"><div class="section-heading"><h2>Moje gry</h2><a href="/hub/profil/ustawienia#polaczone-konta">Połącz konto</a></div><?php foreach($games as $game):$address=$game['address'].((int)$game['port']>0?':'.(int)$game['port']:'');?>
    <div class="server"><h3><?=e($game['name'])?></h3><p>Nick <?=e($game['player'])?></p><code><?=e($address)?></code><button class="button secondary" data-copy="<?=e($address)?>" type="button">Kopiuj adres</button></div><?php endforeach;if(!$games):?><p class="muted">Połącz konto z serwerem Minecraft, aby zobaczyć tutaj nick i adres gry.</p><?php endif;?></section>
<?php
}
function lgh_own_editor(string $kind,int $id,string $body,bool $allowEmpty=false): void {
    $kind=$kind==='post'?'post':'comment';?>
    <details class="own-editor"><summary><?=$kind==='post'?'Edytuj wpis':'Edytuj lub usuń'?></summary><form class="stack" method="post"><?=lgh_form('edit_'.$kind,$id)?><label>Treść<textarea name="body" data-mention maxlength="<?=$kind==='post'?2400:1200?>" <?=$allowEmpty?'':'required'?>><?=e($body)?></textarea></label><button class="button secondary">Zapisz treść</button></form><?php if($kind==='comment'):?><form method="post"><?=lgh_form('delete_'.$kind,$id)?><button class="button secondary">Usuń <?=$kind==='post'?'post':'komentarz'?></button></form><?php endif;?></details><?php
}
