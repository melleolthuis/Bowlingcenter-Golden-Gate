# 03 - Technische afspraken (teamoverleg)

> Status: **Voorgesteld, te bevestigen door team.** Dit zijn voorstellen op basis van de code die al in de projectmap staat. Pas aan na het teamoverleg en laat het team akkoord geven onderaan.

## 1. Gegevens van het overleg

| Veld | Invulling |
|------|-----------|
| Datum overleg | ... |
| Plaats / vorm | ... |
| Deelnemers | Student A: ... / Student B: ... / Student C (Medewerker): ... |
| Notulist | ... |
| Aanwezig | ... |

## 2. Ontwikkelomgeving

Voorgesteld, te bevestigen door team.

| Onderdeel | Afspraak |
|-----------|----------|
| Webserver | XAMPP (Apache) of vergelijkbaar; projectmap als eigen virtual host of onder `htdocs/bowlingcenter` |
| PHP | PHP 8.x (de code gebruikt union types zoals `array|string`; minimaal PHP 8.0) |
| Database | MariaDB (via XAMPP), tekenset `utf8mb4`, engine InnoDB (nodig voor transacties en foreign keys) |
| Database aanmaken | `bowling.sql` importeren; dit **vervangt** de bestaande database `bowling` (zie eerste regels van het bestand) |
| Verbinding | `includes/db.php`, PDO met `ERRMODE_EXCEPTION`, `EMULATE_PREPARES = false`, gebruiker `root` zonder wachtwoord alleen lokaal |
| Editor | Vrije keuze (bijv. Visual Studio Code); afspraak: UTF-8, LF of CRLF consequent, inspringen 4 spaties |
| Tests | `php tests/regels_test.php` en `php tests/auth_test.php` in de projectmap |
| Browsers voor testen | Chrome, Firefox, Edge, en Safari/iOS indien beschikbaar |
| Taakbeheer | `bd` (beads) in de projectmap; geen losse TODO-lijsten |

## 3. Versiebeheer

Voorgesteld, te bevestigen door team.

| Onderwerp | Afspraak |
|-----------|----------|
| Systeem | Git, een gedeelde repository |
| Hoofdbranch | `main` bevat alleen werkende code die iedereen kan draaien |
| Branches | Een branch per student: `deel/klant`, `deel/games`, `deel/medewerker` (zoals in `docs/werkafspraken.md`); gemeenschappelijk werk op `gemeenschappelijk/<onderwerp>` |
| Samenvoegen | Pas na eigen test en een korte controle door een teamgenoot; eerst `main` in de eigen branch halen, dan samenvoegen |
| Commitberichten | Nederlands, korte onderwerpregel in gebiedende wijs (bijv. "Voeg annuleren van reservering toe"), eventueel `F-13` in de regel |
| Commitgrootte | Klein en vaak; een commit is een logisch geheel |
| Niet committen | Wachtwoorden, sleutels, persoonlijke gegevens, `.env`-achtige bestanden |
| Conflicten | Eerst overleggen wie het bestand beheert (zie par. 6), dan oplossen |

## 4. Codeconventies

> Plaatshouder: de school levert de codeconventies aan. Zodra die bekend zijn: hier verwijzen naar het document en eventuele verschillen noteren.
> Document van school: ... (naam / link invullen)

Voorlopige afspraken (te bevestigen door team):

| Onderwerp | Afspraak |
|-----------|----------|
| Taal | Namen van functies, variabelen, tabellen en kolommen in het Nederlands, zoals in de bestaande code (`berekenPrijs`, `start_uur`) |
| Naamgeving PHP | functies en variabelen `camelCase` (`valideerGasten`), constanten `HOOFDLETTERS_MET_ONDERSTREEPJE` in `includes/config.php` |
| Bestandsnamen | kleine letters, onderstrepingstekens (`reservering_nieuw.php`) |
| Waarden | Geen "magische getallen": vaste waarden uit `includes/config.php` |
| Regels | Pure rekenregels (geen database, geen sessie) in `includes/regels.php` of een eigen `*_regels`-functiebestand, zodat ze testbaar zijn |
| Database in pagina's | Alleen prepared statements met parameters; nooit variabelen in SQL-tekst plakken |
| Uitvoer | Alles wat naar HTML gaat via `e()` (`htmlspecialchars` met `ENT_QUOTES`, UTF-8) |
| Formulieren | POST met `csrfVeld()` en `controleerCsrf()`; na verwerken `stuurDoor()` (Post/Redirect/Get) |
| Toegang | Bovenaan elke beveiligde pagina `beveiligPagina($pdo, 'medewerker')` voor er output is |
| Eerste regel pagina | `require __DIR__ . '/includes/start.php';` |
| Opmaak | 4 spaties, accolades volgens PSR-12-stijl, korte commentaarregel boven elke functie die uitlegt waarom (niet wat) |
| CSS | Eigen stijlbestand per deel (bijv. `css/medewerker.css`), gedeelde stijl in `css/style.css` alleen na overleg |
| JavaScript | Alleen waar nodig, in `js/`, geen inline scripts (de Content-Security-Policy in `includes/functies.php` staat inline scripts niet toe) |

## 5. Database-afspraken

Voorgesteld, te bevestigen door team.

| Onderwerp | Afspraak |
|-----------|----------|
| Structuur | Zoals in `bowling.sql`: `gebruikers`, `banen`, `reserveringen`, `spelers`, `games`, `scores`, `contactberichten`, `uitgaande_mail` |
| Naamgeving | tabelnamen meervoud, kleine letters; kolommen kleine letters met onderstrepingstekens (`start_uur`, `gast_naam`); primaire sleutel `id`; verwijzingen `<naam>_id` |
| Tijd | `datum` (DATE) en `start_uur` (hele uren 14-23) apart; eindtijd is `start_uur + uren` en is exclusief |
| Status | `reserveringen.status` is `actief` of `geannuleerd`; reserveringen worden niet verwijderd |
| Wijzigen van de structuur | Niet rechtstreeks in `bowling.sql` door een enkele student; via een migratiebestand in `migraties/` met een volgnummer en korte naam (bijv. `001_index_reserveringen_baan.sql`), met erboven wie het maakte en waarom. Na teamakkoord wordt `bowling.sql` bijgewerkt zodat een verse import dezelfde structuur geeft |
| Testdata | Alleen in `bowling.sql`; relatieve datums (`CURDATE() + INTERVAL ...`) zodat de data bruikbaar blijft; geen echte persoonsgegevens |
| Wachtwoorden | Alleen `password_hash`-waarden in de database; de testwachtwoorden staan beschreven in README en in de opmerking in `bowling.sql` en worden niet in documenten herhaald |
| Transacties | Alles wat meerdere regels schrijft of beschikbaarheid controleert, in een transactie |
| Back-up | Voor een hertest `bowling.sql` opnieuw importeren |

## 6. Mappen en bestandseigendom

Voorgesteld, te bevestigen door team.

| Pad | Eigenaar | Regel |
|-----|----------|-------|
| `includes/config.php`, `regels.php`, `functies.php`, `auth.php`, `db.php`, `start.php`, `header.php`, `footer.php`, `menu.php` | Gemeenschappelijk | Wijzigen alleen na overleg; in `menu.php` voegt iedereen alleen een regel toe in het eigen blok |
| `css/style.css`, `js/` (cookies, menu) | Gemeenschappelijk | Idem |
| `bowling.sql`, `migraties/` | Gemeenschappelijk | Via migratie, zie par. 5 |
| `bezetting.php`, `reserveringen.php` (lijst, en detail/wijzigen/annuleren via `?id=`), `reservering_nieuw.php`, `includes/medewerker_functies.php`, `css/medewerker.css`, `tests/medewerker_test.php` | Student C | Alleen Student C wijzigt; anderen via overleg |
| Klantpagina's (`mijn_reserveringen.php`, reserveren, enz.) | Student A | idem |
| `games.php` en bijbehorende bestanden | Student B | idem |
| `docs/medewerker/` | Student C | Individuele documentatie; `docs/` voor teamdocumenten zoals werkafspraken |
| `docs/` (teamdocumenten) | Gemeenschappelijk | Teamontwerp in `05-ontwerp-team.md` (kopie per student) |

## 7. Communicatie

Voorgesteld, te bevestigen door team.

| Onderwerp | Afspraak |
|-----------|----------|
| Kanaal | ... (bijv. WhatsApp-groep of Teams) |
| Dagelijks overleg | 10 minuten aan het begin van elke dag: wat heb ik gisteren gedaan, wat ga ik doen, waar loop ik vast |
| Reactietijd | Binnen een uur tijdens werktijd |
| Vragen over andermans bestand | Eerst vragen, dan aanpassen |
| Beslissingen | Noteren in `docs/werkafspraken.md` (teambestand) of in de notulen van dit overleg |
| Problemen | In `bd` of in het log noteren; escaleren naar docent als het team er niet uitkomt |
| Planning | Elke student houdt een eigen log bij (`08-log.md`) |

## 8. Akkoord

| Naam | Rol | Datum | Handtekening / akkoord |
|------|-----|-------|------------------------|
| ... | Student A | ... | ... |
| ... | Student B | ... | ... |
| ... | Student C | ... | ... |
| ... | Docent (optioneel) | ... | ... |

Wijzigingen na het overleg:

| Datum | Wijziging | Besloten door |
|-------|-----------|---------------|
| ... | ... | ... |
