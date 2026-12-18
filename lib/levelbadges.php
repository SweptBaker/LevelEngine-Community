<?php
declare(strict_types=1);

function lgb_modes():array {return ['community'=>'Społeczność','lobby'=>'Lobby','survival'=>'Survival','oneblock'=>'OneBlock'];}

function lgb_catalog(bool $includeClosed=false):array {
    return lgh_db('SELECT * FROM lgh_game_badges'.($includeClosed?'':' WHERE available=1').' ORDER BY sort_order,code')->fetchAll(PDO::FETCH_ASSOC);
}

function lgb_icon(array $badge):string {
    $uploaded=(string)($badge['icon_path']??'');
    if(preg_match('~^/uploads/game-badges/[a-f0-9]{32}\.png$~D',$uploaded))return $uploaded;
    $slug=(string)($badge['code']??'');
    return preg_match('/^[a-z0-9][a-z0-9-]{0,47}$/D',$slug)?'/assets/hub/levelbadges/'.$slug.'.png':'';
}

// Re-encode the upload; never publish the original name, bytes or metadata.
function lgb_store_png():?string {
    $file=$_FILES['game_badge_icon']??null;
    if($file===null)return null;
    if(!is_array($file)||!is_int($file['error']??null))throw new InvalidArgumentException('Nieprawidłowy plik ikony.');
    if($file['error']===UPLOAD_ERR_NO_FILE)return null;
    $src=$file['tmp_name']??null;
    if($file['error']!==UPLOAD_ERR_OK||!is_string($src)||!is_uploaded_file($src))
        throw new InvalidArgumentException('Nie udało się przesłać ikony.');
    $size=filesize($src);
    if($size===false||$size<1||$size>524288)throw new InvalidArgumentException('Ikona może ważyć maksymalnie 512 KB.');
    $info=@getimagesize($src);
    if(!$info||$info[2]!==IMAGETYPE_PNG||$info[0]!==$info[1]||$info[0]<32||$info[0]>512)
        throw new InvalidArgumentException('Wybierz kwadratowy PNG od 32 do 512 pikseli.');
    if(!function_exists('imagecreatefrompng')||!function_exists('imagepng'))
        throw new InvalidArgumentException('Włącz rozszerzenie PHP GD z obsługą PNG na hostingu.');
    $img=@imagecreatefrompng($src);
    if(!$img)throw new InvalidArgumentException('PNG jest uszkodzony lub nieobsługiwany.');
    $dir=dirname(__DIR__).'/uploads/game-badges';
    if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))throw new RuntimeException('Nie można utworzyć katalogu ikon.');
    $lock=fopen($dir.'/.quota.lock','c');
    if($lock===false)throw new RuntimeException('Nie można zabezpieczyć zapisu ikon.');
    $tmp=null;
    try{
        if(!flock($lock,LOCK_EX))throw new RuntimeException('Nie można zablokować katalogu ikon.');
        $quota=0;
        foreach(glob($dir.'/*.png')?:[] as $existing)$quota+=filesize($existing)?:0;
        if($quota+1100000>67108864)throw new InvalidArgumentException('Osiągnięto limit miejsca na ikony.');
        $tmp=tempnam($dir,'.badge-');
        if($tmp===false)throw new RuntimeException('Nie można zapisać ikony.');
        imagealphablending($img,false);
        imagesavealpha($img,true);
        if(!imagepng($img,$tmp,6)||!filesize($tmp)||!chmod($tmp,0644))
            throw new RuntimeException('Nie można zapisać ikony.');
        $name=bin2hex(random_bytes(16)).'.png';
        if(!rename($tmp,$dir.'/'.$name))throw new RuntimeException('Nie można zapisać ikony.');
        $tmp=null;
        return '/uploads/game-badges/'.$name;
    }finally{
        if(is_string($tmp)&&is_file($tmp))unlink($tmp);
        fclose($lock);
    }
}

function lgb_profile(int $owner,bool $isSelf):array {
    if($owner<=0)return ['visible'=>false,'awards'=>[],'pinned'=>null];
    $visible=(bool)lgh_db('SELECT is_public FROM lgh_game_badge_profiles WHERE user_id=?',[$owner])->fetchColumn();
    $awards=(!$isSelf&&!$visible)?[]:lgh_db(
        'SELECT b.*, a.awarded_at FROM lgh_game_badge_awards a JOIN lgh_game_badges b ON b.code=a.badge_code
        WHERE a.user_id=? ORDER BY a.awarded_at DESC,b.sort_order,b.code',[$owner])->fetchAll(PDO::FETCH_ASSOC);
    $pinned=lgh_db('SELECT badge_code FROM lgh_game_badge_pins WHERE user_id=?',[$owner])->fetchColumn();
    return ['visible'=>$visible,'awards'=>$awards,'pinned'=>$pinned===false?null:(string)$pinned];
}

// A pin is an explicit public choice, independent of collection visibility.
function lgb_pins(array $uids):array {
    $uids=array_values(array_unique(array_filter(array_map('intval',$uids),static fn(int $id):bool=>$id>0)));
    if(!$uids)return [];
    $markers=implode(',',array_fill(0,count($uids),'?'));
    $pins=[];
    $rows=lgh_db("SELECT p.user_id,b.code,b.title,b.icon_path FROM lgh_game_badge_pins p
        JOIN lgh_game_badges b ON b.code=p.badge_code
        JOIN users u ON u.id=p.user_id AND u.status='active'
        WHERE p.user_id IN ($markers)",$uids);
    foreach($rows as $row){
        $icon=lgb_icon($row);$title=(string)$row['title'];
        if($icon!=='')$pins[(int)$row['user_id']]=['icon'=>$icon,'title'=>$title,'version'=>hash('sha256',$icon."\0".$title)];
    }
    return $pins;
}

function lgb_pin_markup(?array $pin):string {
    if(!lgh_config()['badges'])return '';
    if(!$pin)return '';
    return '<img class="lgb-name-pin" src="'.e($pin['icon']).'" width="22" height="22" title="'.e($pin['title']).'" alt="'.e('Odznaka: '.$pin['title']).'">';
}

function lgb_save_visibility(int $uid):void {
    if($uid<=0||!csrf_ok())throw new InvalidArgumentException('Zaloguj się i odśwież formularz.');
    $public=(int)(($_POST['game_badges_public']??'')==='yes');
    $pin=$_POST['game_badge_pin']??null;
    if($pin!==null&&(!is_string($pin)||($pin!==''&&!preg_match('/^[a-z0-9][a-z0-9-]{0,47}$/D',$pin))))
        throw new InvalidArgumentException('Wybierz odznakę ze swojej kolekcji.');
    $pdo=db();$pdo->beginTransaction();
    try{
        if(!lgh_db("SELECT id FROM users WHERE id=? AND status='active' FOR UPDATE",[$uid])->fetchColumn())
            throw new InvalidArgumentException('Konto jest niedostępne.');
        if($pin===''){
            lgh_db('DELETE FROM lgh_game_badge_pins WHERE user_id=?',[$uid]);
        }elseif($pin!==null){
            if(!lgh_db('SELECT 1 FROM lgh_game_badge_awards WHERE user_id=? AND badge_code=?',[$uid,$pin])->fetchColumn())
                throw new InvalidArgumentException('Możesz przypiąć tylko odznakę ze swojej kolekcji.');
            lgh_db('INSERT INTO lgh_game_badge_pins(user_id,badge_code) VALUES(?,?)
                ON DUPLICATE KEY UPDATE badge_code=?',[$uid,$pin,$pin]);
        }
        lgh_db('INSERT INTO lgh_game_badge_profiles(user_id,is_public) VALUES(?,?)
            ON DUPLICATE KEY UPDATE is_public=?',[$uid,$public,$public]);
        $pdo->commit();
    }catch(Throwable $error){
        if($pdo->inTransaction())$pdo->rollBack();
        throw $error;
    }
}

function lgb_admin(array $admin):string {
    if(!has_permission('manage_settings',$admin)||!csrf_ok())throw new InvalidArgumentException('Brak dostępu do odznak graczy.');
    $op=$_POST['game_badge_op']??'';
    $code=$op==='create'?'custom-'.bin2hex(random_bytes(12)):lgh_text('game_badge_code',48);
    if(!preg_match('/^[a-z0-9][a-z0-9-]{0,47}$/D',$code))throw new InvalidArgumentException('Wybierz odznakę z listy.');
    if(!in_array($op,['create','edit','grant','revoke'],true))throw new InvalidArgumentException('Wybierz operację.');
    if($op==='revoke'&&($_POST['confirm_game_badge_revoke']??'')!=='yes')
        throw new InvalidArgumentException('Potwierdź cofnięcie odznaki.');
    $pdo=db();$createdIcon=null;$pdo->beginTransaction();
    try{
        if($op==='create'){
            $mode=lgh_text('game_badge_mode',20);
            if(!isset(lgb_modes()[$mode]))throw new InvalidArgumentException('Wybierz tryb z listy.');
            $title=lgh_text('game_badge_title',72);$criteria=lgh_text('game_badge_criteria',220);
            $createdIcon=lgb_store_png();
            if($createdIcon===null)throw new InvalidArgumentException('Nowa odznaka wymaga ikony PNG.');
            lgh_db('INSERT INTO lgh_game_badges(code,title,criteria,game_mode,available,sort_order,icon_path) VALUES(?,?,?,?,?,1000,?)',
                [$code,$title,$criteria,$mode,(int)(($_POST['game_badge_available']??'')==='yes'),$createdIcon]);
            audit_log('hub.game_badges.create','game_badge',$code);
            $pdo->commit();return 'Utworzono odznakę „'.$title.'”.';
        }
        $user=null;
        if($op!=='edit'){
            $username=lgh_text('game_badge_user',50);
            $user=lgh_db("SELECT id, username FROM users WHERE username=? AND status='active' FOR UPDATE",[$username])->fetch(PDO::FETCH_ASSOC);
            if(!$user||mb_strtolower($user['username'],'UTF-8')!==mb_strtolower($username,'UTF-8'))
                throw new InvalidArgumentException('Podaj dokładny login aktywnego konta LevelHub.');
        }
        $badge=lgh_db('SELECT * FROM lgh_game_badges WHERE code=? FOR UPDATE',[$code])->fetch(PDO::FETCH_ASSOC);
        if(!$badge)throw new InvalidArgumentException('Nie ma takiej odznaki gracza.');
        if($op==='edit'){
            $revision=filter_var($_POST['game_badge_revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if($revision===false||$revision!==(int)$badge['revision'])
                throw new InvalidArgumentException('Ktoś zmienił odznakę. Odśwież panel.');
            $title=lgh_text('game_badge_title',72);$criteria=lgh_text('game_badge_criteria',220);
            $createdIcon=lgb_store_png();
            lgh_db('UPDATE lgh_game_badges SET title=?,criteria=?,available=?,icon_path=COALESCE(?,icon_path),revision=revision+1 WHERE code=?',
                [$title,$criteria,(int)(($_POST['game_badge_available']??'')==='yes'),$createdIcon,$code]);
            $message='Zapisano odznakę gracza.';
        }else{
            $uid=(int)$user['id'];
            if($op==='grant'){
                if(!(bool)$badge['available'])throw new InvalidArgumentException('Wstrzymano przyznawanie tej odznaki.');
                if(lgh_db('SELECT 1 FROM lgh_game_badge_awards WHERE user_id=? AND badge_code=?',[$uid,$code])->fetchColumn())
                    throw new InvalidArgumentException('To konto już ma tę odznakę.');
                lgh_db('INSERT INTO lgh_game_badge_awards(user_id,badge_code,awarded_at,awarded_by) VALUES(?,?,?,?)',
                    [$uid,$code,time(),(int)$admin['id']]);
                $message='Przyznano';
            }else{
                if(!lgh_db('DELETE FROM lgh_game_badge_awards WHERE user_id=? AND badge_code=?',[$uid,$code])->rowCount())
                    throw new InvalidArgumentException('To konto nie ma tej odznaki.');
                $message='Cofnięto';
            }
            $message.=' „'.$badge['title'].'” · @'.$user['username'].'.';
        }
        audit_log('hub.game_badges.'.$op,'game_badge',$code,$user?['user_id'=>(int)$user['id']]:[]);
        $pdo->commit();
        return $message;
    }catch(Throwable $error){
        if($pdo->inTransaction())$pdo->rollBack();
        if($createdIcon!==null)@unlink(dirname(__DIR__).$createdIcon);
        throw $error;
    }
}
