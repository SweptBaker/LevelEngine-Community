<?php
declare(strict_types=1);
if(!isset($admin)){http_response_code(404);exit;}
if(lg_site_profile()!=='network'||!has_permission('manage_settings',$admin)){http_response_code(403);exit('Brak dostępu do kanałów.');}
require_once dirname(__DIR__).'/lib/levelgamehub.php';
require_once dirname(__DIR__).'/lib/levelgamehub-profiles.php';

if(($_SERVER['REQUEST_METHOD']??'')==='POST') {
    try {
        if(!csrf_ok()||($_POST['action']??'')!=='channel_save')throw new InvalidArgumentException('Odśwież formularz i spróbuj ponownie.');
        $slug=lgh_optional_field('slug',16);$title=lgh_text('title',48);$description=lgh_optional_field('description',220);
        $revision=(int)($_POST['revision']??0);$position=lgh_optional_field('position',4);$enabled=($_POST['enabled']??null)==='1';
        if(!preg_match('/^[a-z][a-z0-9_-]{1,15}$/D',$slug)||$slug==='dm'||!preg_match('/^\d{1,4}$/D',$position))throw new InvalidArgumentException('Identyfikator kanału musi mieć 2–16 znaków, zaczynać się od małej litery i zawierać litery, cyfry, myślniki lub podkreślenia.');
        $pdo=db();$pdo->beginTransaction();
        try {
            if($revision) {
                $changed=lgh_db('UPDATE lgh_channels SET title=?,description=?,position=?,enabled=?,edit_version=edit_version+1 WHERE slug=? AND edit_version=?',[$title,$description,(int)$position,(int)$enabled,$slug,$revision]);
                if($changed->rowCount()!==1)throw new InvalidArgumentException('Kanał został zmieniony w innym oknie. Odśwież formularz.');
            }else {
                $new=lgh_db('INSERT IGNORE INTO lgh_channels(slug,title,description,position,enabled) VALUES(?,?,?,?,?)',[$slug,$title,$description,(int)$position,(int)$enabled]);
                if($new->rowCount()!==1)throw new InvalidArgumentException('Identyfikator kanału jest już używany.');
            }
            audit_log('hub.channel_saved','channel',$slug);$pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        flash('Zapisano kanał.');redirect(admin_url('hub_chat',['channel'=>$slug]));
    }catch(Throwable $e){$error=$e instanceof PDOException?'Nie udało się zapisać kanału.':$e->getMessage();}
}
