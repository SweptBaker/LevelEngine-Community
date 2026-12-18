<?php
declare(strict_types=1);
function le_mail_admin_action(array $u):never {
 if((int)$u['role_id']!==1)throw new RuntimeException('Brak dostępu do konfiguracji poczty.');if(!csrf_ok())throw new RuntimeException('Sesja formularza wygasła.');engine_rate('smtp_admin',(string)$u['id'],10);
 if(!password_verify((string)($_POST['password']??''),$u['password_hash']))throw new RuntimeException('Potwierdź operację lokalnym hasłem Head Admina.');$action=(string)($_POST['action']??'');
 if($action==='smtp_save'){
  $host=trim((string)($_POST['smtp_host']??''));$port=filter_var($_POST['smtp_port']??587,FILTER_VALIDATE_INT);$mode=(string)($_POST['smtp_mode']??'starttls');$from=trim((string)($_POST['smtp_from']??''));$name=trim((string)($_POST['smtp_from_name']??''));$login=trim((string)($_POST['smtp_user']??''));$secret=(string)($_POST['new_smtp_password']??'');$enabled=isset($_POST['smtp_enabled']);
  if(($host!==''&&!preg_match('/^[a-zA-Z0-9.-]{1,253}$/D',$host))||$port===false||$port<1||$port>65535||!in_array($mode,['starttls','tls'],true)||preg_match('/[\r\n]/',$from.$name.$login)||mb_strlen($name)>100||strlen($login)>255||strlen($secret)>1024)throw new RuntimeException('Sprawdź host, port i dane nadawcy.');
  if($enabled&&($host===''||!filter_var($from,FILTER_VALIDATE_EMAIL)))throw new RuntimeException('Włączona poczta wymaga hosta SMTP i poprawnego adresu nadawcy.');
  if($enabled&&$login!==''&&$secret===''&&setting('smtp_password','')==='')throw new RuntimeException('Podaj hasło skrzynki SMTP.');
  le_vault_init();$changes=['smtp_enabled'=>$enabled?'1':'0','smtp_host'=>$host,'smtp_port'=>(string)$port,'smtp_mode'=>$mode,'smtp_from'=>$from,'smtp_from_name'=>$name,'smtp_user'=>$login];if($secret!=='')$changes['smtp_password']=le_encrypt($secret);
  $pdo=db();$pdo->beginTransaction();try{foreach($changes as $k=>$v)set_setting($k,$v);$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}audit_log('smtp.settings_updated','system',null,['enabled'=>$enabled,'mode'=>$mode]);flash('Ustawienia poczty zapisane.');
 }elseif($action==='smtp_test'){
  if(!le_mail_ready())throw new RuntimeException('Najpierw włącz i zapisz konfigurację SMTP.');engine_rate('smtp_test',(string)$u['id'],3);le_vault_init();$payload=['to'=>$u['email'],'subject'=>'LevelGame — test poczty SMTP','body'=>"To jest wiadomość testowa z panelu LevelGame.\nSerwer SMTP przyjął tę wiadomość do wysłania.\n\n".le_public_base()];
  $q=db()->prepare("INSERT INTO delivery_queue(event_key,kind,payload,state,attempts,claimed_at) VALUES(?,'mail',?,'sending',1,NOW())");$q->execute(['smtp-test:'.bin2hex(random_bytes(12)),le_encrypt(json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE))]);$id=(int)db()->lastInsertId();
  try{le_smtp_send($payload['to'],$payload['subject'],$payload['body']);db()->prepare("UPDATE delivery_queue SET state='sent',payload='',last_error=NULL WHERE id=?")->execute([$id]);flash('Serwer SMTP przyjął wiadomość testową na '.$u['email'].'. Sprawdź skrzynkę i folder spam.');audit_log('smtp.test_accepted','delivery',(string)$id);}catch(Throwable $e){db()->prepare("UPDATE delivery_queue SET state='uncertain',last_error=? WHERE id=?")->execute([mb_substr($e->getMessage(),0,500),$id]);audit_log('smtp.test_failed','delivery',(string)$id);throw new RuntimeException($e->getMessage().' Szczegóły są w historii poczty.');}
 }else throw new RuntimeException('Nieznana operacja poczty.');redirect('/admin/?tab=mail');
}
