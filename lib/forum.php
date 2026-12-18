<?php
declare(strict_types=1);
function lf_redirect(string $url):never {if(str_contains($url,'manage=1')){$section=match((string)($_POST['action']??'')){'resolve'=>'reports','settings'=>'settings',default=>'manage'};$url='/admin/?tab=forum&section='.$section;}if(str_starts_with((string)parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/admin/'))$url=str_replace(['/forum?','/forum'],['/admin/?tab=forum&section=moderation&','/admin/?tab=forum&section=moderation'],$url);redirect($url);}
function lf_categories():array{return lf_q('SELECT * FROM lf_categories ORDER BY position,id')->fetchAll();}
function lf_q(string $sql,array $params=[]): PDOStatement {$q=db()->prepare($sql);$q->execute($params);return $q;}
function lf_mod(?array $u):bool{return $u&&((int)$u['role_id']===1||has_permission('manage_forum',$u)||has_permission('moderate_forum',$u));}
function lf_admin(?array $u):bool{return $u&&((int)$u['role_id']===1||has_permission('manage_forum',$u));}
function lf_archived_sql():string {return 'EXISTS(SELECT 1 FROM lf_forum_archive fa WHERE fa.board_id=b.id AND fa.archive_category_id=b.category_id)';}
function lf_board(int $id,?array $u):array {$b=lf_q('SELECT b.*,'.lf_archived_sql().' AS archived FROM lf_boards b WHERE b.id=?',[$id])->fetch();if(!$b||(($b['staff_only']||$b['archived'])&&!lf_mod($u)))throw new RuntimeException('Nie znaleziono działu.');return $b;}
function lf_topic(int $id,?array $u):array {$t=lf_q('SELECT * FROM lf_topics WHERE id=? AND deleted=0',[$id])->fetch();if(!$t)throw new RuntimeException('Nie znaleziono tematu.');lf_board((int)$t['board_id'],$u);return $t;}
function lf_text(string $key,int $min,int $max):string {$s=trim((string)($_POST[$key]??''));if(mb_strlen($s)<$min||mb_strlen($s)>$max)throw new RuntimeException("Nieprawidłowa długość pola $key ($min–$max znaków).");return $s;}
function lf_writable(array $b,?array $t,?array $u):void {if(!empty($b['archived']))throw new RuntimeException('Archiwum jest tylko do odczytu.');if(setting('forum_readonly','0')==='1'&&!lf_mod($u))throw new RuntimeException('Forum jest obecnie w trybie tylko do odczytu.');if(!$u)throw new RuntimeException('Zaloguj się, aby pisać.');if(!lf_mod($u)&&($b['posting_locked']||($t['locked']??false)))throw new RuntimeException('Ten dział lub temat jest zamknięty.');}
function lf_form(string $action,array $fields=[],string $label='Zapisz'):void {echo '<form method="post" class="lf-inline">'.csrf_field().'<input type="hidden" name="action" value="'.e($action).'">';foreach($fields as $k=>$v)echo '<input type="hidden" name="'.e($k).'" value="'.e($v).'">';echo '<button class="btn">'.e($label).'</button></form>';}
function lf_reply_notifications(array $topic,array $board,int $post,int $actor,int $quote): void {
    if(!function_exists('lgh_notify')||!table_exists(db(),'lgh_notifications'))return;
    $topicId=(int)$topic['id'];
    $recipients=[(int)$topic['user_id']];
    if($quote>0)$recipients[]=(int)lf_q('SELECT user_id FROM lf_posts WHERE id=? AND topic_id=? AND deleted=0',[$quote,$topicId])->fetchColumn();
    foreach(array_unique($recipients) as $uid){
        if($uid<1||$uid===$actor)continue;
        if($board['staff_only']){
            $recipient=lf_q('SELECT u.id,u.role_id,r.permissions FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?',[$uid])->fetch();
            if(!$recipient||!lf_mod($recipient))continue;
        }
        lgh_notify($uid,'forum_reply',$topicId,$actor,'forum_reply:'.$post,$post);
    }
}
function lf_action(array $u):void {
 if(!csrf_ok())throw new RuntimeException('Sesja formularza wygasła. Odśwież stronę.');
 $a=(string)($_POST['action']??'');$id=(int)($_POST['id']??0);$uid=(int)$u['id'];$mod=lf_mod($u);
 if(lf_rep_action($u,$a))return;
 if($a==='settings'){
  if(!lf_admin($u))throw new RuntimeException('Brak uprawnień.');$title=lf_text('forum_title',3,100);$intro=lf_text('forum_intro',0,300);$notice=lf_text('forum_notice',0,1000);$per=(int)($_POST['forum_per_page']??20);if(!in_array($per,[10,20,30,50],true))throw new RuntimeException('Nieprawidłowy rozmiar strony.');
  foreach(['forum_title'=>$title,'forum_intro'=>$intro,'forum_notice'=>$notice,'forum_per_page'=>(string)$per,'forum_readonly'=>isset($_POST['forum_readonly'])?'1':'0'] as $k=>$v)set_setting($k,$v);audit_log('forum.settings','forum','network');flash('Ustawienia forum zapisane.');lf_redirect('/forum?manage=1');
 }
 if($a==='order'){
  if(!lf_admin($u))throw new RuntimeException('Brak uprawnień.');$table=($_POST['kind']??'')==='category'?'lf_categories':'lf_boards';$dir=($_POST['direction']??'')==='up'?-1:1;$pdo=db();$pdo->beginTransaction();try{$row=lf_q("SELECT * FROM $table WHERE id=? FOR UPDATE",[$id])->fetch();if(!$row)throw new RuntimeException('Brak elementu.');$where=$table==='lf_boards'?' WHERE category_id='.(int)$row['category_id']:'';$rows=lf_q("SELECT id FROM $table$where ORDER BY position,id FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);$at=array_search((string)$id,array_map('strval',$rows),true);$to=$at+$dir;if($at!==false&&isset($rows[$to])){[$rows[$at],$rows[$to]]=[$rows[$to],$rows[$at]];foreach($rows as $pos=>$rid)lf_q("UPDATE $table SET position=? WHERE id=?",[($pos+1)*10,$rid]);}$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}audit_log('forum.reorder',$table,(string)$id);lf_redirect('/forum?manage=1');
 }
 if($a==='mark_read'){
  $where=$mod?'':' AND b.staff_only=0';lf_q('INSERT INTO lf_reads(user_id,topic_id,last_post_id) SELECT ?,t.id,COALESCE(MAX(p.id),0) FROM lf_topics t JOIN lf_boards b ON b.id=t.board_id LEFT JOIN lf_posts p ON p.topic_id=t.id AND p.deleted=0 WHERE t.deleted=0'.$where.' GROUP BY t.id ON DUPLICATE KEY UPDATE last_post_id=GREATEST(last_post_id,VALUES(last_post_id))',[$uid]);flash('Wszystkie dostępne tematy oznaczono jako przeczytane.');lf_redirect('/forum');
 }
 if($a==='category'){
  if(!lf_admin($u))throw new RuntimeException('Brak uprawnień.');$name=lf_text('name',2,100);$pos=(int)($_POST['position']??0);
  if($id){if(!lf_q('SELECT id FROM lf_categories WHERE id=?',[$id])->fetchColumn())throw new RuntimeException('Brak kategorii.');lf_q('UPDATE lf_categories SET name=?,position=? WHERE id=?',[$name,$pos,$id]);}else lf_q('INSERT INTO lf_categories(name,position) VALUES(?,?)',[$name,$pos]);
  audit_log('forum.category','category',(string)$id);flash('Kategoria zapisana.');lf_redirect('/forum?manage=1');
 }
 if($a==='delete_board'||$a==='delete_category'){
  if(!lf_admin($u))throw new RuntimeException('Brak uprawnień.');
  if($a==='delete_board'){if(lf_q('SELECT 1 FROM lf_topics WHERE board_id=? LIMIT 1',[$id])->fetchColumn())throw new RuntimeException('Najpierw przenieś tematy z tego forum (również usunięte).');lf_q('DELETE FROM lf_boards WHERE id=?',[$id]);}
  else {if(lf_q('SELECT 1 FROM lf_boards WHERE category_id=? LIMIT 1',[$id])->fetchColumn())throw new RuntimeException('Najpierw przenieś lub usuń fora tej kategorii.');lf_q('DELETE FROM lf_categories WHERE id=?',[$id]);}
  audit_log('forum.'.$a,'structure',(string)$id);lf_redirect('/forum?manage=1');
 }
 if($a==='board'){
  if(!lf_admin($u))throw new RuntimeException('Brak uprawnień.');$name=lf_text('name',2,100);$desc=lf_text('description',0,500);$category=(int)($_POST['category']??0);if(!lf_q('SELECT id FROM lf_categories WHERE id=?',[$category])->fetchColumn())throw new RuntimeException('Wybierz kategorię.');$v=[$category,$name,$desc,(int)($_POST['position']??0),isset($_POST['staff_only'])?1:0,isset($_POST['posting_locked'])?1:0];
  if($id){$previous=lf_board($id,$u);if($previous['archived']&&(int)$previous['category_id']===$category){$v[4]=1;$v[5]=1;}lf_q('UPDATE lf_boards SET category_id=?,name=?,description=?,position=?,staff_only=?,posting_locked=? WHERE id=?',[...$v,$id]);}else lf_q('INSERT INTO lf_boards(category_id,name,description,position,staff_only,posting_locked) VALUES(?,?,?,?,?,?)',$v);
  audit_log('forum.board','board',(string)$id);flash('Dział zapisany.');lf_redirect('/forum?manage=1');
 }
 if($a==='resolve') {if(!$mod)throw new RuntimeException('Brak uprawnień.');lf_q('UPDATE lf_reports SET resolved=1 WHERE id=?',[$id]);audit_log('forum.report_resolved','report',(string)$id);lf_redirect('/forum?manage=1');}
 if($a==='topic'){
  $b=lf_board((int)($_POST['board']??0),$u);lf_writable($b,null,$u);$title=lf_text('title',3,160);$body=lf_text('body',2,15000);engine_rate('forum_write',(string)$uid,10);
  $pdo=db();$pdo->beginTransaction();try{lf_q('INSERT INTO lf_topics(board_id,user_id,title) VALUES(?,?,?)',[$b['id'],$uid,$title]);$tid=(int)$pdo->lastInsertId();lf_q('INSERT INTO lf_posts(topic_id,user_id,body) VALUES(?,?,?)',[$tid,$uid,$body]);lf_rep_content($uid,'topic',$tid,(int)$pdo->lastInsertId(),$body);$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  audit_log('forum.topic_created','topic',(string)$tid);lf_redirect('/forum?topic='.$tid);
 }
 if($a==='reply'){
  $body=lf_text('body',2,15000);engine_rate('forum_write',(string)$uid,10);$pdo=db();$pdo->beginTransaction();try{$t=lf_q('SELECT * FROM lf_topics WHERE id=? AND deleted=0 FOR UPDATE',[$id])->fetch();if(!$t)throw new RuntimeException('Nie znaleziono tematu.');$b=lf_board((int)$t['board_id'],$u);lf_writable($b,$t,$u);lf_q('INSERT INTO lf_posts(topic_id,user_id,body) VALUES(?,?,?)',[$id,$uid,$body]);$newPost=(int)$pdo->lastInsertId();lf_rep_content($uid,'reply',$id,$newPost,$body);lf_reply_notifications($t,$b,$newPost,$uid,(int)($_POST['quote_id']??0));lf_q('UPDATE lf_topics SET updated_at=CURRENT_TIMESTAMP WHERE id=?',[$id]);$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  $count=(int)lf_q('SELECT COUNT(*) FROM lf_posts WHERE topic_id=? AND deleted=0',[$id])->fetchColumn();lf_redirect('/forum?topic='.$id.'&p='.(int)ceil($count/20));
 }
 if(in_array($a,['pin','lock','move','delete_topic'],true)){
  if(!$mod)throw new RuntimeException('Brak uprawnień.');$t=lf_topic($id,$u);
  if(lf_board((int)$t['board_id'],$u)['archived'])throw new RuntimeException('Archiwum jest tylko do odczytu.');
  if($a==='move'){$b=lf_board((int)($_POST['board']??0),$u);if($b['archived'])throw new RuntimeException('Archiwum jest tylko do odczytu.');lf_q('UPDATE lf_topics SET board_id=? WHERE id=?',[$b['id'],$id]);}
  elseif($a==='delete_topic')lf_q('UPDATE lf_topics SET deleted=1 WHERE id=?',[$id]);
  elseif($a==='pin'&&array_key_exists('pin_state',$_POST)){
   $state=$_POST['pin_state'];
   if(!in_array($state,['0','1'],true))throw new InvalidArgumentException('Nieprawidłowy stan przypięcia.');
   lf_q('UPDATE lf_topics SET pinned=? WHERE id=? AND deleted=0',[(int)$state,$id]);
  }
  else {$col=$a==='pin'?'pinned':'locked';lf_q("UPDATE lf_topics SET $col=1-$col WHERE id=?",[$id]);}
  audit_log('forum.'.$a,'topic',(string)$id);lf_redirect($a==='delete_topic'?'/forum?board='.$t['board_id']:'/forum?topic='.$id);
 }
 if(in_array($a,['edit','delete_post','report'],true)){
  $p=lf_q('SELECT * FROM lf_posts WHERE id=? AND deleted=0',[$id])->fetch();if(!$p)throw new RuntimeException('Nie znaleziono wpisu.');$t=lf_topic((int)$p['topic_id'],$u);$b=lf_board((int)$t['board_id'],$u);if($b['archived'])throw new RuntimeException('Archiwum jest tylko do odczytu.');
  if($a==='report'){engine_rate('forum_report',(string)$uid,5);$reason=lf_text('reason',3,500);lf_q('INSERT INTO lf_reports(post_id,user_id,reason) VALUES(?,?,?)',[$id,$uid,$reason]);flash('Zgłoszenie przekazane moderatorom.');}
  else {if(!$mod&&(int)$p['user_id']!==$uid)throw new RuntimeException('Brak uprawnień.');if(!$mod)lf_writable($b,$t,$u);
   if($a==='edit')lf_q('UPDATE lf_posts SET body=?,edited_at=CURRENT_TIMESTAMP WHERE id=?',[lf_text('body',2,15000),$id]);
   else {if(!$mod)throw new RuntimeException('Usuwanie wpisów wymaga moderatora.');lf_q('UPDATE lf_posts SET deleted=1 WHERE id=?',[$id]);lf_q("UPDATE lf_rep_events SET active=0 WHERE post_id=? AND kind IN ('topic','reply')",[$id]);}
   audit_log('forum.'.$a,'forum_post',(string)$id);
  }lf_redirect('/forum?topic='.$t['id']);
 }
 throw new RuntimeException('Nieznana operacja.');
}
require_once __DIR__.'/reputation.php';
require_once __DIR__.'/forum-ui.php';
