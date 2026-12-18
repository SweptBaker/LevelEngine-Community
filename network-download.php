<?php
declare(strict_types=1);
require __DIR__.'/lib/bootstrap.php';
header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
require_permission('manage_plugins');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);header('Allow: GET');exit;}
$packages=['network'=>'LevelEngine-Network-1.0.2-FULL.zip','games'=>'LevelEngine-GameSites-1.0.2-FULL.zip','mta'=>'LevelBridge-MTA-1.0.0.zip'];
$id=is_string($_GET['package']??null)?$_GET['package']:'';
if(!isset($packages[$id])){http_response_code(404);exit;}
$file=__DIR__.'/storage/network-packages/'.$packages[$id];
if(!is_file($file)){http_response_code(404);exit;}
header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="'.$packages[$id].'"');header('Content-Length: '.filesize($file));readfile($file);
