<?php
require __DIR__ . '/includes/start.php';
$paginaTitel = 'Cookie-instellingen';
$toonCookiebanner = false;
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina pagina-smal">
    <h1>Cookie-instellingen</h1>
    <p>Hier bepaal je welke cookies wij mogen plaatsen. Je keuze wordt 365 dagen onthouden in het cookie <code><?= e(COOKIE_KEUZE_NAAM) ?></code> en je kunt hem hier altijd aanpassen.</p>
    <div class="kaart-formulier" data-cookie-pagina>
        <?php require __DIR__ . '/includes/cookie_opties.php'; ?>
        <div class="knoppenrij"><button type="button" class="knop knop-secundair" data-cookie-actie="alles">Alles accepteren</button></div>
        <p class="melding melding-succes" id="cookie-bevestiging" role="status" hidden>Je keuze is opgeslagen.</p>
    </div>
    <p>Meer informatie vind je in het <a href="privacy.php">privacystatement</a>.</p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
