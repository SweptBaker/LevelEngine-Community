<?php
declare(strict_types=1);
$title='Włącz powiadomienia';$hubPushPage=true;
require __DIR__.'/header.php';
?>
<main class="auth"><section class="card auth-card hub-push-welcome">
    <h1>Konto gotowe</h1>
    <p>Włącz powiadomienia na tym urządzeniu, aby od razu wiedzieć, gdy ktoś do Ciebie napisze.</p>
    <?php require __DIR__.'/levelgamehub-push-control.php'; ?>
    <p><a class="btn" href="/hub/gracz/<?=(int)$viewer['id']?>">Przejdź do profilu</a></p>
</section></main>
<?php require __DIR__.'/footer.php'; ?>
