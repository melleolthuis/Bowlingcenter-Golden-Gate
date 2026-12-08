<?php
// DEEL: Games. Eigenaar van dit bestand: de student van dat deel (zie docs/werkafspraken.md).
// Eis 6: alleen ingelogde gebruikers komen hier. Niet ingelogd? beveiligPagina() stuurt naar inloggen.php
// en na het inloggen komt de klant vanzelf terug op deze pagina.
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, ['klant', 'medewerker']);
require_once __DIR__ . '/includes/games_functies.php';

$isKlant = $gebruiker['rol'] === 'klant';
$reserveringen = gamesReserveringenVoorGebruiker($pdo, $gebruiker);

$paginaTitel = 'Games en scores';
$extraCss = ['css/games.css'];
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
    <h1>Games en scores</h1>

    <section class="kaart-formulier games-account">
        <h2>Welkom, <?= e($gebruiker['voornaam']) ?></h2>
        <p>Je bent ingelogd als <strong><?= e($gebruiker['email']) ?></strong> <span class="badge badge-geel"><?= e($gebruiker['rol']) ?></span></p>
        <div class="knoppenrij">
            <a class="knop knop-secundair" href="mijn_account.php">Mijn account</a>
        </div>
    </section>

    <h2><?= $isKlant ? 'Mijn reserveringen' : 'Alle reserveringen' ?></h2>
<?php if ($reserveringen === []): ?>
    <p class="melding melding-info">
        Er zijn nog geen reserveringen.<?php if ($isKlant): ?> <a href="reserveren.php">Maak een reservering</a> om games en scores bij te houden.<?php endif; ?>
    </p>
<?php else: ?>
    <div class="tabel-wrap">
        <table class="tabel tabel-gestreept">
            <thead>
                <tr>
                    <th scope="col">Datum</th>
                    <th scope="col">Tijd</th>
                    <th scope="col">Baan</th>
<?php if (!$isKlant): ?>
                    <th scope="col">Klant</th>
<?php endif; ?>
                    <th scope="col" class="getal">Spelers</th>
                    <th scope="col" class="getal">Games</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($reserveringen as $r): ?>
                <tr>
                    <td><?= e(dagNaam($r['datum'])) ?> <?= e(formatDatum($r['datum'])) ?></td>
                    <td><?= e(formatTijd((int) $r['start_uur'])) ?> - <?= e(formatTijd((int) $r['start_uur'] + (int) $r['uren'])) ?></td>
                    <td><?= (int) $r['baan'] ?></td>
<?php if (!$isKlant): ?>
                    <td><?= e($r['klant_naam']) ?></td>
<?php endif; ?>
                    <td class="getal"><?= (int) $r['aantal_spelers'] ?></td>
                    <td class="getal"><?= (int) $r['aantal_games'] ?></td>
                    <td>
<?php if ($r['status'] === 'geannuleerd'): ?>
                        <span class="badge badge-grijs">Geannuleerd</span>
<?php else: ?>
                        <span class="badge badge-groen">Actief</span>
<?php endif; ?>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
