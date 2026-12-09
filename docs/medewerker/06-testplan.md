# 06 - Testplan (Student C, Medewerker)

## 1. Testdoelen

1. Aantonen dat de eisen 11 t/m 15 werken zoals beschreven in `01-functionaliteiten.md` (acceptatiecriteria F-11 t/m F-15).
2. Aantonen dat de bedrijfsregels van de casus afgedwongen worden: geen dubbele reserveringen, maximaal 8 volwassenen of 6 + 4 kinderen per baan, openingstijden, tarieven, magic bowlen.
3. Aantonen dat annuleren de reservering bewaart en de baan weer beschikbaar maakt.
4. Aantonen dat rollen en rechten werken (alleen medewerker en beheerder bij de medewerkerspagina's) en dat de belangrijkste OWASP-risico's uit `04-ontwerp-individueel.md` zijn afgedekt (CSRF, SQL-injectie, XSS, IDOR).
5. Aantonen dat de pagina's bruikbaar zijn op mobiel, tablet en laptop en in meerdere browsers (technische eis 21).

## 2. Aanpak

| Laag | Aanpak | Hulpmiddel |
|------|--------|------------|
| Unittests | Pure functies zonder database of sessie. Bestaand: `tests/regels_test.php` (UT-01 t/m UT-33) en `tests/auth_test.php` (AU-01 t/m AU-13). Gepland: `tests/medewerker_test.php` (UT-34 t/m UT-48, zie `02-planning.md`). | `php tests/<bestand>.php` |
| Functioneel | Handmatig in de browser aan de hand van de testcases, met de testdata uit `bowling.sql`. Elk resultaat wordt in `07-testrapport.md` vastgelegd. | Browser, phpMyAdmin voor controle in de database |
| Negatief | Ongeldige invoer, verkeerde rol, gelijktijdig gebruik. | Browser, ontwikkelaarstools |
| Security | Handmatige controle per OWASP-punt (CSRF-token verwijderen, SQL-tekens, script in opmerking, id's wijzigen). | Ontwikkelaarstools van de browser |
| Responsive en browsers | 360 px, 768 px, 1366 px en minimaal Chrome, Firefox, Edge; Safari indien beschikbaar. | Apparaatmodus van de browser, eigen telefoon |

Volgorde: eerst unittests (snel, geven vertrouwen in de regels), daarna functioneel per eis, daarna negatief en security, daarna responsive en browsers.

Afspraken over uitvoering:

- Voor elke testronde `bowling.sql` opnieuw importeren (het bestand vervangt de database en gebruikt datums relatief aan vandaag), zodat de uitgangssituatie gelijk is.
- Een test is geslaagd als het resultaat **precies** overeenkomt met het verwachte resultaat. Afwijkingen worden met ernst genoteerd en na herstel opnieuw getest (hertest in de kolom Bevinding).
- Ernst: Kritiek (blokkeert gebruik of is een beveiligingsgat), Hoog (functie werkt niet goed), Middel (omweg mogelijk), Laag (cosmetisch).
- Testcases waarvoor de pagina nog niet bestaat, krijgen resultaat "Niet uitvoerbaar" met reden. Zo wordt niets als geslaagd gemeld wat niet gerealiseerd is.

## 3. Omgeving en testdata

| Onderdeel | Waarde |
|-----------|--------|
| Server | XAMPP of vergelijkbaar, Apache, PHP 8.x, MariaDB |
| Database | `bowling`, aangemaakt met `bowling.sql` |
| Browsers | Chrome, Firefox, Edge, Safari (indien beschikbaar), versies in te vullen in het rapport |
| Apparaten | Laptop, telefoon (of apparaatmodus), tablet (of apparaatmodus) |
| Mail | Geen mailserver: berichten komen in tabel `uitgaande_mail` |

Accounts (wachtwoorden: zie README van het project en de opmerking boven de INSERT in `bowling.sql`; niet herhaald in dit document):

| Naam | E-mail | Rol | Gebruik in tests |
|------|--------|-----|------------------|
| Femke Bakker | femke@goldengate.example | medewerker | Hoofdaccount voor medewerkerstests |
| Ruben Smit | ruben@goldengate.example | medewerker | Blokkade (TC-04), tweede medewerker voor gelijktijdig gebruik |
| Walter de Vries | walter@goldengate.example | beheerder | TC-08 |
| Anouk Jansen | anouk@example.com | klant | Klant met account; rol-/IDOR-tests |
| Kees de Boer | kees@example.com | klant | Eigenaar van andermans reservering (TC-45) |
| Sanne Visser | sanne@example.com | klant | Heeft een geannuleerde reservering |

Reserveringen in de testdata (datums relatief aan het moment van importeren):

| Wie | Baan | Wanneer | Bijzonder |
|-----|------|---------|-----------|
| Anouk Jansen | 1 | over 3 dagen, 15:00, 2 uur | 4 volwassenen, snackpakket basis |
| Anouk Jansen | 7 | over 10 dagen, 16:00, 2 uur | 4 volwassenen + 4 kinderen, kinderpartij |
| Kees de Boer | 2 | over 3 dagen, 15:00, 1 uur | 8 volwassenen (maximum) |
| Kees de Boer | 3 | over 5 dagen, 18:00, 2 uur | vrijgezellenfeest |
| Jeroen Mulder (gast, geen account) | 4 | over 3 dagen, 16:00, 3 uur | telefonisch, klant zonder account |
| Sanne Visser | 5 | over 7 dagen, 14:00, 2 uur | status geannuleerd |
| Anouk Jansen | 1 | 14 dagen geleden | verleden, met spelers, games en scores |

De dag van de week verschilt per importmoment; daardoor kunnen prijzen en openingstijden per dag anders zijn. Kies voor tests met doordeweeks of weekend zelf een concrete datum in de toekomst (bijv. de eerstvolgende maandag en zaterdag).

Testdata die de tester zelf toevoegt (nieuwe reserveringen) wordt na de ronde weggegooid door opnieuw te importeren.

## 4. Status van de code bij het schrijven

`inloggen.php`, `uitloggen.php`, `includes/` (auth, functies, regels, menu), `bowling.sql` en de tests bestonden al. `bezetting.php`, `reserveringen.php` (ook voor de detailweergave `?id=`) en `reservering_nieuw.php` waren nog stubs. Hun testcases (TC-12 t/m TC-47 en de responsivetests daarop) zijn dus pas uit te voeren nadat Student C ze heeft gebouwd. De testcases beschrijven het ontworpen gedrag. In het rapport wordt per case vastgelegd of de pagina bestond.

## 5. Testcases

Soorten: unit, functioneel, negatief, security, responsive (en browser). Prioriteit: Hoog = moet slagen voor oplevering.

### Inloggen, rollen en rechten (eis 11, 16, 19)

| Id | Eis | Voorwaarde | Stappen | Verwacht resultaat | Soort | Prio |
|---|---|---|---|---|---|---|
| TC-01 | F-11 | Testdata geladen; niet ingelogd | 1. Open inloggen.php. 2. Vul e-mail en wachtwoord van medewerker Femke in (zie README). 3. Verstuur. | Ingelogd; doorgestuurd naar bezetting.php; menu toont Bezetting, Reserveringen, Nieuwe reservering en Uitloggen | functioneel | Hoog |
| TC-02 | F-11 | Niet ingelogd | 1. Vul het juiste e-mailadres van Femke in met een fout wachtwoord. 2. Verstuur. | Algemene foutmelding; niet ingelogd; geen verklapping of e-mail of wachtwoord fout is | negatief | Hoog |
| TC-03 | F-11 | Niet ingelogd | 1. Vul een onbekend e-mailadres in met willekeurig wachtwoord. 2. Verstuur. | Exact dezelfde melding als TC-02 (geen account-enumeratie) | negatief/security | Middel |
| TC-04 | F-11, 19 | Account van Ruben bestaat, niet geblokkeerd | 1. Voer 5 keer na elkaar een fout wachtwoord in voor Ruben. 2. Probeer daarna met het juiste wachtwoord. 3. Controleer geblokkeerd_tot in de database. | Na de 5e poging melding met blokkade van 10 minuten; ook juist wachtwoord wordt in die tijd geweigerd (AU-04 t/m AU-08); na 10 minuten (of reset in database) kan inloggen weer | negatief/security | Hoog |
| TC-05 | F-11 | Ingelogd als medewerker | 1. Klik Uitloggen. 2. Gebruik de browserknop Terug. 3. Probeer bezetting.php te openen. | Sessie beeindigd; bezetting.php stuurt naar inloggen.php; geen gegevens zichtbaar uit de cache van de vorige pagina bij herladen | functioneel/security | Hoog |
| TC-06 | F-11, 16 | Niet ingelogd | 1. Open direct bezetting.php, reserveringen.php, reservering_nieuw.php en reserveringen.php?id=1. | Elke pagina stuurt naar inloggen.php met melding; na inloggen als medewerker terug naar de gevraagde pagina | security | Hoog |
| TC-07 | F-16 | Ingelogd als klant (Anouk) | 1. Open bezetting.php, reserveringen.php, reservering_nieuw.php. | 403-pagina 'Geen toegang' bij elke pagina; geen gegevens zichtbaar; menu toont geen medewerkerslinks (AU-10) | security | Hoog |
| TC-08 | F-16 | Ingelogd als beheerder (Walter) | 1. Open bezetting.php en reserveringen.php. | Na inloggen landt de beheerder op contactberichten.php; bezetting.php en reserveringen.php zijn voor hem via URL toegankelijk (AU-09) | functioneel | Middel |
| TC-09 | F-11, 16 | Ingelogd als medewerker | 1. Bekijk het menu op mobiel en breed. | Alleen medewerkersitems en gemeenschappelijke items; geen 'Mijn reserveringen' of beheerderspagina's | functioneel | Laag |
| TC-10 | F-19 | Toegang tot de database (phpMyAdmin) | 1. Bekijk de kolom gebruikers.wachtwoord. 2. Maak als test een nieuw account of wijzig een wachtwoord en kijk opnieuw. | Alleen bcrypt-hashes (beginnen met $2y$), geen leesbare wachtwoorden; dezelfde wachtwoorden hebben verschillende hashes (salt) | security | Hoog |
| TC-11 | F-11, 20 | Browser met ontwikkelaarstools | 1. Noteer het sessiecookie (PHPSESSID) voor het inloggen. 2. Log in. 3. Vergelijk het cookie en bekijk de cookie-eigenschappen. | Sessie-id is gewijzigd na inloggen (session fixation voorkomen); cookie heeft HttpOnly en SameSite | security | Middel |

### Bezetting en beschikbaarheid (eis 14)

| Id | Eis | Voorwaarde | Stappen | Verwacht resultaat | Soort | Prio |
|---|---|---|---|---|---|---|
| TC-12 | F-14 | Ingelogd als medewerker (Femke) | 1. Open bezetting.php zonder datum. | Dagoverzicht van vandaag met 8 banen (7 en 8 met hekjes-markering) en uurkolommen vanaf 14:00 | functioneel | Hoog |
| TC-13 | F-14 | Ingelogd als medewerker (Femke); kies een maandag en daarna een zaterdag | 1. Kies een doordeweekse datum. 2. Kies een zaterdag. | Doordeweeks eerste uur 14 en laatste uur 21 (sluit 22:00); zaterdag laatste uur 23 (sluit 24:00), uren vanaf 22 als magic bowlen gemarkeerd | functioneel | Hoog |
| TC-14 | F-14 | (Bezet is sinds 2026-12-08 een groen blok.) Ingelogd als medewerker (Femke); testdata: reservering Jeroen Mulder (gast, baan 4, 3 uur, 16:00) en geannuleerde reservering van Sanne Visser (baan 5) | 1. Ga naar de datum van Jeroen Mulder. 2. Controleer baan 4. 3. Ga naar de datum van de annulering van Sanne Visser en controleer baan 5. | Baan 4 is bezet 16:00-19:00 met naam; baan 5 is op de annuleringsdatum vrij (geannuleerd telt niet mee) | functioneel | Hoog |
| TC-15 | F-14 | **Vervallen (wijziging 2026-12-08): het formulier 'Welke banen zijn vrij?' is op verzoek weggehaald; het rooster toont de vrije banen.** Ingelogd als medewerker (Femke) | 1. Kies datum van Jeroen Mulder en uur 17:00. 2. Vraag de vrije banen op. | Lijst toont 7 van 8 banen (baan 4 ontbreekt) plus eventueel andere bezette banen op dat moment; hekjes-banen aangegeven; aantal klopt met het rooster | functioneel | Hoog |
| TC-16 | F-14 | Ingelogd als medewerker (Femke) | 1. Open een dag met bekende reserveringen. 2. Tel de bezette baanuren handmatig uit het rooster. 3. Vergelijk met de getoonde bezettingsgraad. | Percentage = bezette baanuren / (8 x openingsuren) x 100: doordeweeks noemer 64, weekend noemer 80 (UT-40 t/m UT-43) | functioneel | Middel |
| TC-17 | F-14 | Ingelogd als medewerker (Femke) | 1. Open bezetting.php?datum=abc en bezetting.php?datum=2026-02-30. | Vandaag wordt stil getoond, zonder melding (wijziging 2026-12-08); geen foutpagina of technische tekst | negatief | Middel |
| TC-18 | F-14 | Ingelogd als medewerker (Femke); in de database staat ook een reservering van een dag die voorbij is (bijvoorbeeld van gisteren) | 1. Open reserveringen.php. 2. Zoek op 'mulder'. 3. Zoek op een deel van een e-mailadres en op een telefoonnummer, ook met spaties of +31 getypt. 4. Klik op Alles tonen. | Zonder zoekterm alle reserveringen vanaf vandaag op datum en tijd, zonder paginering; reserveringen van voorbije dagen staan niet in de lijst (ook niet bij zoeken), die van vandaag en geannuleerde wel; zoeken werkt op naam, e-mail en telefoon (ook gasten); lege uitkomst geeft 'Geen reserveringen gevonden.' (UT-48) | functioneel | Middel |

### Details inzien en aanpassen (eis 12)

| Id | Eis | Voorwaarde | Stappen | Verwacht resultaat | Soort | Prio |
|---|---|---|---|---|---|---|
| TC-19 | F-12 | Ingelogd als medewerker (Femke) | 1. Open details van de reservering van Jeroen Mulder (gast). 2. Open details van een reservering van Anouk Jansen (account). | Alle velden getoond: baan, datum, tijd, uren, gasten, opties, opmerking, prijs, status, klantgegevens en wie het maakte; bij gast gast_*, bij account de accountgegevens; wachtwoord of hash nergens zichtbaar | functioneel | Hoog |
| TC-20 | F-12 | Ingelogd als medewerker (Femke); actieve toekomstige reservering van Kees de Boer | 1. Open de details. 2. Wijzig snackpakket naar luxe en opmerking. 3. Sla op. 4. Open de details opnieuw. | (Sinds 2026-12-08 geen succesmelding meer: je komt op het detail met de nieuwe waarden.) Nieuwe waarden opgeslagen; prijs ongewijzigd (alleen tijdslot bepaalt prijs); gewijzigd-tijdstip bijgewerkt | functioneel | Hoog |
| TC-21 | F-12, 15 | Ingelogd als medewerker (Femke); reservering met 4 volwassenen | 1. Wijzig volwassenen naar 9, kinderen 0. 2. Sla op. 3. Probeer ook 7 volwassenen + 1 kind en 6 + 5. | Telkens foutmelding bij het veld; niets opgeslagen; oude waarden blijven (UT-09, UT-11, UT-12) | negatief | Hoog |
| TC-22 | F-12, 20 | Ingelogd als medewerker (Femke) | 1. Vul in de opmerking in: <script>alert(1)</script> en <img src=x onerror=alert(2)>. 2. Sla op. 3. Open lijst, rooster en details. | Tekst wordt letterlijk getoond; geen pop-up; in de paginabron staan &lt;script&gt;-entiteiten (e()) | security | Hoog |
| TC-23 | F-12 | Ingelogd als medewerker (Femke); reservering van gast Jeroen Mulder | 1. Wijzig het telefoonnummer. 2. Maak telefoon en e-mail beide leeg. 3. Sla op. | Stap 1: opgeslagen. Stap 2: foutmelding (minstens een contactgegeven verplicht) | functioneel/negatief | Middel |

### Reservering aanmaken (eis 15)

| Id | Eis | Voorwaarde | Stappen | Verwacht resultaat | Soort | Prio |
|---|---|---|---|---|---|---|
| TC-24 | F-15 | Ingelogd als medewerker (Femke); Anouk Jansen bestaat als account | 1. Open reservering_nieuw.php. 2. Zoek 'anouk' en kies haar. 3. Kies een vrije baan, een toekomstige zaterdag, 18:00, 2 uur, 6 volwassenen, 0 kinderen. 4. Klik Verder naar controleren, controleer de samenvatting (prijs 67,00) en klik Bevestigen en opslaan. | Je komt op reserveringen.php?id= met de nieuwe reservering; reservering aangemaakt, status actief, klant_id = Anouk, gemaakt_door = Femke; prijs 67,00 (UT-05 methode: 2 x 33,50); geen succesmelding meer (wijziging 2026-12-08); verschijnt als groen blok in rooster en in de lijst | functioneel | Hoog |
| TC-25 | F-15 | Ingelogd als medewerker (Femke) | 1. Kies Klant zonder account. 2. Vul naam 'Piet Test' en telefoon in, e-mail leeg. 3. Kies geldig tijdslot en 4 volwassenen. 4. Klik Verder naar controleren en daarna Bevestigen en opslaan. | Opgeslagen met klant_id leeg en gast_naam, gast_telefoon gevuld; details tonen 'zonder account' | functioneel | Hoog |
| TC-26 | F-15 | Ingelogd als medewerker (Femke); Jeroen Mulder heeft baan 4 van 16:00-19:00 | 1. Maak een nieuwe reservering op baan 4 zelfde datum 17:00, 1 uur en klik Verder naar controleren. 2. Probeer ook 15:00-17:00 en 14:00-20:00. | Alle drie geweigerd bij het formulier met melding dat de baan al bezet is (je komt niet op de controlepagina); niets opgeslagen (UT-24, UT-25, UT-38) | negatief | Hoog |
| TC-27 | F-15 | Ingelogd als medewerker (Femke); zelfde situatie als TC-26 | 1. Maak op baan 4 een reservering van 19:00-20:00 en een van 14:00-16:00 (indien de tijd het toelaat) en daarna een andere baan op 17:00. | Aansluitende reserveringen toegestaan (UT-23, UT-26); andere baan op hetzelfde uur toegestaan | functioneel | Hoog |
| TC-28 | F-15 | Ingelogd als medewerker (Femke) | 1. Vul 9 volwassenen en 0 kinderen in. 2. Sla op. | Foutmelding: maximaal 8 volwassenen; niets opgeslagen (UT-09) | negatief | Hoog |
| TC-29 | F-15 | Ingelogd als medewerker (Femke) | 1. Vul 7 volwassenen en 1 kind in. 2. Sla op. | Foutmelding: met kinderen maximaal 6 volwassenen (UT-11) | negatief | Hoog |
| TC-30 | F-15 | Ingelogd als medewerker (Femke) | 1. Vul 6 volwassenen en 5 kinderen in. 2. Sla op. | Foutmelding: maximaal 4 kinderen (UT-12) | negatief | Hoog |
| TC-31 | F-15 | Ingelogd als medewerker (Femke) | 1. Vul 6 volwassenen en 4 kinderen in met geldig tijdslot. 2. Probeer ook 8 volwassenen en 0 kinderen. 3. Sla op. | Beide geldig en opgeslagen (UT-08, UT-10) | functioneel | Hoog |
| TC-32 | F-15 | Ingelogd als medewerker (Femke) | 1. Probeer maandag 13:00 (1 uur). 2. Probeer maandag 21:00 met 2 uur. 3. Probeer zaterdag 23:00 met 2 uur. 4. Probeer 5 uur. 5. Probeer maandag 20:00 met 2 uur. | Stap 1 t/m 4 geweigerd met melding over openingstijden of duur (UT-15, UT-17, UT-21); stap 5 toegestaan (UT-14) | negatief | Hoog |
| TC-33 | F-15 | Ingelogd als medewerker (Femke) | 1. Kies een toekomstige zaterdag en 22:00-24:00 op een vrije baan. 2. Kies een maandag 21:00-22:00. | Zaterdag: magic bowlen-aanduiding en reservering mogelijk (UT-16, UT-27); maandag: geen magic bowlen (UT-28) | functioneel | Middel |
| TC-34 | F-15 | Ingelogd als medewerker (Femke) | 1. Maak reserveringen: za 17:00-19:00; ma 19:00-21:00; vr 14:00-15:00. | Prijzen 61,50 (28 + 33,50, UT-04); 48,00 (2 x 24); 28,00 (UT-03); bedragen in samenvatting gelijk aan opgeslagen prijs | functioneel | Hoog |
| TC-35 | F-15 | Ingelogd als medewerker (Femke) | 1. Probeer een datum in het verleden. 2. Probeer een datum meer dan 6 maanden vooruit. 3. Probeer 30 februari. | Elke poging geweigerd met melding bij datum (UT-18, UT-19, UT-20) | negatief | Middel |
| TC-36 | F-15, 20 | Twee browsertabs, beide ingelogd als medewerker, formulier met identiek vrij tijdslot op dezelfde baan ingevuld | 1. Verstuur het formulier in tab 1. 2. Verstuur direct daarna tab 2 (zonder te herladen). | Hoogstens een reservering opgeslagen; de tweede krijgt de melding baan al gereserveerd (transactie met FOR UPDATE) | negatief/security | Hoog |
| TC-37 | F-13, 15 | Ingelogd als medewerker (Femke); reservering voor vandaag of morgen | 1. Maak een reservering die over minder dan 24 uur begint (volgend uur vandaag). 2. Wijzig of annuleer een bestaande reservering van binnen 24 uur. | Toegestaan voor medewerker (UT-30 geldt alleen voor klanten, zie UT-46) | functioneel | Middel |

### Wijzigen en annuleren (eis 13)

| Id | Eis | Voorwaarde | Stappen | Verwacht resultaat | Soort | Prio |
|---|---|---|---|---|---|---|
| TC-38 | F-13 | Ingelogd als medewerker (Femke); actieve reservering van Kees de Boer, baan 2, 15:00-16:00 | 1. Open details en kies Verplaatsen. 2. Kies hetzelfde uur op een vrije baan. 3. Verplaats daarna een uur later, 2 uur lang. | Verplaatst; rooster toont nieuwe baan/tijd, oude cel vrij; prijs opnieuw berekend; stap 3 mag ook als eigen oude slot overlapt (UT-39) | functioneel | Hoog |
| TC-39 | F-13 | Ingelogd als medewerker (Femke); Jeroen Mulder baan 4 16:00-19:00 | 1. Verplaats een andere reservering naar baan 4 om 17:00. | Geweigerd met melding; de reservering blijft op het oude slot | negatief | Hoog |
| TC-40 | F-13 | Ingelogd als medewerker (Femke); actieve toekomstige reservering (Anouk, baan 1, +3 dagen) | 1. Open details en klik Annuleren. 2. Klik Terug en controleer dat niets veranderde. 3. Annuleer opnieuw en bevestig. 4. Controleer de database en het rooster van die dag. | Na stap 2 ongewijzigd; na stap 3 status = geannuleerd, geannuleerd_op en geannuleerd_door gevuld, rij blijft bestaan; baan is vrij in het rooster en opnieuw te boeken (UT-44) | functioneel | Hoog |
| TC-41 | F-13 | Ingelogd als medewerker (Femke); reeds geannuleerde reservering (Sanne Visser) | 1. Open de details. 2. Probeer te wijzigen en te annuleren (knoppen en met een nagemaakte POST). | Geen actieknoppen, velden uitgeschakeld; nagemaakte POST geeft melding en wijzigt niets (UT-45, UT-47) | negatief | Middel |
| TC-42 | F-13 | Ingelogd als medewerker (Femke); reservering van twee weken geleden (Anouk) | 1. Open de details via de directe link (reserveringen.php?id=...): voorbije dagen staan niet meer in de lijst. 2. Probeer te annuleren of te verplaatsen. | Niet mogelijk (verleden); gegevens zichtbaar; games en scores blijven intact (UT-47) | negatief | Middel |

### Security (eis 20)

| Id | Eis | Voorwaarde | Stappen | Verwacht resultaat | Soort | Prio |
|---|---|---|---|---|---|---|
| TC-43 | F-13, 20 | Ingelogd als medewerker (Femke) | 1. Open het annuleerformulier en bekijk de bron: hidden csrf-veld aanwezig. 2. Verwijder het token met ontwikkelaarstools en verstuur. 3. Verstuur met een willekeurig token. | Beide geweigerd met 403; reservering blijft actief | security | Hoog |
| TC-44 | F-14, 20 | Ingelogd als medewerker (Femke) | 1. Vul in het zoekveld in: ' OR '1'='1 en daarna '; DROP TABLE reserveringen;-- . 2. Probeer in de URL ?datum=2026-12-14' OR '1'='1 en ?id=1 OR 1=1. | Geen extra resultaten, geen database-foutmelding, tabel intact; ongeldige id geeft 404; zoekterm wordt letterlijk gezocht | security | Hoog |
| TC-45 | F-16, 20 | Ingelogd als klant (Anouk); id van een reservering van Kees (bijv. uit de lijst als medewerker genoteerd) | 1. Open reserveringen.php?id=<id van Kees>. 2. Probeer dezelfde URL als POST/annuleren via een nagemaakt formulier. | 403; geen gegevens van Kees zichtbaar of wijzigbaar (IDOR/rolcontrole). Let op: de klantkant (Student A) moet eigen reserveringen apart beschermen | security | Hoog |
| TC-46 | F-12, 20 | Ingelogd als medewerker (Femke) | 1. Open reserveringen.php?id=99999, ?id=0, ?id=abc, ?id=-1 en zonder id. | 404-pagina zonder technische details; geen PHP-waarschuwing | negatief/security | Middel |
| TC-47 | F-13, 20 | Ingelogd als medewerker (Femke) | 1. Probeer een annulering uit te voeren door een URL met parameters (GET) te openen, bijv. reserveringen.php?id=1&actie=annuleren. | Er gebeurt niets; state-wijziging alleen via POST met token | security | Hoog |

### Responsive en browsers (eis 21)

| Id | Eis | Voorwaarde | Stappen | Verwacht resultaat | Soort | Prio |
|---|---|---|---|---|---|---|
| TC-48 | NF-01, 14, 15 | Browser op 360 px breed (ontwikkelaarstools of telefoon) | 1. Bekijk bezetting, lijst, detail, nieuwe reservering en inloggen. 2. Probeer alle acties met aanraking. | Geen horizontale scroll van de pagina (rooster scrolt binnen eigen kader); knoppen minimaal 44 px; tekst leesbaar (16 px in invoer); samenvattingsbalk zichtbaar | responsive | Hoog |
| TC-49 | NF-01 | Tablet 768 px (staand) en 1024 px (liggend) | 1. Doorloop dezelfde pagina's als TC-48. | Layout past zich aan (twee kolommen waar ontworpen); geen overlap of afgekapte tekst | responsive | Middel |
| TC-50 | NF-01 | Laptop 1366 px en groot scherm 1920 px | 1. Doorloop dezelfde pagina's. | Inhoud gecentreerd met maximale breedte; rooster toont alle uren zonder scrollen | responsive | Middel |
| TC-51 | F-21 | Google Chrome (actuele versie) | 1. Voer TC-01, TC-24, TC-38, TC-40 uit. | Alles werkt, opmaak correct, geen consolefouten | functioneel/browser | Hoog |
| TC-52 | F-21 | Mozilla Firefox (actuele versie) | 1. Voer TC-01, TC-24, TC-38, TC-40 uit. | Idem | functioneel/browser | Hoog |
| TC-53 | F-21 | Microsoft Edge (actuele versie) | 1. Voer TC-01, TC-24, TC-38, TC-40 uit. | Idem | functioneel/browser | Middel |
| TC-54 | F-21 | Safari (macOS of iOS), indien beschikbaar; anders als niet getest noteren | 1. Voer TC-01, TC-24 en TC-48 uit (let op datumvelden en invoerzoom op iOS). | Idem; geen inzoomen bij focus op invoerveld | functioneel/browser | Middel |

### Privacy en cookies (eis 17, 18)

| Id | Eis | Voorwaarde | Stappen | Verwacht resultaat | Soort | Prio |
|---|---|---|---|---|---|---|
| TC-55 | F-17 | Willekeurige medewerkerspagina | 1. Scroll naar de footer. 2. Klik op de privacystatement-link. | Link aanwezig op elke pagina en leidt naar het privacystatement (gemeenschappelijk, Student die dit bouwt) | functioneel | Laag |
| TC-56 | F-18 | Nieuwe browsersessie zonder cookie cookie_keuze | 1. Open de homepage. 2. Kies instellingen, wijzig keuze en sla op. 3. Herlaad en open een medewerkerspagina na inloggen. | Cookiemelding verschijnt met instellingen; keuze wordt bewaard en de melding verschijnt niet opnieuw | functioneel | Laag |

### Unittests

| Id | Eis | Voorwaarde | Stappen | Verwacht resultaat | Soort | Prio |
|---|---|---|---|---|---|---|
| TC-57 | UT | Opdrachtprompt in de projectmap | 1. Voer uit: php tests/regels_test.php | Alle tests UT-01 t/m UT-33 slagen | unit | Hoog |
| TC-58 | UT | tests/medewerker_test.php is gebouwd | 1. Voer uit: php tests/medewerker_test.php | Alle tests UT-34 t/m UT-48 slagen | unit | Hoog |
| TC-59 | F-11, UT | Opdrachtprompt in de projectmap | 1. Voer uit: php tests/auth_test.php | Alle tests AU-01 t/m AU-13 slagen | unit | Middel |

## 6. Dekking: eis naar testcases

| Eis | Testcases |
|-----|-----------|
| 11 Inloggen | TC-01 t/m TC-06, TC-09, TC-11, TC-59 |
| 12 Details inzien en aanpassen | TC-19 t/m TC-23, TC-46 |
| 13 Wijzigen en annuleren | TC-37 t/m TC-43, TC-47 |
| 14 Inzicht bezetting en beschikbaarheid | TC-12 t/m TC-18, TC-44 |
| 15 Reservering aanmaken | TC-24 t/m TC-37 |
| 16 Rollen | TC-06 t/m TC-09, TC-45 |
| 17 Privacystatement | TC-55 |
| 18 Cookiemelding | TC-56 |
| 19 Wachtwoorden onomkeerbaar | TC-10 |
| 20 Beveiliging en persoonsgegevens | TC-11, TC-22, TC-36, TC-43 t/m TC-47 |
| 21 Alle browsers | TC-51 t/m TC-54 |
| Unit | TC-57 t/m TC-59 |

Totaal: 59 testcases.

## 7. Unittests: koppeling

| Id | Wat | Bestand | Status |
|----|-----|---------|--------|
| UT-01 t/m UT-07 | Prijs per tarief, weekend | `tests/regels_test.php` | Bestaat |
| UT-08 t/m UT-13 | Gasten (8, 9, 6+4, 7+1, 6+5, 0) | idem | Bestaat |
| UT-14 t/m UT-22 | Openingstijden, datum, duur, vandaag | idem | Bestaat |
| UT-23 t/m UT-26 | Overlap van tijdsloppen | idem | Bestaat |
| UT-27, UT-28 | Magic bowlen | idem | Bestaat |
| UT-29, UT-30 | 24-uurgrens voor klanten | idem | Bestaat |
| UT-31 t/m UT-33 | Score (Student B) | idem | Bestaat |
| AU-01 t/m AU-13 | Wachtwoord, blokkade, rollen, terug-url | `tests/auth_test.php` | Bestaat |
| UT-34 t/m UT-48 | Beschikbaarheid, conflict, bezettingsgraad, annuleren, filter | `tests/medewerker_test.php` | Gepland, specificatie in `02-planning.md` par. 4 |

## 8. Criteria

- **Start:** de pagina is gebouwd, de database is vers geimporteerd, de unittests slagen.
- **Einde:** alle testcases met prioriteit Hoog zijn uitgevoerd en geslaagd, of de afwijking is gedocumenteerd met ernst en voorstel in `10-verbetervoorstel.md`.
- **Hertest:** na elke fix de betreffende case en de unittests opnieuw.
