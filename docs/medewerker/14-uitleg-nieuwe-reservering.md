# Uitleg: `reservering_nieuw.php` (eis 15, en eis 13 deel "maken")

Eis 15: *"Als medewerker wil ik reserveringen kunnen aanmaken, zodat ik klanten kan helpen bij het plannen en beheren van hun activiteiten."*

| Bestand | Rol |
|---|---|
| `reservering_nieuw.php` | Het formulier: stap 1 (wie) en stap 2 (wanneer en waar) |
| `reservering_nieuw_controleren.php` | Stap 3: samenvatting en "Bevestigen en opslaan" |
| `includes/medewerker_functies.php` | Alle regels en SQL (onderaan: de concept-helpers `medewerkerConcept...` en `medewerker...SessieConcept`) |
| `css/medewerker.css` | Een paar regels onderaan (`.res-...`) |
| `tests/medewerker_test.php` | MW-32 t/m MW-70 (zonder database), MC-01 t/m MC-17 (concept, zonder database), DB-11 t/m DB-25 en MC-20 t/m MC-26 (met database) |

## Stappen van formulier tot opslaan

De nieuwe reservering gaat in drie stappen over twee pagina's. Dit werkt hetzelfde als bij de klant (`reserveren.php` en `reserveren_controleren.php`).

1. **Toegang.** Beide pagina's beginnen met `beveiligPagina($pdo, 'medewerker')`: niet ingelogd gaat naar inloggen, een klant krijgt 403, medewerker en beheerder mogen.
2. **Beginwaarden.** `bezetting.php` linkt met `?datum=&baan=&uur=&uren=`. `reservering_nieuw.php` leest die met `getWaarde()` en vult het formulier voor. Rommel in de URL valt terug op een standaardwaarde.
3. **Formulier (`reservering_nieuw.php`).** Twee delen: (1) Wie, (2) Wanneer en waar. Eén knop: *Verder naar controleren*. Na het versturen (POST) komt eerst `controleerCsrf()`. Dan controleert de server alles in `medewerkerValideerConcept()`: `medewerkerValideerContact()`, `medewerkerValideerReservering()` (die gebruikt `valideerTijdslot()` en `valideerGasten()` uit `regels.php`), bestaat de gekozen klant echt, en is de gekozen baan vrij (of is er bij "automatisch" minstens een vrije baan). Bij fouten blijft het formulier staan met de foutmeldingen bij de velden en blijft alles ingevuld.
4. **Concept en redirect.** Zonder fouten bewaart de pagina de waarden als *concept* in `$_SESSION` (alleen bekende, gevalideerde velden; de prijs staat er bewust niet in) en stuurt door naar `reservering_nieuw_controleren.php` (Post/Redirect/Get). De sessiehelpers zijn gedeeld met de klant (`medewerkerBewaarSessieConcept()`, `...Lees...`, `...Neem...`, `...Wis...`); elke kant heeft een eigen sleutel.
5. **Controleren (`reservering_nieuw_controleren.php`, GET).** De pagina leest het concept en controleert alles opnieuw, want de beschikbaarheid kan veranderd zijn. Dan de donkere samenvatting: klant of gast, telefoon, dag, tijd, baan (of "Automatisch (vrij: ...)"), gasten, snackpakket, tarief per uur, totaalprijs (`berekenPrijs()`), de melding magic bowlen en eventuele waarschuwingen over kinderen en hekjes. Er is geen concept? Dan stuurt de pagina terug naar het formulier. Er is bewust geen JavaScript: de prijs komt van de server, dus altijd gelijk aan wat wordt opgeslagen.
6. **Terug en aanpassen.** Een link naar `reservering_nieuw.php?aanpassen=1`. Het formulier vult zich dan met het concept, ook de keuze zonder of met account en de gekozen klant.
7. **Bevestigen (POST).** Eerst CSRF. Het concept wordt uit de sessie gehaald en **meteen gewist**, voordat er iets wordt opgeslagen: een tweede klik vindt geen concept meer en maakt dus geen tweede reservering. Daarna wordt alles opnieuw gecontroleerd en volgt `medewerkerMaakReservering()` met `gemaakt_door` = de ingelogde medewerker. Is de baan intussen bezet (`BaanBezetException` of een fout bij het opnieuw controleren), dan komt het concept terug in de sessie en ga je met een foutmelding naar het formulier (`?aanpassen=1`), waar alles nog is ingevuld.
8. **Daarna.** Eventueel een bevestigingsmail via `verstuurMail()` (naar `gast_email` of het account-adres), dan een redirect naar `reserveringen.php?id=<nieuw id>`: je ziet meteen het detail van de reservering (zie `15-uitleg-reserveringen.md`), zonder succesmelding.

Een medewerker heeft geen 24-uursgrens (die geldt alleen voor klanten, `klantMagWijzigen`), maar een tijdslot in het verleden of meer dan 6 maanden vooruit wordt geweigerd door `valideerTijdslot()`. Kinderen op een baan zonder hekjes geeft alleen een waarschuwing, op de controlepagina (`medewerkerConceptWaarschuwingen()`).

## Overlapcontrole en transactie

Twee overlappende reserveringen op dezelfde baan mogen niet. `tijdenOverlappen()` rekent met eindtijd exclusief: 14-16 en 16-18 botsen niet.

Alleen vooraf kijken of de baan vrij is, is niet genoeg. Voorbeeld met twee medewerkers, Femke en Ruben, die tegelijk baan 3 om 16:00 boeken:

- Zonder slot lezen beiden "baan 3 is vrij" en schrijven beiden een reservering. Dubbele boeking.
- Met `medewerkerMaakReservering()` gebeurt dit: `beginTransaction`, dan `SELECT ... FROM banen WHERE nummer = ? FOR UPDATE`. Femke krijgt het slot op de baanrij. Ruben komt op dezelfde regel en **wacht**. Femke leest de reserveringen van die dag, ziet geen conflict, doet de `INSERT` en `commit`. Nu krijgt Ruben het slot, leest de reserveringen (nu mét die van Femke), ziet het conflict en doet `rollBack` met `BaanBezetException`. De pagina toont "Deze baan is al bezet".

Belangrijk is de volgorde: eerst vergrendelen, dan pas lezen. Bij "automatisch een vrije baan" worden alle 8 banenrijen vergrendeld en wordt de eerste vrije baan gekozen (met kinderen eerst baan 7 of 8). Bij een fout rolt de functie altijd terug. In de unittests draait alles al in een transactie; daarom start de functie alleen een eigen transactie als er nog geen is (`inTransaction()`).

## Naam en telefoonnummer

- **Zonder account:** naam (2-100 tekens, `medewerkerValideerNaam()`) en telefoonnummer zijn verplicht, e-mail is optioneel (`filter_var`).
- **Telefoon:** `medewerkerNormaliseerTelefoon()` accepteert alleen cijfers, spaties, `+`, `-` en haakjes (de `+` alleen vooraan) en 9 tot 15 cijfers. Opgeslagen wordt de schone vorm: `06 12345678` wordt `0612345678`, `+31 6 12345678` wordt `+31612345678`, `(020) 123 4567` wordt `0201234567`. De functie geeft `null` bij een ongeldig nummer. Dat past in `gast_telefoon VARCHAR(20)`.
- **Waarom `gast_*` kolommen?** Een klant zonder account heeft geen rij in `gebruikers`. Daarom is `klant_id` leeg en staan naam, e-mail en telefoon in `gast_naam`, `gast_email` en `gast_telefoon`. `bezetting.php` toont met `COALESCE` de accountnaam of anders `gast_naam`.
- **Met account:** `klant_id` is gevuld en `gast_naam` blijft leeg. De pagina toont ter informatie de naam en het telefoonnummer uit het account. Het veld "Ander telefoonnummer voor deze reservering" is optioneel en wordt **bewust ook bij een account** in `gast_telefoon` bewaard, bijvoorbeeld als de klant belt vanaf een ander nummer. Bezetting en lijsten hoeven daarvoor niet te veranderen; ze tonen dat nummer nog niet.
- **Uitvoer:** alles wat de gebruiker typt gaat door `e()` (ook in de samenvatting en het formulier). Een `<script>` in naam of opmerking verschijnt als tekst.

## Beveiliging en AVG

CSRF-token op elke POST, prepared statements, rolcontrole, `e()`, de prijs komt nooit uit het formulier. Naam, telefoon en e-mail zijn persoonsgegevens. Dataminimalisatie: het telefoonnummer is alleen verplicht bij een gast (anders weten we niet hoe we de klant bereiken) en bij een account is het optioneel. De pagina schrijft niets naar logs; een mislukte mail wordt stil genegeerd zodat er geen gegevens in foutmeldingen komen. Zie het privacydeel (hoofdstuk 12) in `04-ontwerp-individueel.md` voor grondslag en bewaartermijn.

## Bij welke testcases uit `06-testplan.md` hoort dit

TC-24 (klant met account), TC-25 (zonder account, naam en telefoon), TC-26 en TC-27 (overlap en aansluitend), TC-28 t/m TC-31 (gasten), TC-32 en TC-33 (openingstijden, magic), TC-34 (prijzen over 18:00), TC-35 (datums), TC-36 (gelijktijdig, FOR UPDATE), TC-37 (geen 24-uursgrens), TC-22 (XSS), TC-43 (CSRF), TC-48 (360 px). Unittests: zie hierboven.

## Demo-aanwijzing

1. Log in als medewerker (zie README voor de testaccounts) en open Bezetting. Klik op een vrij vak: het formulier is al voorgevuld.
2. Kies "zonder account", vul naam en telefoon in (probeer ook `abc`) en klik *Verder naar controleren*: let op de prijs per uur (28,00 en 33,50 over 18:00 in het weekend).
3. Klik *Terug en aanpassen* (alles staat nog ingevuld) en daarna weer verder. Bevestig; je ziet het detail van de reservering. Boek hetzelfde slot nog eens: "Baan .. is al bezet" bij het formulier. Boek 16-18 na 14-16: dat mag.
4. Laat in de database (`reserveringen`) `gast_naam`, `gast_telefoon` en `gemaakt_door` zien, en de mail in `uitgaande_mail`.

## Wijzigingen na feedback

Datum: 2026-12-08.

- **Geen succesmelding meer na opslaan.** De gebruiker wil minder meldingen; na het opslaan zie je de reservering direct als groen blok in het rooster. Alleen de aanroep van `zetMelding()` is verwijderd, de redirect naar `bezetting.php?datum=..` is gelijk gebleven.
- **Foutmeldingen blijven.** Meldingen die de gebruiker nodig heeft om verder te komen blijven bij het veld staan (bijvoorbeeld 'Deze baan is al bezet', naam ontbreekt, ongeldig telefoonnummer, ongeldig tijdslot), net als de waarschuwing over kinderen op een baan zonder hekjes en de korte foutregel bovenaan het formulier.
- De knop 'Nieuwe reservering' op `bezetting.php` linkt naar deze pagina met `?datum=` en vult de datum voor.

### Aanpassing: alleen de velden van de gekozen soort klant (2026-12-08)

Bij "1. Wie is de klant?" zie je nu alleen de velden die bij je keuze horen:
- **Klant zonder account:** naam, telefoonnummer en e-mailadres.
- **Klant met account:** de klantkeuze en het optionele andere telefoonnummer.

Hoe het werkt: elk blok heeft `data-soort="gast"` of `data-soort="account"`. De server zet het `hidden`-attribuut op het blok dat niet gekozen is, zodat de pagina ook zonder JavaScript klopt. `js/medewerker_reservering.js` wisselt de blokken direct als je een andere keuze aanklikt. Het script staat in een apart bestand, want de Content-Security-Policy staat geen inline script toe. De validatie blijft op de server (`soort` bepaalt welke velden gecontroleerd worden).


### Aanpassing: gedeeld formulierdeel (reserveren en wijzigen)

Deel 2 ("Wanneer en waar": datum, tijd, baan, gasten, snackpakket, feest, opmerking) staat nu in `includes/medewerker_reservering_formulier.php` als functie `toonReserveringVelden($w, $fouten, $banen, $nieuw)`. `reservering_nieuw.php` en het wijzigformulier in `reserveringen.php` gebruiken dezelfde functie, zodat de velden maar op een plek staan. Met `$nieuw = true` is er de keuze "Automatisch" en "Alleen hekjes"; bij wijzigen kies je een vaste baan. Ook `gekozen()` verhuisde daarheen. Het gedrag van deze pagina is niet veranderd (alle tests slagen).


### Aanpassing: aparte controlepagina (2026-12-09)

Stap 3 "Controleren" stond eerst onder het formulier, met twee knoppen (*Controleren en prijs tonen* en *Bevestigen en opslaan*) en een verborgen opslagactie. Nu is het een aparte pagina, `reservering_nieuw_controleren.php`, met het concept in de sessie ertussen (zie de stappen hierboven). Voordelen: bij een herlaad of dubbele klik ontstaat geen tweede reservering, en "Terug en aanpassen" behoudt alle waarden. De regels (validatie, prijs, overlapcontrole, mail) zijn niet veranderd. De generieke sessiehelpers staan in `medewerker_functies.php` en worden ook door `klant_functies.php` gebruikt.
