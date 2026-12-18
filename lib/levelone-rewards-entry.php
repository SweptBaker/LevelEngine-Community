<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function lhr_reply(int $status,array $data): never {http_response_code($status);echo json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){header('Allow: POST');lhr_reply(405,['ok'=>false]);}
require_once __DIR__.'/levelbridge-auth.php';
$token=levelbridge_bearer_token();if($token===null)lhr_reply(401,['ok'=>false]);
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json')lhr_reply(415,['ok'=>false]);
if((int)($_SERVER['CONTENT_LENGTH']??0)>16384)lhr_reply(413,['ok'=>false]);
try {
    require_once __DIR__.'/bootstrap.php';require_once __DIR__.'/levelone-giveaways.php';
    if(!lhr_ready(db()))lhr_reply(503,['ok'=>false,'error'=>'Wymagana instalacja tabel losowań.']);
    $raw=file_get_contents('php://input',false,null,0,16385);if($raw===false||strlen($raw)>16384)lhr_reply(413,['ok'=>false]);
    $packet=json_decode($raw,true,8,JSON_THROW_ON_ERROR);if(!is_array($packet))throw new InvalidArgumentException();
    $reply=lhr_sync(db(),$packet,$token);require_once __DIR__.'/levelone-auto-draws.php';lhr_auto_poll(db());lhr_reply(200,$reply);
}catch(UnexpectedValueException $e){lhr_reply(401,['ok'=>false]);}
catch(JsonException|InvalidArgumentException $e){lhr_reply(400,['ok'=>false]);}
catch(LogicException $e){lhr_reply(409,['ok'=>false,'error'=>'Sprawdź drugą instancję odbiorcy.']);}
catch(Throwable $e){error_log('LevelOne rewards: '.get_class($e));lhr_reply(503,['ok'=>false]);}
