# 11 - Presentatie, demonstratie en review- en reflectieoverleg

Vastleggingsformulier. Wordt ingevuld tijdens en direct na de bijeenkomst. Alles met `...` is door de student in te vullen.

## 1. Gegevens

| Veld | Invulling |
|------|-----------|
| Datum en tijd | ... |
| Plaats / vorm | ... |
| Voorzitter | ... |
| Notulist | ... |
| Aanwezig | Student A: ... / Student B: ... / Student C: ... / Docent of opdrachtgever: ... |

## 2. Agenda (voorstel)

| Nr | Onderdeel | Tijd | Gedaan (ja/nee) |
|----|-----------|------|-----------------|
| 1 | Opening, doel en werkwijze | 5 min | ... |
| 2 | Demonstratie Student A (klant) | 10 min | ... |
| 3 | Demonstratie Student B (games) | 10 min | ... |
| 4 | Demonstratie Student C (medewerker), script in par. 5 | 10 min (5 tot 8 min demo plus vragen) | ... |
| 5 | Gemeenschappelijk deel: homepage, contact, login, cookies, privacy | 10 min | ... |
| 6 | Reviewoverleg: kwaliteit, testrapporten, beveiliging | 15 min | ... |
| 7 | Reflectieoverleg: samenwerking en eigen functioneren | 15 min | ... |
| 8 | Acties en afsluiting | 5 min | ... |

## 3. Demonstratie per kandidaat

| Kandidaat | Gedemonstreerd (eisen) | Werkte zoals bedoeld? | Opmerkingen |
|-----------|------------------------|-----------------------|-------------|
| Student A: ... | 1 t/m 5 | ... | ... |
| Student B: ... | 6 t/m 10 | ... | ... |
| Student C: ... | 11 t/m 15 | ... | ... |

## 4. Review

| Onderwerp | Student A | Student B | Student C |
|-----------|-----------|-----------|-----------|
| Testrapport gedeeld met team (ja/nee, datum) | ... | ... | ... |
| Testrapport doorgenomen, bevindingen besproken | ... | ... | ... |
| Code- of ontwerpreview door teamgenoot (wie) | ... | ... | ... |
| Beveiliging (OWASP/AVG) besproken | ... | ... | ... |

Vragen die gesteld zijn (aan wie, antwoord):

| Vraag | Van wie | Aan wie | Antwoord |
|-------|---------|---------|----------|
| ... | ... | ... | ... |

## 5. Demoscript Student C (5 tot 8 minuten)

Voorbereiding (voor de bijeenkomst, niet meetellen in de tijd):

- Database vers importeren met `bowling.sql` (testdata, datums zijn relatief).
- Site draaiend (XAMPP of `php -S 127.0.0.1:8092 -t . router.php`).
- Wachtwoorden van de testaccounts staan in `README.md` van het project; niet op het scherm tonen.
- Twee browservensters of tabs open: een als medewerker (Femke), een als klant (Anouk). Browser in apparaatmodus gereed voor 360 px.
- Controleer vooraf welke onderdelen werkelijk zijn gebouwd; pas het script aan en demonstreer niets wat er niet is.

| Tijd | Stap | Wat zeg en laat ik zien | Eis |
|------|------|--------------------------|-----|
| 0:00 | Introductie | Probleem van Golden Gate: telefoon leidt af, dubbele reserveringen, te veel gasten. Doel: medewerker reserveert snel en foutloos. Rolverdeling in 20 seconden. | - |
| 0:30 | Inloggen | Open inloggen.php. Eerst fout wachtwoord (algemene melding). Daarna inloggen als Femke (femke@goldengate.example). Landing op bezetting.php. Noem: persoonlijk account, rol uit de database, wachtwoorden gehasht. | 11, 16, 19 |
| 1:30 | Rechten | Wissel naar het klantvenster: als Anouk bezetting.php openen geeft 403. | 16 |
| 2:00 | Bezetting | Dagoverzicht van een dag met reserveringen (bijv. over 3 dagen): banen x uren, bezette cellen, vrije baan, bezettingsgraad. Vrije banen opvragen voor een uur. Wissel naar 360 px: rooster scrolt binnen het kader. | 14 |
| 3:30 | Nieuwe reservering | Klik een vrije cel of open Nieuwe reservering. Kies klant zonder account (naam en telefoon). Vul 9 volwassenen in: foutmelding. Pas aan naar 6 volwassenen en 4 kinderen (toegestaan, maximum met kinderen). Kies een tijdslot dat botst met de reservering van Jeroen Mulder op baan 4: foutmelding dubbele reservering. Kies een vrije baan, opslaan, prijs in samenvattingsbalk noemen. | 15 |
| 5:00 | Details en wijzigen | Open de nieuwe reservering. Pas snackpakket en opmerking aan. Verplaats naar een ander uur (prijs herberekend). Laat zien dat een script in de opmerking als tekst wordt getoond. | 12, 13 |
| 6:00 | Annuleren | Annuleren met bevestigingsstap. Laat zien: status geannuleerd, reservering blijft in de lijst (filter Geannuleerd), baan weer vrij in het bezettingsoverzicht. Noem waarom de gegevens bewaard blijven (bewaarplicht, geschillen, scores). | 13, 14 |
| 7:00 | Kwaliteit | Toon `php tests/regels_test.php` (en medewerkertests als die bestaan) en de testrapport-samenvatting. Noem de OWASP-punten: CSRF, prepared statements, rolcontrole. | 20 |
| 7:45 | Afsluiting | Wat werkt, wat niet, wat ik zou verbeteren. Vragen. | - |

Reserveplan als iets niet werkt: laat het testgeval uit `06-testplan.md` zien en vermeld eerlijk dat de functie niet af is.

## 6. Feedback aan alle teamleden

| Aan | Van | Wat ging goed (tops) | Wat kan beter (tips) |
|-----|-----|----------------------|----------------------|
| Student A: ... | ... | ... | ... |
| Student A: ... | ... | ... | ... |
| Student B: ... | ... | ... | ... |
| Student B: ... | ... | ... | ... |
| Student C: ... | ... | ... | ... |
| Student C: ... | ... | ... | ... |

## 7. Reflectie op samenwerking

| Onderwerp | Bevinding |
|-----------|-----------|
| Communicatie in het team | ... |
| Taakverdeling en afspraken nagekomen | ... |
| Wat nemen we mee naar een volgend project | ... |

## 8. Acties

| Nr | Actie | Wie | Deadline | Status |
|----|-------|-----|----------|--------|
| 1 | ... | ... | ... | ... |

## 9. Afsluiting

Handtekening / akkoord notulen:

| Naam | Datum | Akkoord |
|------|-------|---------|
| ... | ... | ... |
