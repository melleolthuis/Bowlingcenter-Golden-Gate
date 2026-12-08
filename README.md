# Bowlingcenter Golden Gate - reserveringssysteem

Oefenexamen (groepsproject). PHP 8 + PDO + MariaDB/MySQL, zonder framework. Dit is de gemeenschappelijke basis: homepage, contact, privacy, cookies, registreren, inloggen, mijn account, rollen en een beheerderslijst met contactberichten. De delen voor klant, games en medewerker zijn stub-pagina's.

## Starten
1. Database: `mariadb -uroot < bowling.sql` (maakt de database `bowling`; PDO gebruikt `root`, leeg wachtwoord, `localhost`).
2. Met PHP: `php -S 127.0.0.1:8092 -t . router.php` en open http://127.0.0.1:8092/
   Met XAMPP: map naar `htdocs/bowlingcenter`, zie `docs/werkafspraken.md`.
3. Tests: `php tests/regels_test.php` en `php tests/auth_test.php`.

## Testaccounts
| Rol | E-mail | Wachtwoord |
|---|---|---|
| Beheerder | walter@goldengate.example | Beheerder1! |
| Medewerker | femke@goldengate.example / ruben@goldengate.example | Medewerker1! |
| Klant | anouk@example.com / kees@example.com / sanne@example.com | Klant1234! |

## Mapstructuur
```
index.php contact.php privacy.php cookies.php registreren.php inloggen.php uitloggen.php mijn_account.php 403.php 404.php
reserveren.php mijn_reserveringen.php      klant (stub, eisen 1-5)
games.php                                  games (stub, eisen 6-10)
bezetting.php reserveringen.php reservering_nieuw.php   medewerker (stub, eisen 11-15)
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
