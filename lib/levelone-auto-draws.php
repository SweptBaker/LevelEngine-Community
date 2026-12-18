<?php
declare(strict_types=1);
require_once __DIR__.'/levelone-giveaways.php';
function lhr_modes(): array {return [4=>'OneBlock',1=>'Survival'];}
function lhr_mode(int $server): string {return lhr_modes()[$server]??'Serwer #'.$server;}
function lhr_auto_ready(PDO $pdo): bool {try{$pdo->query('SELECT * FROM lhr_auto_schedule LIMIT 0');return true;}catch(PDOException $e){return false;}}
function lhr_next_daily(int $now,string $time): int {
    if(!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time))throw new InvalidArgumentException('Podaj godzinę HH:MM.');
    [$hour,$minute]=array_map('intval',explode(':',$time));$local=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Berlin'));$next=$local->setTime($hour,$minute);
    if($next->getTimestamp()<=$now)$next=$local->modify('+1 day')->setTime($hour,$minute);return $next->getTimestamp();
}
function lhr_auto_config(PDO $pdo,int $server=4): array|false {return lhr_auto_ready($pdo)?lhr_query($pdo,'SELECT * FROM lhr_auto_schedule WHERE server_id=?',[$server])->fetch(PDO::FETCH_ASSOC):false;}
function lhr_auto_save(PDO $pdo,int $admin,bool $enabled,int $server,string $time,int $revision): void {
    $next=lhr_next_daily(time(),$time);if(!isset(lhr_modes()[$server])||($enabled&&!lhr_server($pdo,$server)))throw new InvalidArgumentException('Wybierz prawidłowy tryb: Survival lub OneBlock.');
    $pdo->beginTransaction();
    try {
        $state=lhr_query($pdo,'SELECT * FROM lhr_auto_schedule WHERE server_id=?'.lhr_lock($pdo),[$server])->fetch(PDO::FETCH_ASSOC);
        if(!$state||(int)$state['config_revision']!==$revision)throw new InvalidArgumentException('Ustawienia zmieniły się w innym oknie. Odśwież stronę.');
        $current=$state['draw_id']!==''?lhr_query($pdo,'SELECT * FROM lhr_draws WHERE id=?',[$state['draw_id']])->fetch(PDO::FETCH_ASSOC):false;$id='';
        if($current&&$current['status']==='open'){
            lhr_lock_draw_network($pdo,$current['id']);
            if((int)$current['server_id']!==$server)throw new RuntimeException('Niezgodny tryb bieżącej rundy.');
            $id=$current['id'];if($enabled)lhr_query($pdo,'UPDATE lhr_draws SET ends_at=? WHERE id=?',[$next,$id]);
        }
        if($enabled&&$id==='')$id=lhr_create($pdo,$admin,bin2hex(random_bytes(16)),'Codzienne losowanie LevelHub',$server,3,1,$next);
        lhr_query($pdo,'UPDATE lhr_auto_schedule SET enabled=?,time_of_day=?,draw_id=?,next_run_at=?,created_by=?,config_revision=config_revision+1 WHERE id=?',[$enabled?1:0,$time,$id,$enabled?$next:0,$admin,$state['id']]);$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
/** Each backend has its own schedule lock, entries, winners and award queue. */
function lhr_auto_tick(PDO $pdo,?int $now=null,int $server=4): string {
    if(!lhr_auto_ready($pdo))return 'not-installed';if(!isset(lhr_modes()[$server]))throw new InvalidArgumentException('Nieznany tryb.');$now??=time();$pdo->beginTransaction();
    try {
        $state=lhr_query($pdo,'SELECT * FROM lhr_auto_schedule WHERE server_id=?'.lhr_lock($pdo),[$server])->fetch(PDO::FETCH_ASSOC);
        if(!$state||!(int)$state['enabled']){$pdo->commit();return 'disabled';}
        if((int)$state['next_run_at']>$now){$pdo->commit();return 'waiting';}
        if(!lhr_server($pdo,$server)){$pdo->commit();return 'server-disabled';}
        $draw=$state['draw_id']!==''?lhr_query($pdo,'SELECT * FROM lhr_draws WHERE id=?',[$state['draw_id']])->fetch(PDO::FETCH_ASSOC):false;
        if($draw&&(int)$draw['server_id']!==$server)throw new RuntimeException('Niezgodny tryb bieżącej rundy.');
        $next=lhr_next_daily($now,$state['time_of_day']);$result='opened';
        if($draw&&$draw['status']==='open'){
            try{lhr_draw($pdo,$draw['id']);$result='drawn';}
            catch(LhrNotEnoughPlayers $e){
                lhr_query($pdo,'UPDATE lhr_draws SET ends_at=? WHERE id=?',[$next,$draw['id']]);
                lhr_query($pdo,'UPDATE lhr_auto_schedule SET next_run_at=?,last_run_at=? WHERE id=?',[$next,$now,$state['id']]);$pdo->commit();return 'carried';
            }
        }
        $id=lhr_create($pdo,(int)$state['created_by'],bin2hex(random_bytes(16)),'Codzienne losowanie LevelHub',$server,3,1,$next);
        lhr_query($pdo,'UPDATE lhr_auto_schedule SET draw_id=?,next_run_at=?,last_run_at=? WHERE id=?',[$id,$next,$now,$state['id']]);$pdo->commit();return $result;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lhr_auto_tick_all(PDO $pdo): array {
    $results=[];foreach(lhr_modes() as $server=>$label){try{$results[$server]=lhr_auto_tick($pdo,null,$server);}catch(Throwable $e){error_log('Codzienne Auto Losowania '.$label.': '.get_class($e));$results[$server]='error';}}return $results;
}
function lhr_auto_poll(PDO $pdo): void {lhr_auto_tick_all($pdo);}
