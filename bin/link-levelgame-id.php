<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../lib/bootstrap.php';
if($argc!==3||!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D',$argv[1])||!ctype_digit($argv[2])){fwrite(STDERR,"Użycie: php bin/link-levelgame-id.php UUID_Z_ID LOKALNY_ID_UZYTKOWNIKA\n");exit(1);}
lgid_schema();$pdo=db();
try{
    $pdo->beginTransaction();$q=$pdo->prepare('SELECT id,status FROM users WHERE id=? FOR UPDATE');$q->execute([(int)$argv[2]]);$u=$q->fetch();
    if(!$u||$u['status']!=='active')throw new RuntimeException('Brak aktywnego lokalnego użytkownika.');
    // Refuse to silently move an existing identity or merge two accounts.
    $q=$pdo->prepare('SELECT subject,user_id FROM sso_identities WHERE subject=? OR user_id=? FOR UPDATE');$q->execute([$argv[1],$u['id']]);$rows=$q->fetchAll();
    if($rows){if(count($rows)===1&&$rows[0]['subject']===$argv[1]&&(int)$rows[0]['user_id']===(int)$u['id']){echo "Powiązanie już istnieje.\n";$pdo->commit();exit;}throw new RuntimeException('Jedno z kont ma już powiązanie. Nie wykonano scalania.');}
    $pdo->prepare('INSERT INTO sso_identities(subject,user_id) VALUES(?,?)')->execute([$argv[1],$u['id']]);$pdo->commit();echo "Powiązano wskazane konto. Zachowano jego obecną rangę.\n";
}catch(Throwable){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Nie powiązano: sprawdź identyfikatory, aktywność konta i istniejące powiązania.\n");exit(1);}
