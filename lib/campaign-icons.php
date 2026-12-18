<?php
declare(strict_types=1);
const LG_ICONS=['paw'=>'Łapka','dog'=>'Pies','cat'=>'Kot','heart'=>'Serce','leaf'=>'Liść','tree'=>'Drzewo','help'=>'Apteczka','gift'=>'Prezent','star'=>'Gwiazda','cup'=>'Puchar','game'=>'Pad','crew'=>'Gracze','events'=>'Kalendarz'];
function lg_pixel_icon(string $key):string {
    $gold=['#9c4815','#ffb82e','#fff09b','#ec7821'];
    $green=['#13634d','#56dc87','#c0ff98','#23ad70'];
    $violet=['#553ca0','#a587ff','#eddcff','#805aea'];
    $peach=['#993f25','#ff963c','#ffe1a0','#ec6533'];
    [$colors,$parts]=match($key){
        'paw'=>[$peach,[
            'M4 1h3v4H4zM9 1h3v4H9zM1 5h2v1h1v3H1zM13 5h2v4h-3V6h1zM6 7h4v1h1v2h2v4h-3v-1H6v1H3v-4h2V8h1z',
            'M4 1h2v1H4zM9 1h2v1H9zM1 5h2v1H1zM6 8h2v1H6zM5 9h1v1H5z',
            'M3 13h3v1H3zM10 12h3v2h-3zM9 4h3v1H9zM4 4h3v1H4z']],
        'dog'=>[$peach,[
            'M2 3h3V2h6v1h3v2h1v6h-3v2h-2v1H6v-1H4v-2H1V5h1z',
            'M7 3h2v6h2v4H5V9h2zM5 3h2v1H5z',
            'M2 3h3v2H4v5H1V5h1zM11 3h3v2h1v5h-3V5h-1z',
            '#311c31'=>'M5 6h1v2H5zM10 6h1v2h-1zM6 9h4v1H9v1H7v-1H6zM6 12h1v1H6zM9 12h1v1H9z',
            '#ff5077'=>'M7 12h2v2H7z']],
        'cat'=>[$violet,[
            'M2 2h2v1h1v1h6V3h1V2h2v10h-2v1h-2v1H6v-1H4v-1H2z',
            'M3 3h1v1h1v1H3zM12 3h1v2h-2V4h1zM6 10h4v2H6z',
            'M2 9h2v1H2zM12 9h2v1h-2zM7 4h2v2H7zM4 12h8v1H4z',
            '#20162f'=>'M5 7h1v2H5zM10 7h1v2h-1zM7 10h2v1H7z',
            '#ff9fa4'=>'M3 10h2v1H3zM11 10h2v1h-2z']],
        'leaf'=>[$green,[
            'M3 7h1V5h2V4h2V3h4V2h2v7h-1v2h-2v1H9v1H4v-1H3z',
            'M4 6h2v1H4zM6 5h2v1H6zM8 4h4v1H8zM3 7h1v3H3z',
            'M1 14h2v-2h2v-2h2V8h2V6h2v2H9v2H7v2H5v2H3v1H1zM9 11h2v1H9zM11 10h2v1h-2z']],
        'tree'=>[$green,[
            'M7 1h2v1h1v2h2v2h-1v1h2v2h-1v1h2v2H2v-2h2V9H3V7h2V6H4V4h2V2h1z',
            'M7 1h2v1H7zM6 3h1v1H6zM4 5h2v1H4zM3 8h3v1H3zM2 11h3v1H2z',
            'M10 5h2v1h-2zM9 8h4v1H9zM7 11h7v1H7z',
            '#bb682a'=>'M6 12h4v3H6z','#ffd67e'=>'M6 12h1v2H6z']],
        'help'=>[['#a62340','#ff5366','#ffac99','#dd234c'],[
            'M2 5h12v1h1v7H1V6h1zM5 2h6v3h-1V3H6v2H5z',
            'M2 5h10v1H2zM1 6h1v5H1z',
            'M13 6h2v7H2v-1h11z',
            '#ffffff'=>'M7 6h2v2h2v2H9v2H7v-2H5V8h2z']],
        'gift'=>[$violet,[
            'M1 5h14v3h-1v6H2V8H1z',
            'M1 5h6v1H1zM2 9h1v4H2z',
            'M2 8h12v1H2zM12 9h2v5H2v-1h10z',
            '#ffb423'=>'M7 4h2v10H7zM4 1h2v1h1v2H6V3H4v1h2v1H3V2h1zM10 1h2v1h1v3h-3V4h2V3h-2v1H9V2h1z',
            '#fff1aa'=>'M7 5h1v8H7z']],
        'star'=>[$gold,[
            'M7 1h2v2h1v2h5v2h-1v1h-1v1h-1v2h1v3h-2v-1H9v-1H7v1H5v1H3v-3h1V9H3V8H2V7H1V5h5V3h1z',
            'M7 2h1v2H7zM6 4h1v2H6zM2 5h4v1H2z',
            'M4 12h2v1H4zM10 12h2v1h-2zM12 7h2v1h-2zM11 8h2v1h-2z']],
        'cup'=>[$gold,[
            'M4 2h8v1h3v4h-1v1h-2v1h-1v1H9v2h3v2H4v-2h3v-2H5V9H4V8H2V7H1V3h3zM2 4v2h1v1h1V4zM12 4v3h1V6h1V4z',
            'M4 2h8v1H4zM5 4h1v3H5zM4 12h5v1H4z',
            'M10 3h2v5h-2zM8 9h3v1H8zM9 13h3v1H9z']],
        'game'=>[$peach,[
            'M3 3h3v1h4V3h3v2h1v3h1v5h-3v-1h-1v-1H5v1H4v1H1V8h1V5h1z',
            'M3 3h3v1H3zM2 5h1v3H2zM6 4h4v1H6z',
            'M1 12h3v1H1zM13 9h2v4h-3v-1h1zM5 10h6v1H5z',
            '#302237'=>'M4 6h1v1h1v1H5v1H4V8H3V7h1zM10 8h1v1h-1zM12 6h1v1h-1z']],
        'crew'=>[$violet,[
            'M9 2h4v1h1v4h-1v1H9V7H8V3h1zM9 9h5v1h1v3H8v-3h1z',
            'M9 2h3v1H9zM8 3h1v2H8z',
            'M13 4h1v3h-1zM11 7h2v1h-2zM14 10h1v3h-1z',
            '#42c9dd'=>'M3 4h4v1h1v4H7v1H3V9H2V5h1zM2 11h6v1h1v2H1v-2h1z',
            '#b9ffff'=>'M3 4h3v1H3zM2 5h1v2H2zM2 11h4v1H2z']],
        'events'=>[['#2e5e9d','#65b7ff','#b4efff','#3674c6'],[
            'M2 3h12v11H2z','M2 3h12v1H2z','M2 6h12v1H2zM13 7h1v7h-1z',
            '#e9eaff'=>'M3 7h10v6H3zM4 1h2v4H4zM10 1h2v4h-2z',
            '#5a5098'=>'M5 8h2v2H5zM9 8h2v2H9zM5 11h2v1H5zM9 11h2v1H9z']],
        default=>[[],[]]
    };
    if(!$parts)return '';
    $svg='<svg width="48" height="48" viewBox="0 0 16 16" shape-rendering="crispEdges" aria-hidden="true"><path transform="translate(0 1)" fill="'.$colors[0].'" fill-rule="evenodd" d="'.$parts[0].'"/>';
    foreach($parts as $k=>$path)$svg.='<path fill="'.(is_int($k)?$colors[$k+1]:$k).'" fill-rule="evenodd" d="'.$path.'"/>';
    return $svg.'</svg>';
}
