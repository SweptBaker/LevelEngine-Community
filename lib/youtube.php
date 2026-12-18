<?php
declare(strict_types=1);

function le_youtube_video(string $input): ?array {
    $input=trim(html_entity_decode($input,ENT_QUOTES|ENT_HTML5,'UTF-8'));
    if(preg_match('/^[A-Za-z0-9_-]{11}$/D',$input))return ['id'=>$input,'start'=>0];
    if(strlen($input)>2048||preg_match('~[\\\\\x00-\x20\x7f]~',$input))return null;
    if(str_starts_with($input,'www.'))$input='https://'.$input;
    $p=parse_url($input);
    if(!$p||!in_array(strtolower($p['scheme']??''),['http','https'],true)||isset($p['user'])||isset($p['pass'])||isset($p['port']))return null;
    $host=strtolower($p['host']??'');$path=$p['path']??'';parse_str($p['query']??'',$query);$id='';
    if($host==='youtu.be'&&preg_match('~^/([A-Za-z0-9_-]{11})/?$~D',$path,$m))$id=$m[1];
    elseif(in_array($host,['youtube.com','www.youtube.com','m.youtube.com','music.youtube.com','www.youtube-nocookie.com','youtube-nocookie.com'],true)){
        if($path==='/watch'&&is_string($query['v']??null))$id=$query['v'];
        elseif(preg_match('~^/(?:shorts|live|embed)/([A-Za-z0-9_-]{11})/?$~D',$path,$m))$id=$m[1];
    }
    if(!preg_match('/^[A-Za-z0-9_-]{11}$/D',$id))return null;
    $time=$query['start']??$query['t']??'0';$seconds=0;
    if(is_string($time)&&preg_match('/^[0-9]{1,6}$/D',$time))$seconds=(int)$time;
    elseif(is_string($time)&&preg_match('/^(?:(\d{1,3})h)?(?:(\d{1,3})m)?(?:(\d{1,3})s)?$/D',$time,$m))$seconds=(int)($m[1]??0)*3600+(int)($m[2]??0)*60+(int)($m[3]??0);
    return ['id'=>$id,'start'=>min(86400,$seconds)];
}
function le_youtube_markup(array $video): string {
    $id=$video['id'];$start=(int)$video['start'];
    if(!preg_match('/^[A-Za-z0-9_-]{11}$/D',$id))return '';
    $url='https://www.youtube.com/watch?v='.$id.($start?'&t='.$start:'');
    return '<span class="le-youtube"><button type="button" class="le-youtube-play" data-le-youtube="'.e($id).'" data-start="'.$start.'" aria-label="Odtwórz film YouTube">▶ Odtwórz YouTube</button>'
        .'<span class="le-youtube-info">Po kliknięciu odtwarzacz połączy się z YouTube (Google). <a href="'.e($url).'" rel="ugc nofollow noopener" target="_blank">Otwórz film na YouTube ↗</a></span></span>';
}
