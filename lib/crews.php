<?php
declare(strict_types=1);
require_once __DIR__.'/levelgame-team.php';
const LG_MODES=['surv'=>'Survival','ob'=>'OneBlock','lobby'=>'Lobby'];
const LG_GOALS=['build'=>'Budowanie','explore'=>'Eksploracja','help'=>'Pomoc na start','event'=>'Wspólny event','chill'=>'Gra na luzie'];
const LG_CREW_TIMEZONE='Europe/Warsaw';
const LG_CREW_MAX_DAYS=90;
const LG_CREW_TECHNICAL='technical';
const LG_CREW_TECHNICAL_LABEL='Prace techniczne / testy';

function lg_crew_staff(?array $viewer):bool {return $viewer!==null&&lg_team_technical($viewer);}
function lg_crew_goals(?array $viewer):array {
    return lg_crew_staff($viewer)?LG_GOALS+[LG_CREW_TECHNICAL=>LG_CREW_TECHNICAL_LABEL]:LG_GOALS;
}
function lg_crew_goal_label(string $goal):string {
    return $goal===LG_CREW_TECHNICAL?LG_CREW_TECHNICAL_LABEL:(LG_GOALS[$goal]??'Wspólna gra');
}
function lg_crew_start(array $input,int $now):int {
    $timeMode=$input['time_mode']??null;
    if($timeMode===null&&isset($input['delay'])){
        // Existing open tabs can still submit the old short-delay choices.
        $delay=filter_var($input['delay'],FILTER_VALIDATE_INT);
        if(in_array($delay,[0,15,30,60,120,180],true))return $now+60*$delay;
    }
    if($timeMode==='now')return $now;
    $value=$input['starts_at_local']??null;
    if($timeMode!=='scheduled'||!is_string($value)||!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/D',$value))
        throw new InvalidArgumentException('Wybierz dzień i godzinę startu.');
    $tz=new DateTimeZone(LG_CREW_TIMEZONE);
    $parsed=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,$tz);
    if(!$parsed||$parsed->format('Y-m-d\TH:i')!==$value)
        throw new InvalidArgumentException('Wybierz prawidłowy dzień i godzinę w czasie polskim.');
    $starts=$parsed->getTimestamp();
    if($starts<=$now)throw new InvalidArgumentException('Wybierz termin w przyszłości albo opcję „Teraz”.');
    $latest=(new DateTimeImmutable('@'.$now))->setTimezone($tz)->modify('+'.LG_CREW_MAX_DAYS.' days')->getTimestamp();
    if($starts>$latest)throw new InvalidArgumentException('Możesz zaplanować ekipę na maksymalnie '.LG_CREW_MAX_DAYS.' dni do przodu.');
    return $starts;
}

function lg_crew_action(int $uid,string $op,?array $viewer=null):string {
    $id=(int)($_POST['crew']??0);
    $pdo=db();
    $pdo->beginTransaction();
    try {
        $now=time();
        lgh_db("SELECT id FROM users WHERE id=? FOR UPDATE",[$uid]);
        if($op==='create'){
            $mode=$_POST['mode']??null;$goal=$_POST['goal']??null;
            $seats=filter_var($_POST['seats']??'',FILTER_VALIDATE_INT);
            if(!is_string($mode)||!isset(LG_MODES[$mode])||!is_string($goal)||$seats===false||$seats<2||$seats>8)
                throw new InvalidArgumentException('Sprawdź tryb, cel i liczbę osób.');
            if($goal===LG_CREW_TECHNICAL&&((int)($viewer['id']??0)!==$uid||!lg_crew_staff($viewer)))
                throw new InvalidArgumentException('Prace techniczne / testy publikują tylko administratorzy i moderatorzy.');
            if($goal!==LG_CREW_TECHNICAL&&!isset(LG_GOALS[$goal]))
                throw new InvalidArgumentException('Wybierz cel z listy.');
            $starts=lg_crew_start($_POST,$now);
            lgh_db('DELETE FROM lgh_crews WHERE starts<=?',[$now-3600]);
            if(lgh_db('SELECT id FROM lgh_crews WHERE host_id=?',[$uid])->fetchColumn())
                throw new InvalidArgumentException('Masz już aktywną ekipę. Zamknij ją przed utworzeniem nowej.');
            lgh_db('INSERT INTO lgh_crews(host_id,mode,goal,starts,seats) VALUES(?,?,?,?,?)',[$uid,$mode,$goal,$starts,$seats]);
            $id=(int)$pdo->lastInsertId();
            lgh_db('INSERT INTO lgh_crew_members VALUES(?,?)',[$id,$uid]);
            $msg='Ekipa utworzona. Zapisy potrwają do godziny po starcie.';
        }else{
            $row=lgh_db('SELECT * FROM lgh_crews WHERE id=? AND starts>? FOR UPDATE',[$id,$now-3600])->fetch();
            if(!$row)throw new InvalidArgumentException('Zapisy już się skończyły.');
            $host=(int)$row['host_id'];
            $members=array_map('intval',lgh_db('SELECT player_id FROM lgh_crew_members WHERE crew_id=? FOR UPDATE',[$id])->fetchAll(PDO::FETCH_COLUMN));
            if($op==='close'&&$uid===$host){
                lgh_db('DELETE FROM lgh_crews WHERE id=?',[$id]);
                foreach($members as $peer)if($peer!==$uid)lgh_notify($peer,'crew_closed',$id,$uid,"crew_closed:$id:$peer");
                $msg='Ogłoszenie zamknięte.';
            }elseif($op==='leave'&&$uid!==$host&&in_array($uid,$members,true)){
                lgh_db('DELETE FROM lgh_crew_members WHERE crew_id=? AND player_id=?',[$id,$uid]);
                $msg='Opuszczono ekipę.';
            }elseif($op==='join'&&!in_array($uid,$members,true)){
                if(count($members)>=(int)$row['seats'])throw new InvalidArgumentException('Ktoś zajął ostatnie miejsce.');
                if(!lgh_user($host))throw new InvalidArgumentException('Ta ekipa jest niedostępna.');
                foreach($members as $peer)if(lgh_blocked($uid,$peer))throw new InvalidArgumentException('Ta ekipa jest niedostępna.');
                lgh_db('INSERT INTO lgh_crew_members VALUES(?,?)',[$id,$uid]);
                lgh_notify($host,'crew_join',$id,$uid,"crew_join:$id:$uid");
                $msg='Jesteś w ekipie!';
            }else throw new InvalidArgumentException('Odśwież listę ekip.');
        }
        $pdo->commit();
        return $msg;
    } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lg_crew_rows(int $uid,?array $viewer=null):array {
    if(!$uid)return [];
    $rows=lgh_db("SELECT c.* FROM lgh_crews c JOIN users u ON u.id=c.host_id AND u.status='active'
        WHERE c.starts>? AND (EXISTS(SELECT 1 FROM lgh_crew_members m WHERE m.crew_id=c.id AND m.player_id=?)
        OR NOT EXISTS(SELECT 1 FROM lgh_crew_members m JOIN lgh_blocks b ON (b.peer_id=m.player_id AND b.user_id=?) OR (b.user_id=m.player_id AND b.peer_id=?) WHERE m.crew_id=c.id))
        ORDER BY (host_id=?) DESC, EXISTS(SELECT 1 FROM lgh_crew_members m WHERE m.crew_id=c.id AND m.player_id=?) DESC,starts,id LIMIT 60",
        [time()-3600,$uid,$uid,$uid,$uid,$uid])->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
    if(!$rows)return [];
    $ids=implode(',',array_map('intval',array_keys($rows)));
    $members=lgh_db("SELECT m.crew_id,u.id,u.username,u.display_name,u.avatar FROM lgh_crew_members m JOIN users u ON u.id=m.player_id AND u.status='active' WHERE m.crew_id IN ($ids) AND NOT EXISTS(SELECT 1 FROM lgh_blocks b WHERE (b.peer_id=u.id AND b.user_id=?) OR (b.user_id=u.id AND b.peer_id=?))",[$uid,$uid]);
    foreach($members as $m)$rows[$m['crew_id']]['players'][$m['id']]=$m;
    return $rows;
}
