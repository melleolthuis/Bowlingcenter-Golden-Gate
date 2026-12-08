# 02 - Planning (Student C, Medewerker)

Totaal beschikbare tijd: circa 40 uur. Planning is een voorstel; de student past data en uren aan in `08-log.md` en vult bij afwijkingen de kolom "Aangepast" hieronder in.

## 1. MoSCoW-prioritering

| Id | Functionaliteit | Prioriteit | Reden |
|----|-----------------|------------|-------|
| F-11 | Inloggen medewerker, rolcontrole | Must | Zonder toegang geen enkele andere functie; eis 16, 19 |
| F-15 | Nieuwe reservering namens klant (met/zonder account) | Must | Kernprobleem uit de casus: telefonisch reserveren zonder fouten |
| F-15.5 / F-15.9 | Dubbele reservering onmogelijk (overlapcontrole + transactie) | Must | Genoemd probleem van de opdrachtgever |
| F-15.6 | Gastencontrole (8 / 6+4) | Must | Genoemd probleem van de opdrachtgever |
| F-14 | Dagoverzicht bezetting + beschikbare banen op een moment | Must | Eis 14 |
| F-12 | Details inzien en gegevens aanpassen | Must | Eis 12 |
| F-13 | Verplaatsen en annuleren (annuleren bewaart de rij) | Must | Eis 13; annuleren is expliciet beschreven |
| F-14.6 | Bezettingsgraad (percentage per dag) | Should | Staat in de eis ("bezettingsgraad") maar rekent op bestaande gegevens |
| F-14.7 | Reserveringenlijst met filters en zoeken | Should | Handig bij telefoon; dagoverzicht dekt de kern |
| F-15.12 | Voorvullen formulier vanuit vrije cel in rooster | Should | Snelheid; geen eis |
| F-15.8 | Magic bowlen-aanduiding in formulier | Should | Casus noemt het; prijs is hoe dan ook correct |
| NF-03 | Toegankelijkheid verder dan basis | Could | Basis is Must, uitbreiding Could |
| - | Waarschuwing bij gastgegevens met e-mail van bestaand account | Could | Voorkomt dubbele klanten |
| - | E-mailbevestiging aan klant bij wijziging/annulering door medewerker | Could | Mailfunctie bestaat (`verstuurMail()`), maar bevestigingen horen bij eis 1-5 |
| - | Overzicht per week of maand, export, kassakoppeling, betalingen | Won't | Buiten de opdracht |
| - | Zelfregistratie als medewerker | Won't | Veiligheid: accounts worden beheerd |

## 2. Verdeling van de tijd

Ongeveer een derde van de tijd (13 uur) gaat naar de gemeenschappelijke functionaliteit (homepage, contactformulier, login/rechten, cookies, privacy, database/menu), ongeveer twee derde (27 uur) naar de eigen eisen en documentatie.

| Onderdeel | Uren | Aandeel |
|-----------|------|---------|
| Gemeenschappelijk (zie 05 voor de verdeling in drie delen) | 13 | 33% |
| Eigen functionaliteit F-11 t/m F-15 (ontwerp, bouw, test) | 20 | 50% |
| Documentatie, log, reflecties, review en verbetervoorstel | 7 | 17% |
| **Totaal** | **40** | 100% |

## 3. Planning per dag

Datum van elke dag is in te vullen. Uren zijn een schatting.

### Dag 1 - Plannen en ontwerpen (8 uur) - datum: ...

| Tijd (uur) | Activiteit | Resultaat | Eis |
|-----------|------------|-----------|-----|
| 1,0 | Casus en eisen lezen, vragen noteren | Lijst vragen | alle |
| 1,5 | Teamoverleg: technische afspraken, taakverdeling, mappen | `03-technische-afspraken.md`, `05-ontwerp-team.md` (concept) | gem. |
| 1,5 | Functionaliteiten en acceptatiecriteria uitwerken | `01-functionaliteiten.md` | 11-15 |
| 1,0 | Planning en MoSCoW | `02-planning.md` | - |
| 2,0 | Individueel ontwerp: ERD, usecase, wireframes, flowcharts, rechten | `04-ontwerp-individueel.md` | 11-15 |
| 0,5 | Testplan opzetten, bestaande unittests draaien | `06-testplan.md` (concept) | - |
| 0,5 | Log en dagreflectie dag 1 | `08-log.md`, `09-dagreflectie.md` | - |

### Dag 2 - Realiseren (8 uur) - datum: ...

| Tijd (uur) | Activiteit | Resultaat | Eis |
|-----------|------------|-----------|-----|
| 2,0 | Gemeenschappelijk: eigen deel (zie 05) | Pagina's/onderdelen klaar | gem. |
| 1,0 | `includes/medewerker_functies.php`: `beschikbareBanen()`, `heeftConflict()`, `bezettingsgraad()` + unittests | UT-34 t/m UT-43 groen | 14, 15 |
| 1,5 | Inloggen medewerker koppelen aan menu en rolcontrole controleren | F-11 werkt | 11 |
| 2,0 | `bezetting.php`: dagoverzicht, datumkeuze, beschikbare banen | F-14.1 t/m F-14.6 | 14 |
| 1,0 | `reserveringen.php`: lijst met filters | F-14.7 | 14 |
| 0,5 | Log en dagreflectie | `08`, `09` | - |

### Dag 3 - Realiseren (8 uur) - datum: ...

| Tijd (uur) | Activiteit | Resultaat | Eis |
|-----------|------------|-----------|-----|
| 2,5 | `reservering_nieuw.php`: formulier, validatie, transactie met `FOR UPDATE`, prijs | F-15 | 15 |
| 2,0 | `reserveringen.php?id=`: details tonen en gegevens aanpassen | F-12 | 12 |
| 1,5 | Verplaatsen en annuleren, `annuleerReservering()` + unittests | F-13, UT-44 t/m UT-48 | 13 |
| 1,0 | CSRF, rolcontrole, IDOR-controle, uitvoer met `e()` nalopen | Beveiligingschecklist | 16-20 |
| 0,5 | Gemeenschappelijk: afronden eigen deel | - | gem. |
| 0,5 | Log en dagreflectie | `08`, `09` | - |

### Dag 4 - Testen (8 uur) - datum: ...

| Tijd (uur) | Activiteit | Resultaat | Eis |
|-----------|------------|-----------|-----|
| 1,0 | Unittests draaien (`regels_test.php`, `auth_test.php`, `medewerker_test.php`) | TC-57 t/m TC-59 | alle |
| 3,0 | Functionele en negatieve tests TC-01 t/m TC-42 uitvoeren | Ingevuld `07-testrapport.md` | 11-15 |
| 1,0 | Securitytests TC-43 t/m TC-47 | idem | 16-20 |
| 1,5 | Responsive en browsers TC-48 t/m TC-56 | idem | NF-01, 17, 18, 21 |
| 1,0 | Bevindingen herstellen en hertesten | Bugs in `bd` of log | - |
| 0,5 | Log en dagreflectie | `08`, `09` | - |

### Dag 5 - Review, presentatie en verbetervoorstel (8 uur) - datum: ...

| Tijd (uur) | Activiteit | Resultaat |
|-----------|------------|-----------|
| 1,5 | Demo voorbereiden en oefenen (script in 11) | Demo van 5-8 minuten |
| 1,5 | Presentatie/demonstratie en review- en reflectieoverleg | `11-review-reflectieoverleg.md` ingevuld |
| 2,0 | Verbetervoorstel schrijven | `10-verbetervoorstel.md` |
| 1,5 | Documenten controleren, inleverlijst afvinken | `README.md` checklist |
| 1,0 | Reserve voor herstel en afronding | - |
| 0,5 | Log en dagreflectie | `08`, `09` |

Totaal: 5 x 8 = 40 uur. De gemeenschappelijke taken staan verspreid in dag 1 (afspraken, 1,5 u), dag 2 (2 u), dag 3 (0,5 u), dag 4 (deel van testen) en tellen samen met de teamafspraken, hun eigen onderdeel en de teamreview op circa 13 uur.

Tabel "Aangepast" (invullen als de planning verandert):

| Dag | Oorspronkelijk | Aangepast naar | Reden |
|-----|----------------|----------------|-------|
| ... | ... | ... | ... |

## 4. Geplande unittests per functionaliteit

Bestaande tests zijn al aanwezig in `tests/regels_test.php` (UT-01 t/m UT-33, alle geslaagd bij de laatste run, zie `07-testrapport.md`). Nieuwe tests voor de medewerkerslogica staan gepland in `tests/medewerker_test.php` (nog niet gebouwd op het moment van schrijven) in dezelfde stijl: pure functies zonder database, reserveringen als array meegegeven.

| Functionaliteit | Functie (ontwerp) | Bestaande test | Geplande test |
|-----------------|-------------------|----------------|---------------|
| F-11 Inloggen | `rolToegestaan()`, `isGeblokkeerd()`, `standNaMisluktePoging()`, `veiligeTerugUrl()` | AU-04 t/m AU-13 in `tests/auth_test.php` | - |
| F-12 Details aanpassen | `valideerGasten()` | UT-08 t/m UT-13 | UT-47: reservering in verleden of geannuleerd is niet bewerkbaar |
| F-13 Verplaatsen | `tijdenOverlappen()`, `heeftConflict()` met eigen id negeren, `valideerTijdslot()`, `berekenPrijs()` | UT-14 t/m UT-26, UT-01 t/m UT-05 | UT-39: eigen reservering geen conflict |
| F-13 Annuleren | `annuleerWaarden()` | - | UT-44: status geannuleerd, baan weer beschikbaar; UT-45: dubbel annuleren geeft fout; UT-46: medewerker mag binnen 24 uur (tegenhanger UT-30) |
| F-14 Beschikbaarheid | `beschikbareBanen()` | - | UT-34 t/m UT-37 |
| F-14 Bezettingsgraad | `bezettingsgraad()` | UT-06, UT-07 (weekend of niet) | UT-40 t/m UT-43 |
| F-14 Filteren | `filterReserveringen()` | - | UT-48 |
| F-15 Nieuw | `valideerGasten()`, `valideerTijdslot()`, `berekenPrijs()`, `heeftMagicBowlen()`, `heeftConflict()` | UT-01 t/m UT-28 | UT-38: dubbele reservering wordt herkend |

Specificatie van de geplande tests (functies bestaan nog niet; handtekeningen zijn een ontwerpkeuze):

| Id | Beschrijving | Invoer | Verwacht |
|----|--------------|--------|----------|
| UT-34 | Lege dag: alle banen beschikbaar | `beschikbareBanen([], 8 banen, '2030-01-07', 14, 1)` | 8 banen (1 t/m 8) |
| UT-35 | Baan met reservering 14-16 is niet beschikbaar om 15, wel om 16 | reservering baan 1, start 14, 2 uur | baan 1 ontbreekt om 15, aanwezig om 16 |
| UT-36 | Geannuleerde reservering telt niet mee | idem met status `geannuleerd` | baan 1 beschikbaar |
| UT-37 | Slot van 2 uur dat een bestaande reservering raakt | zoek 15-17, reservering op 16-17 | baan niet beschikbaar |
| UT-38 | Dubbele reservering: zelfde baan, overlappende tijd | bestaande 14-16, nieuw 15-17 | `heeftConflict()` = true; ander baannummer = false |
| UT-39 | Bij wijzigen telt de eigen reservering niet als conflict | zelfde reservering van 14-16 naar 15-17, `$negeerId` = eigen id | false |
| UT-40 | Bezettingsgraad lege dag | maandag zonder reserveringen | 0 procent |
| UT-41 | Bezettingsgraad doordeweeks | maandag, 16 baanuren bezet van 8 x 8 = 64 | 25 procent |
| UT-42 | Bezettingsgraad weekend | zaterdag, 20 baanuren bezet van 8 x 10 = 80 | 25 procent |
| UT-43 | Geannuleerd telt niet mee in bezettingsgraad | 1 actief (2 uur) + 1 geannuleerd (2 uur) | alleen de actieve telt |
| UT-44 | Annuleren zet status en maakt baan weer beschikbaar | actieve reservering, medewerker-id, tijdstip | status `geannuleerd`, `geannuleerd_op` en `geannuleerd_door` gevuld; `beschikbareBanen()` toont baan weer |
| UT-45 | Dubbel annuleren | reeds geannuleerde reservering | fout |
| UT-46 | Medewerker mag binnen 24 uur annuleren | start over 2 uur | `klantMagWijzigen()` false (UT-30), `medewerkerMagBewerken()` true |
| UT-47 | Verleden of geannuleerd is niet bewerkbaar | start gisteren / status geannuleerd | false |
| UT-48 | Zoekfilter | zoekterm `mulder` over naam, e-mail en telefoon (gast en account), plus statusfilter | alleen passende reserveringen |

## 5. Risico's

| Nr | Risico | Kans | Impact | Maatregel |
|----|--------|------|--------|-----------|
| R-01 | Basiscode (menu, auth, stijl) en eigen pagina's lopen uiteen of overschrijven elkaar | Middel | Hoog | Eigen bestanden per student (zie 03), alleen eigen regel in `includes/menu.php`, branches |
| R-02 | Dubbele reserveringen door gelijktijdige boekingen | Middel | Hoog | Transactie met `SELECT ... FOR UPDATE` op baan en dag; test met twee tabbladen (TC-36) |
| R-03 | Prijs of tarieven op twee plekken berekend (SQL en PHP) | Laag | Middel | Alleen `berekenPrijs()` gebruiken; prijs bij wijzigen herberekenen |
| R-04 | Tijdgebrek door te grote scope (rooster, filters, grafieken) | Hoog | Middel | MoSCoW; Should-items pas na alle Musts |
| R-05 | Beveiligingsfout: ontbrekende rolcontrole of IDOR op een detailpagina | Middel | Hoog | Checklist op elke pagina: `beveiligPagina()`, CSRF, `e()`, prepared statements |
| R-06 | Twee medewerkers bewerken tegelijk dezelfde reservering | Laag | Laag | Toon `gewijzigd`; laatste opslag wint (gedocumenteerd) |
| R-07 | Rooster onbruikbaar op 360 px | Middel | Middel | Mobile first ontwerp, vroeg testen (TC-48) |
| R-08 | Testdata veroudert (relatieve datums in `bowling.sql`) | Middel | Laag | Opnieuw importeren voor elke testronde; testgevallen beschrijven reserveringen op naam |
| R-09 | Ziekte of uitval van een teamgenoot | Laag | Hoog | Gedeelde gemeenschappelijke taken in kleine stukken; dagelijks kort overleg |
| R-10 | Geen mailserver op testomgeving | Zeker | Laag | `uitgaande_mail`-tabel gebruiken (bestaat al) |
