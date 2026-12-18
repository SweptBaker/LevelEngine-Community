<?php
declare(strict_types=1);

if (!isset($viewer, $adminChatRows, $adminChatDraft, $adminChatError) || !is_array($viewer) ||
    ($viewer['status'] ?? '') !== 'active' || !function_exists('lg_team_adminchat') ||
    !lg_team_adminchat($viewer) || !function_exists('csrf_field')) {
    http_response_code(404);
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    echo 'Nie znaleziono strony.';
    return;
}
$chatZone=new DateTimeZone('Europe/Warsaw');
$chatToday=(new DateTimeImmutable('today',$chatZone))->format('Y-m-d');
$chatYesterday=(new DateTimeImmutable('yesterday',$chatZone))->format('Y-m-d');
$chatDay='';
$chatUsername=(string)($viewer['username']??'');
?>
<!doctype html>
<html lang="pl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive">
<title>AdminChat · <?=e(setting('site_name','Portal'))?></title>
<link rel="stylesheet" href="/assets/hub/admin-chat.css?v=166">
<?php if($adminChatBefore===null&&$adminChatError===''):?><script src="/assets/hub/admin-chat.js?v=166" defer></script><?php endif;?>
</head>
<body>
<header class="ac-top">
 <div class="ac-shell ac-top-inner">
  <a class="ac-brand" href="/" aria-label="Strona główna"><span class="ac-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 17h6v-4h6V9h6V5h-7v4H8v4H3z" fill="currentColor"/></svg></span><span><?=e(setting('site_name','Portal'))?></span></a>
  <a class="ac-back" href="/"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 6-6 6 6 6M6 12h12"/></svg> Wróć do Huba</a>
 </div>
</header>
<main class="ac-shell adminchat" data-adminchat-live="<?=$adminChatBefore===null&&$adminChatError===''?'yes':'no'?>">
 <section class="ac-hero" aria-labelledby="adminchat-title">
  <div class="ac-hero-main">
   <span class="ac-hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5h16v12h-9l-5 3v-3H4zM8 9h8m-8 4h5"/></svg></span>
   <div><p class="ac-kicker">LEVELGAME / EKIPA</p><h1 id="adminchat-title">AdminChat</h1><p class="ac-intro">Ustalenia, zgłoszenia i szybkie sprawy ekipy w jednym miejscu.</p></div>
  </div>
  <span class="ac-private"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 11h12v9H6zM9 11V8a3 3 0 0 1 6 0v3m-3 4v2"/></svg> Tylko dla ekipy</span>
 </section>
 <section class="ac-room" aria-label="Rozmowa ekipy">
  <div id="adminchat-history">
   <nav class="ac-toolbar" aria-label="Historia rozmowy">
    <strong><?=$adminChatBefore===null?'Rozmowa ekipy':'Archiwum rozmowy'?></strong>
    <div>
     <?php if ($adminChatOlder !== null): ?><a href="/hub/adminchat?before=<?=$adminChatOlder?>">Starsze</a><?php endif; ?>
     <a href="/hub/adminchat#adminchat-recent"><?=$adminChatBefore===null?'Odśwież':'Najnowsze'?></a>
    </div>
   </nav>
   <div class="ac-scroll" data-ac-scroll tabindex="0" aria-label="Wiadomości">
   <?php if (!$adminChatRows): ?>
    <div class="ac-empty">
     <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v12h-9l-5 3v-3H4zM9 11h6"/></svg>
     <strong>Tu zaczyna się rozmowa</strong><p>Nie ma jeszcze wiadomości na tej stronie.</p>
    </div>
   <?php else: ?>
   <ol class="ac-log">
    <?php foreach ($adminChatRows as $message):
      $who=(string)($message['username']??'Usunięte konto');
      $first=mb_strtoupper(mb_substr($who,0,1,'UTF-8'),'UTF-8');
      $own=$chatUsername!==''&&$chatUsername===$who;
      $stamp=(new DateTimeImmutable('@'.(int)$message['sent_at']))->setTimezone($chatZone);
      $day=$stamp->format('Y-m-d');
      if($day!==$chatDay):
       $chatDay=$day;
       $dayLabel=$day===$chatToday?'Dzisiaj':($day===$chatYesterday?'Wczoraj':$stamp->format('d.m.Y'));
    ?>
     <li class="ac-date"><span><?=e($dayLabel)?></span></li>
    <?php endif; ?>
     <li class="ac-message<?=$own?' ac-own':''?>" data-ac-id="<?=(int)$message['id']?>">
      <span class="ac-avatar" aria-hidden="true"><?=e($first)?></span>
      <div class="ac-bubble">
       <div class="ac-meta"><strong><?=$own?'Ty':e($who)?></strong><time datetime="<?=e($stamp->format(DATE_ATOM))?>"><?=e($stamp->format('H:i'))?></time></div>
       <p><?=e($message['body'])?></p>
      </div>
     </li>
    <?php endforeach; ?>
   </ol>
   <?php endif; ?>
   </div>
  </div>
  <div id="adminchat-recent" class="ac-announcement" role="status" hidden></div>
  <?php if ($adminChatError !== ''): ?><p class="ac-error" role="alert"><?=e($adminChatError)?></p><?php endif; ?>
  <form action="/hub/adminchat#adminchat-recent" method="post" id="adminchat-compose" class="ac-compose">
   <?=csrf_field()?>
   <div class="ac-compose-text">
    <label for="adminchat-body">Wiadomość do ekipy</label>
    <textarea id="adminchat-body" name="body" rows="2" maxlength="1500" placeholder="Napisz do ekipy…" required><?=e($adminChatDraft)?></textarea>
   </div>
   <button type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21 3-7 18-3-8-8-3 18-7Zm0 0L11 13"/></svg> Wyślij</button>
  </form>
 </section>
</main>
</body>
</html>
