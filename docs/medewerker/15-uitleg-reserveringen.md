# Uitleg: `reserveringen.php` (eis 12 en 13, en de link uit het rooster voor eis 14)

Eis 12: *"Als medewerker wil ik de details van een reservering kunnen inzien en aanpassen, zodat ik klanten kan helpen."*
Eis 13: *"Als medewerker wil ik reserveringen kunnen maken, wijzigen en annuleren. Het annuleren van een reservering betekent dat de reservering wel bewaard blijft, maar aangemerkt wordt als annulering. De baan komt weer beschikbaar voor anderen om te reserveren."*

(Maken gebeurt in `reservering_nieuw.php`, zie `14-uitleg-nieuwe-reservering.md`. Na het opslaan stuurt die pagina door naar het detail hier.)

| Bestand | Rol |
|---|---|
| `reserveringen.php` | De pagina: lijst, detail, wijzigen en annuleren |
| `includes/medewerker_functies.php` | Regels en SQL (onderaan, onder "Reserveringen bekijken, wijzigen en annuleren") |
| `includes/medewerker_reservering_formulier.php` | Gedeelde velden "Wanneer en waar" voor nieuw en wijzigen |
| `css/medewerker.css` | Onderaan: `.rl-...` (lijst) en `.rd-...` (detail) |
| `js/medewerker_reservering.js` | Hergebruikt: kinderpartij en vrijgezellenfeest sluiten elkaar uit |
| `tests/medewerker_test.php` | MW-72 t/m MW-82, UT-44 t/m UT-48 en DB-26 t/m DB-50 |

## De vier weergaven en hoe de pagina kiest

De pagina kijkt alleen naar de URL (GET):

| URL | Weergave |
|---|---|
| `reserveringen.php` | Lijst met filters |
| `reserveringen.php?id=5` | Detail van reservering 5 |
| `reserveringen.php?id=5&actie=wijzigen` | Wijzigformulier |
| `reserveringen.php?id=5&actie=annuleren` | Bevestigingsscherm |

Er is geen `id`? Dan de lijst. Is er een `id`, dan moet het een positief geheel getal zijn (`preg_match('/^[1-9][0-9]{0,9}$/')`) en moet de reservering bestaan. Anders komt er een nette 404 (`toonFoutpagina(404)`). Een onbekende `actie` is ook een 404. De formulieren posten naar dezelfde URL (`?id=5&actie=wijzigen`), dus een POST komt in dezelfde tak terecht als de GET.

## Lijst

- **Kaarten** onder elkaar (mobile first), op brede schermen twee naast elkaar. Elke kaart toont datum, tijd, status, klantnaam (met "zonder account" bij een gast), baan, personen, prijs, **telefoonnummer** en opties. Er is dus geen tabel die zijwaarts moet scrollen.
- **Status** staat als tekst in een badge (Actief, Geannuleerd) en de kaart heeft een kleur (groen of rood/grijs): de kleur is niet de enige aanwijzing. Geannuleerde reserveringen blijven in de lijst staan, alleen gemarkeerd.
- **Filters** (GET-formulier, dus als link te bewaren): zoeken, van en tot en met (datum) en status (Alle, Actief, Geannuleerd). Zonder filter zie je vandaag en later. Maak je "Van datum" leeg en klik je op Filter toepassen, dan zie je alles. `medewerkerNormaliseerFilter()` maakt van de GET-waarden een schoon filter (ongeldige datum of status valt weg), `medewerkerValideerFilter()` geeft een fout als de begindatum na de einddatum ligt.
- **Zoeken** (`medewerkerZoekReserveringen()`): op naam, e-mail en telefoonnummer, van het account of van de gast. De SQL wordt opgebouwd uit vaste stukjes met een `?` per waarde. De zoekterm gaat door `medewerkerLikeEscape()`: `%` en `_` zijn in LIKE jokertekens, daarom krijgen ze een escape-teken `|` (`LIKE ? ESCAPE '|'`). Zoeken op `%` vindt dus geen alles-rij. Bij telefoon worden spaties en haakjes uit de zoekterm gehaald, dus `06 1122` vindt `0611223344`.
- **Volgorde en pagina's:** op datum, starttijd en baan. 25 per pagina (`RESERVERINGEN_PER_PAGINA`), met Vorige en Volgende die het filter meenemen. `LIMIT` en `OFFSET` zijn gecaste gehele getallen die uit onze eigen berekening komen (niet uit de URL).

## Detail

Toont alles: klant (met account of zonder account, naam, telefoon, e-mail), datum, tijd en uren, baan (met "met hekjes"), gasten, opties, opmerking, prijs, status, wie de reservering maakte en wanneer, wanneer hij voor het laatst is gewijzigd en bij een annulering wanneer en door wie. `medewerkerReserveringOphalen()` haalt dat in een query op met `LEFT JOIN`s op `gebruikers` (klant, maker, annuleerder). Het telefoonnummer is het afwijkende nummer van de reservering, anders dat van het account (`COALESCE`). Het wachtwoord wordt nergens opgehaald.

De knoppen Wijzigen en Annuleren staan er alleen als `medewerkerMagBewerken()` true geeft: de reservering is **actief** en **nog niet begonnen**. Altijd aanwezig: naar de bezetting van die dag en terug naar de lijst.

## Wijzigen

Je kunt aanpassen: gasten, opties, opmerking, contactgegevens (gast: naam, telefoon, e-mail; account: alleen een afwijkend telefoonnummer, de klant zelf staat vast), en datum, tijd, uren en baan. De prijs wordt opnieuw berekend met `berekenPrijs()`: alleen de baanhuur telt, de opties kosten niets. Het feest-keuzegedrag (kinderpartij of vrijgezellenfeest, niet allebei) komt uit de bestaande code: JS in `js/medewerker_reservering.js` en de controle op de server in `medewerkerValideerReservering()` (sleutel `feest`).

```
GET ?id=5&actie=wijzigen  -> formulier met de huidige waarden
POST (met CSRF-token)
  |-- controleerCsrf()                       fout token -> 403
  |-- reservering bestaat?                   nee -> 404
  |-- medewerkerMagBewerken()?               nee -> detail met foutmelding, niets gewijzigd
  |-- medewerkerValideerContact() + medewerkerValideerReservering()
  |        fouten -> formulier opnieuw, fouten bij de velden, niets opgeslagen
  '-- medewerkerWijzigReservering()  (transactie)
        |-- baanrij vergrendelen (SELECT ... FOR UPDATE)
        |-- reservering lezen (FOR UPDATE) en nogmaals controleren of wijzigen mag
        |-- baan vrij? (medewerkerIsBaanVrij met $negeerId = deze reservering)
        |       nee -> terugdraaien, foutmelding bij Baan
        '-- UPDATE met nieuwe prijs, COMMIT  -> redirect naar het detail (PRG), geen melding
```

De kolom `gewijzigd` heeft `ON UPDATE CURRENT_TIMESTAMP`: de database zet het tijdstip zelf, daar hoeft geen PHP-code voor. (Verandert er niets aan de waarden, dan voert MariaDB geen update uit en blijft het tijdstip staan.)

Medewerkers hebben geen 24-uursgrens (die is alleen voor klanten, `klantMagWijzigen`), maar een reservering die al begonnen is, is niet meer te wijzigen en een nieuw tijdslot in het verleden wordt door `valideerTijdslot()` geweigerd.

### Waarom negeert de overlapcontrole de reservering zelf?

Reservering 5 staat op baan 4 van 16:00 tot 19:00. De medewerker schuift hem een uur op: 17:00 tot 20:00. Zonder `$negeerId` ziet de controle de bestaande reservering 16-19 (dat is hijzelf) en 17-20 overlapt daarmee: "bezet". Fout! Met `$negeerId = 5` wordt de eigen rij overgeslagen en is het slot vrij. Een echte andere reservering van 19:00 tot 20:00 op baan 4 blokkeert nog wel: die is niet de eigen rij. In de test: DB-36 (verschuiven over het eigen slot mag) en DB-34 (naar een bezet tijdstip mag niet).

Waarom de baanrij vergrendelen? Twee medewerkers kunnen tegelijk dezelfde baan kiezen. Met `FOR UPDATE` wacht de tweede tot de eerste klaar is en ziet dan pas de bijgewerkte reserveringen (zelfde uitleg als in `14-uitleg-nieuwe-reservering.md`).

## Annuleren

```
Detail -> [Annuleren] (GET ?id=5&actie=annuleren)
  -> bevestigingsscherm: samenvatting, [Ja, annuleren] en [Terug]
  [Terug]  -> detail, niets gewijzigd
  [Ja, annuleren] = POST met CSRF-token
        |-- controleerCsrf()  fout -> 403
        |-- medewerkerAnnuleerReservering()  (transactie)
        |     SELECT ... FOR UPDATE (rij vergrendelen)
        |     annuleerWaarden(): actief? nee -> null -> mislukt
        |     UPDATE ... SET status = 'geannuleerd', geannuleerd_op = NOW(), geannuleerd_door = <medewerker>
        |            WHERE id = ? AND status = 'actief'
        |     rowCount() = 1? ja -> COMMIT, nee -> terugdraaien
        '-- gelukt -> redirect naar detail (PRG), geen melding
            mislukt -> detail met foutmelding "al geannuleerd of begonnen"
```

De GET naar het bevestigingsscherm wijzigt niets: alleen de POST met token annuleert (een link kan zo nooit per ongeluk of via een andere site iets wijzigen). `annuleerWaarden()` is een pure functie die bepaalt welke waarden er komen (en `null` geeft bij een al geannuleerde reservering). Daarna kan een geannuleerde reservering niet meer geannuleerd of gewijzigd worden: de knoppen zijn weg en een nagemaakte POST krijgt een foutmelding.

### Waarom een status en geen DELETE?

- **Bewaren van gegevens.** De eis zegt het zelf: de reservering blijft bewaard. Met `DELETE` is hij weg. De bewaartermijn voor reserveringen is 7 jaar (fiscale bewaarplicht, `BEWAAR_BOEKHOUD_JAREN`; zie ook hoofdstuk 12.3 van `04-ontwerp-individueel.md`). Het is ook zichtbaar wie wanneer heeft geannuleerd.
- **Games en scores blijven kloppen.** De tabellen `spelers` en `games` verwijzen naar `reserveringen` en zouden met een DELETE meeverdwijnen (`ON DELETE CASCADE`).
- **Geen tweede bron van waarheid.** Elke beschikbaarheidscontrole kijkt alleen naar `status = 'actief'` (`medewerkerActieve()`). Daardoor is de baan na het annuleren vanzelf weer vrij: er hoeft niets "vrijgegeven" te worden. In de test: UT-44 (baan weer vrij) en DB-27 (opnieuw boeken kan).

## Beveiliging

- **Rolcontrole:** `beveiligPagina($pdo, 'medewerker')`: niet ingelogd gaat naar inloggen, een klant krijgt 403, medewerker en beheerder mogen.
- **CSRF:** elke POST (wijzigen en annuleren) begint met `controleerCsrf()`; de formulieren bevatten `csrfVeld()`.
- **Alleen POST wijzigt.** Elke GET (lijst, detail, formulier, bevestigingsscherm) leest alleen.
- **Prepared statements:** alle SQL met `?`. De filter-SQL is opgebouwd uit vaste stukjes, de waarden gaan apart mee.
- **XSS:** alle uitvoer met `e()`: ook namen, opmerking en de zoekterm in het zoekveld.
- **Id altijd casten:** het id moet door de regex en wordt `(int)`; `abc`, `0`, `-1` en `id[]=1` geven 404.
- **LIKE-escape:** `%` en `_` in de zoekterm zijn gewone tekens.
- **Klant uit de database:** bij wijzigen komt `klant_id` nooit uit het formulier, je kunt een reservering dus niet op een andere klant zetten.

## Bij welke testcases uit `06-testplan.md` hoort dit

TC-18 (lijst en filters), TC-19 (details), TC-20 (wijzigen opties en opmerking), TC-21 (gasten wijzigen), TC-22 (XSS), TC-23 (contactgegevens wijzigen), TC-37 (geen 24-uursgrens), TC-38 en TC-39 (verplaatsen en bezet tijdstip, via Wijzigen), TC-40 (annuleren), TC-41 en TC-42 (geannuleerd of verleden niet wijzigbaar), TC-43 (CSRF), TC-44 (SQL-injectie in zoekterm en id), TC-45 (klant krijgt 403), TC-46 (404 bij onbekend of ongeldig id), TC-47 (GET wijzigt niets). Unittests: UT-44 t/m UT-48 en MW-72 t/m MW-82, DB-26 t/m DB-50.

Afwijkingen van het testplan (ontwerpkeuzes, de testcases zelf zijn niet aangepast):
- **Geen succesmeldingen** (TC-20 noemt er een): na opslaan of annuleren sta je op het detail en zie je daar het resultaat. Foutmeldingen blijven.
- **Geen knop "Verplaatsen"** (TC-38): verplaatsen is Wijzigen van datum, tijd of baan, in een formulier.
- **Geen uitgeschakelde velden** (TC-41): bij een geannuleerde of begonnen reservering is er geen formulier en geen knop; een nagemaakte POST krijgt een foutmelding.
- **`filterReserveringen()` (UT-48)** is er niet als losse functie: het filteren gebeurt in SQL (anders kan de paginering niet werken). UT-48 test daarom `medewerkerZoekReserveringen()` met de database, plus de pure `medewerkerNormaliseerFilter()`.
- **TC-46 "zonder id"** geeft bij ons de lijst (dat is de hoofdweergave), geen 404. Onbekende of ongeldige id's geven wel 404.
- Telefoon zonder e-mail (TC-23 stap 2): bij een gast is alleen het telefoonnummer verplicht, e-mail niet.

## Demo-aanwijzing

1. Log in als medewerker (zie README voor de testaccounts) en open **Reserveringen**: lijst vanaf vandaag, kaart van Jeroen met telefoonnummer.
2. Kies status **Geannuleerd**: Sanne's reservering, grijs met een rode badge. Zoek op `Jeroen` en op een deel van het nummer.
3. Open Jeroen (Details). Klik **Wijzigen**, zet volwassenen op 9: foutmelding bij het veld. Zet een tijdstip op een bezette baan: "al bezet". Schuif hem een uur op: dat lukt (eigen slot wordt genegeerd) en de prijs verandert.
4. Klik **Annuleren**, eerst **Terug**, daarna **Ja, annuleren**. Het detail toont Geannuleerd, wanneer en door wie; de knoppen zijn weg.
5. Open de **Bezetting** van die dag: het uur is weer "Vrij" en je kunt opnieuw boeken. Laat in de database zien dat de rij nog bestaat (`SELECT id, status, geannuleerd_op FROM reserveringen`).
6. Typ `reserveringen.php?id=9999` en `?id=abc`: 404. Laat dezelfde pagina als klant zien: 403.
