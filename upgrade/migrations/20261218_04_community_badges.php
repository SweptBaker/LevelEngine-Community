<?php
declare(strict_types=1);
return static function(PDO $pdo):void{
    $installed=[(string)setting('engine_version',''),(int)setting('release_build','0')];
    $from=[['1.6.0',2026121406],['1.6.1',2026121801],['1.6.2',2026121802],['1.6.3',2026121803]];
    if(setting('site_profile','')!=='network'||!in_array($installed,$from,true))
        throw new RuntimeException('Odznaki społeczności wymagają sieciowego LevelGameHub 1.6.0–1.6.3.');
    // Preserve custom icons, descriptions and awards for entries already created in PA.
    $lookup=$pdo->prepare("SELECT 1 FROM lgh_game_badges WHERE title=? AND code<>? LIMIT 1");
    $insert=$pdo->prepare("INSERT INTO lgh_game_badges(code,title,criteria,game_mode,sort_order)
        VALUES(?,?,?,'community',?) ON DUPLICATE KEY UPDATE code=code");
    foreach([
        ["iskra-dyskusji", "Iskra Dyskusji", "Załóż 3 wartościowe tematy na Forum. W każdym niech wypowie się co najmniej 5 innych graczy.", 100],
        ["ratownik-watku", "Ratownik Wątku", "Pomóż rozwiązać 10 różnych problemów na Forum. Rozwiązanie potwierdza autor pytania lub moderator.", 110],
        ["bibliotekarz", "Bibliotekarz", "Napisz 3 autorskie poradniki na Forum, które ekipa sprawdzi i poleci graczom.", 120],
        ["kronikarz-levelhub", "Kronikarz LevelHub", "Opublikuj 5 własnych relacji na LevelFeedzie. Każda ma pokazać inną sesję lub wydarzenie i zawierać zdjęcie z gry oraz krótki opis.", 130],
        ["glos-spolecznosci", "Głos Społeczności", "Zaproponuj 3 różne usprawnienia na Forum lub LevelFeedzie, które ekipa przyjmie i wdroży.", 140],
        ["gospodarz-ekipy", "Gospodarz Ekipy", "Zorganizuj przez „Szukam ekipy” 3 spotkania, w których rzeczywiście wezmą udział co najmniej 2 inne osoby.", 150],
        ["niezawodny", "Niezawodny", "Weź udział w 8 rozegranych spotkaniach z „Szukam ekipy” u co najmniej 3 różnych organizatorów. Sam zapis nie wystarcza.", 160],
        ["rozmowca-z-klasa", "Rozmówca z Klasą", "Weź udział w wartościowych rozmowach w publicznym LevelChat w 6 różnych dniach. Liczy się wkład w rozmowę, nie liczba wiadomości.", 170],
        ["tropiciel-bledow", "Tropiciel Błędów", "Zgłoś 5 różnych błędów z krokami odtworzenia. Każdy musi zostać potwierdzony przez ekipę.", 180],
        ["staly-bywalec", "Stały Bywalec", "Wnieś wartościowy wkład w 8 różnych tygodniach, korzystając łącznie z co najmniej 2 sekcji LevelHubu. Samo logowanie się nie liczy.", 190],
    ] as [$code,$title,$criteria,$order]){
        $lookup->execute([$title,$code]);
        $exists=(bool)$lookup->fetchColumn();
        $lookup->closeCursor();
        if(!$exists)$insert->execute([$code,$title,$criteria,$order]);
    }
};
