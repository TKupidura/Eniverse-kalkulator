# Quote Mail 2.0 — audyt bazowy i specyfikacja
Data: 2026-12-08. Baza: 904b70a14fa37779e8afbb87f6b906065ade8a8e, kalkulator 20261201-36, Quote Mail 1.3.4.
Status: audyt i testy bazowe; NIE jest to wydanie produkcyjne 2.0. Brak zmian w kodzie produkcyjnym.

## Ustalenia
- P0 (ryzyko istniejące; naprawa odłożona poza zawężony zakres 2.0): calculator.js:1683–1714,1813–1818, quote-pdf.php:5–24, eniverse-quote-mail.php:240–257 — klient przekazuje gotowy model i ceny; parser sprawdza typ i długość, nie zgodność z cennikiem. Potwierdzone na wyodrębnionej funkcji PHP (nie na publicznym serwisie): akceptuje niespójne ceny oraz nieznany pakiet. Odrzuca błędny base64, nadmierny rozmiar, brak pól, nieznany tryb rozliczenia.
- P1: calculator.js:1820–1872 oraz index-production.html — zależność od dwóch shortcode, DOM i zdarzeń CF7. Przepływ psuje się przy niepoprawnym CSS ID lub braku CF7 JS. Usunąć powielony HTML.
- P1: eniverse-quote-mail.php:218–238 — rozpoznawanie na podstawie markerów zamiast jawnie przypisanych ID. Wprowadzić mapę dwóch formularzy, walidować ustawienia i blokować obejście przez bezpośredni endpoint CF7 dla przypisanych formularzy.
- P1: eniverse-quote-mail.php:190–212,240–257 — model pełnego maila jest dekodowany ponownie z danych klienta; PDF wykorzystuje osobny model. Jeden zaufany model serwera w kontekście pojedynczego zgłoszenia.
- P1: eniverse-quote-mail.php:249–265 — limit tylko PDF, 60 s per e-mail; odczyt i zapis transientu osobno, nie chroni równoległych żądań. Limit dla obu typów (globalny, IP z zaufanego proxy, odbiorca), atomowa blokada idempotencyjna; nie logować surowych danych kontaktowych.
- P1: CF7 submission.php mail() — status mail_sent zależy od głównej wiadomości, wyniki mail_2 i dodatkowego odbiorcy nie są agregowane. Monitorować wynik przekazania każdej wiadomości do transportu, rozróżnić błąd częściowy od pełnej wysyłki; nie obiecywać doręczenia do skrzynki.
- P2: eniverse-quote-mail.php:258–264 — pliki tymczasowe w katalogu CF7, sprzątanie przy shutdown; sprawdzić ochronę HTTP i czyszczenie po awarii, obsłużyć błędy generowania i dysku. Nie stwierdzono publicznego dostępu na produkcji.
- P2: quote-pdf.php:39–45 — ograniczona mapa znaków, transliteracja lub '?' dla innych alfabetów. Testować długie i międzynarodowe dane. Ujednolicić układ zachowując istniejący styl.
- P2: quote-pdf.php:5–24 — brak ścisłej kontroli wszystkich pól (m.in. typ znacznika r[3]); nowy model musi być generowany z białej listy danych.
- P2: pricing.js i metadane boxów HTML — serwer potrzebuje także zakresów i uprawnień opcji, nie tylko cen; jedna autorytatywna konfiguracja.

## Specyfikacja 2.0 — zakres zatwierdzony 2026-12-08

Niniejsza specyfikacja zastępuje wcześniejszy szeroki zakres 2.0. Ustalenia audytu pozostają dokumentacją ryzyka, nie są automatycznie listą zmian w tym wydaniu. Priorytet: usunięcie dwóch technicznych formularzy CF7 i ukrywającego je CSS z podstrony, bez destabilizacji działającej wysyłki.

### Stałe zasady (również dla przyszłego Eniverse Manager)
- pricing.js pozostaje źródłem zarządzania cenami, z dotychczasową strukturą i sposobem edycji. Nie migrować do JSON, bazy WordPress ani równoległego cennika. W tym wydaniu bez zmian w pricing.js i silniku cenowym. Ewentualna weryfikacja cen na serwerze to odrębne zadanie wymagające osobnej decyzji; musi zachować pricing.js. Dotychczasowy brak autorytatywnej walidacji cen jest nadal ryzykiem, a nie rozwiązanym problemem.
- Diagnostyka jest opcjonalnym, ręcznie uruchamianym narzędziem administratora do rozpoznawania usterek. Jej wynik, dostępność, wyjątki i brak wykonania nie mogą decydować o aktywności formularzy, integracji ani generatora PDF. Bez wywołań diagnostycznych w ścieżce wysyłki, bez automatycznych zmian konfiguracji. Diagnostyka nie wysyła testowych maili bez osobnej świadomej akcji. Rzeczywista walidacja żądania, kontrola uprawnień, mechanizmy antyspamowe i obsługa błędów wysyłki pozostają obowiązkowe i niezależne od diagnostyki.
- Zachować bieżące szablony maili, PDF, odbiorców, SMTP, dodatkowego odbiorcę, markery CF7 i 30-dniową ważność. Nie zmieniać galerii ani Templates Manager.

### Zakres implementacji
1. Prosty panel ustawień: przypisanie dwóch istniejących formularzy CF7 na podstawie ich rzeczywistych ID oraz wybór trybu integracji. PDF Lead 37e1226 rozwiązać do wewnętrznego ID CF7, nie zakładać że hash jest liczbowy. Domyślnie zachować dotychczasowy tryb po aktualizacji wtyczki.
2. Nowa ścieżka REST API bez osadzania technicznego HTML; preferować najmniejszy wspierany mechanizm CF7, zachowujący walidację, antyspam i dotychczasowe hooki wysyłki. Nie wprowadzać drugiego silnika wysyłki. Ostateczny wybór adaptera zależy od weryfikacji wersji CF7 na środowisku testowym.
3. Turnstile w widocznej warstwie kalkulatora, jeśli skonfigurowany; nie wyłączać ochrony ani nie weryfikować tokenu dwa razy. Nie tworzyć dodatkowych formularzy w DOM. Nie zmieniać /templates.
4. Zachować ścieżkę legacy podczas migracji. Przełączenie na API na kopii podstrony musi być możliwe niezależnie od działającego kalkulatora na produkcji. Nie przełączać globalnie wszystkich stron podczas próby. Bez automatycznego ponowienia wysyłki przez legacy po niejednoznacznym błędzie API (ryzyko duplikatów). Po pozytywnych testach usunąć shortcode i CSS z wdrażanej strony. Rollback: poprzednie pliki i shortcode.
5. Podstawowa diagnostyka (tylko administrator, uprawnienia i nonce dla akcji) sprawdza konfigurację, zależności oraz REST API. Bez rozbudowanych logów i bez ujawniania kluczy API lub danych kontaktowych.
6. Code review i testy regresji przed wydaniem: obie ścieżki wysyłki, oba formularze, klient, agencja, dodatkowy odbiorca, załączniki, RODO, Turnstile, błędy API, podwójne wysłanie, brak technicznego HTML, Elementor, rollback i niezmienione ceny. Dodatkowy test: wyłączona, nieuruchomiona lub niedostępna diagnostyka nie wpływa na wysyłkę. Środowisko testowe z testowymi odbiorcami; nie testować wysyłek na klientach produkcyjnych.
7. Dopiero po zaliczeniu wymaganych testów wydanie RC, kontrola na kopii WordPressa i wdrożenie. Nie wydawać nieprzetestowanego ZIP jako produkcyjnego.

### Odłożone
Przeliczanie cen w PHP, zaawansowane limity i logi, przebudowa PDF i maili oraz połączenie z Templates Manager. Wcześniejsza propozycja pricing.json jest odrzucona, nie odłożona. Połączenie wtyczek nastąpi w osobnym etapie po ustabilizowaniu nowej ścieżki formularzy.

## Wyniki na etapie audytu
- Składnia pełnego calculator.js sprawdzona przez new Function.
- 75 asercji bazowych wyodrębnionych funkcji JavaScript wykonanych w środowisku JS z podstawionymi zależnościami; wszystkie zgodne (nie test przeglądarkowy). Kod testu: tests/quote-baseline.cjs.
- 8 przypadków parsera PHP wykonanych na dokładnie przepisanej funkcji z quote-pdf.php pod PHP 8.4.24; 3 nieprawidłowe modele zaakceptowane zgodnie z oczekiwanym zachowaniem starego kodu. To ujawnione luki, nie zaliczone testy bezpieczeństwa 2.0. Odtwarzalny test repo: tests/legacy-parser-baseline.php (wymaga rzeczywistego pliku repo).
- Bezpośrednie pobranie pełnych plików do środowiska PHP zablokowane przez DNS. Brak pełnego lint PHP, testu runtime WordPress/CF7, wysyłki SMTP, Turnstile i testu E2E; nie oznaczać ich jako zaliczone.
- Nie wykonano testów na publicznej stronie ani nie wysłano wiadomości.
- Test legacy służy dokumentacji stanu wyjściowego. Odrzucanie manipulacji cenami będzie kryterium oddzielnej aktualizacji silnika walidacji; nie uznawać tej luki za naprawioną w zawężonej wersji 2.0.
