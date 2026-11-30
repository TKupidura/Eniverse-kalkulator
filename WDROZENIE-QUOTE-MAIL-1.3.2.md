# Eniverse Quote Mail 1.3.2 — krótki mail PDF Lead
Aktualizacja wyłącznie wtyczki. Kalkulator pozostaje w wersji 20261130-31. Mail (2) w PDF Lead wysyła krótkie podziękowanie, datę ważności oferty oraz jeden PDF w załączniku. Szczegółowe tabele wyceny nie są powielane w treści. Zachowano identyfikację graficzną Eniverse. Mail do agencji i oba maile zwykłego zapytania pozostają bez zmian.

## Instalacja
1. Wykonaj kopię folderu wp-content/plugins/eniverse-quote-mail/.
2. Podmień eniverse-quote-mail.php z tego wydania. quote-pdf.php bez zmian; przy aktualizacji całej wtyczki użyj obu plików z folderu eniverse-quote-mail.
3. Sprawdź numer 1.3.2 i aktywność wtyczki. CF7 PDF Lead ma zachować marker ENIVERSE_PDF_CLIENT_V1 w Mail (2), marker ENIVERSE_PDF_AGENCY_V1 w Mail, aktywny Mail (2), HTML i dotychczasowe adresy. Nie musisz zmieniać treści CF7 ani plików kalkulatora.
4. Wyślij próbę na swój adres. Sprawdź, czy klient otrzymuje jedynie krótką wiadomość i PDF, a agencja nadal pełną wycenę z załącznikiem. Sprawdź również główny formularz.
Kontrola kodu: zachowano oryginalny pełny renderer, odrębna gałąź klienta PDF nie odczytuje tabel wyceny, obsługa załącznika bez zmian. Test PHP i faktyczne doręczenie wymagają sprawdzenia na WordPressie.
