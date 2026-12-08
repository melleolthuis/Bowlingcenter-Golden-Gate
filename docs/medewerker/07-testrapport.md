# 07 - Testrapport (Student C, Medewerker)

> Dit is een **sjabloon**. Er zijn nog geen testresultaten ingevuld; de student voert de testcases uit (`06-testplan.md`) en vult de kolommen Resultaat, Datum, Bevinding en Ernst in. Vul alleen in wat echt is uitgevoerd.

## 1. Gegevens van de testronde

| Veld | Invulling |
|------|-----------|
| Tester | ... |
| Testronde (1, 2, ...) | ... |
| Datum | ... |
| Versie van de code (git commit) | ... |
| Database | `bowling.sql` opnieuw geimporteerd op ... |
| Browsers en versies | Chrome ..., Firefox ..., Edge ..., Safari ... |
| Apparaten | ... |

## 2. Reeds uitgevoerd: unittests

Dit zijn de enige resultaten die al echt zijn uitgevoerd, op 2026-12-08 om 08:22 in de projectmap met PHP 8.5.4 (CLI). Ze horen bij TC-57 en TC-59. De medewerkerstests (UT-34 t/m UT-48, TC-58) bestaan nog niet en zijn dus niet uitgevoerd.

Commando: `php tests/regels_test.php`

```
OK   UT-01   maandag 1 uur = 24,00
OK   UT-02   donderdag 3 uur = 72,00
OK   UT-03   vrijdag 14:00 1 uur = 28,00
OK   UT-04   zaterdag 17:00-19:00 = 28 + 33,50
OK   UT-05   zondag 22:00-24:00 = 2 x 33,50
OK   UT-06   weekend of niet: donderdag
OK   UT-07   weekend of niet: vrijdag
OK   UT-08   8 volwassenen, 0 kinderen mag
OK   UT-09   9 volwassenen mag niet
OK   UT-10   6 volwassenen + 4 kinderen mag
OK   UT-11   7 volwassenen + 1 kind mag niet
OK   UT-12   6 volwassenen + 5 kinderen mag niet
OK   UT-13   0 volwassenen mag niet
OK   UT-14   maandag 20-22 mag (sluit 22:00)
OK   UT-15   maandag 21-23 mag niet
OK   UT-16   zaterdag 22-24 mag (sluit 24:00)
OK   UT-17   starten om 13:00 mag niet
OK   UT-18   datum in het verleden
OK   UT-19   meer dan 6 maanden vooruit
OK   UT-20   ongeldige datum 2030-02-30
OK   UT-21   5 uur is te lang
OK   UT-22   vandaag, starttijd al geweest
OK   UT-23   14-16 en 16-18 botsen niet
OK   UT-24   14-16 en 15-17 botsen
OK   UT-25   14-18 en 15-16 (omsloten) botsen
OK   UT-26   18-19 en 14-18 botsen niet
OK   UT-27   zaterdag 21-23 heeft magic bowlen
OK   UT-28   maandag 21-22 geen magic bowlen
OK   UT-29   klant mag wijzigen > 24 uur vooraf
OK   UT-30   klant mag niet wijzigen < 24 uur vooraf
OK   UT-31   score 300 is geldig
OK   UT-32   score 301 is ongeldig
OK   UT-33   score -5 / abc is ongeldig

33 geslaagd, 0 mislukt
```

Commando: `php tests/auth_test.php`

```
OK   AU-01   sterk wachtwoord is goed
OK   AU-02   te kort, geen hoofdletter en geen cijfer
OK   AU-03   zonder cijfer wordt afgekeurd
OK   AU-04   vierde poging: nog niet geblokkeerd
OK   AU-05   vijfde poging: geblokkeerd, teller terug op 0
OK   AU-06   blokkade loopt
OK   AU-07   blokkade voorbij
OK   AU-08   minuten over (naar boven)
OK   AU-09   beheerder mag medewerkerspagina
OK   AU-10   klant mag geen medewerkerspagina
OK   AU-11   medewerker mag geen beheerderspagina
OK   AU-12   terug-url: extern wordt index.php
OK   AU-13   terug-url: interne pagina blijft

13 geslaagd, 0 mislukt
```

| Testcase | Uitkomst | Datum |
|----------|----------|-------|
| TC-57 (UT-01 t/m UT-33) | Geslaagd: 33 geslaagd, 0 mislukt | 2026-12-08 |
| TC-59 (AU-01 t/m AU-13) | Geslaagd: 13 geslaagd, 0 mislukt | 2026-12-08 |
| TC-58 (UT-34 t/m UT-48) | Nog niet uitgevoerd (bestand bestaat nog niet) | ... |

De student herhaalt de unittests in de definitieve testronde (code kan zijn gewijzigd) en past de tabel hieronder dan aan.

## 3. Resultaten per testcase

Resultaat: Geslaagd / Mislukt / Niet uitvoerbaar (reden in Bevinding) / Nog niet uitgevoerd. Ernst: Kritiek / Hoog / Middel / Laag (alleen bij Mislukt).

### Inloggen, rollen en rechten (eis 11, 16, 19)

| Id | Eis | Soort | Resultaat | Datum | Bevinding | Ernst |
|---|---|---|---|---|---|---|
| TC-01 | F-11 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-02 | F-11 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-03 | F-11 | negatief/security | Nog niet uitgevoerd | ... | ... | ... |
| TC-04 | F-11, 19 | negatief/security | Nog niet uitgevoerd | ... | ... | ... |
| TC-05 | F-11 | functioneel/security | Nog niet uitgevoerd | ... | ... | ... |
| TC-06 | F-11, 16 | security | Nog niet uitgevoerd | ... | ... | ... |
| TC-07 | F-16 | security | Nog niet uitgevoerd | ... | ... | ... |
| TC-08 | F-16 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-09 | F-11, 16 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-10 | F-19 | security | Nog niet uitgevoerd | ... | ... | ... |
| TC-11 | F-11, 20 | security | Nog niet uitgevoerd | ... | ... | ... |

### Bezetting en beschikbaarheid (eis 14)

| Id | Eis | Soort | Resultaat | Datum | Bevinding | Ernst |
|---|---|---|---|---|---|---|
| TC-12 | F-14 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-13 | F-14 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-14 | F-14 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-15 | F-14 | functioneel | Vervallen (wijziging 2026-12-08: formulier weggehaald) | ... | ... | ... |
| TC-16 | F-14 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-17 | F-14 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-18 | F-14 | functioneel | Nog niet uitgevoerd | ... | ... | ... |

### Details inzien en aanpassen (eis 12)

| Id | Eis | Soort | Resultaat | Datum | Bevinding | Ernst |
|---|---|---|---|---|---|---|
| TC-19 | F-12 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-20 | F-12 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-21 | F-12, 15 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-22 | F-12, 20 | security | Nog niet uitgevoerd | ... | ... | ... |
| TC-23 | F-12 | functioneel/negatief | Nog niet uitgevoerd | ... | ... | ... |

### Reservering aanmaken (eis 15)

| Id | Eis | Soort | Resultaat | Datum | Bevinding | Ernst |
|---|---|---|---|---|---|---|
| TC-24 | F-15 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-25 | F-15 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-26 | F-15 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-27 | F-15 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-28 | F-15 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-29 | F-15 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-30 | F-15 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-31 | F-15 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-32 | F-15 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-33 | F-15 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-34 | F-15 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-35 | F-15 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-36 | F-15, 20 | negatief/security | Nog niet uitgevoerd | ... | ... | ... |
| TC-37 | F-13, 15 | functioneel | Nog niet uitgevoerd | ... | ... | ... |

### Wijzigen en annuleren (eis 13)

| Id | Eis | Soort | Resultaat | Datum | Bevinding | Ernst |
|---|---|---|---|---|---|---|
| TC-38 | F-13 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-39 | F-13 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-40 | F-13 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-41 | F-13 | negatief | Nog niet uitgevoerd | ... | ... | ... |
| TC-42 | F-13 | negatief | Nog niet uitgevoerd | ... | ... | ... |

### Security (eis 20)

| Id | Eis | Soort | Resultaat | Datum | Bevinding | Ernst |
|---|---|---|---|---|---|---|
| TC-43 | F-13, 20 | security | Nog niet uitgevoerd | ... | ... | ... |
| TC-44 | F-14, 20 | security | Nog niet uitgevoerd | ... | ... | ... |
| TC-45 | F-16, 20 | security | Nog niet uitgevoerd | ... | ... | ... |
| TC-46 | F-12, 20 | negatief/security | Nog niet uitgevoerd | ... | ... | ... |
| TC-47 | F-13, 20 | security | Nog niet uitgevoerd | ... | ... | ... |

### Responsive en browsers (eis 21)

| Id | Eis | Soort | Resultaat | Datum | Bevinding | Ernst |
|---|---|---|---|---|---|---|
| TC-48 | NF-01, 14, 15 | responsive | Nog niet uitgevoerd | ... | ... | ... |
| TC-49 | NF-01 | responsive | Nog niet uitgevoerd | ... | ... | ... |
| TC-50 | NF-01 | responsive | Nog niet uitgevoerd | ... | ... | ... |
| TC-51 | F-21 | functioneel/browser | Nog niet uitgevoerd | ... | ... | ... |
| TC-52 | F-21 | functioneel/browser | Nog niet uitgevoerd | ... | ... | ... |
| TC-53 | F-21 | functioneel/browser | Nog niet uitgevoerd | ... | ... | ... |
| TC-54 | F-21 | functioneel/browser | Nog niet uitgevoerd | ... | ... | ... |

### Privacy en cookies (eis 17, 18)

| Id | Eis | Soort | Resultaat | Datum | Bevinding | Ernst |
|---|---|---|---|---|---|---|
| TC-55 | F-17 | functioneel | Nog niet uitgevoerd | ... | ... | ... |
| TC-56 | F-18 | functioneel | Nog niet uitgevoerd | ... | ... | ... |

### Unittests

| Id | Eis | Soort | Resultaat | Datum | Bevinding | Ernst |
|---|---|---|---|---|---|---|
| TC-57 | UT | unit | Geslaagd | 2026-12-08 | ... | ... |
| TC-58 | UT | unit | Nog niet uitgevoerd | ... | ... | ... |
| TC-59 | F-11, UT | unit | Geslaagd | 2026-12-08 | ... | ... |

## 4. Samenvatting

| Aantal testcases | Geslaagd | Mislukt | Niet uitvoerbaar | Nog niet uitgevoerd |
|------------------|----------|---------|------------------|---------------------|
| 59 | 2 | ... | ... | 57 |

## 5. Openstaande bevindingen

| Nr | Testcase | Omschrijving | Ernst | Voorstel | Status (open/hersteld/hertest) |
|----|----------|--------------|-------|----------|--------------------------------|
| 1 | ... | ... | ... | ... | ... |

## 6. Conclusie

(Door de student in te vullen na de testronde: voldoet de realisatie aan de eisen 11 t/m 15 en de technische eisen 16 t/m 21? Welke eisen zijn niet of gedeeltelijk gehaald en waarom? Wat is het vervolg?)

...

Handtekening / datum: ...
