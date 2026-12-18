<?php
declare(strict_types=1);
if(!isset($admin)){http_response_code(404);exit;}
require_once dirname(__DIR__).'/lib/levelgamehub.php';
$hubSettings=has_permission('manage_settings',$admin);
$hubModeration=lgh_can_moderate($admin);
$hubFeedPins=lg_team_feed_pin($admin);
$hubReportFilter=lg_team_report_filter($admin);
if(lg_site_profile()!=='network'||(!$hubSettings&&!$hubModeration&&!$hubFeedPins)){http_response_code(403);exit('Brak dostępu do LevelGameHub.');}
$hubConfig=lgh_config();
$hubSections=json_decode(setting('home_sections','{}'),true)?:[];
$hubModules=lgh_display_modules();
$hubHome=lgh_display_sections();
$hubSections=array_replace(lgh_public_sections(),$hubSections);

if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    $createdFiles=[];$pdo=db();
    try {
        if(!csrf_ok())throw new InvalidArgumentException('Sesja formularza wygasła.');
        $action=$_POST['action']??'';
        if($action==='game_badges'&&$hubSettings){
            flash(lgb_admin($admin));
            redirect('/admin/?tab=levelgamehub#odznaki-graczy');
        }elseif($action==='levelheart'&&$hubSettings){
            require_once dirname(__DIR__).'/lib/levelheart.php';
            flash(lh_admin($admin));
            redirect('/admin/?tab=levelgamehub#levelheart');
        }elseif($action==='campaign_display'&&$hubSettings){
            require_once dirname(__DIR__).'/lib/hub-campaigns.php';
            lg_cause_settings($admin);
            flash('Zapisano ustawienia sekcji.');
            redirect('/admin/?tab=levelgamehub#akcje');
        }elseif($action==='campaign'&&$hubSettings){
            require_once dirname(__DIR__).'/lib/hub-campaigns.php';
            lg_campaign_save($admin);
            flash('Zmiany w akcjach zostały zapisane.');
            redirect('/admin/?tab=levelgamehub#akcje');
        }elseif($action==='hub_save'&&$hubSettings) {
            foreach(['name'=>50,'short'=>16,'tagline'=>100] as $key=>$limit)$hubConfig[$key]=lgh_text($key,$limit,$key==='tagline');
            foreach(['hero_title'=>42,'hero_modes'=>85,'server_address'=>90,'announcement'=>180] as $key=>$limit)
                if(isset($_POST[$key]))$hubConfig[$key]=lgh_text($key,$limit,in_array($key,['hero_modes','server_address','announcement','tagline'],true));
            if($hubConfig['server_address']!==''&&!preg_match('/^[a-z0-9.-]+(?::[0-9]{1,5})?$/iD',$hubConfig['server_address']))throw new InvalidArgumentException('Podaj adres serwera bez protokołu.');
            $color=$_POST['color']??'';$start=$_POST['start']??'';
            if(!is_string($color)||!preg_match('/^#[a-f0-9]{6}$/Di',$color)||!is_string($start)||!isset(lgh_start_screens()[$start]))throw new InvalidArgumentException('Wybierz prawidłowy kolor i ekran startowy.');
            foreach($hubModules as $key=>$label)$hubConfig[$key]=isset($_POST[$key]);
            if($start==='/hub/czat'&&!$hubConfig['chat'])throw new InvalidArgumentException('Włącz LevelChat lub wybierz inny ekran startowy.');
            $hubConfig['color']=$color;$hubConfig['start']=$start;
            foreach([192,512] as $size) {
                $key='icon'.$size;$entry=$_FILES[$key]??[];
                if(isset($_POST['reset_'.$key]))$hubConfig[$key]='';
                if(($entry['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)continue;
                $desc=!empty($entry['tmp_name'])&&is_uploaded_file($entry['tmp_name'])?@getimagesize($entry['tmp_name']):false;
                if(!$desc||$desc[0]!==$size||$desc[1]!==$size||$desc[2]!==IMAGETYPE_PNG)throw new InvalidArgumentException("Ikona $size musi być plikiem PNG {$size}×{$size}.");
                $upload=upload_image($entry,'media',1048576);$hubConfig[$key]=$upload['path'];$createdFiles[]=$upload['path'];
            }
            $hubConfig['discord_link']=lgh_display_https(lgh_text('discord_link',250,true));
            foreach(['logo'=>1048576,'hero_image'=>4194304] as $key=>$max){
                if(isset($_POST['reset_'.$key]))$hubConfig[$key]='';
                $entry=$_FILES[$key]??[];
                if(($entry['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)continue;
                $image=!empty($entry['tmp_name'])&&is_uploaded_file($entry['tmp_name'])?@getimagesize($entry['tmp_name']):false;
                if(!$image||!in_array($image[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG,IMAGETYPE_WEBP],true)||$image[0]>4096||$image[1]>3072)
                    throw new InvalidArgumentException('Wybierz grafikę PNG, JPG lub WebP do 4096 × 3072.');
                $upload=upload_image($entry,'media',$max);$createdFiles[]=$upload['path'];$hubConfig[$key]=$upload['path'];
            }
            foreach($hubHome as $key=>$label)$hubSections[$key]=isset($_POST['home_'.$key]);
            $pdo->beginTransaction();
            set_setting('site_name',$hubConfig['name']);set_setting('tagline',$hubConfig['tagline']);set_setting('theme_color',$hubConfig['color']);
            set_setting('levelgamehub',json_encode($hubConfig,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
            set_setting('home_sections',json_encode($hubSections,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
            audit_log('hub.settings','site','levelgamehub');$pdo->commit();
            flash('Zapisano ustawienia LevelGameHub.');
        }elseif(in_array($action,['hub_feed_pin','hub_feed_unpin'],true)&&$hubFeedPins) {
            $id=(int)($_POST['feed_post']??0);$pinned=$action==='hub_feed_pin';
            lgh_set_feed_pin($id,$pinned);
            flash($pinned?'Przypięto wpis.':'Odpięto wpis.');redirect('/admin/?'.http_build_query(['tab'=>'levelgamehub','feed_q'=>is_string($_GET['feed_q']??'')?mb_substr($_GET['feed_q'],0,80):'','pins'=>($_GET['pins']??'')==='1'?1:0,'feed_before'=>(int)($_GET['feed_before']??0)]).'#feed-moderacja');
        }elseif(in_array($action,['hub_hide','hub_resolve'],true)&&$hubModeration) {
            $pdo->beginTransaction();
            $report=lgh_db('SELECT r.kind,r.item_id FROM lgh_reports r WHERE r.id=? AND r.resolved=0'.$hubReportFilter.' FOR UPDATE',[(int)($_POST['report']??0)])->fetch();
            if(!$report)throw new InvalidArgumentException('Zgłoszenie zostało już obsłużone.');
            $table=['post'=>'lgh_posts','comment'=>'lgh_comments','message'=>'lgh_messages'][$report['kind']]??null;
            if(!$table)throw new InvalidArgumentException('Nieznany typ zgłoszenia.');
            if($action==='hub_hide') {
                lgh_db("UPDATE $table SET hidden=1 WHERE id=?",[$report['item_id']]);
                lgh_db('UPDATE lgh_reports SET resolved=1 WHERE kind=? AND item_id=?',[$report['kind'],$report['item_id']]);
            }else lgh_db('UPDATE lgh_reports SET resolved=1 WHERE id=?',[(int)$_POST['report']]);
            audit_log('hub.'.($action==='hub_hide'?'hide':'resolve'),$report['kind'],(string)$report['item_id']);$pdo->commit();
            if($action==='hub_hide'&&$report['kind']==='post')lgh_discord_schedule((int)$report['item_id']);
            flash('Zapisano decyzję moderacji.');redirect('/admin/?tab=levelgamehub#moderacja');
        }else throw new InvalidArgumentException('Brak uprawnień do tej operacji.');
        redirect('/admin/?tab=levelgamehub');
    }catch(Throwable $e) {
        if($pdo->inTransaction())$pdo->rollBack();
        foreach($createdFiles as $file)@unlink(dirname(__DIR__).$file);
        $error=$e instanceof PDOException?'Nie udało się zapisać zmian.':$e->getMessage();
        $hubConfig=lgh_config();
    }
}
