<?php
declare(strict_types=1);
require_once __DIR__.'/symbols.php';
require __DIR__.'/levelgamehub-parts.php';
require __DIR__.'/levelgamehub-activity.php';
require __DIR__.'/levelgamehub-profiles.php';
require __DIR__.'/levelgamehub-photos.php';
require __DIR__.'/levelgamehub-inline.php';
$noticeCount=$viewer?lgh_notification_count($uid):0;
$nav=['home'=>['/','LevelFeed','⌂'],'chat'=>['/hub/czat','LevelChat','◉'],'inbox'=>['/hub/wiadomosci','Wiadomości','✉'],
 'servers'=>['/#serwery','Serwery','▦'],'levelheart'=>['/hub/levelheart','LevelHeart','♡'],'game_badges'=>['/hub/odznaki','Odznaki','◇'],'events'=>['/hub/wydarzenia','Wydarzenia','◷'],'draws'=>['/losowania','Losowania','◇'],'friends'=>['/hub/znajomi','Znajomi','◎'],
 'forum'=>['/forum','Forum','≡'],'profile'=>[$viewer?'/hub/gracz/'.$uid:'/login','Profil','●']];
if($viewer)$nav['settings']=['/hub/profil/ustawienia','Ustawienia profilu','⚙'];
if(lg_team_adminchat($viewer))$nav['admin_chat']=['/hub/adminchat','AdminChat','◈'];
if(!empty($viewer['can_access_admin']))$nav['admin']=['/admin/','Panel administracyjny','▤'];
$nav=['home'=>$nav['home'],'crew'=>['/?ekipy=1#ekipy','Szukam ekipy','+']]+$nav;
if(!$config['events'])unset($nav['events']);
$activeScreen=$screen==='home'&&($_GET['ekipy']??'')==='1'?'crew':$screen;
$sections=array_replace(lgh_public_sections(),json_decode(setting('home_sections','{}'),true)?:[]);
foreach(['crew','forum','draws','levelheart','badges'] as $module)if(!$config[$module])unset($nav[$module]);
if(!$config['badges'])unset($nav['game_badges']);
if(!$config['feed'])$nav['home'][1]='Strona główna';
$crewView=$config['crew']&&$activeScreen==='crew';
if(!$config['chat'])unset($nav['chat']);if(!$config['dm'])unset($nav['inbox']);
if(!($sections['servers']??true))unset($nav['servers']);
$unread=count(array_filter($inbox,static fn($r)=>(bool)$r['unread']));
$loginUrl='/login';
$title=match($screen){'game_badges'=>'Odznaki graczy','levelheart'=>'LevelHeart','home'=>$config['name'],'chat'=>'LevelChat','inbox'=>'Wiadomości','forum'=>setting('forum_title','Forum LevelGame'),'friends'=>'Znajomi','profile'=>'Mój profil','settings'=>'Ustawienia profilu','person'=>lgh_name($person),'post'=>'Post','events'=>'Kalendarz wydarzeń','event'=>$event['title'],'notifications'=>'Powiadomienia','search'=>'Szukaj w Hubie','game'=>$gameKey==='minecraft'?'LevelGameMC':'LevelGameMTA',default=>'Nie znaleziono strony'};
$searchTerm=is_string($_GET['q']??null)&&strlen($_GET['q'])<=240?trim($_GET['q']):'';
$category=is_string($_GET['game']??null)&&isset(lgh_categories()[$_GET['game']])?$_GET['game']:'all';
$updates=$events=$servers=$gallery=[];$firstByGame=[];$heroImage='';
if($screen==='home') {
    $updates=lgh_db("SELECT slug,title,category,created_at,thumbnail FROM posts WHERE deleted_at IS NULL AND status='published' ORDER BY featured DESC,created_at DESC,id DESC LIMIT 5")->fetchAll();
    $events=$config['events']?lgh_upcoming_events(null,4):[];
    $servers=lg_network_servers();foreach($servers as $server)$firstByGame[$server['game_key']]??=$server;
    $gallery=lgh_db('SELECT title,image,game FROM gallery ORDER BY created_at DESC,id DESC LIMIT 8')->fetchAll();
    $heroImage=le_url((string)($firstByGame['minecraft']['banner']??''),'');
    if(!$heroImage)foreach($gallery as $photo){if(strtolower($photo['game'])==='minecraft'||strtolower($photo['game'])==='mc'){$heroImage=le_url($photo['image'],'');break;}}
    if(!$heroImage&&$gallery)$heroImage=le_url($gallery[0]['image'],'');
}elseif($screen==='game') {
    $servers=lg_filter_servers(lg_network_servers(),$gameKey);
    $events=lgh_upcoming_events($gameKey,5);
    $updates=lgh_db("SELECT slug,title,category,created_at,thumbnail FROM posts WHERE deleted_at IS NULL AND status='published' AND category=? ORDER BY featured DESC,created_at DESC,id DESC LIMIT 5",[$gameKey])->fetchAll();
    $scope=$gameKey==='minecraft'?['MC','Minecraft']:['MTA','Multi Theft Auto','MTA:SA'];
    $gallery=lgh_db('SELECT title,image,game FROM gallery WHERE game IN ('.implode(',',array_fill(0,count($scope),'?')).') ORDER BY created_at DESC,id DESC LIMIT 8',$scope)->fetchAll();
}
$notice=flash();
?><!doctype html><html lang="pl"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="<?=e($config['color'])?>"><meta name="description" content="<?=e(setting('meta_description','Społeczność graczy'))?>">
<title><?=e($title.($screen==='home'?'':' · '.$config['name']))?></title>
<link rel="icon" href="<?=e(lgh_icon($config,192))?>" type="image/png">
<?php if($config['pwa']):?><link rel="manifest" href="/hub/manifest.webmanifest"><link rel="apple-touch-icon" href="<?=e(lgh_icon($config,192))?>"><?php endif;?>
<link rel="stylesheet" href="/assets/hub/brand.css?v=138"><link rel="stylesheet" href="/assets/hub/feed-actions.css?v=144"><link rel="stylesheet" href="/assets/hub/feed-rank.css?v=167"><link rel="stylesheet" href="/assets/hub/push.css?v=135"><link rel="stylesheet" href="/assets/hub/hub.css?v=133"><link rel="stylesheet" href="/assets/hub/activity.css?v=131"><link rel="stylesheet" href="/assets/hub/conversations.css?v=131"><script src="/assets/hub/hub.js?v=138" defer></script><script src="/assets/hub/feed-inline.js?v=139" defer></script><script src="/assets/hub/chat-live.js?v=162" defer></script><?php if($screen==='inbox'):?><link rel="stylesheet" href="/assets/hub/messenger.css?v=140"><?php if(!$peer&&$inbox):?><script src="/assets/hub/inbox.js?v=140" defer></script><?php endif;endif;?><?php if($screen==='forum'):?><link rel="stylesheet" href="/assets/hub/forum.css?v=142"><link rel="stylesheet" href="/assets/hub/forum-index.css?v=168"><script src="/assets/js/forum.js?v=142" defer></script><?php endif;?><link rel="stylesheet" href="/assets/hub/cookies.css?v=133"><script src="/assets/hub/cookies.js?v=133" defer></script><?php if($viewer&&in_array($screen,['home','post','profile','person','chat'],true)):?><script src="/assets/hub/mentions.js?v=133" defer></script><?php endif;if(in_array($screen,['profile','person','settings'],true)):?><link rel="stylesheet" href="/assets/hub/player-card.css?v=138"><?php endif;if($screen==='home'):?><link rel="stylesheet" href="/assets/hub/feed-composer.css?v=138"><?php endif;if($viewer&&in_array($screen,['home','profile'],true)):?><script src="/assets/hub/profile-compose.js?v=143" defer></script><?php endif;if($screen==='profile'):?><script src="/assets/hub/profile-links.js?v=137" defer></script><link rel="stylesheet" href="/assets/hub/avatar-crop.css?v=133"><script src="/assets/hub/avatar-crop.js?v=133" defer></script><?php endif;if($screen==='settings'):?><script src="/assets/hub/push.js?v=136" defer></script><link rel="stylesheet" href="/assets/css/editor.css?v=1.0.0"><script src="/assets/js/editor.js?v=100-final" defer></script><link rel="stylesheet" href="/assets/hub/avatar-crop.css?v=133"><script src="/assets/hub/avatar-crop.js?v=133" defer></script><?php endif;?>
<link rel="stylesheet" href="/assets/css/youtube.css?v=145"><script src="/assets/js/youtube.js?v=145" defer></script><link rel="stylesheet" href="/assets/hub/draws-nav.css?v=1414"><script src="/assets/hub/mobile-menu.js?v=1414" defer></script><link rel="stylesheet" href="/assets/hub/dusk.css?v=151"><?php if(!empty($crewView)):?><link rel="stylesheet" href="/assets/hub/crews.css?v=163"><script src="/assets/hub/crews.js?v=163" defer></script><?php endif;?><script defer src="/assets/hub/tools.js?v=151"></script><script defer src="/assets/hub/jump.js?v=151"></script><link rel="stylesheet" href="/assets/hub/campaigns.css?v=154"><link rel="stylesheet" href="/assets/hub/levelheart.css?v=160"><?php if(in_array($screen,['game_badges','profile','person','chat','forum'],true)):?><link rel="stylesheet" href="/assets/hub/levelbadges.css?v=162"><?php endif;?><?php if(in_array($screen,['profile','person'],true)):?><link rel="stylesheet" href="/assets/hub/levelbadges-profile.css?v=162"><?php endif;?></head><body class="hub-with-bottom-nav" data-pwa="<?=$config['pwa']?'1':'0'?>" style="--accent:<?=e($config['color'])?>">
<a class="skip" href="#hub-main">Przejdź do treści</a>
<header class="top"><div class="top-inner"><a class="brand" href="/"><img class="hub-brand-mark" src="<?=e(lgh_display_asset($config['logo'])?:'/assets/hub/brand-135.png')?>" width="34" height="34" alt=""><span><span class="hub-brand-name"><?=e($config['name'])?></span></span></a>
<form class="top-search" action="/hub/szukaj" method="get"><input name="q" type="search" aria-label="Szukaj w Hubie" placeholder="Szukaj w Hubie…" maxlength="60" required><button class="button secondary">Szukaj</button></form>
<div class="top-actions"><a class="mobile-search" href="/hub/szukaj" aria-label="Szukaj w Hubie"><?=lg_symbol('search')?></a><?php if($config['pwa']&&$config['install_button']):?><button class="button secondary install" type="button" data-install hidden>Zainstaluj</button><?php endif;?>
<?php if($viewer):?><a class="notice-bell" href="/hub/powiadomienia" aria-label="Powiadomienia"><span aria-hidden="true" class="bell-icon"><?=lg_symbol('bell')?></span><span class="notice-bell-label">Powiadomienia</span><span data-notices-count <?=$noticeCount?'':'hidden'?>><?=$noticeCount?></span></a><a class="top-user" href="/hub/gracz/<?=$uid?>"><?=lgh_avatar_markup($viewer)?><span><?=e(lgh_name($viewer))?></span></a><form class="hub-logout" action="/logout" method="post"><?=csrf_field()?><button class="button secondary" type="submit">Wyloguj się</button></form><?php else:?><a class="button" href="<?=e($loginUrl)?>">Zaloguj się</a><?php endif;?></div></div></header>
<div class="shell <?=$screen==='home'&&$sections['sidebar']?'home-layout':'inside-layout'?>">
<aside class="left" tabindex="0" aria-label="Menu portalu"><div class="lg-caption">Nawigacja</div><nav aria-label="Menu główne"><?php foreach($nav as $key=>$item){lgh_nav_link($key,$item,$activeScreen,$unread);}?><?php lgh_display_custom_links($config,$sections);?></nav>
</aside>
<main id="hub-main">
<?php if($screen==='home'):?>
  <?php require __DIR__.'/landing.php';?>
<?php elseif(!in_array($screen,['profile','person','settings','forum'],true)&&!($screen==='inbox'&&$person)):?><h1 class="screen-title"><?=e($title)?></h1><?php endif;?>
<?php if($notice&&!in_array($screen,['profile','person','settings'],true)):?><p class="notice" role="status"><?=e($notice)?></p><?php endif;?>
<?php if($error&&!in_array($screen,['profile','person','settings'],true)):?><p class="notice problem" role="alert"><?=e($error)?></p><?php endif;?>

<?php if($screen==='home'):?>
 <?php if($crewView):require __DIR__.'/crews.php';elseif($config['feed']):$term=lgh_feed_term($_GET['f']??'');$pinnedView=($_GET['feed_view']??'')==='pinned';$scope=$uid&&in_array($_GET['feed_view']??'',['mine','saved','friends'],true)?$_GET['feed_view']:'';$feed=lgh_feed($uid,$category,$before,$term,$scope?null:$pinnedView,author:$scope==='mine'?$uid:null,scope:$scope);$pins=!$scope&&!$pinnedView&&!$before?lgh_feed($uid,$category,0,$term,true,3,recentPins:true):[];?><section id="feed">
 <div class="section-heading"><h2>LevelFeed</h2><?php if($config['crew']):?><a href="/?ekipy=1#ekipy">Szukam ekipy <?=lg_symbol('out')?></a><?php endif;?></div><nav class="tabs" aria-label="Kategorie feedu"><?php foreach(['all'=>'Wszystkie']+lgh_categories() as $key=>$label):?><a <?=$key===$category?'aria-current="page"':''?> href="<?=e(lgh_feed_link(['game'=>$key==='all'?'':$key]))?>"><?=e($label)?></a><?php endforeach;?></nav>
  <div class="feed-controls"><form class="feed-search" method="get" action="/#feed"><?php if($category!=='all'):?><input type="hidden" name="game" value="<?=e($category)?>"><?php endif;if($pinnedView||$scope):?><input type="hidden" name="feed_view" value="<?=$scope?:'pinned'?>"><?php endif;?><input type="search" name="f" maxlength="80" value="<?=e($term)?>" aria-label="Szukaj w LevelFeed" placeholder="Szukaj w LevelFeed…"><button class="button secondary">Szukaj</button></form><nav class="feed-sort" aria-label="Widok LevelFeed"><a href="<?=e(lgh_feed_link(['feed_view'=>'']))?>" <?=!$scope&&!$pinnedView?'aria-current="page"':''?>>Najnowsze</a><a href="<?=e(lgh_feed_link(['feed_view'=>'pinned']))?>" <?=$pinnedView?'aria-current="page"':''?>>Przypięte</a><?php if($uid):foreach(['friends'=>'Znajomi','mine'=>'Moje wpisy','saved'=>'Zapisane'] as $k=>$label):?><a href="<?=e(lgh_feed_link(['feed_view'=>$k]))?>" <?=$scope===$k?'aria-current="page"':''?>><?=$label?></a><?php endforeach;endif;?><?php if($term!==''):?><a href="<?=e(lgh_feed_link(['f'=>'']))?>">Wyczyść wyszukiwanie</a><?php endif;?></nav></div>
 <?php if($viewer)require __DIR__.'/levelgamehub-feed-composer.php';?>
 <?php lh_pins(array_column(array_merge($pins,$feed),'user_id'));foreach($pins as $pinned)lgh_post_markup($pinned,$viewer,false);foreach($feed as $entry)lgh_post_markup($entry,$viewer,false);if(!$feed&&!$pins):?><div class="panel empty"><?=($scope==='saved'?'Brak zapisanych wpisów w tym widoku.':($scope==='friends'?'Brak wpisów znajomych w tym widoku.':($term!==''?'Brak wyników. Spróbuj innego hasła.':($pinnedView?'Nie ma przypiętych wpisów.':($viewer?'Co dziś budujesz? Dodaj pierwszy wpis.':'Zaloguj się i rozpocznij rozmowę.')))))?></div><?php endif;?>
 <?php if(count($feed)===15):?><a class="button secondary" href="<?=e(lgh_feed_link(['before'=>(int)$feed[14]['id']]))?>">Starsze posty</a><?php endif;?></section><?php endif;?>
 <?php if($sections['servers']??true):?><section id="serwery"><div class="section-heading"><h2><?=e(setting('home_servers_title','Nasze serwery'))?></h2></div><div class="server-grid"><?php foreach($servers as $server)lgh_server_markup($server);?></div><?php if(!$servers):?><div class="panel empty">Nie dodano jeszcze serwerów.</div><?php endif;?></section><?php endif;?>
 <?php if(($sections['news']??true)&&$updates):?><section id="aktualnosci"><div class="section-heading"><h2><?=e(setting('home_news_title','Aktualności'))?></h2><a href="/news">Wszystkie</a></div><?php lgh_updates($updates);?></section><?php endif;?>
 <?php if(($sections['gallery']??true)&&$gallery):?><section id="galeria"><div class="section-heading"><h2><?=e(setting('home_gallery_title','Galeria'))?></h2><a href="/galeria">Zobacz więcej</a></div><div class="gallery"><?php foreach(array_slice($gallery,0,4) as $photo):?><a href="/galeria"><img src="<?=e(le_url($photo['image']))?>" alt="<?=e($photo['title'])?>" loading="lazy"></a><?php endforeach;?></div></section><?php endif;?>
<?php elseif($screen==='game_badges'):require __DIR__.'/levelbadges-catalog.php';
elseif($screen==='levelheart'):require __DIR__.'/levelheart.php';
elseif($screen==='events'):lgh_event_calendar();
elseif($screen==='event'):lgh_event_page($event,$viewer,$loginUrl);
elseif($screen==='notifications'):lgh_notification_page($uid,$before,$noticeCount);
elseif($screen==='game'):?>
 <?php if($config['events']):?><section class="panel"><div class="section-heading"><h2>Nadchodzące wydarzenia</h2><a href="/hub/wydarzenia?game=<?=e($gameKey)?>">Kalendarz</a></div><?php lgh_event_cards($events);?></section><?php endif;?>
 <section><div class="section-heading"><h2>Serwery</h2><?php if($config['chat']&&isset(lgh_channels()[$gameKey])):?><a href="/hub/czat?channel=<?=e($gameKey)?>">Rozmowy graczy</a><?php endif;?></div><div class="server-grid"><?php foreach($servers as $server)lgh_server_markup($server,false);?></div><?php if(!$servers):?><p class="panel empty">Katalog tej gry jest pusty.</p><?php endif;?></section>
 <section><div class="section-heading"><h2>Aktualności</h2><a href="/news?game=<?=e($gameKey)?>">Wszystkie</a></div><?php lgh_updates($updates);?></section>
 <?php if($gallery):?><section><div class="section-heading"><h2>Galeria</h2><a href="/galeria?game=<?=e($gameKey)?>">Więcej zdjęć</a></div><div class="gallery"><?php foreach($gallery as $photo):?><a href="/galeria?game=<?=e($gameKey)?>"><img src="<?=e(le_url($photo['image']))?>" alt="<?=e($photo['title'])?>" loading="lazy"></a><?php endforeach;?></div></section><?php endif;?>
<?php elseif($screen==='chat'||$screen==='inbox'):?>
 <?php if($screen==='chat'):?><nav class="tabs" aria-label="Kanały czatu"><?php foreach(lgh_channels() as $key=>$name):?><a href="/hub/czat?channel=<?=e($key)?>" <?=$key===$channel?'aria-current="page"':''?>><?=e($name)?></a><?php endforeach;?></nav><?php if(!empty(lgh_channel_data()[$channel]['description'])):?><p class="muted channel-description"><?=e(lgh_channel_data()[$channel]['description'])?></p><?php endif;?>
 <?php elseif(!$peer):require __DIR__.'/levelgamehub-inbox.php';endif;?>
 <?php if($screen==='chat'||($person&&!$blocked)):$poll=($before===0)?'/hub/api/rozmowa?'.http_build_query(['channel'=>$channel,'peer'=>$peer]):'';?>
 <section class="panel conversation<?=$screen==='inbox'?' messenger-thread':''?>">
  <?php if($screen==='inbox')require __DIR__.'/levelgamehub-thread-header.php';?>
  <?php if(count($messages)===50||$before):?><nav class="message-history" aria-label="Historia wiadomości">
   <?php if(count($messages)===50):?><a href="<?=e($link.(str_contains($link,'?')?'&':'?').'before='.(int)$messages[0]['id'])?>">Starsze wiadomości</a><?php endif;?>
   <?php if($before):?><a href="<?=e($link)?>">Najnowsze wiadomości</a><?php endif;?>
  </nav><?php endif;?>
  <?php $canReply=!$before&&($screen==='chat'||lgh_dm_available($uid,$peer,$config));?>
  <div class="message-list" data-poll="<?=e($poll)?>" data-live="<?=$poll?e(str_replace('/rozmowa?','/rozmowa/live?',$poll)):''?>" data-viewer="<?=$uid?>" aria-label="Wiadomości" tabindex="0">
  <?php foreach($messages as $msg)lgh_message_markup($msg,$uid,$canReply);if(!$messages):?><p class="empty" data-empty>Tu pojawią się wiadomości.</p><?php endif;?></div>
  <?php if($canReply):?><form class="message-compose" <?=$screen==='inbox'?'data-messenger-compose':''?> method="post" action="<?=e($link)?>"><?=lgh_form('send')?><input type="hidden" name="client_key" value="<?=bin2hex(random_bytes(16))?>"><input type="hidden" name="reply_to" value=""><div class="reply-preview" data-reply-preview hidden>Odpowiedź do <strong></strong><button class="text-action" data-reply-cancel type="button">Anuluj</button></div><p class="notice problem chat-error" data-chat-error role="alert" hidden></p><textarea name="body" <?=$screen==='chat'?'data-mention':''?> aria-label="Wiadomość" placeholder="Napisz wiadomość…" maxlength="2000" required></textarea><button class="button">Wyślij</button></form><?php elseif(!$before&&$screen==='inbox'):?><p class="muted">Ustawienia odbiorcy blokują nowe wiadomości.</p><?php endif;?>
 </section><?php elseif($screen==='inbox'&&$blocked):?><section class="panel messenger-thread">
  <?php require __DIR__.'/levelgamehub-thread-header.php';?>
  <p class="empty">Rozmowa jest niedostępna.</p>
 </section><?php endif;?>
<?php elseif($screen==='forum'):?>
 <div class="lf-public">
  <?php if($forumNotice=setting('forum_notice',''))lf_notice($forumNotice);?>
  <?php if(setting('forum_readonly','0')==='1')lf_notice('Forum jest w trybie tylko do odczytu.');?>
  <?=$forumContent?>
 </div>
<?php elseif($screen==='post'):lgh_post_markup($entry,$viewer,true);?>
<?php elseif($screen==='friends'):?>
 <form class="panel search" method="get"><label for="player-search">Znajdź gracza</label><div><input id="player-search" name="q" maxlength="50" value="<?=e(is_string($_GET['q']??null)?$_GET['q']:'')?>" placeholder="Nick lub nazwa profilu"><button class="button">Szukaj</button></div></form>
 <?php $query=is_string($_GET['q']??null)?trim($_GET['q']):'';if(strlen($query)<=200&&mb_strlen($query)>=2):$found=lgh_db("SELECT id,username,display_name,avatar FROM users WHERE status='active' AND id<>? AND (LOCATE(?,username)>0 OR LOCATE(?,COALESCE(display_name,''))>0) ORDER BY username LIMIT 30",[$uid,$query,$query])->fetchAll();?>
 <div class="section-heading"><h2>Wyniki wyszukiwania</h2></div><?php if($found)lgh_players($found,$uid);else echo '<div class="panel empty">Brak wyników.</div>';endif;?>
 <div class="section-heading"><h2>Znajomi i zaproszenia</h2></div><?php if($friends)lgh_players($friends,$uid);else echo '<div class="panel empty">Jeszcze nie masz znajomych.</div>';?>
 <?php $blocks=lgh_db('SELECT u.id,u.username,u.display_name,u.avatar FROM lgh_blocks b JOIN users u ON u.id=b.peer_id WHERE b.user_id=? ORDER BY u.username LIMIT 100',[$uid])->fetchAll();if($blocks):?><div class="section-heading"><h2>Zablokowani gracze</h2></div><?php lgh_players($blocks,$uid);endif;?>
<?php elseif($screen==='search'):?>
 <form class="panel search" method="get"><label for="hub-query">Szukaj graczy i wpisów</label><div><input id="hub-query" name="q" type="search" maxlength="60" value="<?=e($searchTerm)?>" required><button class="button">Szukaj</button></div></form>
 <?php if(mb_strlen($searchTerm)>=2):
 $people=lgh_db("SELECT id,username,display_name,avatar FROM users WHERE status='active' AND (LOCATE(?,username)>0 OR LOCATE(?,COALESCE(display_name,''))>0) ORDER BY username LIMIT 15",[$searchTerm,$searchTerm])->fetchAll();
 $found=lgh_db("SELECT slug,title,category,created_at,thumbnail FROM posts WHERE deleted_at IS NULL AND status='published' AND LOCATE(?,title)>0 ORDER BY created_at DESC LIMIT 15",[$searchTerm])->fetchAll();
 $topics=$config['forum']?lgh_db("SELECT t.id,t.title FROM lf_topics t JOIN lf_boards b ON b.id=t.board_id WHERE t.deleted=0 AND b.staff_only=0 AND LOCATE(?,t.title)>0 ORDER BY t.id DESC LIMIT 15",[$searchTerm])->fetchAll():[]; ?>
 <section class="panel"><div class="section-heading"><h2>Gracze</h2></div><?php if($people)lgh_players($people,$uid);else echo '<p class="muted">Brak wyników.</p>';?></section>
 <section class="panel"><div class="section-heading"><h2>Aktualności i wydarzenia</h2></div><?php lgh_updates($found);?></section>
 <?php if($config['forum']):?><section class="panel"><div class="section-heading"><h2>Forum</h2></div><?php foreach($topics as $topic):?><a class="update" href="/forum?topic=<?=(int)$topic['id']?>"><?=e($topic['title'])?></a><?php endforeach;if(!$topics)echo '<p class="muted">Brak wyników.</p>';?></section><?php endif;?>
 <?php elseif($searchTerm!==''):?><p class="notice">Wpisz co najmniej dwa znaki.</p><?php endif;?>
<?php elseif($screen==='person'||$screen==='profile'):require __DIR__.'/levelgamehub-profile-page.php';?>
<?php elseif($screen==='settings'):
 lgh_account_tabs($uid,true);
 lgh_player_edit($viewer,lgh_social_profile($uid),(string)$notice,$error);
 ?>
<?php else:?><div class="panel empty">Ten widok jest niedostępny. <a href="/">Wróć do Huba</a>.</div><?php endif;?>
</main>
<?php if($screen==='home'&&$sections['sidebar']):?><aside class="right" data-hub-presence>
 <?php if($sections['presence']):?><section class="panel lg-pulse"><div class="lg-caption">Społeczność</div><div class="lg-count"><i></i><strong data-online-count><?=lgh_online_count()?></strong> online w Hubie</div>
 <?php if($viewer):?><a href="/hub/znajomi">Zobacz znajomych <?=lg_symbol('out')?></a><?php else:?><a href="/register">Załóż konto <?=lg_symbol('out')?></a><?php endif;?></section><?php endif;?>
 <?php if(!empty($viewer['can_access_admin'])&&lgh_can_moderate($viewer)):require __DIR__.'/mod-shortcuts.php';endif;?>
 <?php if($sections['servers']??true):?><section class="panel"><div class="section-heading"><h2>Status serwerów</h2></div><?php foreach(array_slice($servers,0,6) as $s):?><a class="side-row" href="/#serwery" data-hub-server="<?=(int)$s['id']?>"><span class="status-dot <?=$s['status']==='online'?'online':''?>" data-dot></span><strong><?=e($s['name'])?></strong><span data-status-summary><?=$s['status']==='online'?(int)$s['players'].' / '.(int)$s['max_players']:e($s['status_label']?:'Brak danych')?></span></a><?php endforeach;if(!$servers):?><p class="muted">Adres sieci Minecraft</p><button class="lg-ip" data-copy="<?=e($config['server_address'])?>"><?=e($config['server_address'])?></button><?php endif;?></section><?php endif;?>
 <?php if($viewer&&$sections['presence']):?><section class="panel">
  <div class="section-heading"><h2>Znajomi online</h2><a href="/hub/znajomi">Znajomi</a></div>
  
  <div data-online-friends><?php lgh_online_friends_markup($uid);?></div>
 </section><?php endif;?>
 <?php if($config['events']):?><section class="panel"><div class="section-heading"><h2>Wydarzenia</h2><a href="/hub/wydarzenia">Kalendarz</a></div><?php lgh_event_cards($events,true);?></section><?php endif;?>
</aside><?php endif;?></div>
<nav class="bottom" aria-label="Nawigacja mobilna"><?php foreach(['home','draws','forum'] as $key){if(isset($nav[$key]))lgh_nav_link($key,$nav[$key],$activeScreen,$unread,true);}?>
<button type="button" class="hub-mobile-menu-toggle" aria-label="Otwórz menu" aria-haspopup="dialog" aria-expanded="false" aria-controls="hub-mobile-menu" data-hub-menu-open><svg class="nav-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg><span>Menu</span><?php if($unread):?><span class="unread" aria-label="Nieprzeczytane rozmowy: <?=$unread?>"><?=$unread?></span><?php endif;?></button></nav>
<dialog class="hub-mobile-menu" id="hub-mobile-menu" aria-labelledby="hub-mobile-menu-title">
<header class="hub-mobile-menu-heading"><h2 id="hub-mobile-menu-title">Menu</h2><button class="hub-mobile-menu-close" type="button" aria-label="Zamknij menu" data-hub-menu-close autofocus>×</button></header>
<nav aria-label="Menu gracza"><?php foreach(['crew','inbox','chat','profile','friends','servers','levelheart','game_badges','events','settings','admin_chat','admin'] as $key){if(isset($nav[$key]))lgh_nav_link($key,$nav[$key],$activeScreen,$unread);}?><?php lgh_display_custom_links($config,$sections);?></nav>
</dialog>
<?php if($sections['footer']):?><footer class="hub-footer"><span><?=e(setting('footer_text',$config['name']))?></span>
<?php foreach(json_decode(setting('footer_links','[]'),true)?:[] as $item):if(!is_array($item)||empty($item['label'])||empty($item['url']))continue;?>
<a href="<?=e(le_url($item['url']))?>"><?=e($item['label'])?></a><?php endforeach;?>
<?php if($config['forum']):?><a href="/forum">Forum</a><?php endif;?><a href="/cookies">Pliki cookies</a><a href="https://cms.levelgame.pl/" rel="noopener noreferrer">LevelEngine · by LevelStudio</a><?php if(!$viewer):?><a href="/login">Zaloguj się</a><?php endif;?></footer><?php endif;?>
<?php if($config['pwa']&&$config['install_button']):?><dialog class="panel" data-install-help><p>W menu udostępniania wybierz „Do ekranu początkowego”, a następnie otwórz witrynę jako aplikację.</p><form method="dialog"><button class="button secondary">Zamknij</button></form></dialog><?php endif;?>
<?php require __DIR__.'/cookie-notice.php'; ?>
</body></html>
