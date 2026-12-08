# Quote Mail 2.0 — audyt bazowy i specyfikacja
Data: 2026-12-08. Baza: 904b70a14fa37779e8afbb87f6b906065ade8a8e, kalkulator 20261201-36, Quote Mail 1.3.4.
Status: audyt i testy bazowe; NIE jest to wydanie produkcyjne 2.0. Brak zmian w kodzie produkcyjnym.

## Ustalenia
- P0 (blokada wydania 2.0): calculator.js:1683–1714,1813–1818, quote-pdf.php:5–24, eniverse-quote-mail.php:240–257 — klient przekazuje gotowy model i ceny; parser sprawdza typ i długość, nie zgodność z cennikiem. Potwierdzone na wyodrębnionej funkcji PHP (nie na publicznym serwisie): akceptuje niespójne ceny oraz nieznany pakiet. Odrzuca błędny base64, nadmierny rozmiar, brak pól, nieznany tryb rozliczenia.
- P1: calculator.js:1820–1872 oraz index-production.html — zależność od dwóch shortcode, DOM i zdarzeń CF7. Przepływ psuje się przy niepoprawnym CSS ID lub braku CF7 JS. Usunąć powielony HTML.
- P1: eniverse-quote-mail.php:218–238 — rozpoznawanie na podstawie markerów zamiast jawnie przypisanych ID. Wprowadzić mapę dwóch formularzy, walidować ustawienia i blokować obejście przez bezpośredni endpoint CF7 dla przypisanych formularzy.
- P1: eniverse-quote-mail.php:190–212,240–257 — model pełnego maila jest dekodowany ponownie z danych klienta; PDF wykorzystuje osobny model. Jeden zaufany model serwera w kontekście pojedynczego zgłoszenia.
- P1: eniverse-quote-mail.php:249–265 — limit tylko PDF, 60 s per e-mail; odczyt i zapis transientu osobno, nie chroni równoległych żądań. Limit dla obu typów (globalny, IP z zaufanego proxy, odbiorca), atomowa blokada idempotencyjna; nie logować surowych danych kontaktowych.
- P1: CF7 submission.php mail() — status mail_sent zależy od głównej wiadomości, wyniki mail_2 i dodatkowego odbiorcy nie są agregowane. Monitorować wynik przekazania każdej wiadomości do transportu, rozróżnić błąd częściowy od pełnej wysyłki; nie obiecywać doręczenia do skrzynki.
- P2: eniverse-quote-mail.php:258–264 — pliki tymczasowe w katalogu CF7, sprzątanie przy shutdown; sprawdzić ochronę HTTP i czyszczenie po awarii, obsłużyć błędy generowania i dysku. Nie stwierdzono publicznego dostępu na produkcji.
- P2: quote-pdf.php:39–45 — ograniczona mapa znaków, transliteracja lub '?' dla innych alfabetów. Testować długie i międzynarodowe dane. Ujednolicić układ zachowując istniejący styl.
- P2: quote-pdf.php:5–24 — brak ścisłej kontroli wszystkich pól (m.in. typ znacznika r[3]); nowy model musi być generowany z białej listy danych.
- P2: pricing.js i metadane boxów HTML — serwer potrzebuje także zakresów i uprawnień opcji, nie tylko cen; jedna autorytatywna konfiguracja.

## Specyfikacja 2.0
1. Własny endpoint GET config (wyłącznie publiczna konfiguracja, wersja cennika, publiczne dane Turnstile), POST quote i POST pdf-lead, diagnostyka tylko z uprawnieniami administratora i nonce WP. Ścieżki pod eniverse/v1; nie naruszać istniejącego /templates.
2. Adapter CF7 z przypisanymi we wtyczce formularzami (PDF Lead 37e1226: rozwiązać do wewnętrznego ID CF7, nie zakładać że hash jest liczbowy). Zachować aktualne adresy, Mail (2), nagłówki, markery i pełny cykl walidacji/antyspam. Bez ukrytych shortcode. Sprawdzić konkretną wersję CF7 i wybrać wspieraną ścieżkę przesyłania danych; nie tworzyć ręcznie zastępczego $_POST bez kontroli zgodności. Bezpośrednie alternatywne ścieżki CF7 dla przypisanych formularzy muszą wymagać zaufanego modelu serwera lub odrzucać żądanie.
3. Turnstile w widocznej warstwie kalkulatora; walidacja serwerowa dokładnie raz na próbę, zachować pozostałe filtry CF7, nie wyłączać ochrony. Sprawdzić wygasanie tokenów, ponowną próbę, awarię dostawcy. Dokumentacja: https://contactform7.com/turnstile-integration/ i https://developers.cloudflare.com/turnstile/get-started/server-side-validation/.
4. Cennik: migracja do jednego wersjonowanego pricing.json, JS i PHP korzystają z identycznego źródła, do serwera trafiają stabilne ID, ilości, kolejność języków, rozliczenie i wybór szablonu. Nie ufać żadnym cenom, opisom i sumom z przeglądarki. Kwoty w groszach, stawki i zasady zaokrąglania zachować. Stara wersja cennika -> ponowna prezentacja nowej ceny i świadome potwierdzenie, nie cicha zmiana. Walidacja dostępności opcji i szablonów (także later).
5. Jeden kanoniczny model dla PDF, maili i odpowiedzi. 30 dni kalendarzowych Europe/Warsaw. Dotychczasowe pełne wiadomości dla zapytania; PDF Lead krótkie wiadomości. Dodatkowy odbiorca tylko przy zapytaniu. Brak automatycznej zmiany ceny lub kolejności płatności.
6. Panel: dwa przypisania formularzy, tryb testowy/produkcyjny, diagnostyka CF7/REST, SMTP, PDF, Turnstile i wersji cennika, ważność oferty (domyślnie 30). Rozdzielić klasy: Admin, API, CF7 adapter, Pricing, Quote, PDF, Mail, Security. Bez integracji Templates Manager w etapie 1. Migracja przygotowana do późniejszego Eniverse Manager.
7. Testy przed wydaniem: pełna macierz JS/PHP, WordPress/CF7, Turnstile, błędy HTTP, idempotencja, częściowy błąd maila, różne pakiety i PDF, przeglądarki desktop/mobile, Elementor, usunięcie shortcode z HTML, bezpośrednia próba obejścia API, migracja i rollback. Staging z testowymi odbiorcami, bez wysyłek do rzeczywistych klientów. Zachować PHP 8.3 zgodny z dhosting; dokładne wersje WP i CF7 do potwierdzenia.

## Wyniki na etapie audytu
- Składnia pełnego calculator.js sprawdzona przez new Function.
- 75 asercji bazowych wyodrębnionych funkcji JavaScript wykonanych w środowisku JS z podstawionymi zależnościami; wszystkie zgodne (nie test przeglądarkowy). Kod testu: tests/quote-baseline.cjs.
- 8 przypadków parsera PHP wykonanych na dokładnie przepisanej funkcji z quote-pdf.php pod PHP 8.4.24; 3 nieprawidłowe modele zaakceptowane zgodnie z oczekiwanym zachowaniem starego kodu. To ujawnione luki, nie zaliczone testy bezpieczeństwa 2.0. Odtwarzalny test repo: tests/legacy-parser-baseline.php (wymaga rzeczywistego pliku repo).
- Bezpośrednie pobranie pełnych plików do środowiska PHP zablokowane przez DNS. Brak pełnego lint PHP, testu runtime WordPress/CF7, wysyłki SMTP, Turnstile i testu E2E; nie oznaczać ich jako zaliczone.
- Nie wykonano testów na publicznej stronie ani nie wysłano wiadomości.
- Wszystkie przyszłe testy bezpieczeństwa mają wymagać odrzucenia manipulacji; test legacy służy wyłącznie dokumentacji stanu wyjściowego.
