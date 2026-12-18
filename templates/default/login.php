<?php $title=le_text('Zaloguj się'); require __DIR__.'/header.php'; ?>
<main class="auth">
    <section class="card auth-card">
        <h1><?=e($title)?></h1>
        <?php if(!empty($error)):?><div class="alert danger" role="alert"><?=e($error)?></div><?php endif;?>
        <form method="post" class="form-grid">
            <?=csrf_field()?>
            <label><?=e(le_text('Login lub e-mail'))?><input class="input" name="identity" required autocomplete="username"></label>
            <label><?=e(le_text('Hasło'))?><input class="input" type="password" name="password" required autocomplete="current-password"></label>
            <label class="check"><input type="checkbox" name="remember" value="1" <?=($_SERVER['REQUEST_METHOD']??'GET')!=='POST'||isset($_POST['remember'])?'checked':''?>> Zapamiętaj logowanie na tym urządzeniu przez 30 dni</label>
            <button class="btn primary" type="submit"><?=e(le_text('Zaloguj się'))?></button>
            <?php if(lgid_config()):?><button class="btn" type="submit" name="provider" value="levelgameid" formnovalidate>Zaloguj przez LevelGame ID</button><?php endif;?>
        </form>
        <div class="auth-alternatives">
            <p><a href="/account/forgot"><?=e(le_text('Nie pamiętam hasła'))?></a></p>
            <p><?=e(le_text('Nie masz jeszcze konta...'))?> <a href="/register"><?=e(le_text('Zarejestruj się'))?></a></p>
        </div>
    </section>
</main>
<?php require __DIR__.'/footer.php'; ?>
