<dialog class="panel levelface-dialog" id="zmien-levelface" aria-labelledby="levelface-title" data-levelface-dialog <?=$error&&($_POST['action']??null)==='profile_avatar'?'data-open-on-error':''?>>
    <div class="section-heading"><h2 id="levelface-title">Zmień LevelFace</h2>
        <form method="dialog"><button type="submit" class="button secondary" aria-label="Zamknij okno zmiany zdjęcia">Zamknij</button></form>
    </div>
    <?php if($error&&($_POST['action']??null)==='profile_avatar'):?><p class="notice problem" role="alert"><?=e($error)?></p><?php endif;?>
    <form method="post" action="<?=e($profilePath)?>" enctype="multipart/form-data" class="stack" data-avatar-crop>
        <?=lgh_form('profile_avatar')?>
        <label>Nowe zdjęcie profilowe<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" required></label>
        <small class="muted">Do 3 MB. Zdjęcie pojawi się także w Twojej galerii.</small>
        <?php require __DIR__.'/avatar-crop.php'; ?>
        <div class="levelface-save"><button class="button" type="submit">Zapisz LevelFace</button></div>
    </form>
</dialog>
