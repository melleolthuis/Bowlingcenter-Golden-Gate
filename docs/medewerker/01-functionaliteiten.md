# 01 - Functionaliteiten (Student C, Medewerker)

Project: online reserveringssysteem Bowlingcenter Golden Gate (opdrachtgever: Donny en Walter de Vries, uitvoerder: Software Squad).
Student: ... (naam invullen) - Rol in het team: Student C, Medewerker, eisen 11 t/m 15.

## 1. Uitgangspunten uit de casus

- Medewerkers loggen in met een persoonlijk account; klanten maken zelf een account.
- Het systeem wordt veel op mobiel gebruikt, daarnaast tablet en laptop (mobile first).
- 8 banen (baan 7 en 8 hebben automatische hekjes). Per baan maximaal 8 volwassenen, of maximaal 6 volwassenen + 4 kinderen.
- Open elke dag vanaf 14:00; doordeweeks tot 22:00, in het weekend tot 24:00. Weekend 22:00-24:00 is magic bowlen op elke baan.
- Tarieven per uur per baan: ma t/m do 24,00; vr/za/zo 14-18 uur 28,00; vr/za/zo 18-24 uur 33,50.
- Opties: snackpakket basis of luxe, kinderpartij (chips, cola, verrassing), vrijgezellenfeest.
- Probleem dat opgelost wordt: de telefoon leidt medewerkers af en er ontstaan fouten (dubbele reserveringen, te veel gasten per baan).
- Randvoorwaarde: de ontwikkelaars zorgen voor testdata (zie `bowling.sql`).

De rekenregels staan in `includes/regels.php`, de vaste waarden in `includes/config.php`. Deze documentatie verwijst daarnaar met functienamen en de unittests `UT-xx` uit `tests/regels_test.php`.

## 2. Overzicht en afbakening van de eisen 11 t/m 15

De eisen 12, 13 en 15 overlappen in de formulering van de opdracht. Voor dit project is de grens als volgt getrokken (ontwerpkeuze, ook uitgelegd in `04-ontwerp-individueel.md`, par. 2.3):

| Id | Eis | Kern | Pagina (ontwerp) | Raakt wat |
|----|-----|------|------------------|-----------|
| F-11 | Inloggen medewerker | Persoonlijk account, rolcontrole | `inloggen.php` + `beveiligPagina()` | Alleen toegang |
| F-12 | Details inzien en aanpassen | Een bestaande reservering bekijken en de **gegevens** wijzigen: contactgegevens, aantal gasten, snackpakket, opties, opmerking | `reserveringen.php?id=` | Wijzigt niet het tijdstip of de baan |
| F-13 | Wijzigen en annuleren | Een bestaande reservering **verplaatsen** (datum, starttijd, uren, baan) of **annuleren** (status `geannuleerd`, rij blijft bewaard, baan weer vrij) | `reserveringen.php?id=` (acties) | Wijzigt het tijdslot; vereist opnieuw beschikbaarheidscontrole |
| F-14 | Inzicht bezetting en beschikbaarheid | Dagoverzicht banen x uren, beschikbare banen op een moment, bezettingsgraad, lijst met filters | `bezetting.php`, `reserveringen.php` | Alleen lezen |
| F-15 | Reservering aanmaken | Een **nieuwe** reservering invoeren namens een klant, met of zonder account | `reservering_nieuw.php` | Maakt een nieuwe rij |

Afbakening in een zin: F-15 maakt een reservering, F-12 past de inhoud ervan aan, F-13 verplaatst of annuleert hem. Alle drie gebruiken dezelfde controles (gasten, openingstijden, overlap, prijs) zodat er maar een plek is waar de regels staan.

### Buiten scope voor Student C

- Reserveren en beheren door de klant zelf, e-mailbevestiging aan de klant (eisen 1-5, Student A).
- Spelers, games, scores en grafiek (eisen 6-10, Student B).
- Homepage, contactformulier, registreren, cookiemelding en privacystatement: gemeenschappelijk, zie `05-ontwerp-team.md`.
- Betalen, facturen, kassakoppeling, rapportage over meerdere maanden.

## 3. Gemeenschappelijke functionaliteit (kort, uitgewerkt in `05-ontwerp-team.md`)

| Id | Functionaliteit | Eis | Eigen bijdrage Student C |
|----|-----------------|-----|--------------------------|
| G-01 | Homepage met visie, kinder- en vrijgezellenfeesten, tarieven, openingstijden | casus | Deel volgens taakverdeling (voorstel in 05) |
| G-02 | Contactformulier (bericht naar e-mail van het bowlingcenter) | casus | Deel volgens taakverdeling |
| G-03 | Inloggen, uitloggen, rollen en rechten | 11, 16 | Medewerkerskant: F-11 en rolcontrole |
| G-04 | Privacystatement-link in de footer | 17 | Controle in testplan |
| G-05 | Cookiemelding met instellingen | 18 | Controle in testplan |
| G-06 | Wachtwoorden onomkeerbaar opgeslagen | 19 | `password_hash` / `password_verify`, getest in TC-10 |
| G-07 | Beveiliging en persoonsgegevens (AVG, OWASP) | 20 | Onderbouwing in 04, par. 12 en 13 |
| G-08 | Werkt in alle browsers | 21 | Browsertests TC-51 t/m TC-54 |

## 4. Uitwerking per user story

Elke story heeft: user story, acceptatiecriteria (Gegeven/Wanneer/Dan), randgevallen. De unittest-koppeling staat in `02-planning.md` en `06-testplan.md`.

### F-11 Inloggen als medewerker

**Story.** Als medewerker wil ik kunnen inloggen om toegang te krijgen tot het systeem, zodat ik mijn taken en verantwoordelijkheden kan uitvoeren.

**Acceptatiecriteria**

| Nr | Gegeven | Wanneer | Dan |
|----|---------|---------|-----|
| F-11.1 | Ik heb een medewerkersaccount | ik een juist e-mailadres en wachtwoord invul | word ik ingelogd en doorgestuurd naar de medewerkerspagina's (landingspagina: `bezetting.php`) |
| F-11.2 | Ik ben niet ingelogd | ik een medewerkerspagina direct open | word ik naar `inloggen.php` gestuurd en kom na inloggen terug op de gevraagde pagina (alleen interne doelen, `veiligeTerugUrl()`) |
| F-11.3 | Ik vul een fout wachtwoord of onbekend e-mailadres in | ik verstuur het formulier | zie ik een algemene foutmelding die niet verraadt welk van de twee fout is |
| F-11.4 | Ik heb 5 keer een fout wachtwoord ingevuld | ik opnieuw probeer in te loggen | is het account 10 minuten geblokkeerd (`MAX_POGINGEN`, `BLOKKADE_MINUTEN`) en zie ik hoeveel minuten nog |
| F-11.5 | Ik ben ingelogd als medewerker | ik op Uitloggen klik | wordt de sessie vernietigd en kom ik op de homepage |
| F-11.6 | Ik ben ingelogd als klant | ik een medewerkerspagina open | krijg ik een nette 403-pagina |
| F-11.7 | Ik ben ingelogd als beheerder | ik een medewerkerspagina open | heb ik toegang (beheerder mag ook medewerkerspagina's, `rolToegestaan()`) |

**Randgevallen:** wachtwoord met meer dan 72 tekens (bcrypt-grens); sessie verlopen tijdens het invullen van een formulier (formulier wordt niet opgeslagen, medewerker moet opnieuw inloggen); twee medewerkers tegelijk ingelogd op verschillende apparaten (toegestaan, persoonlijke sessies); open redirect via `?terug=` wordt genegeerd.

**Afbakening:** registreren van klanten en accountbeheer horen bij het gemeenschappelijke deel. Medewerkersaccounts worden door de beheerder of via de database aangemaakt (zie `bowling.sql`); er is geen zelfregistratie als medewerker.

---

### F-12 Details van een reservering inzien en aanpassen

**Story.** Als medewerker wil ik de details van een reservering kunnen inzien en aanpassen, zodat ik klanten kan helpen met hun reserveringen.

**Acceptatiecriteria**

| Nr | Gegeven | Wanneer | Dan |
|----|---------|---------|-----|
| F-12.1 | Er bestaat een reservering | ik de detailpagina open | zie ik baan, datum, tijd, uren, gasten (volwassenen/kinderen), opties, opmerking, prijs, status, klantgegevens (account of gast), wie de reservering maakte en wanneer |
| F-12.2 | De reservering is van een klant met account | ik de details bekijk | zie ik naam, e-mail en telefoon van dat account (niet het wachtwoord) |
| F-12.3 | De reservering is van een klant zonder account | ik de details bekijk | zie ik `gast_naam`, `gast_email` en `gast_telefoon` |
| F-12.4 | Een actieve reservering in de toekomst | ik het aantal gasten, het snackpakket, de opties of de opmerking wijzig en opsla | worden de gegevens gecontroleerd met `valideerGasten()`, wordt de prijs opnieuw berekend en zie ik een succesmelding |
| F-12.5 | Ik vul ongeldige gasten in (bijv. 9 volwassenen) | ik opsla | wordt er niets opgeslagen en zie ik per veld de foutmelding |
| F-12.6 | De opmerking bevat HTML of script | de pagina wordt getoond | wordt de tekst als tekst getoond (uitvoer met `e()`) |
| F-12.7 | De reservering is geannuleerd of ligt in het verleden | ik de detailpagina open | zie ik alle gegevens maar kan ik niets aanpassen; de reden staat bij de knoppen |
| F-12.8 | Ik open een id dat niet bestaat of geen getal is | de pagina laadt | zie ik een 404-pagina |

**Randgevallen:** twee medewerkers bewerken dezelfde reservering tegelijk (laatste opslag wint; `gewijzigd`-tijdstip wordt getoond; zie risico R-06 in 02); opmerking van precies 500 tekens (kolomgrens `VARCHAR(500)`); lege opmerking; gast zonder e-mail en zonder telefoon (niet toegestaan, zie F-15.3).

**Afbakening:** datum, starttijd, aantal uren en baan wijzigen valt onder F-13.

---

### F-13 Reserveringen wijzigen en annuleren

**Story.** Als medewerker wil ik reserveringen kunnen maken, wijzigen en annuleren. Annuleren betekent dat de reservering bewaard blijft maar wordt aangemerkt als annulering; de baan komt weer beschikbaar.

**Acceptatiecriteria (wijzigen = verplaatsen)**

| Nr | Gegeven | Wanneer | Dan |
|----|---------|---------|-----|
| F-13.1 | Een actieve reservering in de toekomst | ik datum, starttijd, uren of baan wijzig naar een vrij tijdslot | wordt de reservering verplaatst en de prijs opnieuw berekend met `berekenPrijs()` |
| F-13.2 | Het nieuwe tijdslot botst met een andere actieve reservering op dezelfde baan | ik opsla | wordt de wijziging geweigerd met een melding en blijft het oude tijdslot bestaan |
| F-13.3 | Ik verplaats een reservering een uur op | ik opsla | telt de reservering zelf niet mee als conflict (alleen andere reserveringen) |
| F-13.4 | Het nieuwe tijdslot ligt buiten de openingstijden | ik opsla | wordt het geweigerd (`valideerTijdslot()`) |
| F-13.5 | Ik ben medewerker en het tijdslot begint over minder dan 24 uur | ik wijzig of annuleer | is dat toegestaan: de 24-uurgrens (`klantMagWijzigen()`) geldt alleen voor klanten |

**Acceptatiecriteria (annuleren)**

| Nr | Gegeven | Wanneer | Dan |
|----|---------|---------|-----|
| F-13.6 | Een actieve reservering in de toekomst | ik op Annuleren klik en dit bevestig | wordt `status` = `geannuleerd`, `geannuleerd_op` = nu en `geannuleerd_door` = mijn id; de rij blijft bewaard |
| F-13.7 | Een reservering is geannuleerd | ik het bezettingsoverzicht van die dag open | is de baan op dat tijdstip weer beschikbaar en kan er opnieuw op geboekt worden |
| F-13.8 | Een reservering is al geannuleerd | ik nogmaals annuleer of wijzig | is dat niet mogelijk (knoppen ontbreken; een handmatige POST wordt geweigerd) |
| F-13.9 | Ik klik per ongeluk op Annuleren | de bevestigingsstap verschijnt | gebeurt er niets tot ik bevestig |
| F-13.10 | Annuleren gebeurt via een formulier | iemand een annuleer-URL via een link aanroept (GET of POST zonder token) | gebeurt er niets (alleen POST met geldig CSRF-token) |

**Randgevallen:** reservering in het verleden (niet meer wijzigbaar of annuleerbaar; spelers en scores van Student B blijven intact); verplaatsen naar een andere dag waar een andere tarief geldt (prijs verandert, getoond voor opslaan); verplaatsen over de magic-bowlen-grens van 22:00; twee medewerkers annuleren tegelijk dezelfde reservering (tweede krijgt melding "al geannuleerd").

**Afbakening:** een nieuwe reservering maken valt onder F-15; alleen de inhoud aanpassen onder F-12. Verwijderen (DELETE) bestaat niet: een annulering bewaart de gegevens (zie motivering in 04, par. 12.3).

---

### F-14 Inzicht in reserveringen en beschikbare banen

**Story.** Als medewerker wil ik op een eenvoudige manier inzicht hebben in de reserveringen en beschikbare banen op een bepaald moment, zodat ik bezettingsgraad en beschikbaarheid kan beheren.

**Acceptatiecriteria**

| Nr | Gegeven | Wanneer | Dan |
|----|---------|---------|-----|
| F-14.1 | Ik ben ingelogd als medewerker | ik `bezetting.php` open | zie ik het dagoverzicht van vandaag: 8 banen x openingsuren (14-22 doordeweeks, 14-24 weekend) |
| F-14.2 | Het dagoverzicht staat open | ik een andere datum kies (vorige/volgende dag of datumveld) | wordt het overzicht van die dag getoond; de URL bevat de datum (`?datum=JJJJ-MM-DD`) |
| F-14.3 | Er is een actieve reservering | ik het overzicht bekijk | zie ik de bezette uren per baan met naam van de klant en aantal gasten; klik leidt naar de details |
| F-14.4 | Een reservering is geannuleerd | ik het overzicht bekijk | telt die niet als bezet |
| F-14.5 | Ik kies een datum en een uur | ik de beschikbaarheid opvraag | zie ik de lijst van vrije banen op dat moment (met hekjes-aanduiding) en het aantal |
| F-14.6 | Het overzicht staat open | ik naar de samenvatting kijk | zie ik de bezettingsgraad van de dag als percentage: bezette baanuren gedeeld door beschikbare baanuren (8 x openingsuren) |
| F-14.7 | Ik open `reserveringen.php` | ik filter op datum, status (actief/geannuleerd) of zoekterm (naam, e-mail, telefoon) | zie ik de passende reserveringen, standaard de komende reserveringen gesorteerd op datum en tijd |
| F-14.8 | Ik gebruik een telefoon (360 px breed) | ik het overzicht open | blijft het bruikbaar: de pagina scrolt niet horizontaal, het rooster scrolt binnen zijn eigen kader of wordt per baan als kaart getoond |
| F-14.9 | Een datum in de URL is ongeldig | de pagina laadt | wordt vandaag getoond met een melding, geen foutpagina |

**Randgevallen:** een reservering van 3 uur die over meerdere cellen loopt; een dag zonder reserveringen (0%); weekend versus doordeweeks (aantal uren verschilt dus noemer van de bezettingsgraad); een datum ver in het verleden (alleen lezen) of meer dan 6 maanden vooruit (wel te bekijken, leeg).

**Afbakening:** geen grafieken over weken of maanden, geen export; dit is het inzicht voor "een bepaald moment".

---

### F-15 Reserveringen aanmaken

**Story.** Als medewerker wil ik reserveringen kunnen aanmaken, zodat ik klanten kan helpen bij het plannen en beheren van hun activiteiten.

**Acceptatiecriteria**

| Nr | Gegeven | Wanneer | Dan |
|----|---------|---------|-----|
| F-15.1 | Ik ben ingelogd als medewerker | ik `reservering_nieuw.php` open | zie ik een formulier: klant (account zoeken of gast), datum, starttijd, aantal uren, baan, volwassenen, kinderen, snackpakket, kinderpartij, vrijgezellenfeest, opmerking |
| F-15.2 | De klant heeft een account | ik de klant zoek op e-mailadres of naam en kies | wordt `klant_id` gevuld en worden de gegevens uit het account gebruikt |
| F-15.3 | De klant heeft geen account | ik naam en minstens een van telefoon of e-mailadres invul | wordt de reservering opgeslagen met `klant_id` = NULL en `gast_naam`, `gast_email`, `gast_telefoon` |
| F-15.4 | Alle gegevens zijn geldig en de baan is vrij | ik opsla | wordt de reservering aangemaakt met status `actief`, `gemaakt_door` = mijn id, en de prijs berekend met `berekenPrijs()`; ik zie een bevestiging met de prijs |
| F-15.5 | De baan is op dat tijdstip al bezet | ik opsla | wordt het geweigerd met de melding dat de baan al gereserveerd is (dubbele reservering onmogelijk) |
| F-15.6 | Ik kies 9 volwassenen, 7 volwassenen + 1 kind, of 6 volwassenen + 5 kinderen | ik opsla | zie ik een foutmelding bij het betreffende veld (`valideerGasten()`) |
| F-15.7 | Starttijd + uren valt buiten de openingstijden | ik opsla | zie ik een foutmelding (`valideerTijdslot()`) |
| F-15.8 | De datum ligt in het weekend en het slot loopt na 22:00 | ik het formulier invul | zie ik een aanduiding dat het magic bowlen is (`heeftMagicBowlen()`) |
| F-15.9 | Het formulier wordt twee keer snel na elkaar verstuurd, of twee medewerkers boeken tegelijk dezelfde baan | beide posten | slaagt er hooguit een (transactie met `SELECT ... FOR UPDATE`, zie 04, par. 5) |
| F-15.10 | Ik vul niet alle verplichte velden in | ik opsla | blijven de ingevulde waarden staan en staat er een foutmelding per veld |
| F-15.11 | De starttijd is binnen 24 uur | ik opsla | is dat toegestaan voor medewerkers (zie F-13.5) |
| F-15.12 | De baan staat open | ik via het bezettingsoverzicht op een vrije cel klik | is datum, uur en baan in het formulier voorgevuld (Should, zie 02) |

**Randgevallen:** klant bestaat al als account maar medewerker vult toch gastgegevens in (waarschuwing bij zelfde e-mailadres als bestaand account); reserveren voor vandaag met starttijd al geweest; 4 uur (maximum `MAX_UREN`) tot sluitingstijd; opmerking langer dan 500 tekens; reservering over de tariefgrens 18:00 (`berekenPrijs()` rekent elk uur apart, UT-04).

**Afbakening:** dit is de medewerkersvariant. Reserveren door de klant zelf met eigen account is eis 1-5. De controle- en prijsfuncties zijn gedeeld, zodat beide kanten dezelfde regels toepassen.

---

## 5. Technische eisen 16 t/m 22 (voor zover relevant voor Medewerker)

| Id | Eis | Wat betekent het voor de medewerkerspagina's | Hoe aangetoond |
|----|-----|----------------------------------------------|----------------|
| F-16 | 16 verschillende rollen | Rollen `klant`, `medewerker`, `beheerder` (ENUM in `gebruikers.rol`); elke medewerkerspagina roept `beveiligPagina($pdo, 'medewerker')` aan; beheerder mag medewerkerspagina's ook (AU-09) | TC-06 t/m TC-09, rechtenmatrix in 04 |
| F-17 | 17 link naar privacystatement | Link in de footer van elke pagina, ook van de medewerkerspagina's | TC-55 |
| F-18 | 18 cookiemelding met instellen | Cookiebanner (`includes/cookiebanner.php`, `js/cookies.js`) verschijnt bij eerste bezoek; keuze blijft bewaard (`COOKIE_KEUZE_NAAM`) | TC-56 |
| F-19 | 19 wachtwoorden geencrypteerd (onomkeerbaar) | Alleen `password_hash` (bcrypt) in `gebruikers.wachtwoord`; vergelijken met `password_verify` | TC-10 |
| F-20 | 20 algemene richtlijnen beveiliging en persoonsgegevens | OWASP Top 10 en AVG, zie 04, par. 12 en 13 | TC-43 t/m TC-47 |
| F-21 | 21 werkt in alle browsers | Standaard HTML/CSS, geen browserspecifieke functies; test in Chrome, Firefox, Edge en Safari | TC-51 t/m TC-54 |
| F-22 | 22 (randvoorwaarde, geen eis in de lijst: testdata) | Testdata in `bowling.sql` (accounts, 7 reserveringen incl. een annulering en een gast zonder account) | par. 3 in `06-testplan.md` |

Opmerking: de opdracht noemt de technische eisen/wensen 16 t/m 21; de randvoorwaarde (testdata door ontwikkelaars) is hier voor het gemak als F-22 genummerd.

## 6. Niet-functionele aanvullingen voor Student C

| Id | Eis | Toelichting |
|----|-----|-------------|
| NF-01 | Mobile first, werkt vanaf 360 px | Rooster en formulieren bruikbaar met een duim; knoppen minimaal 44 px hoog |
| NF-02 | Huisstijl | Rood, geel, crème, grijs, wit; lettertype Arial 12 pt; kaarten en een donkere samenvattingsbalk (zie 04, par. 10) |
| NF-03 | Toegankelijkheid basis | Labels bij velden, foutmeldingen met `role="alert"`, voldoende contrast, bediening met toetsenbord |
| NF-04 | Foutafhandeling | Geen technische details naar de gebruiker; fouten naar het serverlog |
| NF-05 | Onderhoudbaarheid | Regels in `includes/regels.php` (puur, testbaar); SQL alleen in eigen functiebestand voor de medewerker (voorstel `includes/medewerker_functies.php`) |
