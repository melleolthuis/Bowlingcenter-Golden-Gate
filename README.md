# Bowlingcenter Golden Gate - reserveringssysteem

Oefenexamen (groepsproject). PHP 8 + PDO + MariaDB/MySQL, zonder framework. De website bevat de gedeelde pagina's, accounts, klantreserveringen, medewerkerreserveringen en games. Sommige gegevens en instellingen zijn nog oefen-/placeholdergegevens en moeten voor echt gebruik worden gecontroleerd.

## Starten
1. Start Apache en MySQL in XAMPP. Importeer `bowling.sql` alleen voor een lege/testdatabase; dit bestand verwijdert en maakt de database opnieuw.
2. Voer voor een bestaande database `migraties/001_uitgaande_mail.sql` één keer uit via phpMyAdmin. Deze migratie voegt verzendstatussen en de reserveringskoppeling aan `uitgaande_mail` toe.
3. Voer in de projectmap `composer install` uit. De lokale databaseverbinding staat in `includes/db.php`.
4. Open de map onder `htdocs` via `http://localhost/<projectmap>/`.
5. Tests: `php tests/regels_test.php`, `php tests/auth_test.php`, `php tests/medewerker_test.php` en `php tests/klant_test.php`. De laatste twee hebben ook database-tests die alleen draaien als MySQL bereikbaar is.

## E-mail lokaal testen
1. Zet Gmail SMTP in `includes/mail_config.local.php`: `smtp.gmail.com`, poort `587`, versleuteling `tls`, je Gmail-adres als gebruikersnaam en afzender en een Google App Password als wachtwoord.
2. Dit lokale bestand wordt door Git genegeerd. Gebruik geen normaal Gmail-wachtwoord en commit of push het app-wachtwoord nooit.
3. Zorg dat `vendor/autoload.php` bestaat (`composer install` als dat niet zo is) en dat de bestaande database de velden uit `migraties/001_uitgaande_mail.sql` heeft. Importeer `bowling.sql` niet opnieuw.
4. Maak een testreservering met een account waarvan je de mailbox kunt controleren. De reservering wordt opgeslagen voordat PHPMailer Gmail benadert; bij een mailfout blijft de reservering bestaan en krijgt de outbox status `mislukt`.

## Testaccounts
| Rol | E-mail | Wachtwoord |
|---|---|---|
| Beheerder | walter@goldengate.example | Beheerder1! |
| Medewerker | femke@goldengate.example / ruben@goldengate.example | Medewerker1! |
| Klant | anouk@example.com / kees@example.com / sanne@example.com | Klant1234! |

## Mapstructuur
```
index.php contact.php privacy.php cookies.php registreren.php inloggen.php uitloggen.php mijn_account.php 403.php 404.php
reserveren.php mijn_reserveringen.php      klant (eisen 1-5)
games.php                                  games (eisen 6-10)
bezetting.php reserveringen.php reservering_nieuw.php   medewerker (eisen 11-15)
contactberichten.php                       beheerder
includes/  config, regels (pure rekenregels), functies, auth, db, menu, header, footer, cookiebanner, start, <deel>_functies
css/       style.css (gedeeld) + klant.css, games.css, medewerker.css
js/        menu.js, cookies.js
migraties/ database-wijzigingen    tests/  unittests    docs/  werkafspraken.md
bowling.sql  router.php (alleen php -S)  .htaccess (Apache)
```

## Rollen
Klant, medewerker en beheerder. De beheerder mag ook alle medewerkerspagina's. Een pagina beveilig je met `beveiligPagina($pdo, 'klant')`. Het menu staat in `includes/menu.php`. Zie `docs/werkafspraken.md` voor afspraken per deel.

## Beveiliging in het kort
Prepared statements, `e()` voor uitvoer, CSRF-token op elke POST, gehashte wachtwoorden (`password_hash`), uitsluiting van het account na 5 mislukte pogingen voor 10 minuten, sessiecookie HttpOnly + SameSite=Lax, security-headers en Content-Security-Policy, geen foutdetails voor de gebruiker.
