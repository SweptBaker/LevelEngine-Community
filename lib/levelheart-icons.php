<?php
declare(strict_types=1);
function lh_icons():array {
    return ['goldpaw'=>'Złota łapka','sprout'=>'Kiełek','hand'=>'Pomocna dłoń','hero'=>'Tarcza','crown'=>'Korona']+LG_ICONS;
}
// Pixel sprites share a 16 × 16 grid. Only built-in color and path data reach the SVG.
function lh_icon(string $key):string {
    if($key==='goldpaw')return str_replace(['#993f25','#ff963c','#ffe1a0','#ec6533'],['#954612','#ffc542','#fff7b5','#ee8b19'],lg_pixel_icon('paw'));
    if(isset(LG_ICONS[$key]))return lg_cause_icon($key);
    $sprite=match($key){
        'sprout'=>[
            '...........gggg.','.........gglllg.','........gllwwgg.','..gggg..gllggg..',
            '..glllggglgg....','..ggwllggg......','...gggggg.......','.......gg.......',
            '...oooooooooo...','...oyyyyyyyyo...','...oooooooooo...','....oyyyyyyo....',
            '....oywyyyyo....','....ooyyyyoo....','.....oooooo.....','................'],
        'hand'=>[
            '.....rr..rr.....','....rpprrppr....','....rpwppppr....','....rppppppr....',
            '.....rppppr.....','......rppr......','.......rr.......','.............oo.',
            '....oooooo..owwo','...owwwwwwoowyyo','vvoyyyyyyyooyyo.','vvyooooooyyyyo..',
            'vvyyyyyyyyyyo...','vvoooooooooo....','vv..............','................'],
        'hero'=>[
            '.......bb.......','.....bbccbb.....','...bbccccccbb...','.bbccbbbbbbccbb.',
            '.bcbbddddddbbcb.','.bcbddyddyddbcb.','.bcbddyyyyddbcb.','.bcbddyyyyddbcb.',
            '.bcbdddyydddbcb.','..bcbddddddbcb..','..bcbddddddbcb..','...bcbddddbcb...',
            '....bcbbbbcb....','.....bbccbb.....','.......bb.......','................'],
        'crown'=>[
            '.......yy.......','......ywwy......','.......yy.......','.yy...oyyo...yy.',
            'ywwy.oywwyo.ywwy','.yy.oyyyyyyo.yy.','.oyoyyyvyyyyoyo.','.oyyyyvvvyyyyyo.',
            '..oyyyyvyyyyyo..','..oyyyyyyyyyyo..','..oooooooooooo..','..oywwyyyyyyyo..',
            '..oyyppyyppyyo..','..oooooooooooo..','................','................'],
        'padzik'=>[
            '................','...dddd..dddd...','..dooooodooood..','.dyyyyyyyyyyyyd.',
            '.dyoyyyyyyyvyyd.','dyyoooyyvyvvvyyd','dyooyyydydyvyyyd','dyyyyddyyddyyyyd',
            'dyyddrrddrrddyyd','doydrpppppprdyod','doodrpwpppprdood','doodrpppppprdood',
            '.dd..rppppr..dd.','......rppr......','.......rr.......','................'],
        default=>[]
    };
    $colors=['g'=>'#13896c','l'=>'#72ec99','w'=>'#fff9ce','o'=>'#e87426','y'=>'#ffcb51','r'=>'#b82e54',
        'p'=>'#ff5679','d'=>'#282049','v'=>'#9460fa','b'=>'#5560d7','c'=>'#9de2ff'];
    $paths=[];
    foreach($sprite as $y=>$line)foreach(str_split($line) as $x=>$k){
        if(isset($colors[$k]))$paths[$k]=($paths[$k]??'')."M$x {$y}h1v1h-1z";
    }
    $svg='<svg width="48" height="48" viewBox="0 0 16 16" shape-rendering="crispEdges" aria-hidden="true">';
    foreach($paths as $k=>$path)$svg.='<path fill="'.$colors[$k].'" d="'.$path.'"/>';
    return $svg.'</svg>';
}
