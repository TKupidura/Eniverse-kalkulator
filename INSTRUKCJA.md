# Eniverse Quote Mail 2.0.0 — pakiet wdrożeniowy
Kalkulator 20261208-38 | 8 grudnia 2026 | kod przetestowany: 1cc8d3f4f2b2b9dad916229f4960a4f87afe1ce2.
Pakiet przeznaczony do kontrolowanego wdrożenia. Testy automatyczne i izolowane WordPress/CF7 zaliczone. Przed przełączeniem działającej strony obowiązuje test na własnym hostingu; SMTP, rzeczywisty Turnstile i Elementor tej instalacji nie zostały zdalnie sprawdzone.

## 1. Kopia bezpieczeństwa
Zapisz kopię aktualnej wtyczki /wp-content/plugins/eniverse-quote-mail/, HTML widgetu kalkulatora oraz obu shortcode i CSS ID w Elementorze. Wykonaj kopię bazy WordPressa. Nie usuwaj formularzy z panelu CF7. Nie zmieniaj SMTP ani zabezpieczeń antyspamowych.
Poprzednia wersja repo: 904b70a14fa37779e8afbb87f6b906065ade8a8e.

## 2. Aktualizacja wtyczki przez FTP
Rozpakuj ZIP. Do istniejącego /wp-content/plugins/eniverse-quote-mail/ wgraj integration-api.php jako pierwszy, następnie podmień eniverse-quote-mail.php (najlepiej przez zapis pliku tymczasowego i zmianę nazwy). quote-pdf.php jest identyczny z poprzednią wersją repo; jeśli na serwerze masz tę wersję, nie trzeba go podmieniać. Nie twórz drugiej wtyczki ani nie usuwaj poprzednich formularzy. Wersja w panelu powinna wynosić 2.0.0. API jest domyślnie wyłączone w czystej aktualizacji z 1.3.4; stary kalkulator nadal działa. Sprawdź najpierw obie dotychczasowe wysyłki.
ZIP jest pakietem FTP, a nie samodzielną paczką instalacyjną wtyczki do przesłania w panelu WordPress.

## 3. Nowe pliki kalkulatora — bez nadpisywania starej wersji
Utwórz /wp-content/eniverse-calculator/websites/quote-mail-2/.
Do tego folderu wgraj kalkulator/calculator.js i kalkulator/calculator.css. NIE nadpisuj starszych calculator.js i calculator.css w folderze websites/.
Pozostaw /wp-content/eniverse-calculator/websites/pricing.js w obecnym miejscu, bez żadnej zmiany. Pliku nie ma celowo w ZIP, aby nie nadpisać indywidualnych cen. Obie wersje czytają to samo źródło.

## 4. Konfiguracja
W WordPress > Ustawienia > Eniverse Quote Mail wybierz istniejący formularz zapytania i istniejący PDF Lead (na liście rzeczywiste numery ID CF7). Włącz „Udostępnij konfigurację API”, zapisz. To ustawienie nie przełącza starych podstron. Formularze są rozpoznawane według istniejących markerów Eniverse, HTML w mailach oraz aktywnego Mail (2). Jeżeli któregoś nie ma na liście, sprawdź konfigurację CF7; nie zmieniaj markerów na ślepo. Diagnostyka jest opcjonalna i niezależna.
W przypadku standardowej instalacji Eniverse adres API /wp-json/eniverse/v1/quote-config jest już ustawiony w HTML. Nie zmieniaj domeny ani ścieżek bez potrzeby.

## 5. Kontrola na kopii strony przed przełączeniem produkcji
Najlepiej użyj stagingu z osobną bazą i testowymi odbiorcami. Na działającej stronie możesz użyć prywatnej kopii podstrony, bez zmieniania globalnych adresów odbiorców istniejących formularzy; wysyłaj tylko na własny testowy e-mail. W kopii podmień zawartość widgetu HTML na kalkulator/index-production.html i usuń oba dodatkowe widgety shortcode CF7 z kopii. Wyczyść cache kopii.
- Sprawdź pakiet i ceny, włącz dodatkowe języki.
- Wyślij standardowe zapytanie z własnymi testowymi adresami klienta i dodatkowego odbiorcy. Sprawdź skrzynkę agencji, klienta, dodatkowego odbiorcy oraz załączniki.
- Wyślij PDF Lead (użyj własnego testowego e-maila). Sprawdź oba maile, pełny PDF, poprawność kwot i ważność 30 dni.
- Sprawdź brak zgody RODO, błędny adres e-mail, telefon, działanie na telefonie, rzeczywisty Turnstile jeśli aktywny. Nie wyłączaj zabezpieczeń w razie błędu; sprawdź przyczynę.
- W inspektorze DOM sprawdź brak #eniverse-quote-form, #eniverse-pdf-form i form.wpcf7-form związanych z kalkulatorem (inne formularze strony mogą pozostać).
- Nie trzeba uruchamiać diagnostyki. Zwróć uwagę, że status CF7 nie jest dowodem doręczenia do każdego odbiorcy: sprawdź skrzynki.
Dopiero po pozytywnej kontroli zastosuj ten sam HTML na właściwej stronie i usuń dwa widgety shortcode z tej strony. Wyczyść cache. Powtórz kontrolę wysyłki.

## 6. Rollback
Jeśli pojawi się problem, przywróć oryginalny HTML widgetu i oba shortcode z poprzednimi CSS ID. Stare pliki JS/CSS nie zostały nadpisane, a pricing.js nie był zmieniany. Quote Mail 2.0.0 zachowuje tryb legacy, więc najpierw przywróć stronę; jeśli konieczne, wyłącz API w ustawieniach i przywróć kopię wtyczki 1.3.4 (usuń integration-api.php dopiero po przywróceniu starego pliku głównego). Wyczyść cache i sprawdź obie wysyłki. Nie wyłączaj API globalnie, jeśli inne strony nadal korzystają z nowego HTML.

## 7. Code review i wyniki testów
- [Automatyczne kontrole](https://github.com/TKupidura/Eniverse-kalkulator/actions/runs/48026304944): SUCCESS. PHP 8.3 lint, składnia JS, 75 asercji cenowych, 15 asercji konfiguracji, symulowane błędy transportu, Turnstile, ochrona przed równoległą wysyłką. Diagnostyka nie jest w ścieżce wysyłki.
- [WordPress, CF7, przeglądarka, aktualizacja i rollback](https://github.com/TKupidura/Eniverse-kalkulator/actions/runs/48026304954): SUCCESS. Izolowany WordPress 7.1.5, CF7 6.2.6, PHP 8.3, MySQL, Chromium. Aktualizacja 1.3.4 -> 2.0.0, zachowanie istniejących formularzy, domyślnie wyłączone API. Obie ścieżki formularza, klient/agencja/dodatkowy odbiorca, PDF i zgodność jego kopii, brak zgody, nieprawidłowy model, limit ponownego PDF. Przeglądarka desktop 1440x1000, mobile 390x844 i tryb legacy: po 5 przechwyconych maili w każdym wariancie, bez wyjątków JavaScript. Rollback do 1.3.4 i ponowne testy obu formularzy. Razem 25 przechwyconych wiadomości w końcowym przebiegu (5 HTTP + 15 browser + 5 rollback); nie wysyłano realnych maili.
- Kontrola SHA: pricing.js i quote-pdf.php identyczne z bazą. Plik główny PHP zmieniono wyłącznie w nagłówku wersji i dodaniu include nowego modułu. Brak zmian renderowania maili i generatora PDF. Nowy katalog plików frontendu celowo oddziela instalacje.
- Ograniczenia: test przeglądarkowy na WordPressie bez rzeczywistego Elementora i motywu Eniverse; galeria niezwiązana z wysyłką podstawiona w teście. Turnstile symulowany, bez realnego klucza hostingu. SMTP przechwycony przez testowy hook, bez rzeczywistego dostarczenia. Rzeczywiste wersje WP/CF7 i konfiguracja hostingu użytkownika nie zostały zweryfikowane. Brak serwerowej weryfikacji cen pozostaje odłożonym ryzykiem poprzedniego mechanizmu. Nie dodano żadnych testowych plików PHP do paczki.
