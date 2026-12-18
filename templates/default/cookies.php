<?php $title='Pliki cookies'; require __DIR__.'/header.php'; ?>
<main class="page container cookie-page">
    <article class="card">
        <h1>Pliki cookies</h1>
        <p><?=e(setting('site_name','Portal'))?> używa pliku cookie <code>levelengine</code> do obsługi sesji. Dzięki niemu serwis utrzymuje logowanie i potwierdza, że formularze wysyłasz z własnej sesji.</p>
        <p>Opcja „Zapamiętaj logowanie” używa dodatkowego pliku <code>le_remember</code> przez maksymalnie 30 dni na tym urządzeniu. Zawiera losowy token, bez hasła. Wylogowanie usuwa zapamiętany dostęp; zmiana hasła lub unieważnienie sesji odbiera dostęp starszym tokenom. Możesz odznaczyć tę opcję podczas logowania.</p>
        <p>Wybór języka w panelu administracyjnym może zostać zapamiętany na rok w pliku <code>le_admin_lang</code>. Przeglądarka zapamiętuje też zamknięcie komunikatu o cookies w pamięci lokalnej.</p>
        <p>Cookies i pamięć lokalną witryny możesz wyczyścić w ustawieniach przeglądarki. Usunięcie sesji wyloguje Cię z portalu. Jeśli zablokujesz cookies sesji, logowanie i wysyłanie formularzy mogą przestać działać.</p>
        <p><a href="/">Wróć do strony głównej</a></p>
    </article>
</main>
<?php require __DIR__.'/footer.php'; ?>
