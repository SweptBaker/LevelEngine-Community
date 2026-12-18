<?php
declare(strict_types=1);
require_once __DIR__.'/hub-campaigns.php';
require_once __DIR__.'/levelheart-icons.php';

function lh_badges():array {
    return lgh_db('SELECT b.*,c.title campaign,c.stage FROM lgh_heart_badges b
        LEFT JOIN lgh_campaigns c ON c.id=b.campaign_id ORDER BY b.goal IS NOT NULL,b.goal,b.id')->fetchAll(PDO::FETCH_ASSOC);
}
function lh_earned(int $uid):array {
    if(!$uid)return [];
    return lgh_db('SELECT b.*,a.pin,a.earned,COALESCE(p.show_all,0) show_all
        FROM lgh_heart_awards a JOIN lgh_heart_badges b ON b.id=a.badge_id
        LEFT JOIN lgh_heart_profiles p ON p.user_id=a.user_id WHERE a.user_id=?
        ORDER BY a.pin IS NULL,a.pin,a.earned DESC,b.id',[$uid])->fetchAll(PDO::FETCH_ASSOC);
}
function lh_number(mixed $raw,int $min=1):int {
    $id=filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>4294967295]]);
    if($id===false)throw new InvalidArgumentException('Sprawdź wybraną akcję i odznakę.');
    return $id;
}
function lh_save_badge(int $bid):void {
    $cid=lh_number($_POST['campaign_id']??null,0)?:null;
    $icon=lgh_text('icon',20);
    if(!isset(lh_icons()[$icon]))throw new InvalidArgumentException('Wybierz ikonę z listy.');
    $fields=[lgh_text('title',72),lgh_text('description',220),$icon,$cid];
    if($cid){
        if(!lgh_db('SELECT id FROM lgh_campaigns WHERE id=? FOR UPDATE',[$cid])->fetchColumn())
            throw new InvalidArgumentException('Nie znaleziono akcji.');
        if(lgh_db('SELECT id FROM lgh_heart_badges WHERE campaign_id=? AND id<>?',[$cid,$bid])->fetchColumn())
            throw new InvalidArgumentException('Ta akcja ma już odznakę. Edytuj ją poniżej.');
    }
    if($bid){
        $old=lgh_db('SELECT * FROM lgh_heart_badges WHERE id=? AND revision=? FOR UPDATE',
            [$bid,lh_number($_POST['revision']??null)])->fetch(PDO::FETCH_ASSOC);
        if(!$old||$old['goal']!==null)throw new InvalidArgumentException('Odśwież listę odznak.');
        if((int)$old['campaign_id']!==(int)$cid && lgh_db('SELECT 1 FROM lgh_heart_awards WHERE badge_id=? LIMIT 1',[$bid])->fetchColumn())
            throw new InvalidArgumentException('Przyznanej odznaki nie można przepiąć do innej akcji.');
        lgh_db('UPDATE lgh_heart_badges SET title=?,description=?,icon=?,campaign_id=?,revision=revision+1 WHERE id=?',[...$fields,$bid]);
    }else{
        lgh_db('INSERT INTO lgh_heart_badges(title,description,icon,campaign_id) VALUES(?,?,?,?)',$fields);
        $bid=(int)db()->lastInsertId();
    }
    audit_log('hub.levelheart.save','badge',(string)$bid);
}
// The caller locks the user row. Goal dates come from the qualifying participation.
function lh_reconcile(int $uid):void {
    $rows=lh_earned($uid);
    $owned=array_column($rows,'earned','id');
    $times=array_column(array_filter($rows,fn($b)=>$b['campaign_id']!==null),'earned');
    sort($times,SORT_NUMERIC);
    foreach(lgh_db('SELECT id,goal FROM lgh_heart_badges WHERE goal IS NOT NULL')->fetchAll(PDO::FETCH_ASSOC) as $goal){
        $id=(int)$goal['id'];$when=$times[(int)$goal['goal']-1]??null;
        if($when===null){
            if(isset($owned[$id]))lgh_db('DELETE FROM lgh_heart_awards WHERE user_id=? AND badge_id=?',[$uid,$id]);
        }elseif(!isset($owned[$id])||(int)$owned[$id]!== (int)$when){
            lgh_db('INSERT INTO lgh_heart_awards(user_id,badge_id,earned) VALUES(?,?,?)
                ON DUPLICATE KEY UPDATE earned=?',[$uid,$id,$when,$when]);
        }
    }
}
function lh_admin(array $admin):string {
    if(!has_permission('manage_settings',$admin)||!csrf_ok())throw new InvalidArgumentException('Brak dostępu do LevelHeart.');
    $op=$_POST['heart_op']??'';
    $bid=lh_number($_POST['badge_id']??null,0);
    $pdo=db();$pdo->beginTransaction();
    try{
        if($op==='save'){
            lh_save_badge($bid);$message='Odznaka została zapisana.';
        }else{
            if(!in_array($op,['grant','revoke'],true))throw new InvalidArgumentException('Wybierz operację.');
            $name=lgh_text('username',50);
            $user=lgh_db("SELECT id,username FROM users WHERE username=? AND status='active' FOR UPDATE",[$name])->fetch(PDO::FETCH_ASSOC);
            if(!$user||mb_strtolower($user['username'])!==mb_strtolower($name))throw new InvalidArgumentException('Sprawdź dokładny login aktywnego gracza.');
            $uid=(int)$user['id'];
            $badge=lgh_db('SELECT b.title,c.stage FROM lgh_heart_badges b JOIN lgh_campaigns c ON c.id=b.campaign_id WHERE b.id=? AND b.goal IS NULL FOR UPDATE',[$bid])->fetch(PDO::FETCH_ASSOC);
            if(!$badge)throw new InvalidArgumentException('Najpierw połącz odznakę z akcją.');
            if($op==='grant'){
                if(lgh_db('SELECT 1 FROM lgh_heart_awards WHERE user_id=? AND badge_id=?',[$uid,$bid])->fetchColumn())
                    throw new InvalidArgumentException('Ten gracz ma już tę odznakę.');
                lgh_db('INSERT INTO lgh_heart_awards(user_id,badge_id,earned) VALUES(?,?,?)',[$uid,$bid,time()]);
                $message='Przyznano';
            }else{
                if(($_POST['confirm']??'')!=='yes')throw new InvalidArgumentException('Potwierdź cofnięcie odznaki.');
                if(!lgh_db('DELETE FROM lgh_heart_awards WHERE user_id=? AND badge_id=?',[$uid,$bid])->rowCount())
                    throw new InvalidArgumentException('Ten gracz nie ma takiej odznaki.');
                $message='Cofnięto';
            }
            lh_reconcile($uid);
            audit_log('hub.levelheart.'.$op,'badge',$bid.'@'.$uid);
            $message.=' „'.$badge['title'].'” · @'.$user['username'].'.';
        }
        $pdo->commit();return $message;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lh_showcase(int $uid):void {
    if(!$uid||!csrf_ok())throw new InvalidArgumentException('Odśwież stronę profilu.');
    $pins=$_POST['pins']??[];
    if(!is_array($pins)||count($pins)>3)throw new InvalidArgumentException('Wybierz maksymalnie trzy odznaki.');
    $pins=array_map(fn($v)=>lh_number($v),array_values($pins));
    if(count(array_unique($pins))!==count($pins))throw new InvalidArgumentException('Wybierz różne odznaki.');
    $pdo=db();$pdo->beginTransaction();
    try{
        lgh_db('SELECT id FROM users WHERE id=? FOR UPDATE',[$uid])->fetchColumn();
        lgh_db('UPDATE lgh_heart_awards SET pin=NULL WHERE user_id=?',[$uid]);
        foreach($pins as $i=>$bid){
            if(!lgh_db('UPDATE lgh_heart_awards SET pin=? WHERE user_id=? AND badge_id=?',[$i+1,$uid,$bid])->rowCount())
                throw new InvalidArgumentException('Wybierz odznaki ze swojej kolekcji.');
        }
        $show=(int)(($_POST['show_all']??'')==='yes');
        lgh_db('INSERT INTO lgh_heart_profiles(user_id,show_all) VALUES(?,?) ON DUPLICATE KEY UPDATE show_all=?',[$uid,$show,$show]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lh_date(array $b):string {
    return (new DateTimeImmutable('@'.$b['earned']))->setTimezone(new DateTimeZone('Europe/Warsaw'))->format('d.m.Y');
}
function lh_details(array $b):string {
    return $b['title'].' · '.$b['description'].(isset($b['earned'])?' · '.lh_date($b):'');
}

function lh_pins(array $uids):array {
    static $cache=[];
    $ids=array_values(array_diff(array_unique(array_filter(array_map('intval',$uids))),array_keys($cache)));
    if($ids){
        $in=implode(',',array_fill(0,count($ids),'?'));
        foreach($ids as $id)$cache[$id]=[];
        $list=lgh_db("SELECT a.user_id,a.earned,b.title,b.description,b.icon FROM lgh_heart_awards a
            JOIN lgh_heart_badges b ON b.id=a.badge_id WHERE a.user_id IN ($in) AND a.pin IS NOT NULL ORDER BY a.pin",$ids);
        foreach($list as $b)$cache[(int)$b['user_id']][]=$b;
    }
    return $cache;
}
function lh_strip(int $uid):string {
    if(!lgh_config()['levelheart'])return '';
    $items=lh_pins([$uid])[$uid]??[];
    if(!$items)return '';
    $html='<a class="lh-strip" href="/hub/gracz/'.$uid.'#levelheart" aria-label="LevelHeart · '.e(implode(', ',array_column($items,'title'))).'">';
    foreach($items as $b)$html.='<span title="'.e(lh_details($b)).'">'.lh_icon($b['icon']).'</span>';
    return $html.'</a>';
}
