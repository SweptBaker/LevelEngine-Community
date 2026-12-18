<?php
declare(strict_types=1);
require_once __DIR__.'/forum-bbcode.php';
function lf_icon(string $name):string {
 $paths=['chat'=>'M5 5h14v10H9l-4 4V5Zm4 4h6m-6 3h4','arrow'=>'m9 5 7 7-7 7M4 12h12','plus'=>'M12 5v14M5 12h14','lock'=>'M7 10V7a5 5 0 0 1 10 0v3M5 10h14v11H5z','spark'=>'m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3Z','search'=>'M10.5 18a7.5 7.5 0 1 0 0-15 7.5 7.5 0 0 0 0 15Zm5.5-2 5 5','players'=>'M9 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9v-3a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v3m0-17a4 4 0 0 1 0 8m3 2a5 5 0 0 1 3 4v3','layers'=>'m12 3 10 5-10 5L2 8l10-5Zm-10 9 10 5 10-5M2 16l10 5 10-5','check'=>'m4 12 5 5L20 6','chevron'=>'m9 5 7 7-7 7','quote'=>'M4 7h6v6H6c0 3-2 4-2 4V7Zm10 0h6v6h-4c0 3-2 4-2 4V7Z','shield'=>'m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6l9-4Z','clock'=>'M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16Zm0 4v5l3 2','pin'=>'m9 3 6 0-1 6 4 4v2H6v-2l4-4-1-6Zm3 12v6','flag'=>'M5 22V3h14l-3 5 3 5H5','book'=>'M3 5h6c2 0 3 1 3 3v12c0-2-1-3-3-3H3zM21 5h-6c-2 0-3 1-3 3m0 12c0-2 1-3 3-3h6V5','coffee'=>'M5 8h13v6a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4zM18 9h2a2 2 0 0 1 0 4h-2M3 21h17M8 3v2m4-2v2','archive'=>'M4 8h16v13H4zM3 3h18v5H3zm6 10h6'];
 return '<svg class="lf-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="'.($paths[$name]??$paths['chat']).'"/></svg>';
}
function lf_limit():int {$n=(int)setting('forum_per_page','20');return in_array($n,[10,20,30,50],true)?$n:20;}
function lf_visible(?array $u):string {return lf_mod($u)?'':' AND b.staff_only=0 AND NOT '.lf_archived_sql();}
function lf_date(?string $s):string {return $s?date('d.m.Y, H:i',strtotime($s)):'—';}
function lf_name(array $p):string {return (string)(($p['display_name']??'')?:($p['username']??'Usunięte konto'));}
function lf_avatar(array $p,string $class=''):string {
 $url=(string)($p['avatar']??'');$name=lf_name($p);if(preg_match('~^/uploads/(?:avatars|media)/[A-Za-z0-9._-]+$~D',$url))return '<img class="lf-avatar '.e($class).'" src="'.e($url).'" alt="Avatar '.e($name).'" loading="lazy">';
 return '<span class="lf-avatar lf-initial '.e($class).'" aria-hidden="true">'.e(mb_strtoupper(mb_substr($name,0,1))).'</span>';
}
function lf_rank(array $p):string {$r=(string)($p['forum_rank_image']??'');return preg_match('~^(?:/uploads/media/[A-Za-z0-9._-]+|/assets/ranks/[a-z]+\.(?:svg|png))$~D',$r)?'<img class="lf-rank" src="'.e($r.(str_starts_with($r,'/assets/ranks/')?'?v=165':'')).'" alt="'.e($p['role_name']??'Ranga').'" loading="lazy">':'';}
function lf_member(array $p,string $prefix=''):string {$id=(int)($p[$prefix.'user_id']??$p['id']??0);$n=(string)($p[$prefix.'username']??lf_name($p));return $id?'<a class="lf-member" href="/hub/gracz/'.$id.'">'.e($n).'</a>':e($n);}
function lf_body(string $text):string {
    return ForumBbcode::render($text);
}
function lf_stats(?array $u):array {$visible=lf_visible($u).' AND NOT '.lf_archived_sql();return ['boards'=>(int)lf_q('SELECT COUNT(*) FROM lf_boards b WHERE 1=1'.$visible)->fetchColumn(),'topics'=>(int)lf_q('SELECT COUNT(*) FROM lf_topics t JOIN lf_boards b ON b.id=t.board_id WHERE t.deleted=0'.$visible)->fetchColumn(),'posts'=>(int)lf_q('SELECT COUNT(*) FROM lf_posts p JOIN lf_topics t ON t.id=p.topic_id JOIN lf_boards b ON b.id=t.board_id WHERE p.deleted=0 AND t.deleted=0'.$visible)->fetchColumn(),'players'=>(int)lf_q("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn()];}
function lf_pages(int $count,int $page,string $query):void {
 $pages=max(1,(int)ceil($count/lf_limit()));if($pages===1)return;echo '<nav class="lf-pages" aria-label="Strony forum"><span>Strona <b>'.$page.'</b> z '.$pages.'</span><div>';
 $nums=array_unique([1,...range(max(1,$page-2),min($pages,$page+2)),$pages]);sort($nums);$last=0;foreach($nums as $n){if($last&&$n>$last+1)echo '<span>…</span>';echo '<a class="lf-page '.($page===$n?'active':'').'" href="/forum?'.e($query).'&amp;p='.$n.'" '.($page===$n?'aria-current="page"':'').'>'.$n.'</a>';$last=$n;}echo '</div></nav>';
}
function lf_breadcrumb(array $links=[]):void {echo '<nav class="lf-crumbs" aria-label="Ścieżka"><a href="/">LevelGame.pl</a>'.lf_icon('chevron').'<a href="/forum">Forum</a>';foreach($links as $text=>$url)echo lf_icon('chevron').($url?'<a href="'.e($url).'">'.e($text).'</a>':'<span>'.e($text).'</span>');echo '</nav>';}
function lf_notice(string $text,string $type='info'):void {echo '<div class="lf-notice '.$type.'" role="'.($type==='error'?'alert':'status').'">'.lf_icon($type==='error'?'flag':'spark').'<span>'.e($text).'</span></div>';}
function lf_preview(?array $viewer): bool {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    $body=$_POST['body']??null;
    if(!$viewer){
        http_response_code(401);
        $response=['error'=>'Zaloguj się ponownie, aby otworzyć podgląd.'];
    }elseif(!is_string($_POST['csrf']??null)||!csrf_ok()){
        http_response_code(403);
        $response=['error'=>'Sesja formularza wygasła. Odśwież stronę.'];
    }elseif(!is_string($body)||strlen($body)>60000||!mb_check_encoding($body,'UTF-8')||mb_strlen($body)>15000){
        http_response_code(422);
        $response=['error'=>'Treść podglądu może mieć do 15 000 znaków.'];
    }else{
        $response=['html'=>lf_body($body)];
    }
    echo json_encode($response,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
    return true;
}

function lf_route():bool {
 if(rtrim((string)parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH),'/')!=='/forum')return false;
 if(lg_site_profile()!=='network'){http_response_code(404);exit('Nie znaleziono strony.');}
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'&&($_POST['action']??null)==='bbcode_preview')return lf_preview(current_user());
 if(isset($_GET['player'])&&!isset($_GET['reputation'])&&in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true)){
  $id=filter_var($_GET['player'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  if($id)redirect('/hub/gracz/'.$id);
  http_response_code(404);exit('Nie znaleziono gracza.');
 }
 if(isset($_GET['manage']))redirect('/admin/?tab=forum&section=manage');
 $u=current_user();if($u)lf_rep_tick($u);$error='';if(($_SERVER['REQUEST_METHOD']??'GET')==='POST')try{if(!$u)throw new RuntimeException('Zaloguj się, aby pisać.');lf_action($u);}catch(Throwable $ex){$error=$ex instanceof PDOException?'Nie udało się zapisać zmian. Spróbuj ponownie.':$ex->getMessage();http_response_code(400);}
 require_once __DIR__.'/levelgamehub.php';
 ob_start();try{lf_view($u);}catch(RuntimeException $ex){http_response_code(404);lf_breadcrumb(['Nie znaleziono'=>null]);lf_notice($ex->getMessage(),'error');echo '<a class="button secondary" href="/forum">Wróć na forum</a>';}$html=ob_get_clean();
 require_once __DIR__.'/levelgamehub-activity.php';
 $screen='forum';
 $viewer=$u;
 $uid=(int)($u['id']??0);
 $config=lgh_config();
 if($viewer){header('Cache-Control: private, no-store');lgh_presence($uid);}
 $inbox=$viewer&&$config['dm']?lgh_inbox($uid):[];
 $forumContent=$html;
 require __DIR__.'/../templates/default/levelgamehub.php';
 return true;
}
function lf_view(?array $u):void {
 if(isset($_GET['reputation'])){lf_rep_public((string)$_GET['reputation']);return;}
 if(isset($_GET['topic'])){lf_topic_view((int)$_GET['topic'],$u);return;}
 if(isset($_GET['board'])){lf_board_view((int)$_GET['board'],$u);return;}
 if(isset($_GET['q'])||isset($_GET['view'])){lf_search_view($u);return;}
 lf_index($u);
}
function lf_navigation(?array $u,string $active=''):void {
    $links=['boards'=>['/forum','Działy'],'latest'=>['/forum?view=latest','Ostatnie dyskusje']];
    if($u)$links+=['unread'=>['/forum?view=unread','Nieprzeczytane'],'mine'=>['/forum?view=mine','Moje tematy']];
    $links+=['ranking'=>['/forum?reputation=ranking','Ranking'],'rules'=>['/forum?reputation=rules','Reputacja']];
    ?>
    <div class="lf-toolbar lf-directory-tools">
        <nav class="tabs" aria-label="Widoki forum">
            <?php foreach($links as $key=>[$url,$label]):?>
                <a href="<?=e($url)?>" <?=$key===$active?'aria-current="page"':''?>><?=e($label)?></a>
            <?php endforeach;?>
        </nav>
        <?php lf_search_form();?>
    </div>
    <?php
}
function lf_index(?array $u):void {
    $boards=lf_board_rows($u);
    $groups=[];
    foreach($boards as $board)$groups[(int)$board['category_id']][]=$board;
    $decorations=[
        'Poradniki'=>['guides','book','Instrukcje, wskazówki i sposoby na lepszą grę.'],
        'Dyskusje'=>['discuss','chat','Pytania, pomysły i rozmowy o LevelGame.'],
        'Offtopic'=>['offtopic','coffee','Luźne rozmowy, gry i tematy poza serwerem.'],
        'Sprawy organizacyjne'=>['organize','flag','Sprawy związane z działaniem społeczności.'],
        'Archiwum zespołu'=>['archive','archive','Zachowane wątki i działy sprzed przebudowy.'],
    ];
    $directory=[];
    $featured=[];
    foreach(lf_categories() as $category){
        $id=(int)$category['id'];
        $rows=$groups[$id]??[];
        if(!$rows)continue;
        $name=(string)$category['name'];
        [$kind,$icon,$description]=$decorations[$name]??['other','layers',''];
        $entry=['id'=>$id,'name'=>$name,'kind'=>$kind,'icon'=>$icon,'description'=>$description,'rows'=>$rows];
        $directory[]=$entry;
        if(in_array($kind,['guides','discuss','offtopic'],true))$featured[$kind]=$entry;
    }
    $intro=trim((string)setting('forum_intro',''));
    $latest=lf_topics($u,['latest'=>true],5);
    ?>
    <div class="lf-index-new">
        <header class="lf-page-heading lf-index-hero">
            <div class="lf-index-hero-copy">
                <p class="lf-index-kicker"><?=lf_icon('layers')?> FORUM SPOŁECZNOŚCI</p>
                <h1><?=e(setting('forum_title','Forum LevelGame'))?></h1>
                <p><?=$intro!==''?e($intro):'Szukasz pomocy, chcesz podzielić się poradnikiem albo pogadać po grze? Wybierz dział i zacznij rozmowę.'?></p>
            </div>
            <div class="lf-index-hero-symbol" aria-hidden="true"><?=lf_icon('chat')?></div>
        </header>
        <?php lf_navigation($u,'boards');?>
        <?php if($featured):?>
            <nav class="lf-index-shortcuts" aria-label="Główne działy forum">
                <?php foreach(['guides','discuss','offtopic'] as $kind):if(!isset($featured[$kind]))continue;$item=$featured[$kind];?>
                    <a class="lf-index-shortcut lf-index-<?=e($kind)?>" href="#forum-section-<?=$item['id']?>">
                        <span class="lf-index-icon"><?=lf_icon($item['icon'])?></span>
                        <span class="lf-index-shortcut-copy"><strong><?=e($item['name'])?></strong><small><?=e($item['description'])?></small></span>
                        <span class="lf-index-shortcut-arrow"><?=lf_icon('arrow')?></span>
                    </a>
                <?php endforeach;?>
            </nav>
        <?php endif;?>
        <div class="lf-layout lf-index-layout">
            <div class="lf-board-groups">
                <div class="lf-index-list-heading">
                    <div><h2>Działy forum</h2><p>Otwórz dział, żeby przeglądać tematy lub założyć własny.</p></div>
                    <?php if($u&&$directory):?>
                        <form method="post" class="lf-mark-read">
                            <?=csrf_field()?><input type="hidden" name="action" value="mark_read">
                            <button type="submit" class="button secondary">Oznacz wszystko jako przeczytane</button>
                        </form>
                    <?php endif;?>
                </div>
                <?php foreach($directory as $section):?>
                    <section id="forum-section-<?=$section['id']?>" class="panel lf-category lf-index-group lf-index-<?=e($section['kind'])?>" aria-labelledby="forum-category-<?=$section['id']?>">
                        <header>
                            <span class="lf-index-icon"><?=lf_icon($section['icon'])?></span>
                            <div>
                                <h3 id="forum-category-<?=$section['id']?>"><?=e($section['name'])?></h3>
                                <?php if($section['description']!==''):?><p><?=e($section['description'])?></p><?php endif;?>
                            </div>
                        </header>
                        <ul class="lf-list">
                            <?php foreach($section['rows'] as $board)lf_board_row($board,$u);?>
                        </ul>
                    </section>
                <?php endforeach;?>
                <?php if(!$directory):?><p class="panel empty">Brak dostępnych działów.</p><?php endif;?>
            </div>
            <aside class="lf-rail" aria-label="Aktywność na forum">
                <section class="panel lf-side-card lf-index-recent">
                    <div class="section-heading"><span class="lf-index-icon"><?=lf_icon('clock')?></span><h2>Ostatnie dyskusje</h2></div>
                    <?php if(!$latest):?>
                        <p class="lf-index-no-discussions"><?=$directory?($u?'Jeszcze nie ma tematów. Otwórz dział i rozpocznij pierwszą dyskusję.':'Jeszcze nie ma tematów. Zaloguj się, żeby rozpocząć pierwszą dyskusję.'):'Pierwsze tematy pojawią się tutaj po otwarciu działów.'?></p>
                        <?php if(!$u&&$directory):?><a class="lf-text-link lf-more" href="/login">Zaloguj się <?=lf_icon('arrow')?></a><?php endif;?>
                    <?php else:foreach($latest as $topic):?>
                        <a class="lf-activity" href="/forum?topic=<?=(int)$topic['id']?>&amp;last=1">
                            <strong><?=e($topic['title'])?></strong>
                            <small><?=e($topic['board_name'])?> · <?=e(lf_date($topic['updated_at']))?></small>
                        </a>
                    <?php endforeach;?>
                        <a class="lf-text-link lf-more" href="/forum?view=latest">Wszystkie dyskusje <?=lf_icon('arrow')?></a>
                    <?php endif;?>
                </section>
            </aside>
        </div>
    </div>
    <?php
}
function lf_search_form():void {echo '<form class="lf-search" method="get" action="/forum"><label class="lf-sr" for="lf-search">Szukaj tematów</label>'.lf_icon('search').'<input id="lf-search" type="search" name="q" maxlength="100" placeholder="Szukaj na forum…" value="'.e(mb_substr((string)($_GET['q']??''),0,100)).'"><button type="submit" class="button secondary">Szukaj</button></form>';}
function lf_board_rows(?array $u):array {
 $uid=(int)($u['id']??0);return lf_q("SELECT b.*,(SELECT COUNT(*) FROM lf_topics t WHERE t.board_id=b.id AND t.deleted=0) topic_count,(SELECT COUNT(*) FROM lf_posts p JOIN lf_topics t ON t.id=p.topic_id WHERE t.board_id=b.id AND t.deleted=0 AND p.deleted=0) post_count,(SELECT p.id FROM lf_posts p JOIN lf_topics t ON t.id=p.topic_id WHERE t.board_id=b.id AND t.deleted=0 AND p.deleted=0 ORDER BY p.id DESC LIMIT 1) latest_id,(SELECT COUNT(*) FROM lf_topics t WHERE t.board_id=b.id AND t.deleted=0 AND EXISTS(SELECT 1 FROM lf_posts p WHERE p.topic_id=t.id AND p.deleted=0 AND p.id>COALESCE((SELECT last_post_id FROM lf_reads r WHERE r.topic_id=t.id AND r.user_id=$uid),0))) unread_count FROM lf_boards b WHERE 1=1".lf_visible($u).' ORDER BY b.position,b.id')->fetchAll();
}
function lf_board_row(array $b,?array $u):void {
    $unread=$u?(int)$b['unread_count']:0;
    $id=(int)$b['id'];
    $locked=(bool)$b['posting_locked'];
    ?>
    <li class="lf-row lf-board-row<?=$unread?' lf-row-unread':''?>">
        <div class="lf-board-main">
            <span class="lf-forum-icon"><?=lf_icon($locked?'lock':'chat')?></span>
            <div class="lf-row-copy">
                <div class="lf-row-title">
                    <a class="lf-forum-name" href="/forum?board=<?=$id?>"><?=e($b['name'])?></a>
                    <?php if($b['staff_only']):?><span class="lf-badge">Ekipa</span><?php endif;?>
                    <?php if($locked):?><span class="lf-badge"><?=$b['staff_only']?'Do odczytu':'Publikuje ekipa'?></span><?php endif;?>
                    <?php if($unread):?><span class="lf-badge accent">Nieprzeczytane <b><?=$unread?></b></span><?php endif;?>
                </div>
                <?php if($b['description']!==''):?><p><?=e($b['description'])?></p><?php endif;?>
            </div>
        </div>
        <div class="lf-row-counts">
            <span>Tematy <b><?=(int)$b['topic_count']?></b></span>
            <span>Posty <b><?=(int)$b['post_count']?></b></span>
        </div>
        <div class="lf-last">
            <?php if($b['latest_id']):
                $last=lf_q('SELECT p.topic_id,p.created_at,p.user_id,u.username,u.display_name,u.avatar,t.title FROM lf_posts p JOIN lf_topics t ON t.id=p.topic_id LEFT JOIN users u ON u.id=p.user_id WHERE p.id=?',[$b['latest_id']])->fetch();
                if($last):
            ?>
                <div class="lf-last-post">
                    <?=lf_avatar($last,'mini')?>
                    <div>
                        <a class="lf-last-title" href="/forum?topic=<?=(int)$last['topic_id']?>&amp;last=1#post-<?=(int)$b['latest_id']?>"><?=e($last['title'])?></a>
                        <small><?=lf_member($last)?> · <?=e(lf_date($last['created_at']))?></small>
                    </div>
                </div>
                <?php endif;else:?><span class="lf-muted">Jeszcze bez postów</span><?php endif;?>
        </div>
    </li>
    <?php
}
function lf_topics(?array $u,array $filters=[],int $limit=20,int $offset=0):array {
 $uid=(int)($u['id']??0);$where='t.deleted=0'.lf_visible($u);$params=[];
 if(!empty($filters['board'])){$where.=' AND t.board_id=?';$params[]=(int)$filters['board'];}else{$where.=' AND NOT '.lf_archived_sql();}if(!empty($filters['mine'])){$where.=' AND t.user_id=?';$params[]=$uid;}
 if(($filters['q']??'')!==''){$where.=" AND t.title LIKE ? ESCAPE '='";$params[]='%'.strtr($filters['q'],['='=>'==','%'=>'=%','_'=>'=_']).'%';}
 if(!empty($filters['unread']))$where.=" AND EXISTS(SELECT 1 FROM lf_posts p WHERE p.topic_id=t.id AND p.deleted=0 AND p.id>COALESCE((SELECT last_post_id FROM lf_reads r WHERE r.topic_id=t.id AND r.user_id=$uid),0))";
 $order=empty($filters['latest'])?'t.pinned DESC,':'';
 return lf_q("SELECT t.*,b.name board_name,u.username,(SELECT COUNT(*) FROM lf_posts p WHERE p.topic_id=t.id AND p.deleted=0) post_count,(SELECT MAX(id) FROM lf_posts p WHERE p.topic_id=t.id AND p.deleted=0) last_post,COALESCE((SELECT last_post_id FROM lf_reads r WHERE r.topic_id=t.id AND r.user_id=$uid),0) last_read FROM lf_topics t JOIN lf_boards b ON b.id=t.board_id LEFT JOIN users u ON u.id=t.user_id WHERE $where ORDER BY {$order}t.updated_at DESC,t.id DESC LIMIT $limit OFFSET $offset",$params)->fetchAll();
}
function lf_topic_list(array $rows,?array $u,bool $showBoard=true):void {
    if(!$rows){echo '<p class="panel empty">Brak tematów.</p>';return;}
    ?>
    <ul class="panel lf-list lf-topic-list" aria-label="Tematy">
        <?php foreach($rows as $t):
            $id=(int)$t['id'];
            $new=$u&&(int)$t['last_post']>(int)$t['last_read'];
        ?>
            <li class="lf-row lf-topic-row<?=$new?' lf-row-unread':''?>">
                <div class="lf-board-main">
                    <span class="lf-forum-icon"><?=lf_icon($t['locked']?'lock':($t['pinned']?'pin':'chat'))?></span>
                    <div class="lf-row-copy">
                        <div class="lf-row-title">
                            <a class="lf-topic-title" href="/forum?topic=<?=$id?>"><?=e($t['title'])?></a>
                            <?php if($t['pinned']):?><span class="lf-badge">Przypięty</span><?php endif;?>
                            <?php if($t['locked']):?><span class="lf-badge">Zamknięty</span><?php endif;?>
                            <?php if($new):?><span class="lf-badge accent">Nowe wpisy</span><?php endif;?>
                        </div>
                        <p><?=lf_member($t)?><?php if($showBoard):?> · <a href="/forum?board=<?=(int)$t['board_id']?>"><?=e($t['board_name'])?></a><?php endif;?></p>
                    </div>
                </div>
                <div class="lf-row-counts"><span>Odpowiedzi <b><?=max(0,(int)$t['post_count']-1)?></b></span></div>
                <a class="lf-last lf-topic-activity" href="/forum?topic=<?=$id?>&amp;last=1">
                    <span>Ostatni wpis <time datetime="<?=e(str_replace(' ','T',$t['updated_at']))?>"><?=e(lf_date($t['updated_at']))?></time></span>
                    <?=lf_icon('arrow')?>
                </a>
            </li>
        <?php endforeach;?>
    </ul>
    <?php
}
function lf_board_view(int $id,?array $u):void {
 $b=lf_board($id,$u);lf_breadcrumb([$b['name']=>null]);if(isset($_GET['new'])){lf_writable($b,null,$u);echo '<div class="lf-page-heading"><h1>Nowy temat</h1></div>';lf_editor('topic',['board'=>$id],'Opublikuj temat',true);return;}
 echo '<header class="lf-page-heading"><h1>'.e($b['name']).'</h1><p>'.e($b['description']).'</p></header><div class="lf-toolbar">';if($b['archived'])echo '<span class="lf-muted">Archiwum · tylko do odczytu</span>';elseif($u&&(lf_mod($u)||(!$b['posting_locked']&&setting('forum_readonly','0')!=='1')))echo '<a class="button" href="/forum?board='.$id.'&amp;new=1">'.lf_icon('plus').' Nowy temat</a>';else echo '<span class="lf-muted">'.($u?'Forum jest zamknięte dla graczy.':'Zaloguj się, aby utworzyć temat.').'</span>';lf_search_form();echo '</div>';
 $count=(int)lf_q('SELECT COUNT(*) FROM lf_topics WHERE board_id=? AND deleted=0',[$id])->fetchColumn();$page=max(1,min((int)($_GET['p']??1),max(1,(int)ceil($count/lf_limit()))));lf_topic_list(lf_topics($u,['board'=>$id],lf_limit(),($page-1)*lf_limit()),$u,false);lf_pages($count,$page,'board='.$id);
}
function lf_search_view(?array $u):void {
 $q=mb_substr(trim((string)($_GET['q']??'')),0,100);$view=(string)($_GET['view']??'search');if(in_array($view,['mine','unread'],true)&&!$u)redirect('/login');$label=match($view){'mine'=>'Moje tematy','unread'=>'Nieprzeczytane tematy','latest'=>'Ostatnie dyskusje',default=>'Szukaj na forum'};lf_breadcrumb([$label=>null]);echo '<header class="lf-page-heading"><h1>'.e($label).'</h1></header>';lf_navigation($u,$view);
 $filters=['q'=>$q,'mine'=>$view==='mine','unread'=>$view==='unread','latest'=>$view==='latest'];$page=max(1,min(100000,(int)($_GET['p']??1)));$rows=lf_topics($u,$filters,lf_limit()+1,($page-1)*lf_limit());$more=count($rows)>lf_limit();lf_topic_list(array_slice($rows,0,lf_limit()),$u);echo '<nav class="lf-pages">';if($page>1)echo '<a class="button secondary" href="/forum?'.e(http_build_query(['view'=>$view,'q'=>$q,'p'=>$page-1])).'">← Poprzednia</a>';if($more)echo '<a class="button secondary" href="/forum?'.e(http_build_query(['view'=>$view,'q'=>$q,'p'=>$page+1])).'">Następna →</a>';echo '</nav>';
}
function lf_bbcode_field(string $id,string $value,string $label='Treść wpisu',int $rows=8):void {
    $buttons=[
        'b'=>['B','Pogrubienie','[b]{tekst}[/b]'],
        'i'=>['I','Kursywa','[i]{tekst}[/i]'],
        'u'=>['U','Podkreślenie','[u]{tekst}[/u]'],
        's'=>['S','Przekreślenie','[s]{tekst}[/s]'],
        'url'=>['Link','Wstaw link','[url=https://adres.pl]{tekst linku}[/url]','https://adres.pl'],
        'img'=>['Obraz','Wstaw obraz z adresu','[img]{https://adres.pl/obraz.png}[/img]'],
        'quote'=>['Cytat','Wstaw cytat','[quote]{cytowany tekst}[/quote]'],
        'code'=>['Kod','Wstaw blok kodu',"[code]\n{kod}\n[/code]"],
    ];
    $extra=[
        'list'=>['Punkty','Lista punktowana',"[list]\n[*]{Pierwszy punkt}\n[*]Drugi punkt\n[/list]"],
        'numbered'=>['Numeracja','Lista numerowana',"[list=1]\n[*]{Pierwszy punkt}\n[*]Drugi punkt\n[/list]"],
        'table'=>['Tabela','Wstaw tabelę',"[table]\n[tr][th]Nazwa[/th][th]Wartość[/th][/tr]\n[tr][td]{Wiersz}[/td][td]Treść[/td][/tr]\n[/table]"],
        'h2'=>['Nagłówek','Wstaw nagłówek','[h2]{Nagłówek}[/h2]'],
        'color'=>['Kolor','Ustaw kolor tekstu','[color=#ff8a38]{tekst}[/color]','#ff8a38'],
        'size'=>['Rozmiar','Ustaw rozmiar tekstu','[size=120]{tekst}[/size]','120'],
        'center'=>['Środek','Wyśrodkuj','[center]{tekst}[/center]'],
        'spoiler'=>['Spoiler','Wstaw spoiler','[spoiler]{ukryta treść}[/spoiler]'],
        'youtube'=>['YouTube','Wstaw link do filmu na YouTube','[youtube]{adres filmu}[/youtube]'],
    ];
    $button=static function(string $tag,array $config):void {
        [$caption,$title,$snippet]=$config;
        ?>
        <button type="button" data-lf-tag="<?=e($tag)?>" data-lf-snippet="<?=e($snippet)?>"
            <?=isset($config[3])?'data-lf-select="'.e($config[3]).'"':''?> aria-label="<?=e($title)?>" title="<?=e($title)?>"><?=e($caption)?></button>
        <?php
    };
    ?>
    <div class="lf-bb-field" data-lf-field>
        <label class="lf-bb-label" for="<?=e($id)?>"><?=e($label)?></label>
        <div class="lf-editor-bar" role="group" aria-label="Formatowanie BBCode" data-lf-toolbar hidden>
            <div>
                <?php foreach($buttons as $tag=>$config)$button($tag,$config);?>
            </div>
            <details class="lf-bb-more">
                <summary>Więcej</summary>
                <div><?php foreach($extra as $tag=>$config)$button($tag,$config);?></div>
            </details>
        </div>
        <textarea id="<?=e($id)?>" name="body" required minlength="2" maxlength="15000" rows="<?=$rows?>" placeholder="Wpisz treść. Możesz użyć BBCode."><?=e($value)?></textarea>
        <div class="lf-bb-tools">
            <button type="button" class="button secondary" data-lf-preview-toggle aria-expanded="false" aria-controls="<?=e($id)?>-preview" hidden>Podgląd</button>
            <details class="lf-bb-guide">
                <summary>Składnia BBCode</summary>
                <dl>
                    <dt>Link i e-mail</dt><dd><code>[url]https://adres.pl[/url]</code> <code>[url=https://adres.pl]Nazwa[/url]</code> <code>[email]gracz@adres.pl[/email]</code></dd>
                    <dt>Tekst</dt><dd><code>[b]</code> <code>[i]</code> <code>[u]</code> <code>[s]</code> <code>[sub]</code> <code>[sup]</code> <code>[color=#ff8a38]</code> <code>[size=120]</code> <code>[font=Arial]</code></dd>
                    <dt>Układ</dt><dd><code>[h2]Tytuł[/h2]</code> <code>[center]Tekst[/center]</code> <code>[align=right]Tekst[/align]</code> <code>[hr]</code></dd>
                    <dt>Lista i tabela</dt><dd><code>[list][*]Punkt[*]Punkt[/list]</code> <code>[list=1]</code> <code>[table][tr][th]Tytuł[/th][td]Treść[/td][/tr][/table]</code></dd>
                    <dt>Cytat, kod i spoiler</dt><dd><code>[quote=Gracz]Treść[/quote]</code> <code>[code=php]Kod[/code]</code> <code>[spoiler=Przepis]Treść[/spoiler]</code></dd>
                    <dt>Multimedia</dt><dd><code>[img]adres obrazu[/img]</code> <code>[video]adres pliku MP4[/video]</code> <code>[audio]adres pliku MP3[/audio]</code> <code>[youtube]adres filmu[/youtube]</code></dd>
                </dl>
            </details>
        </div>
        <p class="muted" data-lf-preview-status role="status" hidden></p>
        <section class="panel lf-bb-preview" id="<?=e($id)?>-preview" data-lf-preview aria-label="Podgląd wpisu" hidden>
            <div class="lf-post-body" data-lf-preview-html></div>
        </section>
    </div>
    <?php
}

function lf_editor(string $action,array $fields,string $label,bool $title=false,string $body=''):void {
    ?>
    <form method="post" class="panel lf-editor" id="reply">
        <?=csrf_field()?>
        <input type="hidden" name="action" value="<?=e($action)?>">
        <?php foreach($fields as $key=>$value):?>
            <input type="hidden" name="<?=e($key)?>" value="<?=e($value)?>">
        <?php endforeach;if($title):?>
            <label class="lf-field">Tytuł tematu
                <input name="title" required minlength="3" maxlength="160" placeholder="O czym chcesz porozmawiać?" value="<?=e((string)($_POST['title']??''))?>">
            </label>
        <?php endif;?>
        <?php lf_bbcode_field('lf-body',(string)($_POST['body']??$body),$action==='reply'?'Napisz odpowiedź':'Treść wpisu');?>
        <footer><button class="button"><?=e($label)?> <?=lf_icon('arrow')?></button></footer>
    </form>
    <?php
}

function lf_post_author(array $post, ?array $gamePin=null):void {
    $author=(int)$post['user_id'];
    $rankImage=lf_rank($post);
    ?>
    <header class="lf-author">
        <?=lf_avatar($post)?>
        <div class="lf-author-copy">
            <a class="lf-author-name" href="/hub/gracz/<?=$author?>"><?=e(lf_name($post))?><?=lgb_pin_markup($gamePin)?></a>
            <?php if($rankImage!==''):?><?=$rankImage?><?php elseif(!empty($post['role_name'])):?><span class="lf-badge"><?=e($post['role_name'])?></span><?php endif;?>
            <?=function_exists('lh_strip')?lh_strip($author):''?>
            <div class="lf-author-meta">
                <span><?=lf_rep_score($author)?> pkt reputacji</span>
                <?php if($post['joined']):?><span>Od <?=e(date('d.m.Y',strtotime($post['joined'])))?></span><?php endif;?>
                <?php if($post['location']):?><span><?=e($post['location'])?></span><?php endif;?>
            </div>
        </div>
    </header>
    <?php
}
function lf_topic_view(int $id,?array $u):void {
 $t=lf_topic($id,$u);$b=lf_board((int)$t['board_id'],$u);$archived=(bool)$b['archived'];$mod=!$archived&&lf_mod($u);$count=(int)lf_q('SELECT COUNT(*) FROM lf_posts WHERE topic_id=? AND deleted=0',[$id])->fetchColumn();$page=max(1,min((int)($_GET['p']??1),max(1,(int)ceil($count/lf_limit()))));if(isset($_GET['last']))$page=max(1,(int)ceil($count/lf_limit()));
 $target=filter_var($_GET['post']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if($target&&lf_q('SELECT 1 FROM lf_posts WHERE id=? AND topic_id=? AND deleted=0',[$target,$id])->fetchColumn()){
  $position=(int)lf_q('SELECT COUNT(*) FROM lf_posts WHERE topic_id=? AND deleted=0 AND id<=?',[$id,$target])->fetchColumn();
  $page=max(1,(int)ceil($position/lf_limit()));
 }
 $off=($page-1)*lf_limit();
 lf_breadcrumb([$b['name']=>'/forum?board='.$b['id'],$t['title']=>null]);echo '<header class="lf-page-heading"><h1>'.e($t['title']).'</h1><p>'.($t['pinned']?'Przypięty · ':'').($t['locked']?'Zamknięty · ':'').$count.' postów · utworzono '.e(lf_date($t['created_at'])).'</p></header><div class="lf-toolbar"><a class="lf-text-link" href="/forum?board='.(int)$b['id'].'">← Wróć do forum</a>';$canReply=$u&&!$archived&&($mod||(!$t['locked']&&!$b['posting_locked']&&setting('forum_readonly','0')!=='1'));
 $canShare=$u&&(int)$u['id']===(int)$t['user_id']&&!$b['staff_only']&&lgh_config()['feed'];
 if($mod||$canReply||$canShare){
    echo '<div class="lf-topic-actions">';
    if($mod)lf_form('pin',['id'=>$id,'pin_state'=>$t['pinned']?0:1],$t['pinned']?'Odepnij temat':'Przypnij temat');
    if($canShare)echo '<a class="button secondary" href="/?udostepnij_watek='.$id.'#nowy-wpis">Udostępnij w LevelFeed</a>';
    if($canReply)echo '<a class="button" href="#reply">'.lf_icon('quote').' Odpowiedz</a>';
    echo '</div>';
 }
 echo '</div>';
 if($archived)lf_notice('Archiwum · tylko do odczytu.');
 $posts=lf_q("SELECT p.*,u.username,u.display_name,u.avatar,u.signature,u.created_at joined,u.location,r.name role_name,r.forum_rank_image FROM lf_posts p LEFT JOIN users u ON u.id=p.user_id LEFT JOIN roles r ON r.id=u.role_id WHERE p.topic_id=? AND p.deleted=0 ORDER BY p.id LIMIT ".lf_limit()." OFFSET $off",[$id])->fetchAll();$last=0;
 if(function_exists('lh_pins'))lh_pins(array_column($posts,'user_id'));
 $gamePins=lgb_pins(array_column($posts,'user_id'));
 foreach($posts as $i=>$p){$last=(int)$p['id'];$author=(int)$p['user_id'];echo '<article class="panel lf-post" id="post-'.$last.'">';lf_post_author($p,$gamePins[$author]??null);echo '<div class="lf-post-content"><header><span>'.lf_icon('clock').' '.e(lf_date($p['created_at'])).'</span><a href="#post-'.$last.'">#'.($off+$i+1).'</a></header><div class="lf-post-body">'.lf_body($p['body']).'</div>';if($p['edited_at'])echo '<small class="lf-edited">Edytowano '.e(lf_date($p['edited_at'])).'</small>';if($p['signature'])echo '<div class="lf-signature">'.le_profile_content($p['signature']).'</div>';
  echo '<footer class="lf-post-actions">';if($u&&!$archived){if($mod||(!$t['locked']&&!$b['posting_locked']))echo '<a class="lf-small-button" href="/forum?topic='.$id.'&amp;p='.$page.'&amp;quote='.$last.'#reply">'.lf_icon('quote').' Cytuj</a>';if(($mod||$author===(int)$u['id'])&&($mod||(!$t['locked']&&!$b['posting_locked']))){echo '<details><summary>Edytuj</summary><form method="post">'.csrf_field().'<input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="'.$last.'">';lf_bbcode_field('lf-edit-'.$last,$p['body'],'Treść wpisu',5);echo '<button class="button secondary">Zapisz zmiany</button></form></details>';}
   echo '<details class="lf-report"><summary>'.lf_icon('flag').' Zgłoś</summary><form method="post">'.csrf_field().'<input type="hidden" name="action" value="report"><input type="hidden" name="id" value="'.$last.'"><label>Powód<input class="input" name="reason" minlength="3" maxlength="500" required></label><button class="button secondary">Wyślij zgłoszenie</button></form></details>';if($mod){echo '<details><summary>Usuń wpis</summary>';lf_form('delete_post',['id'=>$last],'Potwierdzam usunięcie');echo '</details>';}}
  echo '</footer></div></article>';
 }
 if($u&&$last)lf_q('INSERT INTO lf_reads(user_id,topic_id,last_post_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE last_post_id=GREATEST(last_post_id,VALUES(last_post_id))',[(int)$u['id'],$id,$last]);lf_pages($count,$page,'topic='.$id);if(!$b['staff_only'])lf_rep_topic($t,$u);
 if($canReply){$quote='';$quotedId=0;if(isset($_GET['quote'])){$qp=lf_q('SELECT body FROM lf_posts WHERE id=? AND topic_id=? AND deleted=0',[(int)$_GET['quote'],$id])->fetchColumn();if($qp!==false){$quotedId=(int)$_GET['quote'];$quote='[quote]'.mb_substr($qp,0,3000).'[/quote]' ."\n\n";}}lf_editor('reply',['id'=>$id,'quote_id'=>$quotedId],'Opublikuj odpowiedź',false,$quote);}elseif(!$u)lf_notice('Zaloguj się przez LevelGame ID lub konto strony, aby odpowiedzieć.');
 if($mod)lf_moderation_tools($t,$u);
}
function lf_moderation_tools(array $t,array $u):void {
 echo '<details class="lf-mod-tools"><summary>'.lf_icon('shield').' Narzędzia moderacji</summary><div>';lf_form('lock',['id'=>$t['id']],$t['locked']?'Otwórz temat':'Zamknij temat');echo '<form method="post">'.csrf_field().'<input type="hidden" name="action" value="move"><input type="hidden" name="id" value="'.(int)$t['id'].'"><label>Przenieś do<select class="input" name="board">';foreach(lf_q('SELECT * FROM lf_boards ORDER BY position,id')->fetchAll() as $b)echo '<option value="'.(int)$b['id'].'">'.e($b['name']).'</option>';echo '</select></label><button class="button secondary">Przenieś</button></form><details><summary>Usuń temat</summary>';lf_form('delete_topic',['id'=>$t['id']],'Potwierdzam usunięcie tematu');echo '</details></div></details>';
}
