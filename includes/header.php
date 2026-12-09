<?php
// Gebruik in een pagina (na start.php en eventuele beveiligPagina):
//   $paginaTitel = 'Mijn reserveringen';           // verplicht
//   $extraCss = ['css/klant.css'];                  // optioneel, eigen stijl van jouw deel
//   $toonCookiebanner = false;                      // optioneel
//   require __DIR__ . '/includes/header.php';
require_once __DIR__ . '/menu.php';
$gebruikerNu = huidigeGebruiker($pdo);
$rolNu = $gebruikerNu['rol'] ?? null;
$menu = menuVoorRol($menuItems, $rolNu);
$huidigeBestand = basename($_SERVER['SCRIPT_NAME']);
$extraCss = $extraCss ?? [];
$rolLabels = ['klant' => 'Klant', 'medewerker' => 'Medewerker', 'beheerder' => 'Beheerder'];
$rolLabel = $rolLabels[$rolNu] ?? '';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($paginaTitel ?? 'Home') . ' - ' . SITE_NAAM) ?></title>
    <link rel="icon" type="image/svg+xml" href="img/logo-icoon.svg">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/retro.css">
<?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= e($css) ?>">
<?php endforeach; ?>
</head>
<body>
<a class="sla-over" href="#inhoud">Naar de inhoud</a>
<header class="kop">
    <div class="kop-binnen">
        <a class="logo" href="index.php" aria-label="<?= e(SITE_NAAM) ?>, naar de homepage">
            <img class="logo-beeld" src="img/logo.svg" width="230" height="64" alt="">
        </a>
        <button class="menu-knop" type="button" aria-expanded="false" aria-controls="hoofdmenu">
            <span class="menu-knop-streepjes" aria-hidden="true"></span><span class="sr-only">Menu</span>
        </button>
        <nav class="nav" id="hoofdmenu" aria-label="Hoofdmenu">
            <ul class="nav-lijst">
<?php foreach ($menu as $item): ?>
                <li><a href="<?= e($item['url']) ?>"<?= $item['url'] === $huidigeBestand ? ' aria-current="page"' : '' ?>><?= e($item['tekst']) ?></a></li>
<?php endforeach; ?>
            </ul>
            <div class="nav-acties">
<?php if ($gebruikerNu === null): ?>
                <a class="knop knop-klein knop-inloggen" href="inloggen.php">Inloggen</a>
<?php else: ?>
                <a class="gebruiker-chip" href="mijn_account.php" aria-label="Mijn account, ingelogd als <?= e($gebruikerNu['voornaam']) ?> (<?= e($rolLabel) ?>)">
                    <span class="chip-naam"><?= e($gebruikerNu['voornaam']) ?></span>
                    <span class="chip-rol" aria-hidden="true"><?= e($rolLabel) ?></span>
                </a>
                <form class="uitlog-form" method="post" action="uitloggen.php">
                    <?= csrfVeld() ?>
                    <button class="knop knop-klein knop-uitloggen" type="submit">Uitloggen</button>
                </form>
<?php endif; ?>
<?php if ($rolNu === null || $rolNu === 'klant'): ?>
                <a class="knop knop-primair knop-klein" href="reserveren.php">Reserveren</a>
<?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<main id="inhoud">
<?php $melding = toonMelding(); if ($melding !== ''): ?>
<div class="container melding-wrap"><?= $melding ?></div>
<?php endif; ?>
