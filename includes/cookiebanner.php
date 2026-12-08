<?php // Cookiemelding. Standaard verborgen; js/cookies.js toont hem als er nog geen keuze is. ?>
<section class="cookiebanner" id="cookiebanner" hidden aria-labelledby="cookie-titel"
         data-dagen="<?= (int) COOKIE_KEUZE_DAGEN ?>" data-naam="<?= e(COOKIE_KEUZE_NAAM) ?>">
    <div class="container cookiebanner-binnen">
        <h2 id="cookie-titel">Cookies</h2>
        <p>Wij gebruiken noodzakelijke cookies zodat de site werkt (zoals inloggen). Met jouw toestemming gebruiken we ook cookies voor voorkeuren en statistiek. Lees meer in ons <a href="privacy.php">privacystatement</a>.</p>
        <div class="cookiebanner-opties" id="cookie-opties" hidden>
            <?php require __DIR__ . '/cookie_opties.php'; ?>
        </div>
        <div class="knoppenrij">
            <button type="button" class="knop knop-primair" data-cookie-actie="accepteren">Accepteren</button>
            <button type="button" class="knop knop-secundair" data-cookie-actie="instellen">Instellen</button>
        </div>
    </div>
</section>
