<?php
declare(strict_types=1);

function lgh_profile_policies(): array {return ['all'=>'Każdy zalogowany gracz','friends'=>'Tylko znajomi','off'=>'Wyłącz nowe wiadomości'];}
function lgh_social_profile(int $uid): array {
    $defaults=['show_activity'=>1,'favourite_game'=>'','cover'=>'','dm_policy'=>'all','playing_games'=>''];
    return lgh_db('SELECT show_activity,favourite_game,cover,dm_policy,playing_games FROM lgh_preferences WHERE user_id=?',[$uid])->fetch()?:$defaults;
}
function lgh_dm_available(int $uid,int $peer,array $config): bool {
    if(!$config['dm']||$uid===$peer||lgh_blocked($uid,$peer))return false;
    $policy=lgh_db('SELECT dm_policy FROM lgh_preferences WHERE user_id=?',[$peer])->fetchColumn()?:'all';
    if($policy==='off')return false;
    return (!$config['friends_only']&&$policy==='all')||!empty(lgh_relation($uid,$peer)['accepted']);
}
function lgh_profile_stats(int $uid,int $viewer): array {
    $friends=(int)lgh_db('SELECT COUNT(*) FROM lgh_friends WHERE accepted=1 AND (low_id=? OR high_id=?)',[$uid,$uid])->fetchColumn();
    $presence=false;
    if($viewer>0&&($uid===$viewer||!empty(lgh_relation($viewer,$uid)['accepted']))) {
        $presence=(bool)lgh_db('SELECT 1 FROM lgh_presence v LEFT JOIN lgh_preferences p ON p.user_id=v.user_id WHERE v.user_id=? AND v.last_seen>=? AND COALESCE(p.show_online,1)=1',[$uid,time()-150])->fetchColumn();
    }
    return ['friends'=>$friends,'online'=>$presence];
}
function lgh_player_forum(int $uid,?array $viewer): array {
    $visibility=lf_visible($viewer);
    $posts=(int)lf_q('SELECT COUNT(*) FROM lf_posts p JOIN lf_topics t ON t.id=p.topic_id JOIN lf_boards b ON b.id=t.board_id
        WHERE p.user_id=? AND p.deleted=0 AND t.deleted=0'.$visibility,[$uid])->fetchColumn();
    $topics=lf_q('SELECT t.id,t.title,t.updated_at,b.name board_name FROM lf_topics t JOIN lf_boards b ON b.id=t.board_id
        WHERE t.user_id=? AND t.deleted=0'.$visibility.' ORDER BY t.updated_at DESC,t.id DESC LIMIT 6',[$uid])->fetchAll();
    return ['posts'=>$posts,'topics'=>$topics];
}
function lgh_optional_field(string $key,int $limit): string {
    $raw=$_POST[$key]??'';
    if(!is_string($raw)||strlen($raw)>$limit*4||!mb_check_encoding($raw,'UTF-8')||mb_strlen($raw)>$limit)throw new InvalidArgumentException('Sprawdź długość pól profilu.');
    return trim($raw);
}
function lgh_save_player_profile(int $uid,string $action): void {
    engine_rate('lgh_profile_edit',(string)$uid,15);
    $avatarOnly=$action==='profile_avatar';
    $fields=$avatarOnly?[]:['display_name'=>80,'bio'=>1000];
    $combined=!$avatarOnly&&($_POST['profile_scope']??null)==='all';
    if($combined||$action==='profile_update')$fields+=['signature'=>500,'location'=>100,'website'=>255];
    $values=[];
    foreach($fields as $field=>$limit){
        $value=lgh_optional_field($field,$limit);
        $values[$field]=$value!==''?$value:null;
    }
    $website=$values['website']??'';
    if($website!==''&&(!filter_var($website,FILTER_VALIDATE_URL)||!preg_match('~^https?://~i',$website)||le_url($website,'')==='')){
        throw new InvalidArgumentException('Podaj poprawny adres strony zaczynający się od https:// lub http://.');
    }
    $social=$action==='profile_save';
    $playingGames=$social&&$combined&&array_key_exists('playing_games',$_POST)?lgh_optional_field('playing_games',180):null;
    $favourite='';$policy='all';
    if($social){
        $favourite=lgh_optional_field('favourite_game',16);
        $policy=lgh_optional_field('dm_policy',16);
        if(($favourite!==''&&!in_array($favourite,['minecraft','mta'],true))||!isset(lgh_profile_policies()[$policy])){
            throw new InvalidArgumentException('Wybierz prawidłowe ustawienia profilu.');
        }
    }
    $password=($combined||$action==='profile_update')?($_POST['password']??''):'';
    if(!is_string($password))throw new InvalidArgumentException('Podaj prawidłowe hasło.');
    if($password!=='')le_password_check($password);

    $uploaded=[];$pdo=db();
    try {
        foreach(($social?['avatar'=>'avatars','cover'=>'media']:['avatar'=>'avatars']) as $field=>$folder){
            $image=$_FILES[$field]??[];
            if(($image['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)continue;
            $uploaded[$field]=upload_image($image,$folder,3145728)['path'];
        }
        if($avatarOnly&&!isset($uploaded['avatar']))throw new InvalidArgumentException('Wybierz zdjęcie LevelFace.');
        $pdo->beginTransaction();
        $user=lgh_db("SELECT avatar,email,password_hash FROM users WHERE id=? AND status='active' FOR UPDATE",[$uid])->fetch();
        if(!$user)throw new InvalidArgumentException('Konto jest niedostępne.');
        $values['avatar']=$uploaded['avatar']??($social&&isset($_POST['remove_avatar'])?'default.png':$user['avatar']);
        if($password!==''){
            if(str_ends_with(strtolower($user['email']),'@accounts.levelgame.invalid')){
                throw new InvalidArgumentException('Hasło tego konta zmienisz w LevelGame ID.');
            }
            $current=$_POST['current_password']??'';
            if(!is_string($current)||!password_verify($current,$user['password_hash'])){
                throw new InvalidArgumentException('Potwierdź zmianę obecnym hasłem.');
            }
            $values['password_hash']=password_hash($password,PASSWORD_DEFAULT);
        }
        $sets=implode(',',array_map(static fn(string $field):string=>$field.'=?',array_keys($values)));
        if($password!=='')$sets.=',session_version=session_version+1';
        lgh_db('UPDATE users SET '.$sets.' WHERE id=?',[...array_values($values),$uid]);
        if(isset($uploaded['avatar'])){
            lgh_db('INSERT INTO lgh_levelfaces(user_id,image) VALUES(?,?)',[$uid,$uploaded['avatar']]);
        }
        if($social){
            $cover=$uploaded['cover']??(isset($_POST['remove_cover'])?'':lgh_social_profile($uid)['cover']);
            lgh_db('INSERT INTO lgh_preferences(user_id,show_activity,favourite_game,cover,dm_policy) VALUES(?,?,?,?,?)
                ON DUPLICATE KEY UPDATE show_activity=VALUES(show_activity),favourite_game=VALUES(favourite_game),cover=VALUES(cover),dm_policy=VALUES(dm_policy)',
                [$uid,(int)(($_POST['show_activity']??null)==='1'),$favourite,$cover,$policy]);
        }
        if($playingGames!==null)lgh_db('UPDATE lgh_preferences SET playing_games=? WHERE user_id=?',[$playingGames,$uid]);
        if($combined)lgh_save_preferences($uid,$_POST);
        $pdo->commit();
    }catch(Throwable $e){
        if($pdo->inTransaction())$pdo->rollBack();
        foreach($uploaded as $image)@unlink(dirname(__DIR__).$image);
        throw $e;
    }
    if($password!==''){
        $sso=$_SESSION['lgid']??null;
        login_user($uid);
        if(is_array($sso))$_SESSION['lgid']=$sso;
    }
    if($combined)unset($_SESSION['lgh_reminders_at']);
    audit_log('account.updated','user',(string)$uid);
}
