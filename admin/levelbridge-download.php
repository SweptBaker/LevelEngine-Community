<?php
declare(strict_types=1);
require __DIR__.'/../lib/bootstrap.php';start_session();require_permission('manage_servers');
require_once __DIR__.'/../lib/levelbridge-distribution.php';
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
try{
    $package=levelbridge_download_jar();$data=$package['data'];
    header('Content-Type: application/java-archive');header('Content-Disposition: attachment; filename="LevelBridge-'.$package['version'].'.jar"');header('Content-Length: '.strlen($data));echo $data;exit;
}catch(Throwable $e){$_SESSION['levelbridge_download_error']=$e->getMessage();redirect(admin_url('servers'));}
