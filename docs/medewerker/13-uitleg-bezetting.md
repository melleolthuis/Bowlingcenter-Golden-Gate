# Uitleg: `bezetting.php` (eis 14)

Eis 14: *"Als medewerker wil ik op een eenvoudige manier inzicht hebben in de reserveringen en beschikbare banen op een bepaald moment, zodat ik de bezettingsgraad en beschikbaarheid kan beheren."*

Bestanden die bij deze pagina horen:

| Bestand | Rol |
|---|---|
| `bezetting.php` | De pagina zelf (alleen PHP en HTML) |
| `css/medewerker.css` | Stijl van alleen dit scherm |
| `includes/medewerker_functies.php` | Rekenen en SQL (zie `12-uitleg-medewerker-functies.md`); er zijn 3 kleine pure functies bijgekomen |
| `tests/medewerker_test.php` | Unittests (MW-20 t/m MW-31 zijn nieuw) |

## Hoe de pagina in stappen werkt

1. **Toegang.** `beveiligPagina($pdo, 'medewerker')` controleert of je bent ingelogd en de juiste rol hebt (zie hieronder).
2. **Datum uit de URL.** `getWaarde('datum')` leest `?datum=2026-12-14`. Is die leeg dan geldt vandaag. Is die ongeldig (`abc`, `2026-02-30`) dan geldt ook vandaag, zonder melding. De controle doet `medewerkerGeldigeDatum()`: `DateTime::createFromFormat` en dan kijken of de datum er hetzelfde uitkomt (dan is het een echte kalenderdatum).
3. **Gegevens ophalen.** `medewerkerAlleBanen()` (de 8 banen) en `medewerkerReserveringenVanDag()` (alle reserveringen van die dag, met klantnaam van account of gast). Dit zijn prepared statements.
4. **Rekenen.** `medewerkerBouwRaster()` maakt van de lijst een opzoektabel `[baan][uur]`. `medewerkerBezettingsgraad()` en `medewerkerBezetteBaanuren()` geven het percentage en de bezette baanuren. Geannuleerde reserveringen tellen nergens mee (`medewerkerActieve()`); ze worden alleen apart geteld voor de samenvatting.
5. **HTML.** De pagina loopt per baan door `medewerkerCellenVoorBaan()`. Die geeft een rij cellen: `vrij` (1 uur) of `bezet` (met `span` = aantal uren). Elke cel wordt een `<td>`; bij bezet is `span` de `colspan`.
6. **Nieuwe reservering.** Onderaan staat alleen een knop naar `reservering_nieuw.php?datum=<gekozen datum>`.

## Onderdelen van de pagina

- **Datumkiezer:** knoppen Vorige dag / Vandaag / Volgende dag (`medewerkerVerschuifDatum()`) en een datumveld met Toon. Alles via GET, dus je kunt een dag als link bewaren.
- **Samenvatting:** bezettingsgraad, actieve reserveringen, bezette en vrije baanuren, geannuleerd en openingstijden. Het aantal beschikbare baanuren is `AANTAL_BANEN * (sluituur - OPEN_UUR)` (doordeweeks 64, in het weekend 80).
- **Rooster:** baan 1 t/m 8 onder elkaar, de uren van 14:00 tot sluiting naast elkaar. Bezet = groen (`--bezet`, `#1b6b34`) met naam en aantal personen, een link naar `reserveringen.php?id=..`, het detail van die reservering (zie `15-uitleg-reserveringen.md`: daar kun je wijzigen en annuleren). Vrij = tekst "Vrij", een link naar `reservering_nieuw.php?datum=..&baan=..&uur=..`. Is dat uur al geweest (volgens `valideerTijdslot`) dan is het geen link. Baan 7 en 8 hebben de tekst "hekjes". In het weekend staat boven 22:00 en 23:00 "Magic" (magic bowlen, `isMagicBowlen()`).
- **Nieuwe reservering:** een grote primaire knop (minimaal 44px hoog, op mobiel over de volle breedte).

## Keuzes en waarom

- **Samengevoegde cel (colspan) en niet per uur.** Een reservering van 3 uur is dan 1 blok met de naam één keer erin. Dat leest rustiger dan dezelfde naam drie keer. De functie `medewerkerCellenVoorBaan()` is puur (geen database) en dus te testen (MW-20 t/m MW-25). Een reservering die over de sluitingstijd heen loopt wordt afgekapt, zodat de tabel altijd klopt.
- **Kleur is niet het enige.** Bezet heeft de naam, vrij heeft het woord "Vrij", hekjes en magic hebben tekst.
- **Mobiel.** De tabel staat in `.tabel-wrap` met `position: relative` en `overflow-x: auto`: het rooster scrolt in zijn eigen kader en de pagina wordt niet breder. De eerste kolom (baan) is `sticky`. Cellen zijn minimaal 52px hoog (aanraakvlak 44px of meer).
- **Geen inline style of script** (CSP): alles staat in `css/medewerker.css`, met de variabelen uit `style.css`. De pagina heeft geen JavaScript nodig.
- **Groen met voldoende contrast.** Witte tekst op `#1b6b34` heeft contrast 6,56:1 (WCAG AA vraagt 4,5:1); bij hover `#14532d` is dat 9,11:1. Dit staat als CSS-variabele in `css/medewerker.css`.

## Rechtencontrole

`beveiligPagina($pdo, 'medewerker')` in `includes/auth.php`:
- niet ingelogd: doorsturen naar `inloggen.php`, met terugkeer naar deze pagina na het inloggen;
- ingelogd als klant: 403-pagina;
- medewerker: toegang; beheerder: ook toegang, want `rolToegestaan()` staat de beheerder toe op elke medewerkerspagina.

De pagina hoefde dus niet te veranderen voor de beheerder; hij gebruikt `'medewerker'` zoals de basis het bedoelt. De controle gebeurt op de server, niet alleen door het menu te verbergen.

## Beveiliging (OWASP)

- **A01 Toegangscontrole:** `beveiligPagina` boven aan de pagina, voordat er iets wordt opgehaald of getoond.
- **A03 Injectie, XSS:** alle uitvoer gaat door `e()`, ook de datum uit de URL en klantnamen (een gast kan elke naam invoeren). Een datum als `"><script>` is ongeldig en valt terug op vandaag; het veld toont dan de veilige datum van vandaag.
- **A03 Injectie, SQL:** alleen prepared statements in `medewerker_functies.php`; de pagina bevat zelf geen SQL. De datum wordt bovendien eerst gecontroleerd.
- **Invoer valideren:** uur en aantal uren gaan door `valideerTijdslot()`; geen foutdetails voor de gebruiker.
- De datumkiezer is een GET-formulier dat niets wijzigt, daarom geen CSRF-token nodig.

## Testen

- Unittests: `php tests/medewerker_test.php` (ook `tests/regels_test.php` en `tests/auth_test.php`). Eerst de database laden met `mariadb -uroot < bowling.sql`; de gebruikers en wachtwoorden staan in de README.
- Handmatig, testplan:
  - TC-06 en TC-07: zonder login doorsturen naar inloggen, als klant 403; TC-08: beheerder heeft toegang.
  - TC-12: dag van vandaag, 8 banen, hekjes bij 7 en 8; TC-13: doordeweeks tot 21:00, weekend tot 23:00 met Magic.
  - TC-14 en TC-15: Jeroen Mulder op baan 4 van 16:00 tot 19:00, om 17:00 zijn 7 van 8 banen vrij; geannuleerde reservering van Sanne staat niet in het rooster.
  - TC-16: percentage controleren (bezette baanuren / 64 of 80).
  - TC-17: `?datum=abc` en `?datum=2026-02-30` geven vandaag, zonder melding.
  - TC-44: SQL- en scriptpogingen in de URL geven niets extra's.
  - TC-48: 360px breed zonder horizontaal scrollen van de pagina.

## Demo-aanwijzing voor de presentatie

1. Database laden, inloggen als medewerker: je landt op de bezetting van vandaag.
2. Klik **Volgende dag** tot de dag met Anouk, Kees en Jeroen (3 dagen vooruit in de testdata). Wijs de samenvatting en het rooster aan: Jeroen is één blok van 3 uur.
3. Klik op een naam (details, `reserveringen.php?id=..`) en op een "Vrij" (nieuwe reservering met baan en uur al ingevuld).
4. Klik op de knop Nieuwe reservering: het formulier opent met de gekozen datum.
5. Typ `?datum=abc` in de URL: veilige terugval. Laat dezelfde pagina zien als klant (403).
6. Verklein het venster naar 360px: het rooster scrolt, de pagina niet.

## Wijzigingen na feedback

Datum: 2026-12-08.

- **Groen in plaats van rood.** Gereserveerde blokken zijn nu groen (`--bezet: #1b6b34`, hover `--bezet-donker: #14532d`, in `css/medewerker.css`). Contrast met witte tekst: 6,56:1 en 9,11:1 (minimaal 4,5:1 nodig). De naam en het aantal personen blijven in het blok staan, dus kleur is niet de enige aanwijzing. Knoppen en koppen blijven in de merkkleur rood.
- **Formulier 'Welke banen zijn vrij?' weggehaald.** Het rooster toont al welke banen vrij zijn, dus het formulier was dubbel. Er blijft een knop 'Nieuwe reservering' (met de gekozen datum). De ongebruikte code en CSS zijn opgeruimd; `medewerkerBeschikbareBanen()` en de unittests blijven bestaan (reservering_nieuw.php gebruikt die functie).
- **Melding bij ongeldige datum weggehaald.** De pagina valt stil terug op vandaag. Meldingen bij inloggen en uitloggen blijven (die staan in gedeelde bestanden).


Zodra een reservering is geannuleerd (`reserveringen.php`), verdwijnt hij uit het rooster: `medewerkerBouwRaster()` en `medewerkerIsBaanVrij()` laten via `medewerkerActieve()` geannuleerde reserveringen weg. Het uur toont dan weer "Vrij". De geannuleerde reservering telt ook niet mee in de bezettingsgraad, maar staat wel in het aantal geannuleerd van de samenvatting en blijft te vinden in de lijst.
