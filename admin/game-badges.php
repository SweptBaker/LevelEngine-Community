<?php
declare(strict_types=1);
if(empty($hubSettings)||!isset($admin)||!has_permission('manage_settings',$admin))return;
$gameBadges=lgb_catalog(true);
?>
<link rel="stylesheet" href="/assets/hub/levelbadges.css?v=161">
<link rel="stylesheet" href="/assets/hub/game-badge-users.css?v=162">
<script src="/assets/hub/game-badge-users.js?v=162" defer></script>
<section class="panel lgb-panel" id="odznaki-graczy">
 <div class="panel-head"><div><h2>Odznaki graczy</h2><p>Osobna kolekcja za grę. Nie zmienia odznak LevelHeart ani nagród w Minecraftcie.</p></div><a class="btn" href="/hub/odznaki">Katalog publiczny</a></div>
 <form method="post" action="/admin/?tab=levelgamehub#odznaki-graczy" class="form-grid">
 <?=csrf_field()?><input type="hidden" name="action" value="game_badges">
 <div class="lgb-user-combobox">
 <label for="lgb-player-login">Dokładny login LevelHub</label>
 <input class="input" id="lgb-player-login" name="game_badge_user" maxlength="50" autocomplete="off" autocapitalize="none" spellcheck="false" required>
 <ul class="lgb-user-options" id="lgb-player-options" role="listbox" aria-label="Pasujące loginy LevelHub" hidden></ul>
 </div>
 <label>Odznaka<select class="input" name="game_badge_code" required><option value="">Wybierz</option>
 <?php foreach($gameBadges as $entry):?><option value="<?=e($entry['code'])?>"><?=e($entry['title'])?><?=$entry['available']?'':' (wstrzymana)'?></option><?php endforeach;?>
 </select></label>
 <div class="actions"><button class="btn primary" name="game_badge_op" value="grant">Przyznaj</button></div>
 <details><summary>Cofnij przyznaną odznakę</summary>
 <label><input type="checkbox" name="confirm_game_badge_revoke" value="yes"> Potwierdzam cofnięcie dla wybranego konta</label>
 <button class="btn danger" name="game_badge_op" value="revoke">Cofnij</button></details>
 </form>
 <details class="lgb-edit"><summary>Dodaj nową odznakę</summary>
 <form method="post" enctype="multipart/form-data" action="/admin/?tab=levelgamehub#odznaki-graczy" class="form-grid">
 <?=csrf_field()?><input type="hidden" name="action" value="game_badges"><input type="hidden" name="game_badge_op" value="create">
 <label>Nazwa<input class="input" name="game_badge_title" maxlength="72" required></label>
 <label>Warunek<textarea class="input" name="game_badge_criteria" maxlength="220" required></textarea></label>
 <label>Tryb<select class="input" name="game_badge_mode"><?php foreach(lgb_modes() as $mode=>$label):?><option value="<?=e($mode)?>"><?=e($label)?></option><?php endforeach;?></select></label>
 <label>Kwadratowy PNG, 32–512 px, maks. 512 KB<input class="input" type="file" name="game_badge_icon" accept="image/png" required></label>
 <label><input type="checkbox" name="game_badge_available" value="yes" checked> Pokaż w katalogu i pozwól przyznawać</label>
 <button class="btn primary" type="submit">Dodaj odznakę</button></form></details>
 <h3>Katalog</h3>
 <?php foreach($gameBadges as $entry):?>
 <details class="lgb-edit"><summary><img src="<?=e(lgb_icon($entry))?>" alt="" width="34" height="34"> <?=e($entry['title'])?></summary>
 <form method="post" enctype="multipart/form-data" action="/admin/?tab=levelgamehub#odznaki-graczy" class="form-grid">
 <?=csrf_field()?><input type="hidden" name="action" value="game_badges"><input type="hidden" name="game_badge_op" value="edit">
 <input type="hidden" name="game_badge_code" value="<?=e($entry['code'])?>"><input type="hidden" name="game_badge_revision" value="<?=(int)$entry['revision']?>">
 <label>Nazwa<input class="input" name="game_badge_title" maxlength="72" value="<?=e($entry['title'])?>" required></label>
 <label>Warunek<textarea class="input" name="game_badge_criteria" maxlength="220" required><?=e($entry['criteria'])?></textarea></label>
 <label>Zmień ikonę (opcjonalnie)<input class="input" type="file" name="game_badge_icon" accept="image/png"></label>
 <label><input type="checkbox" name="game_badge_available" value="yes" <?=$entry['available']?'checked':''?>> Można przyznawać i widać w katalogu (już zdobyte zostają)</label>
 <button class="btn" type="submit">Zapisz odznakę</button></form></details>
 <?php endforeach;?>
</section>
