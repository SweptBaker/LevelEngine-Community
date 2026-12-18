<?php
declare(strict_types=1);
if(!isset($admin)||(int)($admin['role_id']??0)!==1||lg_site_profile()!=='network'){http_response_code(403);exit('Brak dostępu.');}
require_once dirname(__DIR__).'/lib/levelgamehub-discord.php';
$rows=lgh_discord_query('SELECT post_id,message_id,state,last_error,updated_at FROM lgh_discord_messages ORDER BY updated_at DESC LIMIT 30')->fetchAll();
$counts=lgh_discord_query('SELECT state,COUNT(*) FROM lgh_discord_messages GROUP BY state')->fetchAll(PDO::FETCH_KEY_PAIR);
$lastRun=setting('lgh_discord_worker_at','');
?>
<section class="panel" style="border-top:3px solid #ff8800">
    <h2>Integracje → Discord</h2>
    <p>Publiczne wpisy LevelFeed mogą pojawiać się na wybranym kanale Discord: nick, awatar, treść, link i opcjonalne zdjęcie. Komentarze, wiadomości prywatne i LevelChat nie są wysyłane.</p>
    <?php if(!empty($GLOBALS['lgh_discord_admin_error'])):?><p class="warning" role="alert"><?=e($GLOBALS['lgh_discord_admin_error'])?></p><?php endif;?>
    <form method="post" class="form-grid" autocomplete="off">
        <?=csrf_field()?><input type="hidden" name="action" value="lgh_discord_save">
        <label class="check"><input type="checkbox" name="enabled" value="1" <?=lgh_discord_enabled()?'checked':''?>> Udostępniaj nowe publiczne LevelFeedy na Discordzie</label>
        <label>Webhook Discord<input class="input" type="password" name="webhook" maxlength="512" autocomplete="new-password" placeholder="<?=setting('lgh_discord_webhook','')!==''?'Zapisany — puste pole zachowuje adres':'https://discord.com/api/webhooks/…'?>"></label>
        <p class="hint">Adres jest szyfrowany i nie jest wyświetlany ponownie. Zmiana webhooka dotyczy nowych wpisów; starsze wiadomości są synchronizowane przez ich pierwotny webhook, dopóki działa.</p>
        <label class="check"><input type="checkbox" name="images" value="1" <?=setting('lgh_discord_images','1')==='1'?'checked':''?>> Pokazuj dołączone zdjęcia na Discordzie</label>
        <button class="btn primary">Zapisz ustawienia</button>
    </form>
    <p class="hint">Wyłączenie zatrzymuje całą synchronizację i anuluje oczekujące publikacje. Po ponownym włączeniu wracają zmiany wcześniej wysłanych wiadomości; archiwum i wpisy z okresu wyłączenia nie są publikowane. Wyłączenie zdjęć usuwa je także z podglądów już zsynchronizowanych wpisów.</p>
    <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="lgh_discord_test"><button class="btn">Wyślij test na zapisany webhook</button></form>
    <p class="hint">Test działa również przy wyłączonej integracji. Pozostawia oznaczoną wiadomość testową na kanale.</p>
</section>
<section class="panel">
    <h2>Synchronizacja LevelFeed</h2>
    <p>Nowy wpis jest wysyłany bezpośrednio po publikacji. Edycje i usunięcia w HUB-ie również uruchamiają synchronizację. Ostatnia próba synchronizacji: <?=e($lastRun?:'brak')?>.</p>
    <?php if(lgh_discord_enabled()&&(int)($counts['pending']??0)>0):?><p class="warning" role="status">Na wysłanie czeka <?=(int)$counts['pending']?> wpisów. Kliknij „Synchronizuj teraz”, aby obsłużyć zaległą kolejkę. Sam test webhooka nie wysyła wpisów.</p><?php endif;?>
    <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="lgh_discord_sync"><button class="btn primary">Synchronizuj teraz</button></form>
    <p class="hint">Dla automatycznych ponowień po awarii lub ograniczeniu tempa Discorda uruchamiaj zadanie hostingu co minutę: <code>php /ścieżka/do/HUB/bin/levelfeed-discord-worker.php</code>. Może je zastąpić istniejące zadanie <code>bin/worker.php</code>. Nowe wpisy nie czekają na ten harmonogram. Jedno ręczne uruchomienie sprawdza do 20 rekordów.</p>
    <p>Blokowane są wszystkie oznaczenia Discord, w tym @everyone, @here, role i użytkownicy. Informacja o udostępnianiu pojawia się przy publikowaniu LevelFeedów i zdjęć.</p>
    <div style="overflow:auto"><table><thead><tr><th>Wpis</th><th>Stan</th><th>Wiadomość Discord</th><th>Informacja</th></tr></thead><tbody>
    <?php foreach($rows as $row):?><tr><td><a href="/hub/post/<?=(int)$row['post_id']?>">#<?=(int)$row['post_id']?></a></td><td><?=e(['pending'=>'oczekuje','sending'=>'wysyłanie','sent'=>'synchronizowany','uncertain'=>'sprawdź kanał','failed'=>'błąd','deleted'=>'usunięty z Discorda','skipped'=>'pominięty'][$row['state']]??$row['state'])?></td><td><?=e($row['message_id']??'—')?></td><td><?=e($row['last_error']??'—')?></td></tr><?php endforeach;?>
    </tbody></table></div>
    <details><summary>Wznów błędną lub niepotwierdzoną operację</summary>
        <p>Najpierw sprawdź kanał Discord. Jeśli wiadomość już istnieje, wklej jej ID (tryb dewelopera Discord → Kopiuj ID wiadomości). HUB zaktualizuje ją bez ponownej publikacji.</p>
        <form method="post" class="form-grid"><?=csrf_field()?><input type="hidden" name="action" value="lgh_discord_retry">
            <label>ID wpisu LevelFeed<input class="input" type="number" name="post_id" min="1" required></label>
            <label>ID istniejącej wiadomości Discord (opcjonalnie)<input class="input" name="message_id" inputmode="numeric" maxlength="20"></label>
            <label class="check"><input type="checkbox" name="confirmed_absent" value="1"> Sprawdziłem kanał: wiadomości nie ma, można ponowić publikację</label>
            <button class="btn">Wznów operację</button>
        </form>
    </details>
</section>
