<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function lb2_reply(int $status,array $data): never {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){header('Allow: POST');lb2_reply(405,['ok'=>false]);}
require_once __DIR__.'/levelbridge-auth.php';
$token=levelbridge_bearer_token();
if($token===null)lb2_reply(401,['ok'=>false]);
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json')lb2_reply(415,['ok'=>false]);
if((int)($_SERVER['CONTENT_LENGTH']??0)>65536)lb2_reply(413,['ok'=>false]);
try {
 require_once __DIR__.'/bootstrap.php';require_once __DIR__.'/levelbridge-v2.php';
 $raw=file_get_contents('php://input',false,null,0,65537);if($raw===false||strlen($raw)>65536)lb2_reply(413,['ok'=>false]);
 $data=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(!is_array($data))throw new InvalidArgumentException();
 $reply=lb2_handle(db(),$data,$token);lb2_reply($reply['ok']?200:400,$reply);
}catch(UnexpectedValueException $e){lb2_reply(401,['ok'=>false]);}
catch(LogicException $e){lb2_reply($e instanceof InvalidArgumentException?400:409,['ok'=>false,'error'=>'Sprawdź dane lub inną aktywną instancję.']);}
catch(JsonException $e){lb2_reply(400,['ok'=>false]);}
catch(Throwable $e){error_log('LevelBridge v2: '.get_class($e));lb2_reply(503,['ok'=>false,'error'=>'Sprawdź migrację LevelBridge w panelu CMS.']);}
