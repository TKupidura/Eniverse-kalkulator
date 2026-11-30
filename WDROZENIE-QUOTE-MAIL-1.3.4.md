# Eniverse Quote Mail 1.3.4 — krótkie powiadomienie agencji
Kalkulator 20261130-32 bez zmian. Tylko Mail formularza PDF Lead otrzymuje nowy krótki szablon: dane kontaktowe, informacja o wygenerowaniu wyceny i PDF w załączniku. Bez pakietu, cen, tabel i harmonogramu w treści. Mail (2), główny formularz i PDF pozostają bez zmian. Powiadomienie nie potwierdza faktycznego otwarcia/pobrania załącznika przez klienta.
1. Zrób kopię wtyczki.
2. Podmień eniverse-quote-mail.php w /wp-content/plugins/eniverse-quote-mail/. quote-pdf.php z 1.3.3 pozostaje bez zmian.
3. Sprawdź wersję 1.3.4. Nie zmieniaj markerów CF7 ani ustawień odbiorców. Opcjonalnie zmień temat Mail PDF Lead na [NOWY LEAD – PDF] [client_name].
4. Wyślij próbę. Sprawdź krótkie maile klienta i agencji oraz PDF w obu wiadomościach. Sprawdź główny formularz.
Kontrola statyczna kodu: zachowano poprzednie renderery oraz mechanizm załączników. Test PHP i faktyczna wysyłka wymagają sprawdzenia na serwerze.
