<?php
declare(strict_types=1);

function lgh_push_base64(string $bytes): string {
    return rtrim(strtr(base64_encode($bytes),'+/','-_'),'=');
}

function lgh_push_decode(mixed $value,int $size): string {
    if(!is_string($value)||!preg_match('/^[A-Za-z0-9_-]{1,100}$/D',$value)){
        throw new InvalidArgumentException('Nieprawidłowy klucz urządzenia.');
    }
    $decoded=base64_decode(strtr($value,'-_','+/'),true);
    if($decoded===false||strlen($decoded)!==$size||lgh_push_base64($decoded)!==$value){
        throw new InvalidArgumentException('Nieprawidłowy klucz urządzenia.');
    }
    return $decoded;
}

function lgh_push_generate(): OpenSSLAsymmetricKey {
    $key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
    if(!$key)throw new RuntimeException('Nie udało się wygenerować klucza Web Push.');
    return $key;
}

function lgh_push_public(OpenSSLAsymmetricKey $key): string {
    $details=openssl_pkey_get_details($key);
    $ec=$details['ec']??[];
    if(($ec['curve_name']??'')!=='prime256v1'||!isset($ec['x'],$ec['y'])){
        throw new RuntimeException('Nieprawidłowy klucz Web Push.');
    }
    return "\x04".str_pad($ec['x'],32,"\x00",STR_PAD_LEFT).str_pad($ec['y'],32,"\x00",STR_PAD_LEFT);
}

function lgh_push_peer(string $point): OpenSSLAsymmetricKey {
    if(strlen($point)!==65||$point[0]!=="\x04"){
        throw new InvalidArgumentException('Nieprawidłowy klucz urządzenia.');
    }
    // SubjectPublicKeyInfo for an uncompressed P-256 point.
    $der=hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$point;
    $pem="-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der),64,"\n")."-----END PUBLIC KEY-----\n";
    $key=openssl_pkey_get_public($pem);
    if(!$key||!hash_equals($point,lgh_push_public($key))){
        throw new InvalidArgumentException('Nieprawidłowy klucz urządzenia.');
    }
    return $key;
}

function lgh_push_encrypt(string $payload,string $receiver,string $auth,OpenSSLAsymmetricKey $ephemeral,string $salt): string {
    $sender=lgh_push_public($ephemeral);
    $shared=openssl_pkey_derive(lgh_push_peer($receiver),$ephemeral,32);
    if($shared===false||strlen($shared)!==32)throw new InvalidArgumentException('Nieprawidłowy klucz urządzenia.');
    // RFC 8291 combines ECDH with the subscription secret, then uses RFC 8188 record encryption.
    $ikm=hash_hkdf('sha256',$shared,32,"WebPush: info\x00".$receiver.$sender,$auth);
    $cek=hash_hkdf('sha256',$ikm,16,"Content-Encoding: aes128gcm\x00",$salt);
    $nonce=hash_hkdf('sha256',$ikm,12,"Content-Encoding: nonce\x00",$salt);
    $tag='';
    $encrypted=openssl_encrypt($payload."\x02",'aes-128-gcm',$cek,OPENSSL_RAW_DATA,$nonce,$tag);
    if($encrypted===false)throw new RuntimeException('Nie udało się zaszyfrować powiadomienia.');
    return $salt.pack('NC',4096,strlen($sender)).$sender.$encrypted.$tag;
}

function lgh_push_audience(string $endpoint): string {
    if(strlen($endpoint)>2048||preg_match('/[^\x21-\x7e]|\\\\/',$endpoint)){
        throw new InvalidArgumentException('Nieprawidłowy adres usługi powiadomień.');
    }
    $url=parse_url($endpoint);
    $host=strtolower($url['host']??'');
    $allowed=in_array($host,['fcm.googleapis.com','updates.push.services.mozilla.com','push.services.mozilla.com','web.push.apple.com'],true)
        ||preg_match('/^(?:[a-z0-9-]+\.)+(?:push\.apple\.com|notify\.windows\.com)$/D',$host);
    if(!$allowed||($url['scheme']??'')!=='https'||isset($url['port'])||
        isset($url['user'])||isset($url['pass'])||isset($url['fragment'])||empty($url['path'])){
        throw new InvalidArgumentException('Ta usługa powiadomień nie jest obsługiwana.');
    }
    return 'https://'.$host;
}

function lgh_push_signature(string $der): string {
    // OpenSSL signs with ASN.1 ECDSA. JWT ES256 uses the two fixed-width integers.
    $size=strlen($der);
    if($size<8||$der[0]!=="\x30"||ord($der[1])!==$size-2)throw new RuntimeException('Nieprawidłowy podpis Web Push.');
    $offset=2;$raw='';
    for($i=0;$i<2;$i++){
        if($offset+2>$size||$der[$offset]!=="\x02")throw new RuntimeException('Nieprawidłowy podpis Web Push.');
        $length=ord($der[$offset+1]);
        if($length<1||$offset+2+$length>$size)throw new RuntimeException('Nieprawidłowy podpis Web Push.');
        $number=ltrim(substr($der,$offset+2,$length),"\x00");
        if(strlen($number)>32)throw new RuntimeException('Nieprawidłowy podpis Web Push.');
        $raw.=str_pad($number,32,"\x00",STR_PAD_LEFT);
        $offset+=2+$length;
    }
    if($offset!==$size)throw new RuntimeException('Nieprawidłowy podpis Web Push.');
    return $raw;
}

function lgh_push_authorization(string $audience,string $contact,int $now,OpenSSLAsymmetricKey $key): string {
    $claims=json_encode(['aud'=>$audience,'exp'=>$now+43200,'sub'=>$contact],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    $token=lgh_push_base64('{"typ":"JWT","alg":"ES256"}').'.'.lgh_push_base64($claims);
    if(!openssl_sign($token,$der,$key,OPENSSL_ALGO_SHA256))throw new RuntimeException('Nie udało się podpisać powiadomienia.');
    return 'vapid t='.$token.'.'.lgh_push_base64(lgh_push_signature($der)).', k='.lgh_push_base64(lgh_push_public($key));
}

function lgh_push_send(array $device,array $notice,OpenSSLAsymmetricKey $key,string $contact,int $timeoutMs=3000): int {
    $audience=lgh_push_audience($device['endpoint']);
    $payload=json_encode($notice,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $cipher=lgh_push_encrypt($payload,lgh_push_decode($device['client_key'],65),lgh_push_decode($device['auth_key'],16),lgh_push_generate(),random_bytes(16));
    $curl=curl_init($device['endpoint']);
    curl_setopt_array($curl,[
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',
        CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$cipher,CURLOPT_CONNECTTIMEOUT_MS=>min(1500,$timeoutMs),CURLOPT_TIMEOUT_MS=>$timeoutMs,CURLOPT_NOSIGNAL=>true,
        CURLOPT_WRITEFUNCTION=>static fn($handle,string $body): int=>strlen($body),
        CURLOPT_HTTPHEADER=>[
            'Authorization: '.lgh_push_authorization($audience,$contact,time(),$key),
            'Content-Encoding: aes128gcm','Content-Type: application/octet-stream','TTL: 1800','Urgency: high',
            'Topic: '.lgh_push_base64(substr(hash('sha256',$notice['url'],true),0,18)),
        ],
    ]);
    try {
        curl_exec($curl);
        return (int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
    }finally{curl_close($curl);}
}
