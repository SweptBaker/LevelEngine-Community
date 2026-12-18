# LevelEngine CMS Community

**Własny dom dla ekipy.** CMS do uruchomienia portalu społecznościowego na własnym hostingu. Community rozwija portal LevelGame jako samodzielną edycję, bez zależności od konta LevelGame ID.

- Forum, LevelFeed, LevelChat i prywatne wiadomości.
- Kalendarz wydarzeń, Szukam ekipy, profile, odznaki i role zespołu.
- Własne logo, baner i kolory, konfiguracja widoczności modułów oraz opcjonalna PWA.
- LevelBridge dla Minecraft Paper i osobny Upgrade Manager dla administratora.

## Zacznij

| Cel | Ścieżka |
| --- | --- |
| Nowa instalacja | Rozpakuj instalator na nowej domenie i otwórz **/install/** z pustą bazą. |
| Aktualizacja z publicznego LevelEngine 1.0.3 | Użyj podpisanej paczki migracyjnej. Nie wrzucaj pełnego instalatora na działającą witrynę. |
| Konfiguracja Minecrafta | W **PA → Serwery** utwórz konfigurację dla własnej instancji i użyj **LevelBridge 1.2.1** na serwerze Paper. |

[Instalator i migracja](https://cms.levelgame.pl/community) · [Instrukcja uruchomienia](START.md) · [Pluginy Paper](https://cms.levelgame.pl/paper-plugins)

Przewidziana konfiguracja: Apache 2.4, PHP 8.1 lub nowsze z wymaganymi rozszerzeniami, MariaDB albo MySQL. Zabezpiecz dostęp do instalatora na czas pierwszego uruchomienia. Szczegóły są w instrukcji.

## Co jest w tym repozytorium

Kod i statyczne zasoby Community 1.6.12, schemat instalacyjny oraz sprawdzony JAR LevelBridge 1.2.1 dostępny z PA. Źródła Java LevelBridge nie są częścią tego repozytorium. Nie ma tu bazy aktywnego portalu, kluczy, tokenów, prywatnych plików ani danych graczy. Połączenia z SMTP, Discordem i Minecraftem konfigurujesz samodzielnie.

Projekt tworzony przez **LevelStudio / LevelGame.pl**.
