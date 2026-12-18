<?php
declare(strict_types=1);
function lg_site_profile(): string { $profile=setting('site_profile','generic');return in_array($profile,['network','minecraft','mta','product','generic'],true)?$profile:'generic'; }
function lg_filter_servers(array $rows,string $profile): array {
    if(in_array($profile,['minecraft','mta'],true))$rows=array_filter($rows,static fn(array $s):bool=>($s['game_key']??'')===$profile);
    return array_values($rows);
}
function lg_public_server(array $s): array {
    $out=[];foreach(['id','game_key','game_label','name','description','address','port','players','max_players','status','status_label','version','site_url','discord_url','icon','accent','banner'] as $key)$out[$key]=$s[$key]??'';
    foreach(['id','port','players','max_players'] as $key)$out[$key]=(int)$out[$key];
    return $out;
}
function lg_network_servers(): array {
    $profile=lg_site_profile();
    if(!in_array($profile,['minecraft','mta'],true)||setting('network_catalog_url','')==='')return lg_filter_servers(levelbridge_servers(true),$profile);
    // This dedicated build imports only the public canonical LevelGame catalog, never arbitrary URLs.
    $endpoint=setting('network_catalog_url','');
    if(!in_array($endpoint,['https://www.levelgame.pl/network-servers.php','https://levelgame.pl/network-servers.php'],true))return [];
    $path=dirname(__DIR__).'/storage/network-catalog.json';$lockPath=dirname(__DIR__).'/storage/network-catalog.lock';
    $cached=is_file($path)?json_decode((string)file_get_contents($path),true):null;
    if(!is_array($cached))$cached=['time'=>0,'rows'=>[]];
    if(time()-(int)($cached['time']??0)>20&&time()>=(int)($cached['retry_after']??0)&&function_exists('curl_init')){
        $lock=fopen($lockPath,'c');
        if($lock&&flock($lock,LOCK_EX|LOCK_NB)){
            $cached['retry_after']=time()+30;
            try{
                $body='';$curl=curl_init($endpoint);
                curl_setopt_array($curl,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>4,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$body):int{if(strlen($body)+strlen($chunk)>262144)return 0;$body.=$chunk;return strlen($chunk);}]);
                $okay=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
                $data=json_decode($body,true,16);
                if($okay&&$status===200&&is_array($data)&&($data['ok']??false)===true&&is_array($data['servers']??null)&&count($data['servers'])<=500){
                    $rows=[];foreach($data['servers'] as $s){if(!is_array($s)||!is_int($s['id']??null)||!is_string($s['name']??null)||!in_array($s['status']??'',['online','offline','unknown'],true))continue;$rows[]=lg_public_server($s);}
                    $cached=['time'=>time(),'rows'=>$rows,'retry_after'=>0];
                }
            }catch(Throwable $e){/* Keep last catalog; stale statuses are explicitly cleared below. */}
            finally{try{le_atomic_write($path,json_encode($cached,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));}catch(Throwable $e){}flock($lock,LOCK_UN);fclose($lock);}
        }elseif($lock){fclose($lock);}
    }
    $rows=is_array($cached['rows']??null)?$cached['rows']:[];
    if(time()-(int)($cached['time']??0)>75){foreach($rows as &$s){$s['status']='unknown';$s['status_label']='BRAK ŚWIEŻYCH DANYCH';$s['players']=0;}unset($s);}
    return lg_filter_servers($rows,$profile);
}
function levelbridge_mta_config(int $id,string $key): string {
    $endpoint=le_origin().'/levelbridge-api.php';
    return "LevelBridgeConfig = {\n    endpoint = ".json_encode($endpoint,JSON_UNESCAPED_SLASHES).",\n    serverId = $id,\n    apiKey = \"$key\",\n    interval = 15\n}\n";
}

function lg_game_label(string $game):string {return match(strtolower($game)){'minecraft','mc'=>'Minecraft','mta','multi theft auto','mta:sa'=>'Multi Theft Auto',default=>'Sieć LevelGame'};}
function lg_services_seed(PDO $pdo):void {
    $content=<<<'HTML'
<p>Gramy i tworzymy. Tutaj znajdziesz wszystkie nasze projekty.</p>
<h2>LevelGame.pl — nasza sieć</h2><p>Wspólny portal, serwery, newsy i zdjęcia z Minecrafta oraz Multi Theft Auto. Z czasem chcemy dołączyć kolejne gry.</p><p><a href="https://www.levelgame.pl/">Wróć do sieci →</a></p>
<h2>LevelGameMC — Minecraft</h2><p>Dedykowana strona naszych serwerów Minecraft: aktualności, galeria i społeczność.</p><p><a href="https://mc.levelgame.pl/">Przejdź do Minecrafta →</a></p>
<h2>LevelGameMTA — Multi Theft Auto</h2><p>Nasza część świata San Andreas. Serwery MTA, newsy i galeria graczy.</p><p><a href="https://mta.levelgame.pl/">Przejdź do MTA →</a></p>
<h2>LevelGame ID — wspólne konto</h2><p>Jedno konto do logowania na stronach sieci. Konto pozostaje dobrowolne, a logowanie do samych gier nadal obsługują ich własne systemy.</p><p><a href="https://id.levelgame.pl/">Otwórz LevelGame ID →</a></p>
<h2>LevelStudio — programowanie</h2><p>Tworzymy CMS, pluginy i integracje. Rozwijamy rozwiązania do stron firmowych, portali i społeczności oraz do gier i serwerów.</p><p><a href="https://cms.levelgame.pl/">Poznaj nasze oprogramowanie →</a></p>
<h2>LevelEngine CMS — strony WWW i gaming</h2><p>Uniwersalny CMS do stron firmowych, blogów, portali i społeczności oraz integracje gamingowe. Oba kierunki są dla nas równie ważne.</p><p><a href="https://cms.levelgame.pl/">Zobacz LevelEngine →</a></p>
<h2>LevelBridge — integracje serwerów</h2><p>Plugin Minecraft i resource MTA przekazują statusy serwerów do portalu. Konta gier i logowanie w grze przez ID są kolejnym etapem rozwoju.</p><p><a href="https://cms.levelgame.pl/paper-plugins">Pluginy i repozytorium →</a></p>
<h2>Kontakt</h2><p>Napisz do LevelStudio: kontakt@levelgame.pl.</p>
HTML;
    $pdo->prepare("INSERT IGNORE INTO pages(title,slug,content,content_format,seo_title,seo_description,show_in_menu,menu_order,status) VALUES(?,?,?,'html',?,?,0,0,'published')")->execute(['Nasze usługi','uslugi',$content,'Nasze usługi — LevelGame.pl','Gry, serwery, LevelGame ID, LevelStudio, LevelEngine i LevelBridge.']);
}
