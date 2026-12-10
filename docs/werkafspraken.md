# Werkafspraken Bowlingcenter Golden Gate

## Mapstructuur
- Hoofdmap: alle pagina's (`index.php`, `reserveren.php`, ...). Elke pagina begint met `require __DIR__ . '/includes/start.php';`.
- `includes/`: gedeelde code (`config.php`, `regels.php`, `functies.php`, `auth.php`, `db.php`, `menu.php`, `header.php`, `footer.php`) en één eigen bestand per deel (`klant_functies.php`, `games_functies.php`, `medewerker_functies.php`).
- `css/style.css` is gedeeld (herbruikbare klassen); eigen stijl komt in `css/klant.css`, `css/games.css` of `css/medewerker.css` (laden met `$extraCss = [...]` vóór de header). Eigen JS in `js/<deel>.js` (laden met `$extraJs = [...]` vóór de footer).
- `migraties/`: database-wijzigingen. `tests/`: unittests. `docs/`: documentatie.
- Geen `style="..."` of inline `<script>`: de Content-Security-Policy blokkeert dat.

## Wie bezit welk bestand
| Deel | Student | Bestanden |
|---|---|---|
| Basis (klaar) | gezamenlijk | `index.php`, `contact.php`, `privacy.php`, `cookies.php`, `registreren.php`, `inloggen.php`, `uitloggen.php`, `mijn_account.php`, `403.php`, `404.php`, `contactberichten.php`, `includes/*` (behalve de eigen `*_functies.php`), `css/style.css`, `js/menu.js`, `js/cookies.js` |
| Klant (eisen 1-5) | student A | `reserveren.php`, `mijn_reserveringen.php`, `includes/klant_functies.php`, `css/klant.css` |
| Games (eisen 6-10) | student B | `games.php`, `includes/games_functies.php`, `css/games.css` |
| Medewerker (eisen 11-15) | student C | `bezetting.php`, `reserveringen.php`, `reservering_nieuw.php`, `includes/medewerker_functies.php`, `css/medewerker.css` |

Alleen `includes/menu.php` bewerken meerdere mensen: voeg één regel toe in het blok van je eigen deel (blokken staan los van elkaar, dus weinig conflicten). Een wijziging in een gedeeld bestand (`style.css`, `functies.php`, `config.php`, `regels.php`) bespreek je eerst in de groep en doe je in een kleine, aparte commit. Nieuwe tarieven of limieten horen in `config.php`, nooit hardgecodeerd in een pagina.

## Naamgeving
- PHP-functies: Nederlands en camelCase, zoals in het voorbeeldproject moth (`berekenPrijs`, `huidigeGebruiker`, `zetMelding`). Eigen functies in het eigen `*_functies.php`-bestand; gebruik een herkenbare naam om botsingen te voorkomen (bijv. `klantMaakReservering`).
- Bestanden: klein, met underscores (`mijn_reserveringen.php`). Constanten: HOOFDLETTERS in `config.php`.
- Rekenregels zonder database horen in `regels.php` met een test in `tests/`.

## Beveiligingsregels (altijd)
- Alleen prepared statements (`$pdo->prepare(...)`), nooit variabelen in SQL plakken.
- Alles wat je uitvoert gaat door `e()`.
- Elk POST-formulier heeft `<?= csrfVeld() ?>` en de verwerkende pagina roept `controleerCsrf()` aan.
- Elke beveiligde pagina begint met `beveiligPagina($pdo, 'klant' | 'medewerker' | 'beheerder' | [..])`. Een medewerkerspagina is ook voor de beheerder. Controleer in je eigen code ook of een rij bij de ingelogde gebruiker hoort (klant ziet alleen eigen reserveringen).
- Geen foutdetails tonen; fouten gaan naar het serverlog (`error_log`).
- E-mail versturen: `verstuurMail($pdo, $aan, $onderwerp, $tekst)`; dit verstuurt via PHPMailer/SMTP en registreert de status in `uitgaande_mail`. Configureer lokaal via `includes/mail_config.local.php` of SMTP-omgevingsvariabelen. Importeer voor bestaande databases eerst `migraties/001_uitgaande_mail.sql` en daarna `migraties/002_uitgaande_mail_type.sql`.

## Git-werkwijze
- `main` is altijd werkend. Werk op een eigen branch per deel: `deel/klant`, `deel/games`, `deel/medewerker`; kleine commits met een Nederlandse boodschap.
- Haal vóór het mergen `main` binnen en draai `php -l` op je bestanden, `php tests/regels_test.php` en `php tests/auth_test.php`.
- Merge via de groep (een ander kijkt mee). Nooit force-pushen op `main`.
- Taken bijhouden met `bd` (zie `bd ready`), geen losse TODO-lijstjes.

## Database-wijzigingen
- Pas `bowling.sql` niet zomaar aan. Maak een nieuw bestand `migraties/00X_naam.sql` (volgnummer, korte naam), voer het uit met `mariadb -uroot bowling < migraties/00X_naam.sql`, en vermeld de wijziging ook in `bowling.sql` (tabeldefinitie en een regel in de lijst 'Migraties' bovenaan) zodat een verse import klopt. Voer een migratie uit op de bestaande database; importeer `bowling.sql` niet opnieuw.
- Na elke test: zet de database terug met `mariadb -uroot < bowling.sql`.

## Testaccounts
| Rol | E-mail | Wachtwoord |
|---|---|---|
| Beheerder | walter@goldengate.example | Beheerder1! |
| Medewerker | femke@goldengate.example, ruben@goldengate.example | Medewerker1! |
| Klant | anouk@example.com, kees@example.com, sanne@example.com | Klant1234! |

Dit zijn alleen testaccounts voor de oefenomgeving.

## Starten
**Met XAMPP:** zet de map in `htdocs/bowlingcenter`, start Apache en MySQL, importeer `bowling.sql` in phpMyAdmin (of `mysql -uroot < bowling.sql`) en open `http://localhost/bowlingcenter/`. Heet de map anders, pas dan de twee `ErrorDocument`-regels in `.htaccess` aan.

**Met php -S:** `mariadb -uroot < bowling.sql`, daarna in de projectmap `php -S 127.0.0.1:8092 -t . router.php` en open `http://127.0.0.1:8092/`. De `router.php` geeft nette 404/403-pagina's en blokkeert `includes/`, `tests/` en `*.sql`; zonder router werkt het ook, maar dan zijn die bestanden zichtbaar.

## Eisen aan elke pagina
Mobile first (controleer op 360 px breed: geen horizontaal scrollen), aanraakvlakken minimaal 44 px, zichtbare focusrand, voldoende contrast, lettertype Arial 12pt (staat in `style.css`). Gebruik de bestaande klassen (`.knop`, `.kaart`, `.badge`, `.formulier`, `.tabel`, `.melding`, `.samenvatting`, `.chip`, `.dagkiezer`, `.keuzekaart`) en CSS-variabelen (`--rood`, `--geel`, `--creme`, `--grijs`, `--zwart`).
