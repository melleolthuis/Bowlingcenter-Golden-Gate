# 05 - Teamontwerp: gemeenschappelijke functionaliteit

> Status: **Voorgesteld, te bevestigen door team.** Dit document hoort bij het teamdeel van de opdracht. Elke student levert een eigen kopie in; de inhoud moet voor het hele team gelijk zijn. De taakverdeling is een voorstel en leeg gelaten waar het team moet kiezen.

Gemeenschappelijk zijn: website, homepagina, contactformulier, login/rechten, en de technische eisen 16 t/m 21 (rollen, privacystatement, cookiemelding, versleutelde wachtwoorden, beveiliging en persoonsgegevens, alle browsers).

## 1. Wat er al staat (basis in de projectmap)

Bij het schrijven van dit document bestond er een gemeenschappelijke basis (door een ander dan de studenten opgezet). Wat hieronder staat is bij het schrijven in de bestanden aangetroffen; de student controleert dit bij het inleveren zelf op werking (zie `06-testplan.md`).

| Onderdeel | Bestand(en) | Opmerking |
|-----------|-------------|-----------|
| Homepage met visie, kinder- en vrijgezellenfeesten, tarieven, openingstijden | `index.php`, `css/style.css` | Foto's zijn plaatshouders |
| Contactformulier (bericht naar e-mail bowlingcenter) | `contact.php`, tabel `contactberichten`, `verstuurMail()`, `contactberichten.php` (beheerder) | Op de testomgeving komt de mail in `uitgaande_mail`; honingpot-veld en validatie aanwezig |
| Registreren klant | `registreren.php` | Wachtwoordregels via `valideerWachtwoord()` |
| Inloggen, uitloggen, rollen | `inloggen.php`, `uitloggen.php`, `includes/auth.php`, `includes/regels.php` (`rolToegestaan`, blokkade, `veiligeTerugUrl`) | Rollen klant, medewerker, beheerder |
| Mijn account | `mijn_account.php` | Gegevens wijzigen, wachtwoord wijzigen, account verwijderen |
| Privacystatement | `privacy.php`, link in footer | Inhoud nog te controleren door team; plaatshouders `[ADRES]`, `[TELEFOON]` in `config.php` |
| Cookiemelding met instellingen | `includes/cookiebanner.php`, `includes/cookie_opties.php`, `js/cookies.js`, `cookies.php` | Noodzakelijk (altijd aan), voorkeuren, statistiek; keuze in cookie `cookie_keuze`, 365 dagen |
| Beveiliging | `includes/functies.php` (CSRF, `e()`, headers, foutpagina's), `includes/start.php` | Prepared statements, CSP, geen foutdetails |
| Menu en rollen | `includes/menu.php`, `includes/header.php`, `includes/footer.php` | Een regel per item met rollen |
| Foutpagina's | `403.php`, `404.php`, `toonFoutpagina()` | - |
| Stubs voor de delen | `reserveren.php`, `mijn_reserveringen.php` (A), `games.php` (B), `bezetting.php`, `reserveringen.php`, `reservering_nieuw.php` (C) | Door de studenten te bouwen |
| Werkafspraken | `docs/werkafspraken.md` | Mappen, naamgeving, git, beveiligingsregels |

Het team beslist zelf wat het hiervan overneemt of aanpast; zie par. 6 voor het afstemmen met `03-technische-afspraken.md`.

## 2. Functioneel ontwerp gemeenschappelijk

### 2.1 Pagina's en navigatie

```mermaid
flowchart TD
    H["Homepage index.php"] --> T["Tarieven en openingstijden"]
    H --> R["Reserveren (klant, Student A)"]
    H --> C["Contactformulier contact.php"]
    H --> L["Inloggen inloggen.php"]
    L --> RG["Account aanmaken registreren.php"]
    L -->|"rol medewerker"| MW["Bezetting bezetting.php (Student C)"]
    L -->|"rol klant"| KL["Mijn reserveringen (Student A)"]
    L -->|"rol beheerder"| BH["Contactberichten"]
    F["Footer op elke pagina"] --> P["Privacystatement privacy.php"]
    F --> CK["Cookie-instellingen cookies.php"]
    F --> C
```

### 2.2 Homepage

Doel: bezoeker overtuigen en snel naar reserveren of contact laten gaan. Inhoud volgens casus: visie ("Bowlen is leuk voor iedereen"), kinderfeestjes en vrijgezellenfeesten als aparte blokken, feiten (8 banen, 2 met hekjes, open vanaf 14:00, magic bowlen in het weekend), tarieven per uur per baan, openingstijden, link naar contactformulier, link naar privacystatement, cookiemelding. Mobile first: kaarten onder elkaar op mobiel, naast elkaar op breed scherm. Huisstijl: rood, geel, crème, grijs, wit, Arial 12 pt.

### 2.3 Contactformulier

Velden: naam, e-mailadres, onderwerp, bericht (maximaal 2000 tekens, `MAX_BERICHT_LENGTE`). Validatie op de server. Opslaan in `contactberichten` en versturen naar `CONTACT_EMAIL`. Bevestiging aan de bezoeker. Bewaartermijn contactberichten 12 maanden (`BEWAAR_CONTACT_MAANDEN`, het opschonen is nog niet gebouwd).

### 2.4 Login en rechten

Gebruikersverhalen: bezoeker maakt account (klant), gebruiker logt in/uit, medewerker en beheerder hebben persoonlijke accounts, pagina's zijn beschermd per rol. Rechtenmatrix: zie `04-ontwerp-individueel.md`, par. 8 (voor de delen van Student C) en uitbreiden door Student A en B voor hun delen.

### 2.5 Technische eisen

| Eis | Ontwerpkeuze |
|-----|--------------|
| 16 verschillende rollen | ENUM `klant`, `medewerker`, `beheerder`; `beveiligPagina()` per pagina; beheerder mag ook medewerkerspagina's |
| 17 link privacystatement | Footer op alle pagina's via `includes/footer.php`; ook in de cookiebanner |
| 18 cookiemelding met instellen | Banner bij eerste bezoek; instellen: noodzakelijk (altijd), voorkeuren, statistiek; instellingenpagina `cookies.php` |
| 19 wachtwoorden onomkeerbaar | `password_hash` (bcrypt) en `password_verify` |
| 20 beveiliging en persoonsgegevens | OWASP- en AVG-onderbouwing in `04-ontwerp-individueel.md`, par. 12 en 13 |
| 21 alle browsers | Standaard HTML, CSS en kleine hoeveelheid JavaScript (menu, cookies); testen in Chrome, Firefox, Edge, Safari |

## 3. Technisch ontwerp gemeenschappelijk

| Onderwerp | Ontwerp |
|-----------|---------|
| Opbouw pagina | Elke pagina: `require includes/start.php`, eventueel `beveiligPagina()`, logica, `includes/header.php`, inhoud, `includes/footer.php` |
| Database | `bowling.sql`; gemeenschappelijk: `gebruikers`, `contactberichten`, `uitgaande_mail` |
| Sessie | `session_start` in `auth.php` met strikte modus, alleen cookies, `HttpOnly`, `SameSite=Lax`; nieuw sessie-id bij inloggen |
| Beveiliging | Prepared statements, `e()`, CSRF-token op elke POST, headers incl. Content-Security-Policy (geen inline script of stijl) |
| Foutafhandeling | Eigen foutpagina's, `error_log`, geen details naar de bezoeker |
| Stijl | Gedeelde `css/style.css` met variabelen (`--rood`, `--geel`, `--creme`, `--grijs`, `--zwart`) en componenten; eigen CSS per deel |
| Tests | `tests/regels_test.php`, `tests/auth_test.php` |

## 4. Taakverdeling gemeenschappelijke functionaliteit (voorstel)

Doel: drie ongeveer gelijke delen (circa 4 tot 5 uur per student, samen ongeveer een derde van de tijd). Omdat de basis al staat, bestaat het werk uit: controleren, verbeteren, aanvullen waar de casus meer vraagt, testen en documenteren. Het team kiest wie welk deel doet; onderstaande verdeling is een voorstel.

| Deel | Inhoud | Voorgestelde student | Geschat | Akkoord (naam/datum) |
|------|--------|----------------------|---------|----------------------|
| 1 Homepage en privacy | `index.php` (visie, kinder- en vrijgezellenfeesten, tarieven, openingstijden), `privacy.php` (inhoud afstemmen op AVG-uitwerking), eis 17, eis 21 (browsertest homepage) | Student A | 4,5 uur | ... |
| 2 Contact en cookies | `contact.php`, `contactberichten.php`, `verstuurMail()`, cookiebanner, `cookies.php`, `js/cookies.js`, eis 18 | Student B | 4,5 uur | ... |
| 3 Login en rechten | `inloggen.php`, `uitloggen.php`, `registreren.php`, `mijn_account.php`, rollen, `beveiligPagina()`, blokkade, eis 16, 19, 20 | Student C | 4,0 uur | ... |

Student C past bij deel 3, omdat inloggen en rolcontrole ook de basis voor F-11 zijn. De drie delen samen zijn 13 uur, ongeveer een derde van 40 uur (zie `02-planning.md`).

Per deel geldt: een eigen branch of kleine commits (`docs/werkafspraken.md`), een testcase of unittest, een regel in het teamlog.

### Eigen bijdrage Student C (in te vullen na uitvoering)

| Taak | Gedaan (ja/nee) | Datum | Toelichting |
|------|-----------------|-------|-------------|
| Rolcontrole op alle medewerkerspagina's gecontroleerd | ... | ... | ... |
| Inloggen en uitloggen getest (TC-01 t/m TC-11) | ... | ... | ... |
| Aanpassingen aan de basis (indien gedaan) | ... | ... | ... |

## 5. Afspraken en planning van het team

| Onderwerp | Afspraak |
|-----------|----------|
| Volgorde | Eerst gemeenschappelijk controleren (dag 2), daarna eigen delen |
| Wijzigingen aan gedeelde bestanden | Eerst in de groep bespreken (`docs/werkafspraken.md`), kleine aparte commit |
| Testen | Elk deel levert eigen testcases aan; de teamreview doorloopt de gemeenschappelijke cases |
| Opleverdatum gemeenschappelijk | ... |

## 6. Aansluiting op `03-technische-afspraken.md`

- Branch-namen: `deel/klant`, `deel/games`, `deel/medewerker` (overgenomen uit `docs/werkafspraken.md`).
- Database-wijzigingen via `migraties/`.
- Codeconventies: school levert aan; voorlopig `docs/werkafspraken.md`.

## 7. Akkoord

| Naam | Datum | Handtekening / akkoord |
|------|-------|------------------------|
| Student A: ... | ... | ... |
| Student B: ... | ... | ... |
| Student C: ... | ... | ... |
