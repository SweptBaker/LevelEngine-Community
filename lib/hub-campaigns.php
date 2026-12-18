<?php
declare(strict_types=1);
require_once __DIR__.'/campaign-design.php';
const LG_CAMPAIGN_COLORS=['heart'=>'Czerwień','orange'=>'Pomarańcz','purple'=>'Fiolet','mint'=>'Mięta','blue'=>'Błękit','gold'=>'Złoto','pink'=>'Róż','green'=>'Zieleń'];
const LG_CAMPAIGN_STAGES=['hidden'=>'Ukryta','soon'=>'Zapowiedź','live'=>'Aktywna','archived'=>'Archiwum'];
function lg_campaign_time(string $key):?int {
    $value=lgh_text($key,16,true);
    if($value==='')return null;
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone('Europe/Warsaw'));
    if(!$date||$date->format('Y-m-d\TH:i')!==$value)throw new InvalidArgumentException('Sprawdź datę i godzinę publikacji.');
    return $date->getTimestamp();
}
function lg_campaign_date(?int $ts):string {
    return $ts===null?'':(new DateTimeImmutable('@'.$ts))->setTimezone(new DateTimeZone('Europe/Warsaw'))->format('Y-m-d\TH:i');
}
function lg_campaign_public():array {
    $now=time();
    return lgh_db("SELECT * FROM lgh_campaigns WHERE stage IN ('soon','live')
        AND (show_from IS NULL OR show_from<=?) AND (hide_at IS NULL OR hide_at>?)
        ORDER BY priority,id DESC",[$now,$now])->fetchAll(PDO::FETCH_ASSOC);
}
function lg_campaign_save(array $admin):void{
    if(!has_permission('manage_settings',$admin)||!csrf_ok())throw new InvalidArgumentException('Brak dostępu do akcji.');
    $id=filter_var($_POST['campaign_id']??null,FILTER_VALIDATE_INT);
    $revision=filter_var($_POST['revision']??null,FILTER_VALIDATE_INT);
    $op=$_POST['campaign_op']??'';
    if($id===false||$id<0||$revision===false||$revision<0||!in_array($op,['save','hide','delete'],true)||(!$id&&$op!=='save'))
        throw new InvalidArgumentException('Nieprawidłowa operacja.');
    if($op==='save'){
        $url=lgh_text('url',600);$parts=parse_url($url);
        if(!filter_var($url,FILTER_VALIDATE_URL)||($parts['scheme']??'')!=='https'||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])||str_contains($url,chr(92)))
            throw new InvalidArgumentException('Wpisz pełny adres HTTPS bez danych logowania.');
        $color=lgh_text('palette',12);$stage=lgh_text('stage',12);
        $order=filter_var($_POST['priority']??null,FILTER_VALIDATE_INT);
        if(!isset(LG_CAMPAIGN_COLORS[$color],LG_CAMPAIGN_STAGES[$stage])||$order===false||$order<0||$order>999)
            throw new InvalidArgumentException('Sprawdź wygląd, status i kolejność.');
        $from=lg_campaign_time('show_from');$to=lg_campaign_time('hide_at');
        if($to!==null&&$from!==null&&$to<=$from)throw new InvalidArgumentException('Koniec publikacji musi wypadać po jej rozpoczęciu.');
        $values=[lgh_text('title',72),lgh_text('description',220),$url,lgh_text('cta',36),$color,$stage,$order,$from,$to];
    }
    $uploaded=null;
    $pdo=db();$pdo->beginTransaction();
    try {
        if($op==='save'){
            $old=$id?lgh_db('SELECT seed_key,icon,logo,soon_cta FROM lgh_campaigns WHERE id=? AND revision=? FOR UPDATE',[$id,$revision])->fetch(PDO::FETCH_ASSOC):[];
            if($old===false)throw new InvalidArgumentException('Akcja została zmieniona. Odśwież stronę.');
            $icon=$_POST['icon']??($old['icon']??'logo');
            if(!is_string($icon)||($icon!=='logo'&&!isset(LG_ICONS[$icon])))throw new InvalidArgumentException('Wybierz ikonę z listy albo prześlij plik.');
            $logo=$old['logo']??null;
            $soon=isset($_POST['soon_cta'])?lgh_text('soon_cta',36):($old['soon_cta']??'Zobacz akcję');
            if($icon==='logo'){
                $file=$_FILES['logo_upload']??[];
                if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
                    if($file['error']!==UPLOAD_ERR_OK||$file['size']>2097152||!is_uploaded_file($file['tmp_name']))throw new InvalidArgumentException('Wybierz plik graficzny do 2 MB.');
                    $info=@getimagesize($file['tmp_name']);
                    if(!$info||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)||max($info[0],$info[1])>2048)throw new InvalidArgumentException('Logo musi być obrazem PNG, JPG lub WebP do 2048 × 2048 px.');
                    $icon='logo';$logo=$uploaded=upload_image($file,'media',2097152)['path'];
                }
                if(!$logo)throw new InvalidArgumentException('Wgraj ikonę akcji.');
            }
            array_push($values,$icon,$logo,$soon);
        }
        if(!$id){
            lgh_db('INSERT INTO lgh_campaigns(title,description,url,cta,palette,stage,priority,show_from,hide_at,icon,logo,soon_cta) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',$values);
            $id=(int)$pdo->lastInsertId();
        }else{
            if($op==='delete'){
                if(($_POST['confirm']??'')!=='yes')throw new InvalidArgumentException('Potwierdź usunięcie akcji.');
                if(lgh_db('SELECT id FROM lgh_heart_badges WHERE campaign_id=? FOR UPDATE',[$id])->fetchColumn())
                    throw new InvalidArgumentException('Akcja ma odznakę LevelHeart. Zmień status na Archiwum lub odłącz nieprzyznaną odznakę.');
                $q=lgh_db('DELETE FROM lgh_campaigns WHERE id=? AND revision=?',[$id,$revision]);
            }elseif($op==='hide'){
                $q=lgh_db("UPDATE lgh_campaigns SET stage='hidden',revision=revision+1 WHERE id=? AND revision=?",[$id,$revision]);
            }else{
                $q=lgh_db('UPDATE lgh_campaigns SET title=?,description=?,url=?,cta=?,palette=?,stage=?,priority=?,show_from=?,hide_at=?,icon=?,logo=?,soon_cta=?,revision=revision+1 WHERE id=? AND revision=?',[...$values,$id,$revision]);
            }
            if($q->rowCount()!==1)throw new InvalidArgumentException('Inny administrator zmienił tę akcję. Odśwież stronę.');
        }
        audit_log('hub.campaign.'.$op,'campaign',(string)$id);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($uploaded)@unlink(dirname(__DIR__).$uploaded);throw $e;}
}

