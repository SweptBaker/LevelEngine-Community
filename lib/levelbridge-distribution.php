<?php
declare(strict_types=1);
function levelbridge_download_jar():array{
 $data=file_get_contents(__DIR__.'/levelbridge/LevelBridge-1.2.1.jar');
 if(!is_string($data)||!hash_equals('601a231eee0f70c2c7342b0f770991a9931f3fac312952c62993e60efe36dda7',hash('sha256',$data)))throw new RuntimeException('Nieprawidłowy plik LevelBridge.');
 return ['version'=>'1.2.1','data'=>$data];
}
