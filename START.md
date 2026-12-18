# LevelEngine CMS Community 1.6.12

Pełny instalator nowej społeczności. To nie jest aktualizacja do wgrania w Upgrade Managerze. Nie rozpakowuj go na istniejącej stronie ani nie kieruj instalatora do jej bazy.

## Wymagania

- Dedykowana domena lub subdomena z HTTPS na Apache 2.4 z mod_rewrite, działającymi plikami .htaccess i PHP 8.1 lub nowszym. Paczka zakłada instalację w katalogu głównym domeny, nie w podfolderze. Na Nginx reguły i ochrona ścieżek wymagają osobnego wdrożenia.
- PHP z PDO MySQL, cURL, JSON, ZIP, mbstring, DOM, OpenSSL, GD, ctype, fileinfo i tokenizerem.
- Pusta baza MariaDB/MySQL oraz użytkownik z uprawnieniami tylko do tej bazy. Użytkownik PHP musi móc zapisać config.php oraz katalogi storage, uploads, backups i upgrade. Nie ustawiaj uprawnień 777. Sprawdź każdy wymóg w instalatorze.

## Instalacja

1. Utwórz pustą bazę. Na czas instalacji ogranicz dostęp do domeny w panelu hostingu, np. po adresie IP albo hasłem HTTP.
2. Rozpakuj zawartość ZIP w katalogu WWW nowej domeny. Przenieś też ukryte pliki .htaccess.
3. Otwórz /install/. Podaj adres publiczny HTTPS, dane bazy, własną nazwę i kolor, a potem utwórz konto Head Admin. Wybierz, co pokazywać przy pierwszym uruchomieniu.
4. Zaloguj się do /admin/. Sprawdź, czy /config.php, /storage/, /backups/, /lib/, /bin/ i /upgrade/runtime/ są niedostępne przez WWW. Dopiero wtedy odblokuj dostęp użytkownikom. Po powstaniu config.php instalator nie może zainstalować portalu ponownie.
5. Ustaw własną pocztę SMTP przed włączeniem funkcji zależnych od maila, jak odzyskiwanie hasła, i wykonaj test wysyłki. Discord, połączenia z grami i klucze integracji konfigurujesz od początku.

## Gdzie zmienić wygląd

- **PA → Ustawienia Huba:** nazwa i akcent, logo, baner i jego tekst, ikony PWA, opcjonalne ogłoszenie, link Discord i adres gry do skopiowania. Tu ustawisz widoczność Feed, czatu, PW, Forum, ekip, wydarzeń, Losowań, LevelHeart, odznak i sekcji SG. Ukrycie nie kasuje treści.
- **PA → Nawigacja** i **Ustawienia CMS:** własne pozycje menu, tekst i linki w stopce. Pozycje dodane w Nawigacji pojawią się w bocznym menu Huba.
- **PA → Forum, Serwery, Wydarzenia, Galeria:** wypełnij treścią i dopasuj zasady. Forum ma przykładową strukturę: Poradniki, Dyskusje i Offtopic, bez postów i bez działu MTA.
- **PA → Upgrade Manager:** informacje o wersji, kopie aktualizacji i odzyskiwanie, tylko dla Head Admina. Dla tej instalacji używaj wyłącznie paczek edycji public-community. Zachowuj kopię bazy i plików poza publicznym katalogiem.

## Co zawiera paczka

Kod portalu oparty na 1.6.11, struktura bazy, gotowe role, grafiki rang i ogólne odznaki. Nowa instalacja nie zawiera kont graczy, starych wpisów, prywatnych wiadomości, zdjęć użytkowników, backupów, kluczy, tokenów, aktywnych webhooków ani konfiguracji serwerów LevelGame. Świeże klucze lokalne powstają podczas instalacji lub konfiguracji integracji. Logowanie lokalne działa bez LevelGame ID. Nadawanie odznak i wydawanie nagród pozostają osobnymi funkcjami; nie skopiowano aktywnych losowań ani akcji charytatywnych.

Jeśli instalacja przerwie się po rozpoczęciu tworzenia tabel, wybierz nową pustą bazę lub zleć wyczyszczenie **wyłącznie bazy przeznaczonej na tę nową instalację**. Instalator nie nadpisuje bazy, która zawiera już tabele.
