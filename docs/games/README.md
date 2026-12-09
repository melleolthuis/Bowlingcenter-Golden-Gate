# Documentatie Games (Student B) - eisen 6, 7 en 8

Project: online reserveringssysteem Bowlingcenter Golden Gate.
Deel: Games (Student B), aanvullende functionele eisen 6 t/m 10. Dit document beschrijft de eisen **6, 7 en 8**. Eis 9 (games toevoegen en verwijderen) en eis 10 (grafiek per baan) volgen later.

| Onderdeel | Waar |
|-----------|------|
| Pagina | `games.php` |
| Functies en SQL | `includes/games_functies.php` |
| Opmaak | `css/games.css` |
| Unittests | `tests/games_test.php` (GT-01 t/m GT-20) |
| Branch | `deel/games` |

---

## 1. Overzicht in het kort

| Id | Eis | Wat de gebruiker kan | Waar |
|----|-----|----------------------|------|
| F-06 | Inloggen | Alleen ingelogd op de gamespagina komen; eigen account en eigen reserveringen zien | `games.php` |
| F-07 | Medespelers | Spelers bij een reservering toevoegen en verwijderen | `games.php?reservering=ID` |
| F-08 | Scores | Scores per speler en per game bekijken, invoeren en wijzigen | `games.php?reservering=ID#scores` |

Alles hangt aan een **reservering**: spelers, games en scores horen altijd bij één reservering. Zo kan een klant alleen met zijn eigen bowlingavonden werken.

**Wie mag wat**

| Rol | Overzicht | Spelers en scores |
|-----|-----------|-------------------|
| Gast (niet ingelogd) | Nee, gaat naar inloggen | Nee |
| Klant | Alleen eigen reserveringen | Alleen bij eigen reserveringen |
| Medewerker | Alle reserveringen, met naam van de klant | Bij alle reserveringen |
| Beheerder | Zelfde als medewerker | Zelfde als medewerker |

---

## 2. Eis 6 - Inloggen

**User story.** Als klant wil ik kunnen inloggen op de website, zodat ik toegang krijg tot mijn persoonlijke account.

### Wat de gebruiker ziet
- Gaat een gast naar **Games**, dan stuurt de site hem naar de inlogpagina met de melding "Log eerst in om deze pagina te bekijken."
- Na het inloggen komt hij vanzelf terug op de pagina waar hij heen wilde (ook als dat een reservering was, bijvoorbeeld `games.php?reservering=7`).
- Bovenaan de gamespagina staat een welkomstblok: *Welkom, voornaam*, het e-mailadres, de rol en een knop **Mijn account**.
- Daaronder staat een tabel met reserveringen: datum, tijd, baan, aantal spelers, aantal games, status (Actief of Geannuleerd) en een knop **Spelers**. Een medewerker ziet ook de naam van de klant.
- Heeft een klant nog geen reserveringen, dan staat er een melding met een link naar **Maak een reservering**.

### Acceptatiecriteria
| Nr | Gegeven | Wanneer | Dan |
|----|---------|---------|-----|
| AC-6.1 | Ik ben niet ingelogd | ik open `games.php` | word ik naar `inloggen.php` gestuurd |
| AC-6.2 | Ik ben naar inloggen gestuurd | ik log in met een goed account | kom ik terug op de pagina die ik wilde openen |
| AC-6.3 | Ik ben ingelogd als klant | ik open `games.php` | zie ik mijn naam, e-mail en alleen **mijn eigen** reserveringen |
| AC-6.4 | Ik ben ingelogd als medewerker | ik open `games.php` | zie ik alle reserveringen met de naam van de klant |

### Hoe het werkt
- Het inloggen zelf zit in de gezamenlijke basis (`inloggen.php`, `includes/auth.php`), met gehashte wachtwoorden en blokkade na 5 foute pogingen. Dat is niet aangepast.
- `games.php` begint met `beveiligPagina($pdo, ['klant', 'medewerker'])`. Die functie stuurt gasten naar inloggen en onthoudt waar ze heen wilden.
- `gamesReserveringenVoorGebruiker()` haalt de reserveringen op. Voor een klant staat er in de SQL `WHERE r.klant_id = ?` met zijn eigen id, zodat hij nooit reserveringen van anderen ziet.

---

## 3. Eis 7 - Medespelers toevoegen en verwijderen

**User story.** Als klant wil ik medespelers kunnen toevoegen en verwijderen, zodat ik mijn spelerslijst kan beheren.

### Wat de gebruiker ziet
- Via de knop **Spelers** in het overzicht opent `games.php?reservering=ID`.
- Bovenaan staat over welke reservering het gaat (dag, datum, tijd, baan).
- Links staat de **spelerslijst** met de teller "(4 van 12)" en per speler een knop **Verwijder**.
- Rechts staat het formulier **Speler toevoegen** met één veld: de naam.
- Na toevoegen of verwijderen verschijnt een groene melding.
- Onder de lijst staat een waarschuwing: als je een speler verwijdert, worden ook zijn scores verwijderd.

### Regels
| Regel | Waarde | Melding bij fout |
|-------|--------|------------------|
| Naam verplicht | minimaal 1 teken | "Vul de naam van de speler in." |
| Naam niet te lang | maximaal 60 tekens (past in de database) | "De naam mag maximaal 60 tekens hebben." |
| Geen dubbele naam | hoofdletters tellen niet mee (Tim = tim) | "Er staat al een speler met deze naam in de lijst." |
| Maximaal aantal spelers | 10 per reservering (`MAX_SPELERS_PER_RESERVERING` in `config.php`) | "Het maximaal aantal spelers is 10. Verwijder eerst een speler om een nieuwe toe te voegen." (bovenaan de pagina) |
| Geannuleerde reservering | alleen bekijken, geen formulier en geen verwijderknoppen | "Deze reservering is geannuleerd. Je kunt de spelers alleen bekijken." |

Dubbele namen zijn niet toegestaan omdat de scores per speler worden getoond: met twee keer "Tim" weet niemand meer welke score bij wie hoort.

### Acceptatiecriteria
| Nr | Gegeven | Wanneer | Dan |
|----|---------|---------|-----|
| AC-7.1 | Mijn reservering is actief | ik vul een nieuwe naam in en klik **Toevoegen** | staat de speler in de lijst en zie ik een succesmelding |
| AC-7.2 | Er staat al een speler "Tim" | ik voeg "tim" toe | wordt dit geweigerd met een foutmelding bij het veld |
| AC-7.3 | Er staat een speler in de lijst | ik klik **Verwijder** | is de speler (met zijn scores) weg |
| AC-7.4 | De reservering is van een andere klant | ik open `games.php?reservering=ID` | krijg ik een 404-pagina |
| AC-7.5 | Mijn reservering is geannuleerd | ik open de spelers | kan ik alleen kijken, niet wijzigen |

### Hoe het werkt
| Functie | Doel |
|---------|------|
| `gamesHaalReservering()` | Haalt één reservering op. Voor een klant met de extra voorwaarde `AND r.klant_id = ?`; is het niet zijn reservering, dan komt er `null` en toont de pagina 404. |
| `gamesSpelers()` | Alle spelers van de reservering. |
| `gamesValideerSpelerNaam()` | Controleert de naam (zonder database, dus goed te testen). |
| `gamesVoegSpelerToe()` | Zet de speler in de tabel `spelers`. |
| `gamesVerwijderSpeler()` | Verwijdert met `WHERE id = ? AND reservering_id = ?`, zodat je geen speler van een andere reservering kunt verwijderen door het id te veranderen. |

De scores van een verwijderde speler verdwijnen automatisch door `ON DELETE CASCADE` in de database.

---

## 4. Eis 8 - Scores bekijken, invoeren en wijzigen

**User story.** Als klant wil ik scores kunnen bekijken, invoeren en wijzigen, zodat ik mijn prestaties kan volgen en bijwerken.

### Wat de gebruiker ziet
- Onder de spelerslijst staat het blok **Scores** met een tabel: per speler een rij, per game een kolom.
- Achter elke speler staan het **Totaal** en de **Beste** score.
- Bij een actieve reservering is elk vak een invoerveld. Met **Scores opslaan** worden alle scores in één keer bewaard.
- Een vak leeg laten betekent "geen score". Een bestaande score wis je door het vak leeg te maken.
- Bij een geannuleerde reservering staan de scores er als gewone tekst (alleen bekijken).
- Zijn er nog geen games of geen spelers, dan staat er wat je eerst moet doen.

### Regels
| Regel | Waarde |
|-------|--------|
| Geldige score | heel getal van 0 t/m 300 (300 = perfecte game, `MAX_SCORE` in `config.php`) |
| Controle | met de bestaande functie `valideerScore()` uit `includes/regels.php` |
| Fout vak | wordt rood, krijgt `aria-invalid="true"` voor schermlezers, en de ingevulde tekst blijft staan |
| Melding bij fout | "Een score is een heel getal van 0 tot en met 300. Controleer de rood gemarkeerde vakken." |
| Opslaan | alles of niets: zit er één fout in, dan wordt niets opgeslagen |

### Acceptatiecriteria
| Nr | Gegeven | Wanneer | Dan |
|----|---------|---------|-----|
| AC-8.1 | Er zijn spelers en games | ik open de reservering | zie ik de scoretabel met totaal en beste score |
| AC-8.2 | Er staat een score 142 | ik verander hem in 199 en klik **Scores opslaan** | staat er 199 en is het totaal bijgewerkt |
| AC-8.3 | Er staat een score | ik maak het vak leeg en sla op | is die score gewist |
| AC-8.4 | — | ik vul 301 of "abc" in | wordt niets opgeslagen en is het vak rood |
| AC-8.5 | De reservering heeft nog geen games | ik open de reservering | zie ik "Voeg eerst een game toe om scores in te vullen." |

### Hoe het werkt
| Functie | Doel |
|---------|------|
| `gamesGames()` | Alle games van de reservering, op volgnummer. |
| `gamesScores()` | Alle scores als `[game_id][speler_id] => punten`. |
| `gamesVerwerkScoreInvoer()` | Controleert het formulier. Kijkt **alleen** naar games en spelers van deze reservering; andere id's die iemand stiekem meestuurt worden genegeerd. |
| `gamesSlaScoresOp()` | Slaat op in één **transactie**: nieuwe score toevoegen, bestaande wijzigen (`ON DUPLICATE KEY UPDATE`) of wissen. Gaat er iets mis, dan wordt alles teruggedraaid. |
| `gamesSpelerStatistiek()` | Rekent per speler het totaal, het aantal gespeelde games en de beste score uit. |

Een game toevoegen kan pas met eis 9. In de testdata heeft de reservering van Anouk van twee weken geleden al 2 games met scores.

---

## 5. Database

Er zijn **geen** wijzigingen aan de database nodig; de tabellen staan al in `bowling.sql`.

| Tabel | Kolommen | Gebruikt in |
|-------|----------|-------------|
| `reserveringen` | `id`, `klant_id`, `datum`, `start_uur`, `uren`, `baan_id`, `status` | eis 6, 7, 8 |
| `spelers` | `id`, `reservering_id`, `naam` (max 60) | eis 7, 8 |
| `games` | `id`, `reservering_id`, `volgnummer` | eis 8 (en 9) |
| `scores` | `game_id`, `speler_id`, `punten` (samen de sleutel) | eis 8 |

Verwijder je een speler of game, dan gaan de bijbehorende scores automatisch mee (`ON DELETE CASCADE`).

---

## 6. Beveiliging

| Risico | Maatregel |
|--------|-----------|
| Niet ingelogd toch binnenkomen | `beveiligPagina()` bovenaan `games.php` |
| Reservering van een ander bekijken door het id in de adresbalk te veranderen | Klant krijgt alleen eigen reserveringen (`klant_id = ?`); anders 404 |
| Speler of score van een andere reservering aanpassen via een aangepast formulier | Verwijderen met `AND reservering_id = ?`; scores alleen voor games en spelers van deze reservering |
| SQL-injectie | Alleen prepared statements met `?` |
| Script in een spelersnaam (XSS) | Alle uitvoer via `e()`; `<b>` wordt als gewone tekst getoond |
| Formulier namaken vanaf een andere site (CSRF) | Elk formulier heeft `csrfVeld()`, de pagina roept `controleerCsrf()` aan; zonder token komt er een 403-pagina |
| Dubbel versturen bij verversen | Na opslaan altijd doorsturen (Post/Redirect/Get) |
| Half opgeslagen scores | Transactie in `gamesSlaScoresOp()` |

---

## 7. Toegankelijkheid en mobiel

- Gemaakt voor mobiel eerst en getest op 360 px breed: de pagina scrolt niet zijwaarts; alleen de scoretabel schuift binnen zijn eigen kader, zoals de andere tabellen op de site.
- Knoppen en invoervakken zijn minimaal 44 px hoog.
- Elk scorevak heeft een verborgen label voor schermlezers, bijvoorbeeld "Score Anouk, game 1".
- De verwijderknop zegt voor schermlezers welke speler hij verwijdert ("Verwijder Tim").
- Alleen eigen CSS in `css/games.css`, geen inline stijl of script (dat blokkeert de Content-Security-Policy).

---

## 8. Testen

### 8.1 Unittests

Starten met `php tests/games_test.php`. Resultaat: **20 geslaagd, 0 mislukt**.

| Id | Test | Eis |
|----|------|-----|
| GT-01 | nieuwe naam mag | 7 |
| GT-02 | lege naam mag niet | 7 |
| GT-03 | naam van 60 tekens mag | 7 |
| GT-04 | naam van 61 tekens mag niet | 7 |
| GT-05 | dubbele naam mag niet (hoofdletters tellen niet) | 7 |
| GT-06 | volle lijst: geen speler erbij | 7 |
| GT-07 | een plek vrij: speler mag erbij | 7 |
| GT-08 | naam met accent telt als 1 teken per letter | 7 |
| GT-09 | geldige scores worden getallen | 8 |
| GT-10 | geldige invoer geeft geen fouten | 8 |
| GT-11 | score 301 en tekst zijn fout | 8 |
| GT-12 | foute invoer blijft bewaard voor het formulier | 8 |
| GT-13 | negatieve score is fout | 8 |
| GT-14 | game of speler van een andere reservering wordt genegeerd | 8 |
| GT-15 | kapotte invoer telt als leeg | 8 |
| GT-16 | array in plaats van tekst telt als leeg | 8 |
| GT-17 | totaal speler = som van zijn scores | 8 |
| GT-18 | beste score = hoogste score | 8 |
| GT-19 | aantal gespeelde games klopt | 8 |
| GT-20 | speler zonder scores: totaal 0, geen beste | 8 |

De bestaande tests van de basis blijven slagen: `tests/regels_test.php` (33) en `tests/auth_test.php` (13).

### 8.2 Functionele testcases

Uitgevoerd met de testdata uit `bowling.sql` (na elke test opnieuw geïmporteerd). Wachtwoorden van de testaccounts: zie de README van het project.

| Nr | Eis | Account | Stappen | Verwacht | Resultaat |
|----|-----|---------|---------|----------|-----------|
| TG-01 | 6 | geen | Open `games.php?reservering=7` | Naar inloggen | Geslaagd |
| TG-02 | 6 | anouk | Log in vanaf TG-01 | Terug op `games.php?reservering=7` | Geslaagd |
| TG-03 | 6 | anouk | Open `games.php` | Welkomstblok en alleen eigen reserveringen | Geslaagd |
| TG-04 | 6 | femke | Open `games.php` | Alle reserveringen met klantnaam | Geslaagd |
| TG-05 | 7 | anouk | Voeg speler "Sem" toe bij reservering 7 | Speler staat in de lijst | Geslaagd |
| TG-06 | 7 | anouk | Voeg "tim" toe (Tim bestaat al) | Foutmelding, niet toegevoegd | Geslaagd |
| TG-07 | 7 | anouk | Verwijder "Sem" | Speler weg | Geslaagd |
| TG-08 | 7 | anouk | Voeg `Sem <b>` toe | Getoond als tekst, niet vet | Geslaagd |
| TG-09 | 7 | anouk | Open reservering 3 (van Kees) | 404 | Geslaagd |
| TG-10 | 7 | anouk | Verwijder speler 1 via reservering 1 (aangepast formulier) | Niets verwijderd | Geslaagd |
| TG-11 | 7 | anouk | Verstuur formulier zonder CSRF-token | 403 | Geslaagd |
| TG-12 | 7 | sanne | Open geannuleerde reservering 6 en probeer een speler toe te voegen | Alleen bekijken, niets toegevoegd | Geslaagd |
| TG-13 | 7 | femke | Open reservering 3 (van Kees) | Toegestaan (medewerker) | Geslaagd |
| TG-14 | 8 | anouk | Open reservering 7 | Scoretabel met 4 spelers en 2 games | Geslaagd |
| TG-15 | 8 | anouk | Wijzig score Anouk game 1 van 142 naar 199 | Opgeslagen, totaal 354, beste 199 | Geslaagd |
| TG-16 | 8 | anouk | Maak score Bram game 2 leeg | Score gewist | Geslaagd |
| TG-17 | 8 | anouk | Vul 301 en "abc" in | Niets opgeslagen, 2 rode vakken, invoer blijft staan | Geslaagd |
| TG-18 | 8 | anouk | Stuur een score mee voor een game van een andere reservering | Genegeerd | Geslaagd |
| TG-19 | 8 | anouk | Open reservering 1 (geen games) | Melding "Voeg eerst een game toe" | Geslaagd |
| TG-20 | 6-8 | anouk | Bekijk de pagina op 360 px breed | Geen zijwaarts scrollen | Geslaagd |

Nog te doen: testen in Firefox, Edge en Safari (technische eis 21) en op een echte telefoon.

### 8.3 Zelf testen

1. Start Apache en MySQL in XAMPP en importeer `bowling.sql`.
2. Open de site en log in als `anouk@example.com`.
3. Klik in het menu op **Games** en daarna bij de reservering van twee weken geleden op **Spelers**.
4. Voeg een speler toe, verwijder hem weer, en verander een paar scores.
5. Zet de database daarna terug door `bowling.sql` opnieuw te importeren.

---

## 9. Keuzes en aannames

- **Eén pagina** (`games.php`) voor overzicht, spelers en scores. Zo hoeft de student van het deel games maar één pagina te onderhouden, en staat alles over een reservering bij elkaar.
- **Medewerkers mogen ook**: zij kunnen klanten helpen met spelers en scores. Dit stond al zo in de basis van het project.
- **Geannuleerd = alleen bekijken**: een geannuleerde reservering wordt bewaard (eis 13), maar er wordt niet meer gespeeld, dus niets meer wijzigen.
- **Ook scores bij reserveringen in de toekomst**: dit wordt niet geblokkeerd, zodat een medewerker alvast kan voorbereiden. Kan later strenger als de groep dat wil.
- **Inloggen niet aangepast**: dat is gezamenlijke code; eis 6 gebruikt die en zorgt dat de gamespagina persoonlijk is.
