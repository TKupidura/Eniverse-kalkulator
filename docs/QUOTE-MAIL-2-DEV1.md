# Eniverse Quote Mail 2.0 — dev.1 (nie instalować na produkcji)
Kalkulator 20261208-37-dev1. Cel: natywna wysyłka multipart do istniejącego endpointu CF7; własny endpoint Eniverse służy wyłącznie do uzyskania danych połączenia. Nie zastępujemy transportu CF7 ani nie manipulujemy superglobalami PHP. Własny endpoint POST nie jest potrzebny, co redukuje ryzyko.
- pricing.js, generator PDF, renderery e-mail i starszy transport: bez zmian.
- Nowy panel Ustawienia > Eniverse Quote Mail. Przypisanie dwóch formularzy na podstawie rzeczywistego ID; API domyślnie wyłączone. Dotychczasowe strony nie przełączają się automatycznie.
- Diagnostyka ręczna i niezależna. GET quote-config to konfiguracja operacyjna, nie diagnostyka.
- Turnstile: publiczny sitekey pobierany z natywnej integracji CF7, token uzyskiwany w widocznym formularzu kalkulatora; walidacja przez CF7. Nie wysyłamy sekretu i nie powielamy weryfikacji. Inne rozszerzenia antyspamowe wymagają oddzielnego sprawdzenia na konkretnej instalacji; nie obchodzimy ich. Status mail_sent nadal oznacza status CF7, nie dowód doręczenia do wszystkich skrzynek.
- Brak automatycznej ponownej wysyłki po błędzie API.
## Izolacja testów
Nie aktualizuj produkcji. Na oddzielnym stagingu WordPress (zalecane odseparowana baza i testowe adresy odbiorców) zainstaluj kopię wtyczki, przypisz dwa istniejące formularze testowe z odpowiednimi markerami. Włącz API. index-production.html tej gałęzi odwołuje się celowo do oddzielnego folderu /wp-content/eniverse-calculator/websites-v2-test/ z calculator.js, calculator.css i niezmienionym pricing.js. Wklej HTML tylko na podstronie testowej; nie dodawaj shortcode. W razie niestandardowej ścieżki REST lub domeny staging zmień data-quote-api / data-templates-api odpowiednio do środowiska. Nie usuwaj istniejących shortcode na produkcji.
## Warunek RC
Testy rzeczywistego WordPressa z wersją CF7 klienta, SMTP (oba maile i dodatkowy odbiorca), PDF, Turnstile, błędne tokeny, awarie, zamknięcie modalu, ponowienie, obie metody wysyłki, brak ukrytych form w HTML, kompatybilność cache/Elementor. Weryfikacja cen na serwerze pozostaje odłożonym znanym ryzykiem. Wersja dev.1 nie jest jeszcze RC ani produkcją.

## Dodatkowy code review
Dodano testy kontraktu konfiguracji PHP, publicznego klucza Turnstile, niezależności formularzy i diagnostyki, symulowanej weryfikacji i sprzątania widgetu, równoległej wysyłki. Tryb kompaktowy Turnstile przy wąskim kontenerze. Diagnostyka jedynie odczytuje ustawienia i dostępność, nie wywołuje wysyłki ani połączeń z usługami zewnętrznymi. Nie jest warunkiem działania.
