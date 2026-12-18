<?php if(!isset($id,$viewer,$owner,$row))exit;?>
<?php if($owner):?>
<details class="lg-edit">
<summary>Edytuj wpis</summary>
<form method="post" action="<?=e($url)?>#post-<?=$id?>" data-lg-action="edit">
<?=lgh_form('edit_post',$id)?>
<input type="hidden" name="revision" value="<?=hash('sha256',$row['body'])?>">
<label>Treść wpisu<textarea name="body" data-mention maxlength="2400" rows="5" <?=!empty($row['shared_topic_visible'])?'':'required'?>><?=e($row['body'])?></textarea></label>
<div class="lg-actions"><button class="button" type="submit">Zapisz zmiany</button><button type="reset" class="button secondary">Anuluj</button><output></output></div>
<p role="status"></p>
</form>
</details>
<?php endif;?>
