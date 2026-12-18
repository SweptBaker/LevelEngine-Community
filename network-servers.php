<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);header('Allow: GET');echo '{"ok":false}';exit;}
try{require __DIR__.'/lib/bootstrap.php';$servers=array_map('lg_public_server',levelbridge_servers(true));echo json_encode(['ok'=>true,'servers'=>$servers],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);}
catch(Throwable $e){http_response_code(503);echo '{"ok":false}';}
