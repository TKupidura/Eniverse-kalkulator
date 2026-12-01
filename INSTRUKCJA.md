# Eniverse — paczka produkcyjna 20261201-36
Wtyczka Eniverse Quote Mail 1.3.4. Źródło: 904b70a14fa37779e8afbb87f6b906065ade8a8e.
Jedna aktualna instrukcja; bez plików demo, wcześniejszych wydań i starych instrukcji. Paczka zawiera dokładne pliki produkcyjne wskazanego wydania.

## 1. Aktualizacja działającej instalacji (najnowsza zmiana: zaokrąglanie każdej dopłaty językowej do pełnych złotych; końcówka do 0,50 zł w dół, powyżej 0,50 zł w górę. Dopłaty sumujemy po zaokrągleniu. Pozostałe ceny i reguły rat bez zmian.)
Wykonaj kopię zapasową. Przez FTP w katalogu /wp-content/eniverse-calculator/websites/ podmień calculator.js i calculator.css z folderu kalkulator. pricing.js podmień tylko jeśli masz wersję starszą niż 20261201-33; ceny nie zmieniły się. Zawartość index-production.html wklej do istniejącego widżetu HTML w Elementorze. Wyczyść cache WordPressa, Elementora, Cloudflare i przeglądarki. Jeśli masz już Quote Mail 1.3.4 i działające dwa formularze, nie zmieniaj ich. Stawki języków edytujesz w pricing.js > jezyki. Aktualne 30%, 25%, 20%, 15% od ceny bazowej pakietu; ostatnia stawka dla kolejnych języków. Abonament: 590 zł rocznie promocyjnie lub 828 zł za 12 miesięcy w ratach, dopłaty rozliczane zgodnie z istniejącą logiką.

## 2. Pełne wdrożenie lub aktualizacja starszej wtyczki
Folder eniverse-quote-mail zawiera dwa pliki PHP. Zastąp nimi istniejący folder /wp-content/plugins/eniverse-quote-mail/ i sprawdź wersję 1.3.4 oraz aktywność. Nie instaluj drugiej kopii. Alternatywnie spakuj wyłącznie folder eniverse-quote-mail do ZIP i zainstaluj/zastąp wtyczkę w WordPressie.
Galeria produkcyjna korzysta z istniejącej wtyczki Eniverse Templates Manager i API /wp-json/eniverse/v1/templates; szablony demo nie są wymagane. Wtyczka Templates Manager i biblioteka szablonów nie są częścią tego wydania.
Zachowaj działające ustawienia SMTP i antyspamowe CF7. 

## 3. Elementor i formularze
Na każdej stronie z kalkulatorem umieść trzy osobne widżety: HTML z index-production.html, Shortcode głównego formularza (CSS ID: eniverse-quote-form) i Shortcode PDF Lead (CSS ID: eniverse-pdf-form). Identyfikatory bez #. PDF Lead: [contact-form-7 id="37e1226" title="PDF Lead"]. Głównego shortcodu nie zmieniaj. Techniczne formularze są ukrywane w aktualnej wersji przez CSS; przebudowa na REST API nie jest częścią tego wydania. Nie umieszczaj shortcode w widżecie HTML ani w innym formularzu. W przypadku przenoszenia sprawdź oba ID. 

## 4. Contact Form 7 — konfiguracja awaryjna/nowa instalacja
Jeżeli formularze działają, pozostaw je bez zmian. Poniżej aktualne wzorce. Zachowaj rzeczywiste adresy agencji i zweryfikowanego nadawcę, nagłówki, aktywny Mail (2), HTML i ochronę antyspamową. Załącznik PDF generuje wtyczka; pole załączników pozostaw puste. Zachowaj markery ENIVERSE_. Wtyczka nadaje treści docelowy styl, a nie wyświetla surowych wzorców.

### Formularz ofertowy — Formularz

```text
[text* client_name]
[email* client_email]
[email quote_copy_email maxlength:254]
[tel client_phone]
[hidden has_site]
[hidden existing_site_url]
[hidden package_name]
[textarea* quote_summary maxlength:30000]
[textarea quote_layout maxlength:60000]
[acceptance privacy_ack] Potwierdzam zapoznanie się z informacjami o przetwarzaniu danych osobowych. [/acceptance]
[submit "Wyślij zapytanie"]
```

### Formularz ofertowy — Mail

```text
Temat: Eniverse — nowe zapytanie o stronę | [package_name]

Do: zachowaj dotychczasowy adres agencji.
Od: zachowaj zweryfikowany adres nadawcy w domenie Eniverse.
Dodatkowe nagłówki:
Reply-To: [client_email]

Zaznacz: Użyj treści w formacie HTML.
Treść wiadomości (wklej tylko blok poniżej, bez instrukcji):

ENIVERSE_QUOTE_AGENCY_V1
<p><strong>Nowe zapytanie: [package_name]</strong></p>
<p>Imię i nazwisko / firma: [client_name]<br>E-mail: [client_email]<br>Telefon: [client_phone]<br>Posiada stronę: [has_site]<br>Adres: [existing_site_url]</p>
<pre style="white-space:pre-wrap">[quote_summary]</pre>
```

### Formularz ofertowy — Mail (2)

```text
Włącz Mail (2).
Do: [client_email]
Od: zachowaj zweryfikowany adres nadawcy w domenie Eniverse.
Temat: Eniverse — Twoja wycena strony | [package_name]
Dodatkowe nagłówki: ustaw Reply-To na istniejący adres agencji.
Zaznacz: Użyj treści w formacie HTML.
Treść wiadomości (wklej tylko blok poniżej, bez instrukcji):

ENIVERSE_QUOTE_CLIENT_V1
<p>Dzień dobry, dziękujemy za skorzystanie z kalkulatora Eniverse.</p>
<pre style="white-space:pre-wrap">[quote_summary]</pre>
<p>Skontaktujemy się z Tobą, aby omówić szczegóły. Pozdrawiamy, Zespół Eniverse.</p>
```

### PDF Lead — Formularz

```text
[text* client_name maxlength:160 autocomplete:name]
[email* client_email maxlength:254 autocomplete:email]
[tel* client_phone maxlength:40 autocomplete:tel]
[hidden package_name]
[textarea* quote_summary maxlength:30000]
[textarea* quote_layout maxlength:60000]
[acceptance privacy_ack] Potwierdzam zapoznanie się z informacjami o przetwarzaniu danych osobowych. [/acceptance]
[submit "Otrzymaj wycenę"]
```

### PDF Lead — Mail

```text
PDF Lead — Mail dla agencji, wtyczka 1.3.4.
Zachowaj dotychczasowe adresy, nadawcę, nagłówki, HTML i ustawienia wysyłki.
Opcjonalny temat bez nazwy pakietu: [NOWY LEAD – PDF] [client_name]
Dotychczasowy blok z markerem ENIVERSE_PDF_AGENCY_V1 nadal działa. Wtyczka zastępuje treść krótkim ostylowanym powiadomieniem i automatycznie dołącza PDF. Nie trzeba zmieniać ustawień CF7.

ENIVERSE_PDF_AGENCY_V1
<p>Klient [client_name] wygenerował wycenę za pomocą kalkulatora Eniverse i skorzystał z opcji otrzymania pliku PDF.</p>
<p>E-mail: [client_email]<br>Telefon: [client_phone]</p>
<p>Pełna wycena znajduje się w załączniku.</p>
```

### PDF Lead — Mail (2)

```text
PDF Lead — Mail (2), wtyczka 1.3.2.
Zachowaj aktywny Mail (2), Do: [client_email], Od, temat, Reply-To, HTML i dotychczasowe ustawienia wysyłki.
Nie dodawaj ręcznie załącznika. Wtyczka zastępuje treść krótkim ostylowanym podziękowaniem z datą ważności i dołącza PDF. Dotychczasowy blok z markerem ENIVERSE_PDF_CLIENT_V1 również działa; nie ma obowiązku go zmieniać.

ENIVERSE_PDF_CLIENT_V1
<p>Dzień dobry,</p>
<p>Dziękujemy za zainteresowanie naszą ofertą.</p>
<p>W załączniku przesyłamy indywidualną wycenę strony internetowej, przygotowaną na podstawie wybranych przez Państwa opcji w kalkulatorze Eniverse.</p>
<p>Oferta jest ważna przez 30 dni od daty jej wygenerowania.</p>
<p>W przypadku dodatkowych pytań pozostajemy do Państwa dyspozycji.</p>
<p>Pozdrawiamy,<br><strong>Zespół Eniverse</strong><br><a href="https://eniverse.pl/">www.eniverse.pl</a></p>
```

## 5. Kontrola po wdrożeniu
Sprawdź wszystkie pięć pakietów, dodawanie i usuwanie języków, obie formy płatności Abonamentu, wybór szablonów, zwinięty formularz PDF, wysyłkę do obu odbiorców i ważność PDF +30 dni. Klient i agencja w PDF Lead otrzymują krótkie wiadomości i PDF, główny formularz nadal wysyła pełne wyceny. Sprawdź również dodatkowego odbiorcę głównego formularza. Wersja demonstracyjna nadal dostępna na GitHub Pages; nie jest częścią tej paczki. Testy rzeczywistej wysyłki i wyglądu wykonaj na WordPressie.
