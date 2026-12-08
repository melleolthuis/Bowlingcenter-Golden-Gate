<?php
// Sluit de pagina af. Optioneel vooraf: $extraJs = ['js/klant.js'];
$extraJs = $extraJs ?? [];
?>
</main>
<footer class="voet">
    <div class="container">
        <p class="voet-merk"><img class="voet-logo" src="img/logo-icoon.svg" width="40" height="40" alt="" loading="lazy"><strong class="voet-naam"><?= e(SITE_NAAM) ?></strong></p>
        <p><?= e(ADRES) ?> &middot; <?= e(TELEFOON) ?> &middot; <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a></p>
        <ul class="voet-links">
<?php if ($gebruikerNu === null): ?>
            <li><a href="inloggen.php">Inloggen</a></li>
            <li><a href="registreren.php">Account aanmaken</a></li>
<?php else: ?>
            <li><a href="mijn_account.php">Mijn account</a></li>
<?php endif; ?>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="privacy.php">Privacy</a></li>
            <li><a href="cookies.php">Cookie-instellingen</a></li>
        </ul>
    </div>
</footer>
<?php if (($toonCookiebanner ?? true) === true) { require __DIR__ . '/cookiebanner.php'; } ?>
<script src="js/menu.js"></script>
<script src="js/cookies.js"></script>
<?php foreach ($extraJs as $js): ?>
<script src="<?= e($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
