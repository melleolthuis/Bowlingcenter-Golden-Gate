# 04 - Individueel ontwerp (Student C, Medewerker)

Dit document bevat het functioneel en technisch ontwerp voor de eisen 11 t/m 15, de onderbouwing van de haalbaarheid, en de beantwoording van de privacy- en securityvragen (AVG en OWASP Top 10).

**Status van de code bij het schrijven.** De basis (door een ander gebouwd) bevat `bowling.sql`, `includes/` (config, regels, functies, auth, db, start, header, footer, menu, cookiebanner), `css/style.css`, `js/`, `tests/` en de gemeenschappelijke pagina's, waaronder `inloggen.php` en `uitloggen.php` (F-11 is daarmee in de basis aanwezig; getest wordt in TC-01 t/m TC-11). De medewerkerspagina's `bezetting.php`, `reserveringen.php` en `reservering_nieuw.php` zijn **stubs** die alleen `beveiligPagina($pdo, 'medewerker')` aanroepen; `includes/medewerker_functies.php` en `css/medewerker.css` zijn leeg. Alles wat hieronder over deze drie pagina's en de detailweergave staat is **ontwerp**, geen gerealiseerde functionaliteit. Wat al bestaat is expliciet benoemd (functienamen uit `includes/`).

## 1. Overzicht schematechnieken

| Onderdeel | Techniek | Paragraaf |
|-----------|----------|-----------|
| Gegevens | ERD (Mermaid `erDiagram`) + normalisatie | 2 |
| Gebruikersinterface | Usecasediagram (Mermaid flowchart) | 3 |
| Gebruikersinterface | Wireframes (ASCII), mobiel en breed | 4 |
| Programmalogica | Flowcharts/activiteitendiagrammen (Mermaid) voor reservering maken, annuleren, beschikbaarheid | 5 en 6 |
| Gedrag in de tijd | Sequencediagram inloggen | 7 |
| Toegang | Rechtenmatrix | 8 |

## 2. Gegevens

### 2.1 ERD

De structuur komt uit `bowling.sql`. De medewerker gebruikt vooral `gebruikers`, `banen` en `reserveringen`; `spelers`, `games` en `scores` zijn van Student B maar hangen aan een reservering en moeten dus intact blijven (daarom wordt een reservering nooit verwijderd).

```mermaid
erDiagram
    GEBRUIKERS ||--o{ RESERVERINGEN : "klant_id (optioneel)"
    GEBRUIKERS ||--o{ RESERVERINGEN : "gemaakt_door"
    GEBRUIKERS ||--o{ RESERVERINGEN : "geannuleerd_door"
    BANEN ||--o{ RESERVERINGEN : "baan_id"
    RESERVERINGEN ||--o{ SPELERS : "reservering_id"
    RESERVERINGEN ||--o{ GAMES : "reservering_id"
    GAMES ||--o{ SCORES : "game_id"
    SPELERS ||--o{ SCORES : "speler_id"

    GEBRUIKERS {
        int id PK
        varchar voornaam
        varchar achternaam
        varchar email UK
        varchar telefoon
        varchar wachtwoord "bcrypt hash"
        enum rol "klant, medewerker, beheerder"
        tinyint mislukte_pogingen
        datetime geblokkeerd_tot
    }
    BANEN {
        int id PK
        tinyint nummer UK
        tinyint hekjes
    }
    RESERVERINGEN {
        int id PK
        int klant_id FK "NULL = gast zonder account"
        varchar gast_naam
        varchar gast_email
        varchar gast_telefoon
        int baan_id FK
        date datum
        tinyint start_uur "14 tot 23"
        tinyint uren "1 tot 4"
        tinyint volwassenen
        tinyint kinderen
        enum snackpakket "geen, basis, luxe"
        tinyint kinderpartij
        tinyint vrijgezellenfeest
        varchar opmerking
        decimal prijs
        enum status "actief, geannuleerd"
        datetime geannuleerd_op
        int geannuleerd_door FK
        int gemaakt_door FK
    }
    SPELERS {
        int id PK
        int reservering_id FK
        varchar naam
    }
    GAMES {
        int id PK
        int reservering_id FK
        tinyint volgnummer
    }
    SCORES {
        int game_id PK
        int speler_id PK
        smallint punten
    }
```

Opmerkingen bij het model:

- `status` en `geannuleerd_op/_door` leggen vast dat een reservering is geannuleerd zonder de rij te verwijderen (eis 13). De baan komt weer vrij doordat alle beschikbaarheidsvragen alleen `status = 'actief'` meetellen.
- `klant_id` is NULL voor een klant zonder account; dan staan de contactgegevens in `gast_*`. Een reservering heeft dus een klant: een account of een gast. Na het verwijderen van een account (`mijn_account.php`) is `klant_id` NULL en zijn ook de `gast_*`-velden leeg: dat is bewust een geanonimiseerde reservering, en de medewerkersschermen moeten dit tonen als 'verwijderd account' en niet als fout.
- `gemaakt_door` laat zien of een medewerker of de klant zelf de reservering invoerde.
- Op `(datum, baan_id, status)` staat een index (`idx_dag_baan`) die precies de vraag "wat is er op deze dag op deze baan?" ondersteunt.

### 2.2 Normalisatie van `reserveringen`

| Vorm | Eis | Toepassing op `reserveringen` |
|------|-----|-------------------------------|
| 1NF | Atomaire waarden, geen herhalende groepen | Elke kolom bevat een waarde. Spelers staan niet als lijst in de reservering maar in `spelers` (1:N). Datum en start_uur zijn losse kolommen; de eindtijd wordt niet opgeslagen. |
| 2NF | Geen afhankelijkheid van een deel van een samengestelde sleutel | De sleutel is een enkele kolom (`id`), dus partiele afhankelijkheid kan niet voorkomen. |
| 3NF | Geen afhankelijkheid tussen niet-sleutelkolommen | Banen: alleen `baan_id` staat in de reservering, het nummer en de hekjes staan in `banen`. Account: alleen `klant_id`; naam, e-mail en telefoon van een klant met account komen uit `gebruikers` en worden niet gekopieerd. |

Bewuste afwijkingen (ontwerpkeuzes):

1. **`prijs` is afgeleid** van datum, start_uur en uren (`berekenPrijs()`). Hij wordt toch opgeslagen, omdat de prijs op het moment van boeken moet vastliggen (tarieven kunnen later veranderen) en een medewerker de prijs aan de telefoon moet noemen. De berekening staat op een plek (`berekenPrijs()`), en wordt bij elk wijzigen van het tijdslot of de uren opnieuw uitgevoerd.
2. **`gast_naam`, `gast_email`, `gast_telefoon`** beschrijven een persoon zonder eigen entiteit. Strikt 3NF zou een aparte tabel `gasten` vragen. Gekozen is voor kolommen in `reserveringen`, omdat een gast alleen bij die ene reservering hoort, er geen inlog is en dit de invoer door de medewerker eenvoudig houdt. Nadeel: dezelfde gast kan bij meerdere reserveringen herhaald staan. Voor de omvang van dit bedrijf acceptabel.
3. `volwassenen` en `kinderen` zijn gescheiden kolommen, omdat de capaciteitsregel op beide afzonderlijk werkt (8, of 6 + 4).

### 2.3 Afbakening eisen 12, 13 en 15

```mermaid
flowchart LR
    N["F-15 Nieuwe reservering<br/>reservering_nieuw.php"] -->|"INSERT status actief"| R[("reserveringen")]
    D["F-12 Details aanpassen<br/>reserveringen.php?id="] -->|"UPDATE gasten, opties, opmerking, contact"| R
    V["F-13 Verplaatsen<br/>reserveringen.php?id="] -->|"UPDATE datum, start_uur, uren, baan_id"| R
    A["F-13 Annuleren<br/>reserveringen.php?id="] -->|"UPDATE status geannuleerd"| R
```

Alle vier de acties gebruiken dezelfde controlefuncties. Wat verschilt is de bewerking op de database (INSERT of UPDATE) en welke velden aanpasbaar zijn.

## 3. Gebruikersinterface: usecasediagram

```mermaid
flowchart LR
    M(["Medewerker"])
    B(["Beheerder"])
    K(["Klant"])
    subgraph Systeem["Reserveringssysteem Golden Gate"]
        U11("F-11 Inloggen")
        U14a("F-14 Bezetting dag bekijken")
        U14b("F-14 Beschikbare banen op moment")
        U14c("F-14 Reserveringen filteren")
        U12("F-12 Details inzien en aanpassen")
        U13a("F-13 Reservering verplaatsen")
        U13b("F-13 Reservering annuleren")
        U15("F-15 Reservering aanmaken")
        UC("Controleer regels<br/>gasten, tijden, overlap, prijs")
    end
    M --> U11
    M --> U14a
    M --> U14b
    M --> U14c
    M --> U12
    M --> U13a
    M --> U13b
    M --> U15
    B -->|"mag alles van medewerker"| U11
    K -.->|"klant belt of komt langs"| M
    U15 -.->|include| UC
    U13a -.->|include| UC
    U12 -.->|include| UC
```

De klant heeft zelf geen toegang tot deze functies. Een telefonische klant of iemand aan de balie is de aanleiding; de medewerker voert de handeling uit.

## 4. Gebruikersinterface: wireframes

Stijl: kop met logo en menu, kaarten met afgeronde hoeken, een donkere samenvattingsbalk onderaan met de belangrijkste cijfers, rode primaire knoppen, gele accenten, crème achtergrond, grijs voor secundair. Lettertype Arial 12 pt. De wireframes zijn bewust grof: indeling en inhoud, geen kleuren.

Legenda: `[ ]` knop of invoerveld, `(o)` gekozen keuzerondje, `[x]` aangevinkt, `███` bezet, `...` vrij, `###` donkere samenvattingsbalk.

### 4.1 Bezetting (dagoverzicht), mobiel (360 px)

```
+----------------------------------+
| (logo) Golden Gate        [menu] |
+----------------------------------+
| Bezetting                        |
| [<]   ma 14 dec 2026   [>]       |
| Datum: [2026-12-14]  [Toon]      |
+----------------------------------+
| ##############################   |
| # Bezetting 25%                #  |
| # Vrij om 18:00: 6 van 8 banen #  |
| ##############################   |
+----------------------------------+
| Vrije banen op:  [18:00 v] [Zoek]|
|  1  2  3  5  7*  8*   (* hekjes)|
+----------------------------------+
|        14 15 16 17 18 19 20 21   |  <- rooster scrolt
|  B1    .. ███ ███ .. .. .. .. .. |     binnen het kader
|  B2    .. ███ .. .. .. .. .. .. |     (baankolom blijft staan)
|  B3    .. .. .. .. ███ ███ .. .. |
|  B4    .. ███ ███ ███ .. .. .. ..|
|  B5    .. .. .. .. .. .. .. ..   |
|  B6    .. .. .. .. .. .. .. ..   |
|  B7*   .. .. .. .. .. .. .. ..   |
|  B8*   .. .. .. .. .. .. .. ..   |
+----------------------------------+
| Tik op een bezette cel: details  |
| Tik op een vrije cel: [Nieuw]    |
+----------------------------------+
| [ + Nieuwe reservering ]         |
+----------------------------------+
```

### 4.2 Bezetting, breed (tablet en laptop)

```
+--------------------------------------------------------------------------------+
| (logo) Golden Gate   Bezetting | Reserveringen | Nieuwe reservering   [Uitloggen]|
+--------------------------------------------------------------------------------+
| Bezetting   [<] maandag 14 december 2026 [>]   Datum [........] [Toon]         |
+--------------------------------------------------------------------------------+
| ############################################################################## |
| # Bezetting 25%     |  Actieve reserveringen 4  |  Annuleringen 1  |  Open 14-22 #|
| ############################################################################## |
+---------------------------------------------+----------------------------------+
|        14  15  16  17  18  19  20  21       | Vrije banen op [18:00 v] [Zoek]  |
| Baan 1 ..  ███ ███ ..  ..  ..  ..  ..       |  Baan 1, 2, 3, 5, 6, 7*, 8*      |
| Baan 2 ..  ███ ..  ..  ..  ..  ..  ..       |  (6 van 8 vrij)                  |
| Baan 3 ..  ..  ..  ..  ███ ███ ..  ..       |                                  |
| Baan 4 ..  ███ ███ ███ ..  ..  ..  ..       | Geselecteerd: Jeroen Mulder      |
| Baan 5 ..  ..  ..  ..  ..  ..  ..  ..       | baan 4, 16:00-19:00, 5 volw.     |
| Baan 6 ..  ..  ..  ..  ..  ..  ..  ..       | [Details openen]                 |
| Baan 7*..  ..  ..  ..  ..  ..  ..  ..       |                                  |
| Baan 8*..  ..  ..  ..  ..  ..  ..  ..       | [ + Nieuwe reservering ]         |
+---------------------------------------------+----------------------------------+
```

Ontwerpkeuzes: een bezette cel bevat de achternaam (op mobiel alleen een kleur en markering); geannuleerde reserveringen staan niet in het rooster; in het weekend loopt de uurkolom tot 23 en zijn de uren vanaf 22 als magic bowlen gemarkeerd. De pagina zelf scrolt nooit horizontaal.

### 4.3 Reserveringenlijst met filters

Mobiel (kaarten onder elkaar):

```
+----------------------------------+
| Reserveringen                    |
| Zoek:  [naam, e-mail, telefoon ] |
| Datum: [van .......] [tot .......]|
| Status:(o) Actief ( ) Geannuleerd|
|        ( ) Alle                  |
| [Filter toepassen] [Wissen]      |
+----------------------------------+
| ma 14 dec  16:00-19:00  Baan 4   |
| Jeroen Mulder (gast)             |
| 5 volw.   EUR 84,00   [actief]   |
| [Details]                        |
+----------------------------------+
| ma 14 dec  15:00-16:00  Baan 2   |
| Kees de Boer                     |
| 8 volw.   EUR 24,00   [actief]   |
| [Details]                        |
+----------------------------------+
| 3 resultaten                     |
+----------------------------------+
```

Breed (tabel):

```
Zoek [............]  Van [.........] Tot [.........]  Status [Actief v] [Filter] [Wissen]
+------------+-------+------+------------------+--------+-----------+----------+---------+
| Datum      | Tijd  | Baan | Klant            | Gasten | Prijs     | Status   |         |
+------------+-------+------+------------------+--------+-----------+----------+---------+
| ma 14-12   | 15-16 | 2    | Kees de Boer     | 8+0    | EUR 24,00 | actief   |[Details]|
| ma 14-12   | 16-19 | 4    | Jeroen Mulder *  | 5+0    | EUR 72,00 | actief   |[Details]|
| ma 21-12   | 14-16 | 5    | Sanne Visser     | 3+2    | EUR 48,00 | annulering|[Details]|
+------------+-------+------+------------------+--------+-----------+----------+---------+
* = klant zonder account
```

### 4.4 Reserveringsdetail, wijzigen en annuleren

Mobiel:

```
+----------------------------------+
| [<] Reservering #5               |
| Status: [actief]                 |
+----------------------------------+
| Klant                            |
| Jeroen Mulder (zonder account)   |
| 0611223344  jeroen@example.com   |
+----------------------------------+
| Planning                         |
| ma 14 dec 2026                   |
| 16:00-19:00 (3 uur)  Baan 4      |
| [ Verplaatsen ]                  |
+----------------------------------+
| Gegevens aanpassen               |
| Volwassenen [5]   Kinderen [0]   |
| Snackpakket (o) geen ( ) basis   |
|             ( ) luxe             |
| [ ] Kinderpartij                 |
| [ ] Vrijgezellenfeest            |
| Opmerking [Telefonisch gereserv.]|
| [ Opslaan ]                      |
+----------------------------------+
| ##############################   |
| # Totaal EUR 72,00             # |
| # Gemaakt door Femke, 08-12    # |
| ##############################   |
+----------------------------------+
| [ Reservering annuleren ] (rood) |
+----------------------------------+
```

Annuleren, bevestigingsstap (tweede scherm of dialoog zonder JavaScript):

```
+----------------------------------+
| Weet je zeker dat je deze        |
| reservering wilt annuleren?      |
| ma 14 dec, 16:00-19:00, baan 4   |
| De gegevens blijven bewaard als  |
| annulering. De baan wordt vrij.  |
| [ Ja, annuleren ]  [ Terug ]     |
+----------------------------------+
```

Breed: dezelfde onderdelen in twee kolommen: links Klant en Gegevens aanpassen, rechts Planning, samenvattingsbalk en de annuleerknop. Bij een geannuleerde reservering of een reservering in het verleden zijn de invoervelden uitgeschakeld en staat er een melding met de reden.

### 4.5 Nieuwe reservering namens klant

Mobiel:

```
+----------------------------------+
| Nieuwe reservering               |
+----------------------------------+
| 1. Klant                         |
| (o) Klant met account            |
|     Zoek e-mail of naam [anouk ] |
|     > Anouk Jansen (anouk@...)   |
| ( ) Klant zonder account         |
|     Naam [................]      |
|     Telefoon [..........]        |
|     E-mail   [..........]        |
|     (telefoon of e-mail verplicht)|
+----------------------------------+
| 2. Tijdslot                      |
| Datum [2026-12-19]               |
| Starttijd [18:00 v]  Uren [2 v]  |
| Baan [Baan 3 v]  (alleen vrije)  |
| ! Magic bowlen vanaf 22:00       |
+----------------------------------+
| 3. Gasten                        |
| Volwassenen [6]  Kinderen [0]    |
+----------------------------------+
| 4. Extra opties                  |
| (o) Geen ( ) Snack basis ( ) luxe|
| [ ] Kinderpartij [ ] Vrijgezellen|
| Opmerking [.................]    |
+----------------------------------+
| ##############################   |
| # za 19 dec, 18:00-20:00       # |
| # 2 x EUR 33,50                # |
| # Totaal EUR 67,00             # |
| ##############################   |
| [ Reservering opslaan ]          |
+----------------------------------+
```

Breed: stap 1 en 2 naast elkaar, stap 3 en 4 daaronder, de samenvattingsbalk onderaan over de volle breedte. De prijsregel in de balk is een weergave van het resultaat van `berekenPrijs()`; de server rekent bij opslaan altijd zelf opnieuw. Of de lijst "alleen vrije banen" bij het openen van het formulier al gevuld is, hangt af van de gekozen datum en tijd (bij eerste weergave worden alle banen getoond en bij opslaan gecontroleerd).

## 5. Programmalogica: reservering maken en controleren

De volgorde is zo gekozen dat de goedkope controles (zonder database) eerst gaan en de duurste (transactie met vergrendeling) laatst.

```mermaid
flowchart TD
    S(["Medewerker verstuurt formulier"]) --> A{"Ingelogd als medewerker of beheerder?"}
    A -->|nee| A1["403 of naar inloggen"]
    A -->|ja| B{"Geldig CSRF-token?"}
    B -->|nee| B1["403 foutpagina"]
    B -->|ja| C["Invoer inlezen en trimmen"]
    C --> D{"Klant gekozen of gastgegevens compleet?"}
    D -->|nee| Z["Terug naar formulier met veldfouten"]
    D -->|ja| E{"valideerGasten: 8 volw. of 6 + 4 kinderen?"}
    E -->|nee| Z
    E -->|ja| F{"valideerTijdslot: datum, uren, openingstijden?"}
    F -->|nee| Z
    F -->|ja| G{"Snackpakket, baan en opties bestaan?"}
    G -->|nee| Z
    G -->|ja| H["BEGIN transactie"]
    H --> I["SELECT baanrij FOR UPDATE: vergrendel de baan"]
    I --> J{"Actieve reservering op baan en datum die overlapt?<br/>start kleiner dan nieuw einde en einde groter dan nieuwe start"}
    J -->|ja| K["ROLLBACK"]
    K --> Z2["Melding: baan al gereserveerd, toon vrije banen"]
    J -->|nee| L["Prijs berekenen met berekenPrijs"]
    L --> M["INSERT reservering: status actief, gemaakt_door"]
    M --> N["COMMIT"]
    N --> O["Melding met prijs, redirect naar detailpagina"]
```

Toelichting:

- **Capaciteit** (`valideerGasten`): 1 tot 8 volwassenen zonder kinderen; met kinderen maximaal 6 volwassenen en 4 kinderen (UT-08 t/m UT-13).
- **Openingstijden** (`valideerTijdslot`): start vanaf 14:00, eind uiterlijk 22:00 (ma-do) of 24:00 (vr-zo), 1 tot 4 uur, niet in het verleden, maximaal 6 maanden vooruit (UT-14 t/m UT-22). Beperking in de bestaande functie: voor vandaag is een starttijd die al is begonnen niet toegestaan (UT-22). Een klant die nu binnenloopt boekt dus vanaf het eerstvolgende hele uur. Ontwerpkeuze: geen uitzondering voor medewerkers.
- **Overlap** (`tijdenOverlappen`): eindtijd is exclusief, 14-16 en 16-18 botsen niet (UT-23 t/m UT-26). In SQL: `start_uur < :nieuw_eind AND (start_uur + uren) > :nieuw_start`, op dezelfde baan, dezelfde datum, `status = 'actief'`.
- **Transactie met `SELECT ... FOR UPDATE`.** Alleen controleren en dan inserten laat een gat: twee medewerkers kunnen beiden "vrij" zien en beiden inserten. Voorgesteld wordt de rij van de baan (`SELECT id FROM banen WHERE id = ? FOR UPDATE`) te vergrendelen. Daardoor wachten gelijktijdige boekingen op dezelfde baan op elkaar; de tweede ziet na de commit de eerste reservering en wordt geweigerd. Een rij vergrendelen is betrouwbaarder dan een bereik in `reserveringen` vergrendelen, omdat er dan geen gap-locks van de isolatielaag nodig zijn. Hiervoor is InnoDB vereist (staat in `bowling.sql`). Een unieke index kan dit niet volledig afdekken omdat het om overlappende bereiken gaat, niet om gelijke waarden.
- **Prijs** (`berekenPrijs`): elk uur apart, zodat een reservering over 18:00 heen twee tarieven bevat (UT-01 t/m UT-05).

### Verplaatsen (F-13) en gegevens aanpassen (F-12)

Dezelfde flow, met drie verschillen: (1) de reservering moet bestaan, actief zijn en in de toekomst liggen; (2) bij de overlapcontrole wordt de eigen reservering uitgesloten (`AND id <> :id`); (3) het resultaat is een UPDATE en de prijs wordt opnieuw berekend. Bij F-12 (alleen gasten, opties, opmerking, contactgegevens) vervalt het vergrendelen van de baan, omdat het tijdslot niet verandert.

## 6. Programmalogica: annuleren en beschikbaarheid

### 6.1 Annuleren

```mermaid
flowchart TD
    S(["Medewerker klikt Reservering annuleren"]) --> T["Bevestigingsscherm met samenvatting"]
    T -->|"Terug"| T1["Terug naar detailpagina, niets gewijzigd"]
    T -->|"Ja, annuleren: POST met CSRF-token"| B{"Geldig CSRF-token en rol medewerker?"}
    B -->|nee| B1["403 foutpagina"]
    B -->|ja| C{"Reservering bestaat?"}
    C -->|nee| C1["404 foutpagina"]
    C -->|ja| D{"Status is actief en starttijd ligt in de toekomst?"}
    D -->|nee| D1["Melding: al geannuleerd of verleden, niets gewijzigd"]
    D -->|ja| E["BEGIN transactie"]
    E --> F["UPDATE reserveringen SET status geannuleerd,<br/>geannuleerd_op NOW, geannuleerd_door medewerker<br/>WHERE id en status actief"]
    F --> G{"Een rij gewijzigd?"}
    G -->|nee| G1["ROLLBACK, melding: al geannuleerd"]
    G -->|ja| H["COMMIT"]
    H --> I["Melding: geannuleerd, baan weer beschikbaar"]
```

De voorwaarde `WHERE ... AND status = 'actief'` in de UPDATE vangt gelijktijdig annuleren op: de tweede UPDATE wijzigt geen rij. De baan is daarna beschikbaar omdat `status = 'actief'` in elke beschikbaarheidsvraag staat. Er is geen aparte "baan vrijgeven"-handeling nodig, dat is bewust: er is geen tweede bron van waarheid die uit de pas kan lopen.

Reden voor "alleen toekomst" (ontwerpkeuze): annuleren van een reservering in het verleden zou de bezettingsgegevens en eventuele games en scores van Student B vervalsen.

### 6.2 Beschikbaarheid bepalen

Voorgestelde functie (nog niet gebouwd): `beschikbareBanen(array $banen, array $reserveringen, string $datum, int $startUur, int $uren): array`. De functie is puur: de pagina haalt de actieve reserveringen van die dag op met een prepared statement en geeft ze mee; zo is ze zonder database te testen (UT-34 t/m UT-37).

```mermaid
flowchart TD
    S(["Invoer: datum, startuur, aantal uren"]) --> V{"valideerTijdslot: open op dat moment?"}
    V -->|nee| V1["Geen banen beschikbaar, toon reden"]
    V -->|ja| Q["Haal actieve reserveringen van die datum op: baan_id, start_uur, uren"]
    Q --> L["Neem alle 8 banen als beschikbaar"]
    L --> R{"Volgende reservering"}
    R -->|"nog een"| O{"tijdenOverlappen met gevraagd slot?"}
    O -->|ja| X["Haal baan uit de lijst"]
    O -->|nee| R
    X --> R
    R -->|"geen meer"| U["Geef overgebleven banen terug, hekjes aangeven"]
```

Bezettingsgraad (voorgesteld `bezettingsgraad(array $reserveringen, string $datum): float`):

bezette baanuren = som over actieve reserveringen van `uren` (binnen de openingsuren van die dag); beschikbare baanuren = `AANTAL_BANEN` x (`sluitUur(datum)` - `OPEN_UUR`). Percentage = bezet / beschikbaar x 100, afgerond op een heel getal. Voorbeeld: maandag = 8 x 8 = 64 baanuren; zaterdag = 8 x 10 = 80 (UT-40 t/m UT-43). Geannuleerde reserveringen tellen niet mee.

## 7. Inloggen: sequencediagram

De functies `logIn()`, `startSessie()`, `beveiligPagina()` en `rolToegestaan()` staan al in `includes/auth.php` en `includes/regels.php`. `inloggen.php` bestaat in de basis en volgt dit verloop: CSRF-controle, `logIn()`, daarna redirect naar de gevraagde pagina, of voor een medewerker zonder doel naar `bezetting.php` (voor de beheerder naar `contactberichten.php`). Uitloggen gaat via `uitloggen.php` en is alleen een POST met CSRF-token.

```mermaid
sequenceDiagram
    actor M as Medewerker
    participant P as inloggen.php
    participant A as auth.php logIn
    participant DB as Database
    M->>P: GET inloggen.php
    P-->>M: formulier met CSRF-token
    M->>P: POST e-mail, wachtwoord, token
    P->>P: controleerCsrf
    P->>A: logIn(pdo, e-mail, wachtwoord)
    A->>DB: SELECT hash, rol, pogingen, geblokkeerd_tot WHERE email = ?
    DB-->>A: rij of niets
    alt onbekend e-mail of fout wachtwoord
        A->>A: password_verify faalt
        A->>DB: UPDATE mislukte_pogingen, mogelijk geblokkeerd_tot
        A-->>P: status fout of geblokkeerd
        P-->>M: algemene foutmelding
    else geblokkeerd
        A-->>P: status geblokkeerd met minuten
        P-->>M: melding met resterende minuten
    else juist
        A->>DB: UPDATE pogingen terug naar 0
        A->>A: session_regenerate_id(true) en sessie vullen
        A-->>P: status ok met rol
        P-->>M: redirect naar terug-pagina of bezetting.php
    end
    M->>P: volgende verzoeken met sessiecookie
    P->>A: beveiligPagina(pdo, medewerker)
    A->>DB: SELECT gebruiker WHERE id uit sessie
    A-->>M: pagina, of 403 bij verkeerde rol
```

Wat de bestaande code al doet: bcrypt via `password_verify`, gelijke rekentijd bij onbekend e-mailadres, blokkade na 5 pogingen voor 10 minuten, nieuwe sessie-id na inloggen, sessiecookie `HttpOnly` en `SameSite=Lax`, rol altijd opnieuw uit de database (niet uit de sessie), open-redirect-bescherming (`veiligeTerugUrl`).

## 8. Rechtenmatrix

Toelichting: Ja = toegestaan, Nee = geweigerd (403 of naar inloggen), (eigen) = alleen eigen gegevens. De klantkolommen zijn indicatief, die horen bij Student A.

| Functie | Niet ingelogd | Klant | Medewerker | Beheerder |
|---------|---------------|-------|------------|-----------|
| Homepage, contactformulier, privacystatement | Ja | Ja | Ja | Ja |
| Registreren, inloggen | Ja | Ja | Ja | Ja |
| Eigen reserveringen beheren (eis 1-5) | Nee | Ja (eigen) | Nee | Nee |
| F-14 Bezetting en beschikbare banen bekijken | Nee | Nee | Ja | Ja |
| F-14 Reserveringenlijst met filters | Nee | Nee | Ja | Ja |
| F-12 Details van elke reservering inzien | Nee | Nee (alleen eigen via klantpagina) | Ja | Ja |
| F-12 Gegevens aanpassen | Nee | Nee (alleen eigen, 24-uurgrens) | Ja, zonder 24-uurgrens | Ja |
| F-13 Verplaatsen | Nee | Nee (alleen eigen) | Ja | Ja |
| F-13 Annuleren | Nee | Nee (alleen eigen, 24-uurgrens) | Ja | Ja |
| F-15 Reservering aanmaken namens klant | Nee | Nee | Ja | Ja |
| Games en scores (eis 6-10) | Nee | Ja (eigen) | Ja | Ja |
| Contactberichten lezen | Nee | Nee | Nee | Ja |

Het afdwingen gebeurt op de server, op elke pagina: `beveiligPagina($pdo, 'medewerker')`. Het menu (`includes/menu.php`) verbergt links, maar is geen beveiliging.

## 9. Foutafhandeling

| Situatie | Gedrag | Technisch |
|----------|--------|-----------|
| Validatiefout in formulier | Formulier terug met ingevulde waarden en melding per veld (`veldFout()`), HTTP 200 | `valideerGasten`, `valideerTijdslot` geven array met fouten |
| Baan al bezet | Formulier terug met melding en vrije alternatieven | Overlapcontrole in transactie, ROLLBACK |
| Geen rechten | Foutpagina 403 zonder details | `toonFoutpagina(403)` |
| Niet ingelogd | Redirect naar inloggen, melding "Log eerst in" | `beveiligPagina()` |
| Reservering niet gevonden of id ongeldig | Foutpagina 404 | `filter_var` of `ctype_digit` op id, daarna query |
| CSRF-token ontbreekt of fout | Foutpagina 403 | `controleerCsrf()` |
| Database- of onverwachte fout | Foutpagina 500 zonder details; details in serverlog | `set_exception_handler` in `includes/start.php`, `display_errors` uit |
| Dubbel verzenden van formulier | Tweede poging krijgt melding (conflict of al verwerkt), geen dubbele rij | Transactie en Post/Redirect/Get |
| Sessie verlopen | Naar inloggen, ingevoerde formuliergegevens gaan verloren (genoteerd als beperking) | Sessiecontrole |

## 10. Kleurenschema en lettertype

Kleuren afgeleid van het logo en de bestaande stijl (rood, geel, wit, grijs plus crème). De waarden staan als CSS-variabelen in `css/style.css` (basis): `--rood` #c8102e, `--rood-donker` #9c0c23, `--geel` #ffc72c, `--geel-licht` #fff0c2, `--creme` #fff3d1, `--grijs` #f1f1f1, `--grijs-midden` #d9d9d9, `--grijs-donker` #5b5b5b, `--zwart` #222222, `--wit` #ffffff, `--groen` #1e7a3c. Het medewerkersdeel hergebruikt de bestaande klassen (`.knop`, `.kaart`, `.badge`, `.formulier`, `.tabel` met `.tabel-wrap`, `.melding`, `.samenvatting`, `.chip`, `.dagkiezer`) en voegt eigen stijl alleen toe in `css/medewerker.css` (rooster). Rollen van de kleuren:

| Rol | Kleur | Gebruik |
|-----|-------|---------|
| Primair | Rood | Primaire knoppen, actieve status, links bij focus |
| Accent | Geel | Highlights, magic bowlen, gekozen item, logo |
| Achtergrond | Crème en wit | Pagina en kaarten |
| Secundair | Grijs | Randen, uitgeschakeld, tekst secundair, geannuleerd |
| Samenvattingsbalk | Donkergrijs (bijna zwart) met witte en gele tekst | Totalen en kerncijfers |

Lettertype Arial, basisgrootte 12 pt (16 px op mobiel, zodat iOS niet inzoomt bij invoervelden). Contrast tekst/achtergrond minimaal 4,5:1 (rood op wit en wit op donker voldoen; geel als tekst alleen op de donkere balk). Status wordt niet alleen met kleur aangegeven maar ook met een label ("actief", "geannuleerd").

## 11. Haalbaarheid

| Vraag | Antwoord |
|-------|----------|
| Technisch haalbaar met PHP 8, PDO en MariaDB zonder framework? | Ja. Alle onderdelen (sessies, formulieren, transacties, tabel/rooster) zijn standaard. De pure regels in `includes/regels.php` bestaan en zijn getest. |
| In de beschikbare tijd (40 u, circa 20 u eigen bouwwerk)? | Ja voor alle Musts. Het rooster is het meest tijdrovend; terugvaloptie: lijst per baan in plaats van raster. Should-items vallen eerst af (zie 02). |
| Past het bij het bedrijf? | De medewerker zit aan de telefoon en moet snel zien wat vrij is: een dagoverzicht en een formulier met directe controle lossen het genoemde probleem (afleiding, dubbele boekingen, te veel gasten) op. |
| Mobiel gebruik | Mobile first ontwerp; rooster scrolt binnen kader. |
| Risico's | Zie 02, par. 5. Belangrijkste: gelijktijdige boekingen (opgelost met transactie) en toegangscontrole (checklist). |
| Afhankelijkheden | Basiscode van het team (menu, auth, stijl); database `bowling.sql`. |

## 12. Privacy (AVG): vragen en antwoorden

### 12.1 Welke persoonsgegevens verwerkt het medewerkersdeel?

| Gegeven | Waar | Van wie | Doel | Noodzakelijk? | Grondslag (art. 6 AVG) | Bewaartermijn (voorstel) |
|---------|------|---------|------|---------------|------------------------|--------------------------|
| Naam | `gebruikers`, `reserveringen.gast_naam` | klant, medewerker | Reservering herkennen, klant aanspreken | Ja | Uitvoering overeenkomst (lid 1 b) | Zolang account bestaat; reservering 7 jaar (zie 12.3) |
| E-mailadres | idem `gast_email` | klant, medewerker | Inloggen, bevestigingen en contact over de reservering | Ja voor account; voor gast: e-mail of telefoon | Uitvoering overeenkomst; inloggen: gerechtvaardigd belang (f) of overeenkomst | idem |
| Telefoonnummer | idem `gast_telefoon` | klant | Contact bij wijziging of vragen op de dag zelf | Optioneel, alleen verplicht als er geen e-mailadres is | Uitvoering overeenkomst | idem |
| Wachtwoordhash | `gebruikers.wachtwoord` | klant, medewerker | Authenticatie | Ja | Uitvoering overeenkomst / gerechtvaardigd belang (beveiliging) | Zolang account bestaat |
| Rol, mislukte pogingen, blokkade | `gebruikers` | gebruiker | Toegangsbeheer en bescherming tegen raden | Ja | Gerechtvaardigd belang (beveiliging) | Zolang account bestaat; teller wordt gereset |
| Reserveringsgegevens (datum, tijd, baan, gasten, prijs, opties) | `reserveringen` | klant | Uitvoeren van de reservering en de factuur/boekhouding | Ja | Uitvoering overeenkomst; wettelijke verplichting (boekhouding) | 7 jaar (`BEWAAR_BOEKHOUD_JAREN`) |
| Opmerking | `reserveringen.opmerking` | klant, medewerker | Verzoeken zoals verjaardag | Nee, vrij tekstveld | Uitvoering overeenkomst | Met de reservering; **niet** gebruiken voor gevoelige gegevens (richtlijn voor medewerkers, bijv. dieetwensen/gezondheid) |
| Wie maakte/annuleerde (`gemaakt_door`, `geannuleerd_door`) | `reserveringen` | medewerker | Verantwoording en foutherstel | Ja | Gerechtvaardigd belang | Met de reservering |
| IP-adres en sessie-id | Webserver-log, sessiecookie | bezoeker | Beveiliging en foutopsporing; sessiebeheer | Sessie-id: ja (strikt noodzakelijk). IP in serverlog: standaard van de server | Gerechtvaardigd belang | Sessiecookie: tot sluiten browser (`lifetime` 0). Serverlog: korte periode, in te stellen door beheerder (nog te bepalen) |

Gegevens die **niet** worden verzameld: geboortedatum, adres, betaalgegevens, bijzondere persoonsgegevens, locatie. Kinderen: alleen een aantal, geen namen of leeftijden (dataminimalisatie).

### 12.2 Is het verzamelen gerechtvaardigd?

Ja: de gegevens zijn nodig om de overeenkomst (een baan reserveren) uit te voeren en om de klant te kunnen bereiken. Elk veld is getoetst op "is dit nodig voor het doel": telefoon is optioneel naast e-mail, kinderen zijn alleen getal, geen adres. Voor het inloggen van medewerkers is het gerechtvaardigd belang van het bowlingcenter (beveiliging van het systeem) de grondslag. Er wordt geen toestemming gevraagd voor de reservering zelf; voor niet-noodzakelijke cookies wel (cookiemelding, eis 18, zie 05).

Beginselen (art. 5 AVG): rechtmatigheid, doelbinding, dataminimalisatie, juistheid (medewerker kan gegevens corrigeren, F-12), opslagbeperking, integriteit en vertrouwelijkheid (rollen, hashing, HTTPS aanbevolen in productie).

### 12.3 Waarom blijft een geannuleerde reservering bewaard?

Annuleren is een statuswijziging, geen verwijdering. Motivering:

1. De opdrachtgever vraagt het zo (annulering blijft bewaard).
2. Boekhouding en eventuele klachten of geschillen over een annulering: de wettelijke bewaarplicht voor administratie is 7 jaar (de basis neemt dit over in `BEWAAR_BOEKHOUD_JAREN`; deze termijn is door de student na te lopen bij de docent of op de site van de Belastingdienst).
3. Inzicht in aantal annuleringen en foutherstel (per ongeluk geannuleerd).
4. Games en scores (Student B) hangen aan de reservering.

Om dataminimalisatie te waarborgen: na het verwijderen van een account wordt `klant_id` NULL (`ON DELETE SET NULL`) en worden de overige gegevens volgens de basis geanonimiseerd; na de bewaartermijn volgt verwijdering of volledige anonimisering van de reservering. Dat opschoonproces bestaat nog niet; het is een voorstel en staat in het verbetervoorstel (10) als restpunt.

### 12.4 Rechten van betrokkenen

| Recht (AVG) | Hoe bij Golden Gate |
|-------------|---------------------|
| Inzage (art. 15) | Klant ziet eigen gegevens in zijn account; een medewerker kan op verzoek de reserveringsgegevens tonen of afdrukken |
| Rectificatie (art. 16) | Medewerker past gegevens aan (F-12) of de klant zelf |
| Verwijdering (art. 17) | Account verwijderen via `mijn_account.php` (gemeenschappelijk, bestaat in de basis); de reserveringen blijven bestaan zonder koppeling (`klant_id` wordt NULL), dus geanonimiseerd en niet gewist, vanwege de bewaarplicht |
| Beperking, bezwaar, overdraagbaarheid (art. 18, 21, 20) | Via het contactformulier of de eigenaar; geen aparte schermen |
| Melden datalek (art. 33) | De eigenaar (verwerkingsverantwoordelijke) meldt binnen 72 uur bij de Autoriteit Persoonsgegevens; procedure staat in het verbetervoorstel als aandachtspunt |

### 12.5 Verwerkers en verwerkingsverantwoordelijke

- Verwerkingsverantwoordelijke: Bowlingcenter Golden Gate (Donny en Walter de Vries).
- Software Squad bouwt het systeem; zodra Software Squad het beheert of toegang heeft tot productiegegevens, is een verwerkersovereenkomst nodig (art. 28 AVG).
- Hostingpartij en e-mailprovider zijn verwerkers (nog niet gekozen; in de testomgeving is er geen mailserver, de mail wordt in `uitgaande_mail` bewaard).
- Geen doorgifte buiten de EU in het ontwerp; bij keuze van een hostingpartij controleren.

### 12.6 Maatregelen voor medewerkers

Medewerkers zien persoonsgegevens van klanten: toegang alleen met persoonlijk account en rol, geen gedeelde accounts, uitloggen aan het einde van de dienst, niet meer gegevens tonen dan nodig (het wachtwoord of de hash wordt nergens getoond), geen persoonsgegevens in meldingen of URL's (id in de URL is een nummer, geen naam of e-mail).

## 13. OWASP Top 10 (2021)

Aanpak: PHP met PDO zonder framework. Een framework (zoals Laravel) neemt een deel van deze maatregelen automatisch over; hier is alles handwerk. De kolom "Niet vanzelf voorkomen" benoemt wat ook een goede editor of IDE niet afvangt: het zijn ontwerp- en gewoontefouten.

| Nr | Risico | Kan het in deze code voorkomen? | Maatregelen in dit project | Voorkomt framework/IDE het niet vanzelf |
|----|--------|---------------------------------|----------------------------|------------------------------------------|
| A01 | Broken Access Control | Ja: pagina zonder rolcontrole, IDOR (een id in de URL wijzigen en andermans reservering zien), actie via GET | `beveiligPagina($pdo, 'medewerker')` bovenaan elke medewerkerspagina; rol uit de database per request; detail- en wijzigpagina's alleen voor medewerkers, of voor een klant alleen met `klant_id` = eigen id (klantdeel); wijzigen alleen via POST; id's valideren; 403 bij verkeerde rol (TC-06, TC-07, TC-45, TC-46) | Een vergeten `beveiligPagina()` geeft geen foutmelding; elke nieuwe pagina moet het zelf aanroepen. Een IDE waarschuwt hier niet voor. |
| A02 | Cryptographic Failures | Ja: wachtwoorden leesbaar of met MD5, gegevens over onversleutelde verbinding | `password_hash` (bcrypt, cost 12 zoals in `bowling.sql`) en `password_verify`; geen eigen cryptografie; `random_bytes` voor CSRF-token; cookie `secure` zodra HTTPS actief; HTTPS verplicht in productie; geen gevoelige data in URL | HTTPS configureer je op de server, niet in PHP. Testomgeving gebruikt HTTP; dat is geen productie-instelling. |
| A03 | Injection | Ja: SQL-injectie door variabelen in SQL; XSS door onge-escapete uitvoer | Uitsluitend prepared statements met parameters (`PDO::ATTR_EMULATE_PREPARES = false`); sorteer- en filterwaarden via vaste lijsten (whitelist); `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8) op alle uitvoer, ook opmerking en naam; Content-Security-Policy zonder inline scripts (staat in `stuurBeveiligingsHeaders()`) (TC-22, TC-44) | PDO beschermt alleen waar je `?` of `:naam` gebruikt; SQL aan elkaar plakken kan nog steeds. `e()` moet je zelf bij elke echo toepassen. |
| A04 | Insecure Design | Ja: ontbrekende bedrijfsregels, race condition bij dubbel boeken, geen limiet op pogingen | Regels op de server (niet alleen in HTML `max`-attributen); gasten- en tijdcontrole in `regels.php`; transactie met `FOR UPDATE` tegen dubbele boekingen; blokkade na 5 pogingen; annuleren bewaart gegevens; dit ontwerp met bedreigingen per functie (deze tabel) (TC-26 t/m TC-31, TC-36) | Een framework kan een ontwerpfout niet zien. Een correcte flow ontstaat uit nadenken, niet uit tooling. |
| A05 | Security Misconfiguration | Ja: foutdetails zichtbaar, standaard databasegebruiker `root` zonder wachtwoord, mappen in te kijken | `display_errors` uit en logging aan (`includes/start.php`); eigen foutpagina's; `includes/.htaccess` (aanwezig) tegen directe toegang; beveiligingsheaders (`nosniff`, `X-Frame-Options`, `Referrer-Policy`, CSP); **productie**: eigen databasegebruiker met alleen nodige rechten, wachtwoord, geen `root`; `bowling.sql` en `tests/` niet publiek | De `root`-verbinding in `includes/db.php` is bewust alleen voor lokaal gebruik (XAMPP) en is een productierisico dat in het verbetervoorstel staat. XAMPP-standaardinstellingen zijn niet veilig voor productie. |
| A06 | Vulnerable and Outdated Components | Beperkt: geen composer-pakketten; wel PHP, Apache, MariaDB en eventuele externe scripts | Actuele PHP 8.x; geen externe bibliotheken of CDN-scripts (CSP `script-src 'self'`); updates van XAMPP/PHP bij oplevering controleren | Niemand waarschuwt voor een verouderde serverinstallatie; dit is beheer. |
| A07 | Identification and Authentication Failures | Ja: zwakke wachtwoorden, brute force, session fixation, sessie blijft actief | Wachtwoordeisen (`valideerWachtwoord`: lengte, hoofdletter, kleine letter, cijfer); blokkade na 5 pogingen 10 minuten; generieke foutmelding (geen account-enumeratie); `session_regenerate_id(true)` bij inloggen; cookie `HttpOnly`, `SameSite=Lax`, `use_strict_mode`; uitloggen vernietigt sessie en cookie; geen wachtwoord in logs (TC-02 t/m TC-05, TC-11) | Een medewerker die zijn wachtwoord deelt of op een briefje zet, is niet te vangen. Geen tweestapsverificatie (wens voor later). |
| A08 | Software and Data Integrity Failures | Beperkt: geen automatische updates of deserialisatie van gebruikersinvoer in de code | Geen `unserialize` op gebruikersinvoer; geen scripts van derden; CSRF-token op elk POST-formulier (`csrfVeld()`, `controleerCsrf()`, `hash_equals`); alleen interne redirect (`veiligeTerugUrl`); migratiebestanden alleen via git | CSRF is hier de relevante aanvulling: zonder token kan een andere website een medewerker een annulering laten uitvoeren (TC-43). |
| A09 | Security Logging and Monitoring Failures | Ja: mislukte pogingen en annuleringen zijn niet zichtbaar | `error_log` voor fouten (aanwezig); mislukte pogingen worden geteld in de database; annuleringen en aanmaken leggen `geannuleerd_door`, `gemaakt_door` en tijdstip vast; voorstel: eigen auditlog voor wijzigingen en inlogpogingen (niet gebouwd) | Een framework logt ook niet automatisch wie wat wijzigde; dat ontwerp je zelf. Geen monitoring/alerts in dit project. |
| A10 | Server-Side Request Forgery | Nee, vrijwel niet: de medewerkerspagina's doen geen server-side requests naar door gebruikers opgegeven adressen | Geen `file_get_contents` of cURL met gebruikersinvoer; alleen eigen database en eigen pagina's | Als later een functie een URL ophaalt (bijv. importeren), dan hier opnieuw beoordelen. |

Aanvullende checklist per nieuwe pagina (wordt in de test gebruikt):

1. Eerste regel `require __DIR__ . '/includes/start.php';`
2. `beveiligPagina($pdo, 'medewerker');` voor enige output.
3. POST? `controleerCsrf();` en daarna redirect.
4. Alle SQL met parameters; id's als integer valideren.
5. Alle uitvoer met `e()`.
6. Geen state-wijziging via GET.
7. Foutmelding zonder technische details.

## 14. Bronnen

Alleen openbare bronnen; de student controleert zelf de actuele inhoud en voegt de raadpleegdatum toe.

| Onderwerp | Bron |
|-----------|------|
| OWASP Top 10 (2021) | OWASP Top 10:2021, https://owasp.org/Top10/ |
| Praktische maatregelen | OWASP Cheat Sheet Series, https://cheatsheetseries.owasp.org/ (onder meer de cheat sheets over SQL Injection Prevention, Cross Site Request Forgery Prevention, Session Management, Password Storage) |
| AVG, privacy in Nederland | Autoriteit Persoonsgegevens, https://autoriteitpersoonsgegevens.nl/ (informatie voor organisaties over AVG, grondslagen, bewaartermijnen en datalekken) |
| AVG-wettekst | Verordening (EU) 2016/679, te vinden via https://eur-lex.europa.eu/ (artikelen 5, 6, 15 t/m 17, 28, 32, 33) |
| PHP: wachtwoorden | PHP-handleiding, `password_hash` en `password_verify`, https://www.php.net/manual/en/book.password.php |
| PHP: PDO en prepared statements | https://www.php.net/manual/en/pdo.prepared-statements.php |
| PHP: uitvoer escapen | `htmlspecialchars`, https://www.php.net/manual/en/function.htmlspecialchars.php |
| PHP: sessies | https://www.php.net/manual/en/book.session.php |
| Cookies en SameSite | MDN Web Docs, Set-Cookie header, https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie |
| Content-Security-Policy | MDN Web Docs, https://developer.mozilla.org/en-US/docs/Web/HTTP/CSP |
| Responsive en mobile first | MDN Web Docs, Responsive design, https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/CSS_layout/Responsive_Design |
| Locking reads (`FOR UPDATE`) | MariaDB Knowledge Base, "SELECT ... FOR UPDATE" en InnoDB-locking, https://mariadb.com/kb/en/ |
| Projectbronnen | `bowling.sql`, `includes/config.php`, `includes/regels.php`, `includes/auth.php`, `includes/functies.php`, `tests/regels_test.php` |

Raadpleegdatum: ... (invullen).
