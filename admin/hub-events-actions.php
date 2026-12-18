<?php
declare(strict_types=1);
if(!isset($admin)){http_response_code(404);exit;}
if(lg_site_profile()!=='network'||!has_permission('manage_content',$admin)){http_response_code(403);exit('Brak dostępu do wydarzeń.');}
require_once dirname(__DIR__).'/lib/levelgamehub.php';
require_once dirname(__DIR__).'/lib/levelgamehub-activity.php';
$eventLabels=['draft'=>'Szkic','published'=>'Opublikowane','cancelled'=>'Odwołane'];

if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    $pdo=db();
    try {
        if(!csrf_ok())throw new InvalidArgumentException('Sesja formularza wygasła.');
        $action=$_POST['action']??'';$id=(int)($_POST['id']??0);$revision=(int)($_POST['revision']??0);
        if(!in_array($action,['event_save','event_delete'],true))throw new InvalidArgumentException('Nieznana operacja.');
        $pdo->beginTransaction();
        $previous=$id>0?lgh_db('SELECT * FROM lgh_events WHERE id=? FOR UPDATE',[$id])->fetch():null;
        if($id>0&&(!$previous||(int)$previous['edit_version']!==$revision))throw new InvalidArgumentException('Wydarzenie zmieniło się w innym oknie. Odśwież formularz.');
        if($action==='event_delete') {
            if(!$previous||$previous['status']!=='draft')throw new InvalidArgumentException('Usunąć można tylko szkic.');
            lgh_db('DELETE FROM lgh_events WHERE id=?',[$id]);audit_log('hub.event_deleted','event',(string)$id);$pdo->commit();
            flash('Usunięto szkic.');redirect(admin_url('hub_events'));
        }
        $title=lgh_text('title',150);$description=lgh_text('description',7000);
        $location=is_string($_POST['location']??null)?trim($_POST['location']):'';
        if(strlen($location)>720||mb_strlen($location)>180||!mb_check_encoding($location,'UTF-8'))throw new InvalidArgumentException('Miejsce może mieć do 180 znaków.');
        $game=$_POST['game']??'';$status=$_POST['status']??'';
        if(!is_string($game)||!isset(lgh_event_games()[$game])||!is_string($status)||!isset($eventLabels[$status]))throw new InvalidArgumentException('Sprawdź grę i status wydarzenia.');
        if($status==='draft'&&$previous&&$previous['status']!=='draft')throw new InvalidArgumentException('Opublikowane wydarzenie możesz odwołać.');
        if($status==='cancelled'&&(!$previous||$previous['status']==='draft'))throw new InvalidArgumentException('Możesz odwołać opublikowane wydarzenie.');
        $start=lgh_event_parse_time(lgh_text('starts_at',16));
        $rawEnd=$_POST['ends_at']??'';$end=$rawEnd===''?null:lgh_event_parse_time(lgh_text('ends_at',16));
        if($end!==null&&$end<=$start)throw new InvalidArgumentException('Koniec wydarzenia musi wypadać po starcie.');
        if($status==='published'&&(!$previous||$previous['status']!=='published')&&$start<=time())throw new InvalidArgumentException('Nowe wydarzenie musi zaczynać się w przyszłości.');
        $rawCapacity=$_POST['capacity']??'';
        if(!is_string($rawCapacity)||($rawCapacity!==''&&!preg_match('/^[1-9][0-9]{0,3}$/D',$rawCapacity)))throw new InvalidArgumentException('Podaj limit od 1 do 9999 albo zostaw puste pole.');
        $capacity=$rawCapacity!==''?(int)$rawCapacity:null;
        if($previous&&$capacity!==null&&$capacity<(int)lgh_db('SELECT COUNT(*) FROM lgh_event_signups WHERE event_id=?',[$id])->fetchColumn())throw new InvalidArgumentException('Limit jest niższy od liczby obecnych uczestników.');
        $fields=[$title,$game,$description,$location,$start,$end,$capacity,$status];
        if($previous) {
            lgh_db('UPDATE lgh_events SET title=?,game=?,description=?,location=?,starts_at=?,ends_at=?,capacity=?,status=?,edit_version=edit_version+1 WHERE id=?',[...$fields,$id]);
            if($previous['status']!==$status&&$status==='cancelled')lgh_notify_event_change($id,'event_cancelled',$revision+1);
            elseif($status==='published'&&($previous['status']==='cancelled'||(int)$previous['starts_at']!==$start||($previous['ends_at']===null?null:(int)$previous['ends_at'])!==$end||$previous['location']!==$location))lgh_notify_event_change($id,'event_changed',$revision+1);
        }else {
            lgh_db('INSERT INTO lgh_events(title,game,description,location,starts_at,ends_at,capacity,status) VALUES(?,?,?,?,?,?,?,?)',$fields);$id=(int)$pdo->lastInsertId();
        }
        audit_log('hub.event_saved','event',(string)$id,['status'=>$status]);$pdo->commit();flash('Zapisano wydarzenie.');redirect(admin_url('hub_events',['event'=>$id]));
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e instanceof PDOException?'Nie udało się zapisać wydarzenia.':$e->getMessage();}
}
