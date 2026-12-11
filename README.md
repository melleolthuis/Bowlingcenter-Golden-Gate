# Bowlingcenter Golden Gate - reserveringssysteem

Oefenexamen (groepsproject). PHP 8 + PDO + MariaDB/MySQL, zonder framework. De website bevat de gedeelde pagina's, accounts, klantreserveringen, medewerkerreserveringen en games. Sommige gegevens en instellingen zijn nog oefen-/placeholdergegevens en moeten voor echt gebruik worden gecontroleerd.

## Starten
1. Start Apache en MySQL in XAMPP. Importeer `bowling.sql` alleen voor een lege/testdatabase; dit bestand verwijdert en maakt de database opnieuw.
2. Controleer bij een bestaande database of de kolommen uit `migraties/001_uitgaande_mail.sql` al aanwezig zijn. Voer de migratie alleen uit als die ontbreekt; voer haar niet opnieuw uit.
3. Voer in de projectmap `composer install` uit. De lokale databaseverbinding staat in `includes/db.php`.
4. Open de map onder `htdocs` via `http://localhost/<projectmap>/`.
5. Gebruik voor tests de PHP-versie die bij XAMPP hoort, zodat database-tests niet stilletjes worden overgeslagen door een PHP-installatie zonder MySQL-driver:
   - macOS: `/Applications/XAMPP/xamppfiles/bin/php tests/klant_test.php` (en vervang de bestandsnaam voor `auth_test.php`, `regels_test.php`, `games_test.php`; de medewerkertest staat in `melle/medewerker_test.php`).
   - Windows: `C:\xampp\php\php.exe tests\klant_test.php` (en vervang de bestandsnaam voor een andere test).

## E-mail lokaal instellen (iedere teamgenoot)

Iedere computer heeft een eigen lokaal configuratiebestand. De algemene Gmail SMTP-instellingen staan al in het voorbeeld; alleen het gezamenlijke Gmail-adres en het Google App Password moeten lokaal worden ingevuld.

1. Start vanuit de projectmap en maak een kopie:
   - macOS/Linux: `cp includes/mail_config.example.php includes/mail_config.local.php`
   - Windows PowerShell: `Copy-Item includes/mail_config.example.php includes/mail_config.local.php`
2. Open `includes/mail_config.local.php` en vul alleen `username` (het gezamenlijke Gmail-adres) en `password` (het Google App Password) in. `from_email` mag leeg blijven; die gebruikt automatisch hetzelfde adres als `username`.
3. Gebruik voor alle drie de studenten hetzelfde Gmail-account en deel het App Password alleen via een afgesproken veilige wachtwoordmanager of ander privé kanaal. Gebruik nooit het gewone Gmail-wachtwoord.
4. `includes/mail_config.local.php` staat in `.gitignore` en wordt niet naar GitHub gepusht. Controleer dit eventueel met `git check-ignore -v includes/mail_config.local.php`. Voeg het bestand nooit geforceerd toe aan Git.
5. Voer `composer install` uit als `vendor/autoload.php` ontbreekt. Controleer bij een bestaande database of de velden uit `migraties/001_uitgaande_mail.sql` aanwezig zijn; voer alleen een ontbrekende migratie uit. Importeer `bowling.sql` niet opnieuw in een bestaande database.
6. Plaats een testreservering met een account waarvan je de mailbox zelf kunt controleren. Controleer ook de spammap en de status in `uitgaande_mail`. Een reservering blijft opgeslagen als e-mail versturen mislukt. De website meldt wanneer de lokale SMTP-configuratie ontbreekt.

Voeg nooit Gmail-adressen met wachtwoorden toe aan README, issues, commits of pull requests. Als een App Password per ongeluk openbaar is gedeeld, trek het in bij Google en maak een nieuw App Password aan.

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
css/       style.css (gedeeld) + klant.css, games.css (medewerker.css staat in melle/)
js/        menu.js, cookies.js
migraties/ database-wijzigingen    tests/  unittests    docs/  werkafspraken.md
bowling.sql  router.php (alleen php -S)  .htaccess (Apache)
```

## Rollen
Klant, medewerker en beheerder. De beheerder mag ook alle medewerkerspagina's. Een pagina beveilig je met `beveiligPagina($pdo, 'klant')`. Het menu staat in `includes/menu.php`. Zie `docs/werkafspraken.md` voor afspraken per deel.

## Beveiliging in het kort
Prepared statements, `e()` voor uitvoer, CSRF-token op elke POST, gehashte wachtwoorden (`password_hash`), uitsluiting van het account na 5 mislukte pogingen voor 10 minuten, sessiecookie HttpOnly + SameSite=Lax, security-headers en Content-Security-Policy, geen foutdetails voor de gebruiker.
