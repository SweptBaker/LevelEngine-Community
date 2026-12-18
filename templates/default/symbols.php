<?php
declare(strict_types=1);
function lg_symbol(string $name):string {
    $path=match($name){
        'home'=>'M3 10 12 3l9 7v11h-6v-7H9v7H3z',
        'servers'=>'M3 4h18v6H3zM3 14h18v6H3zM7 7h1M7 17h1',
        'chat'=>'M21 13a5 5 0 0 1-5 5H9l-6 3V8a5 5 0 0 1 5-5h8a5 5 0 0 1 5 5zM8 9h8M8 13h5',
        'admin_chat'=>'M4 4h16v12h-9l-5 4v-4H4zM9 10V8a3 3 0 0 1 6 0v2M8 10h8v4H8z',
        'inbox'=>'M3 5h18v14H3zM3 6l9 7 9-7',
        'game_badges'=>'M7 3h10v5l-5 4-5-4zM12 12a5 5 0 1 0 0 10 5 5 0 0 0 0-10zM12 15v4M10 17h4',
        'levelheart'=>'M12 21 3 12V6h3V3h4v2h4V3h4v3h3v6z',
        'events'=>'M3 5h18v16H3zM7 3v4M17 3v4M3 10h18M8 15h1M14 15h1',
        'draws'=>'M3 8h18v4H3zM5 12v9h14v-9M12 8v13M12 8c0-7-7-7-7-3 0 3 3 3 7 3s7 0 7-3c0-4-7-4-7 3',
        'forum'=>'M3 3h14v12H9l-5 3V3M21 8v13l-4-3h-5M8 8h5M8 11h3',
        'profile'=>'M8 7a4 4 0 1 0 8 0 4 4 0 1 0-8 0M4 21a8 7 0 0 1 16 0',
        'admin'=>'M12 2 3 6v5q1 7 9 11 8-4 9-11V6zM8 12l3 3 5-6',
        'settings'=>'M3 6h4m4 0h10M3 17h10m4 0h4M7 4h4v4H7zM13 15h4v4h-4z',
        'cube'=>'M12 2 2 7v10l10 5 10-5V7zM2 7l10 5 10-5M12 12v10M7 4.5l10 5',
        'game'=>'M9 6h6c5-3 6 3 7 10 0 6-5 1-7-1H9c-2 2-7 7-7 1C3 9 4 3 9 6zM6 11h4m-2-2v4m7-1h.1m2-2h.1',
        'out'=>'M6 18 18 6M7 6h11v11',
        'bell'=>'M5 10a7 7 0 0 1 14 0v4l2 3H3l2-3zM10 21h4',
        'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6',
        default=>'M5 8a4 4 0 1 0 8 0 4 4 0 1 0-8 0M2 20a7 6 0 0 1 14 0M16 4a4 4 0 0 1 0 8M18 15q4 1 4 5'
    };
    return '<svg class="lg-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$path.'"/></svg>';
}
