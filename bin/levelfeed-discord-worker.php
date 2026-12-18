<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/lib/bootstrap.php';
le_request_lock();
try {
    if(lg_site_profile()!=='network')throw new RuntimeException('To zadanie jest przeznaczone dla HUB-a Network.');
    require_once dirname(__DIR__).'/lib/levelgamehub.php';
    echo json_encode(lgh_discord_worker(),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $error){fwrite(STDERR,"Nie udało się uruchomić kolejki Discord LevelFeed. Sprawdź konfigurację i bazę HUB-a.\n");exit(1);}
