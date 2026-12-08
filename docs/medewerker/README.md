# Examendocumentatie Student C: Medewerker (eisen 11 t/m 15)

Bowlingcenter Golden Gate, online reserveringssysteem. Deze map bevat de documentatie voor het medewerkersdeel. De documenten zijn conceptversies, opgesteld met hulp van een AI-assistent op basis van de casus en de code in de projectmap. De student moet ze doorlezen, aanpassen aan het eigen werk en de open velden (`...`) invullen voordat ze worden ingeleverd.

## Inhoud

| Bestand | Inhoud |
|---------|--------|
| [01-functionaliteiten.md](01-functionaliteiten.md) | User stories F-11 t/m F-15 met acceptatiecriteria, gemeenschappelijke delen en eisen 16-21 |
| [02-planning.md](02-planning.md) | MoSCoW, planning 40 uur per dag, geplande unittests, risico's |
| [03-technische-afspraken.md](03-technische-afspraken.md) | Teamafspraken (voorstel): omgeving, git, codeconventies, database, mappen, communicatie |
| [04-ontwerp-individueel.md](04-ontwerp-individueel.md) | Functioneel en technisch ontwerp (ERD, usecase, wireframes, flowcharts, sequence), rechtenmatrix, AVG, OWASP, bronnen |
| [05-ontwerp-team.md](05-ontwerp-team.md) | Teamontwerp gemeenschappelijke functionaliteit en taakverdeling |
| [06-testplan.md](06-testplan.md) | Testdoelen, aanpak, testdata en 59 testcases (TC-01 t/m TC-59) |
| [07-testrapport.md](07-testrapport.md) | Sjabloon voor de resultaten, plus de echt uitgevoerde unittests |
| [08-log.md](08-log.md) | Log per dag |
| [09-dagreflectie.md](09-dagreflectie.md) | Dagreflectie met vier vragen |
| [10-verbetervoorstel.md](10-verbetervoorstel.md) | Verbetervoorstel in drie onderdelen |
| [11-review-reflectieoverleg.md](11-review-reflectieoverleg.md) | Vastleggingsformulier presentatie, review en reflectie, plus demoscript |

## Welke examenbijlage staat waar

De opdracht noemt 14 in te leveren onderdelen. De volgorde en benaming hieronder is een voorstel voor de koppeling; controleer deze met de officiele lijst uit de opdracht van de school.

| Nr | Onderdeel | Bestand of locatie |
|----|-----------|--------------------|
| 1 | Functionaliteiten (user stories, acceptatiecriteria) | `01-functionaliteiten.md` |
| 2 | Prioritering (MoSCoW) | `02-planning.md`, par. 1 |
| 3 | Planning | `02-planning.md`, par. 2 t/m 4 |
| 4 | Technische afspraken (teamoverleg) | `03-technische-afspraken.md` |
| 5 | Individueel ontwerp (functioneel en technisch) | `04-ontwerp-individueel.md`, par. 1 t/m 10 |
| 6 | Onderbouwing haalbaarheid | `04-ontwerp-individueel.md`, par. 11 |
| 7 | Privacy (AVG) en security (OWASP) | `04-ontwerp-individueel.md`, par. 12 t/m 14 |
| 8 | Teamontwerp gemeenschappelijke functionaliteit | `05-ontwerp-team.md` |
| 9 | Testplan | `06-testplan.md` |
| 10 | Testrapport | `07-testrapport.md` |
| 11 | Log | `08-log.md` |
| 12 | Dagreflecties | `09-dagreflectie.md` |
| 13 | Verbetervoorstel | `10-verbetervoorstel.md` |
| 14 | Presentatie, demonstratie en review-/reflectieoverleg | `11-review-reflectieoverleg.md`; de gebouwde applicatie zelf (code) staat in de projectmap |

## Wat de student zelf nog moet invullen of kiezen

1. Naam, klas, datums en uren in alle documenten (alles met `...`).
2. `03` en `05`: teamoverleg houden, voorstellen bevestigen of aanpassen, deelnemers, datum en akkoord invullen; codeconventies van de school toevoegen; taakverdeling A/B/C kiezen.
3. `02`: datums per dag, aanpassingen aan de planning.
4. `04`: controleren of het ontwerp overeenkomt met wat is gebouwd; bronnen raadplegen en raadpleegdatum invullen; bewaartermijnen en verwerkers toetsen aan wat het team kiest.
5. `06` en `07`: testcases uitvoeren, resultaten, datums, bevindingen en ernst invullen; browserversies noteren; conclusie schrijven. Testcases voor nog niet gebouwde pagina's pas uitvoeren na de bouw.
6. `08`, `09`: dagelijks eigen log en reflectie schrijven; de voorbeeldregel in `09` vervangen; de feitelijke regel voor dag 1 in `08` aanpassen aan wat jij deed.
7. `10`, `11`: invullen na de test en het overleg; demoscript aanpassen aan wat er werkelijk is gebouwd.
8. Het bouwen van de pagina's `bezetting.php`, `reserveringen.php` (incl. detail via `?id=`), `reservering_nieuw.php`, `includes/medewerker_functies.php`, `css/medewerker.css` en `tests/medewerker_test.php`.

## Verwijzingen naar de code

| Onderwerp | Bestand |
|-----------|---------|
| Database en testdata | `bowling.sql` |
| Vaste waarden | `includes/config.php` |
| Rekenregels en validatie | `includes/regels.php` |
| Unittests | `tests/regels_test.php` (UT-01 t/m UT-33), `tests/auth_test.php` (AU-01 t/m AU-13), gepland `tests/medewerker_test.php` (UT-34 t/m UT-48) |
| Testaccounts en wachtwoorden | `README.md` in de projectmap |
| Teamwerkafspraken | `docs/werkafspraken.md` |

Id-conventies: F-xx functionaliteit, TC-xx testcase, UT-xx unittest, AU-xx unittest voor inloggen, R-xx risico, NF-xx niet-functioneel.
