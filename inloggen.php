<?php
require __DIR__ . '/includes/start.php';
$terug = veiligeTerugUrl(postWaarde('terug') ?: (getWaarde('terug') ?: ($_SESSION['terug'] ?? '')));
if (huidigeGebruiker($pdo) !== null) {
    stuurDoor($terug);
}
$email = '';
$fout = '';

if (isPost()) {
    controleerCsrf();
    $email = postWaarde('email');
    $wachtwoord = is_string($_POST['wachtwoord'] ?? null) ? $_POST['wachtwoord'] : '';
    $uitkomst = logIn($pdo, $email, $wachtwoord);
    if ($uitkomst['status'] === 'ok') {
        unset($_SESSION['terug']);
        zetMelding('succes', 'Je bent ingelogd.');
        // Terug naar de gewenste pagina; zonder doel gaat een medewerker/beheerder naar zijn eigen startpagina.
        if ($terug === 'index.php') {
            $terug = ['medewerker' => 'bezetting.php', 'beheerder' => 'contactberichten.php'][$uitkomst['rol']] ?? 'index.php';
        }
        stuurDoor($terug);
    }
    $fout = $uitkomst['status'] === 'geblokkeerd'
        ? 'Te veel mislukte pogingen. Probeer het over ' . (int) $uitkomst['minuten'] . ' minuten opnieuw.'
        : 'Het e-mailadres of wachtwoord klopt niet.';   // bewust gelijk voor onbekend e-mailadres en fout wachtwoord
}

$paginaTitel = 'Inloggen';
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina pagina-smal">
    <h1>Inloggen</h1>
<?php if ($fout !== ''): ?>
    <?= meldingHtml('fout', $fout) ?>
<?php endif; ?>
    <form class="formulier" method="post" action="inloggen.php">
        <?= csrfVeld() ?>
        <input type="hidden" name="terug" value="<?= e($terug) ?>">
        <div class="veld">
            <label for="email">E-mailadres</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required>
        </div>
        <div class="veld">
            <label for="wachtwoord">Wachtwoord</label>
            <input type="password" id="wachtwoord" name="wachtwoord" autocomplete="current-password" required>
        </div>
        <button class="knop knop-primair" type="submit">Inloggen</button>
    </form>
    <p>Nog geen account? <a href="registreren.php">Account aanmaken</a>.</p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
