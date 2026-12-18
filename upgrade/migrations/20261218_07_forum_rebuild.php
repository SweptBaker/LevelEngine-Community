<?php
declare(strict_types=1);

return static function(PDO $pdo):void{
    if(setting('site_profile','')!=='network'||setting('engine_version','')!=='1.6.7'||(int)setting('release_build','0')!==2026121807)
        throw new RuntimeException('Przebudowa Forum wymaga sieciowego LevelGameHub 1.6.7 (build 2026121807).');
    $pdo->exec("CREATE TABLE IF NOT EXISTS lf_forum_archive (
        board_id INT UNSIGNED PRIMARY KEY,
        archive_category_id INT UNSIGNED NOT NULL,
        original_category_id INT UNSIGNED NOT NULL,
        original_position INT NOT NULL,
        original_staff_only TINYINT NOT NULL,
        original_posting_locked TINYINT NOT NULL,
        archived_at BIGINT UNSIGNED NOT NULL,
        FOREIGN KEY(board_id) REFERENCES lf_boards(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->beginTransaction();
    try{
        $marker='forum_rebuild_168';
        $done=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');
        $done->execute([$marker]);
        if($done->fetchColumn()==='complete'){$pdo->commit();return;}
        $done->closeCursor();
        // Take the snapshot before adding boards, so the newly seeded sections stay open.
        $old=$pdo->query('SELECT b.*,c.name AS category_name FROM lf_boards b JOIN lf_categories c ON c.id=b.category_id ORDER BY c.position,c.id,b.position,b.id')->fetchAll(PDO::FETCH_ASSOC);
        $hasCategory=$pdo->prepare('SELECT id FROM lf_categories WHERE name=? ORDER BY id LIMIT 1');
        $addCategory=$pdo->prepare('INSERT INTO lf_categories(name,position) VALUES(?,?)');
        $orderCategory=$pdo->prepare('UPDATE lf_categories SET position=? WHERE id=?');
        $category=static function(string $name,int $position)use($pdo,$hasCategory,$addCategory,$orderCategory):int {
            $hasCategory->execute([$name]);
            $id=$hasCategory->fetchColumn();$hasCategory->closeCursor();
            if($id!==false){$orderCategory->execute([$position,(int)$id]);return (int)$id;}
            $addCategory->execute([$name,$position]);return (int)$pdo->lastInsertId();
        };
        $archive=$category('Archiwum zespołu',900);
        $save=$pdo->prepare('INSERT INTO lf_forum_archive(board_id,archive_category_id,original_category_id,original_position,original_staff_only,original_posting_locked,archived_at) VALUES(?,?,?,?,?,?,?)');
        $move=$pdo->prepare('UPDATE lf_boards SET category_id=?,position=?,staff_only=1,posting_locked=1 WHERE id=?');
        $isMta=static fn(string $text):bool=>preg_match('/\b(?:MTA|Multi\s+Theft\s+Auto)\b/iu',$text)===1;
        foreach($old as $i=>$board){
            if($board['staff_only']&&!$isMta($board['name'])&&!$isMta($board['category_name']))continue;
            $save->execute([(int)$board['id'],$archive,(int)$board['category_id'],(int)$board['position'],(int)$board['staff_only'],(int)$board['posting_locked'],time()]);
            $move->execute([$archive,10*($i+1),(int)$board['id']]);
        }
        $plan=[
            ['Poradniki',10,[
                ['Start w LevelGameMC','Jak wejść z Javy i Bedrocka, wybrać tryb i odnaleźć się na Lobby.',0],
                ['Poradniki: Survival i OneBlock','Instrukcje graczy: działki, wyspy, sklep i przydatne komendy.',0],
                ['Poradniki: LevelHub','Konto, profil, LevelFeed, odznaki i umawianie ekip.',0],
            ]],
            ['Dyskusje',20,[
                ['Minecraft','Rozmowy o Lobby, Survivalu, OneBlocku i wydarzeniach w grze.',0],
                ['LevelHub i społeczność','Dyskusje o stronie, odznakach i życiu LevelGame.',0],
                ['Pomoc i pytania','Zapytaj, jeśli coś nie działa albo nie wiesz, od czego zacząć.',0],
                ['Pomysły i opinie','Zaproponuj zmianę i napisz, komu oraz w czym pomoże.',0],
            ]],
            ['Offtopic',30,[
                ['Pogaduchy i przywitania','Luźne rozmowy, przywitania i tematy niezwiązane z serwerem.',0],
                ['Inne gry','Polecaj gry i pogadaj o tym, w co jeszcze grasz.',0],
            ]],
            ['Sprawy organizacyjne',40,[
                ['Ogłoszenia i zasady','Ważne komunikaty, aktualizacje oraz zasady publikowane przez ekipę.',1],
            ]],
        ];
        $addBoard=$pdo->prepare('INSERT INTO lf_boards(category_id,name,description,position,staff_only,posting_locked) VALUES(?,?,?,?,0,?)');
        foreach($plan as [$name,$pos,$boards]){
            $cid=$category($name,$pos);
            foreach($boards as $i=>[$label,$desc,$locked])$addBoard->execute([$cid,$label,$desc,10*($i+1),$locked]);
        }
        $pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')->execute([$marker,'complete']);
        $pdo->commit();
    }catch(Throwable $error){
        if($pdo->inTransaction())$pdo->rollBack();
        throw $error;
    }
};
