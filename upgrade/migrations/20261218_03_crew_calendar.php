<?php
declare(strict_types=1);
return static function(PDO $pdo):void{
    $installed=[(string)setting('engine_version',''),(int)setting('release_build','0')];
    if(setting('site_profile','')!=='network'||!in_array($installed,[['1.6.0',2026121406],['1.6.1',2026121801],['1.6.2',2026121802]],true))
        throw new RuntimeException('Kalendarz ekip wymaga sieciowego LevelGameHub 1.6.0, 1.6.1 lub 1.6.2.');
    // The existing starts column already stores the allowed date as Unix seconds.
    $pdo->query('SELECT starts,goal FROM lgh_crews LIMIT 0');
    // Update only the unchanged default; never overwrite existing custom copy.
    $q=$pdo->prepare('UPDATE lgh_game_badges SET criteria=?, revision=revision+1 WHERE code=? AND criteria=?');
    $q->execute([
        'Znajdź wszystkie 32 ukryte prezenty w zimowej wiosce na Lobby.',
        'zimowy-odkrywca',
        'Znajdź 3 prezenty na Lobby i ukończ rundę curlingu u Hanki. Nie musisz trafić w tarczę.',
    ]);
};
