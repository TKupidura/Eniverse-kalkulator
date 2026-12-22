# Eniverse — kalkulator stron WWW

Aktualna wersja: **20261222-43**. Gałąź `main` jest jedynym źródłem bieżącego kodu. Starsze wersje pozostają w historii Git; nie używaj ich jako podstawy aktualizacji.

## Struktura

- `calculator.js` — kalkulacje, konfigurator, walidacja, wybór szablonów, REST API.
- `calculator.css` — style kalkulatora.
- `index-production.html` — aktualny widget HTML do Elementora (produkcja).
- `index.html` — podgląd GitHub Pages; nie wysyła wiadomości.
- `pricing.js` — referencyjny cennik; cennik produkcyjny jest zarządzany przez Eniverse Manager i może mieć nowsze ceny.
- `demos/` — siedem samodzielnych podglądów demonstracyjnych na GitHub Pages; nie są katalogiem produkcyjnym WordPressa.

## Jedna wtyczka

Kod wtyczki znajduje się wyłącznie w osobnym repozytorium [Eniverse Manager](https://github.com/TKupidura/Eniverse-Menager-plugin). Wtyczka łączy Quote Mail, Templates Manager oraz zarządzanie cennikiem. Nie instaluj osobno dawnych wtyczek. Contact Form 7 pozostaje potrzebny jako silnik wysyłki i walidacji na WordPressie; jego formularze pozostają w panelu CF7, ale nie trzeba osadzać ich shortcode ani ukrytych formularzy w Elementorze.

Produkcja pobiera konfigurację zapytania/PDF z `/wp-json/eniverse/v1/quote-config` i wysyła dane do zwróconego endpointu CF7 REST (multipart POST, Turnstile według konfiguracji). Nie ma zapasowego transportu przez ukryty formularz. Katalog szablonów jest pobierany z `/wp-json/eniverse/v1/templates`.

## Szablony

Docelowe publiczne adresy: `https://szablony.eniverse.pl/SLUG/`. Układ serwera: `szablony/SLUG/index.html` oraz pliki i zasoby projektu. Prywatne dane Managera: `.szablony-private/` (nie publikować). Publiczne identyfikatory płaskich projektów w kalkulatorze wynikają ze slugu adresu. Dotychczasowy identyfikator WordPressa pozostaje mechanizmem zgodności dla starszych rekordów bez płaskiego URL; nie tworzy katalogu. Nie zmieniaj ręcznie tokenów ochronnych, hashy integralności ani metadanych wtyczki. Migrację starych projektów wykonuje Manager po weryfikacji danych na serwerze. Demo lokalne ma czytelne identyfikatory `demo-...` i nie jest używane w produkcji.

W kroku wyboru szablonu dla Abonamentu i Start box „Szablon wybiorę później” znajduje się pod osobną przewijaną listą. Zachowuje wartość `later` i walidację, nie przełącza kroku automatycznie. Wariant A: 16 px przerwy nad boxem, większy obszar listy, pełna wysokość rzędów i brak dodatkowego separatora oraz podpisu pod boxem.

## Aktualizacja produkcji

1. Zapisz kopię aktualnych JS, CSS, HTML widgetów i cennika.
2. Wgraj `calculator.js` i `calculator.css` do `/wp-content/eniverse-calculator/websites/`.
3. Zastąp HTML widgetów kalkulatora na wszystkich podstronach aktualnym `index-production.html` (wersja JS i HTML muszą być zgodne).
4. **Nie nadpisuj produkcyjnego pricing.js** z repozytorium, jeżeli ceny były zmieniane przez Manager.
5. Pozostaw działającą wtyczkę Eniverse Manager i formularze w panelu CF7. Nie przywracaj ukrytych widgetów CF7 w Elementorze.
6. Wyczyść cache; przetestuj pakiety, wybór i zmianę szablonu, opcję późniejszego wyboru, zapytanie i PDF na własny adres. W razie problemu przywróć razem poprzedni JS/CSS/HTML.

## Kontrola wersji

Wersja 20261222-43: nazwy pakietów H3, etykiety H4 konfiguratora jako span oraz czarne, pogrubione tytuły sekcji. Wersja 20261222-42: uporządkowanie hierarchii nagłówków cennika i zamiana nazw sekcji konfiguratora H3 na span z zachowaniem typografii. Wersja 20261214-41: wariant A kroku wyboru szablonu, większy obszar listy bez ściskania kafli i usunięcie powtórzonej informacji o wyborze. Wersja 20261214-40: konsolidacja kodu produkcyjnego z wersji 39, aktualizacja demonstracji, czytelne identyfikatory, usunięcie nieużywanego transportu legacy i dokumentacji dawnych wtyczek. Ceny z repozytorium nie zostały zmienione. Sprawdzono składnię JS oraz normalizację przykładowych rekordów katalogu. Test rzeczywistej instalacji WordPress/Elementor, plików FTP, SMTP i Turnstile wymaga środowiska produkcyjnego lub stagingowego.
