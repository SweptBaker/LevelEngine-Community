<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/lib/bootstrap.php';require dirname(__DIR__).'/lib/levelbridge-v2.php';require dirname(__DIR__).'/lib/levelone-auto-draws.php';
echo json_encode(lhr_auto_tick_all(db()),JSON_UNESCAPED_UNICODE).PHP_EOL;
