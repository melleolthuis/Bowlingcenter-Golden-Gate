<?php
require __DIR__ . '/includes/start.php';
if (huidigeGebruiker($pdo) !== null) {
    stuurDoor('index.php');
}
$invoer = ['voornaam' => '', 'achternaam' => '', 'email' => '', 'telefoon' => ''];
$fouten = [];

if (isPost()) {
    controleerCsrf();
    foreach (array_keys($invoer) as $veld) {
        $invoer[$veld] = postWaarde($veld);
    }
    $wachtwoord = $_POST['wachtwoord'] ?? '';
    $wachtwoord2 = $_POST['wachtwoord2'] ?? '';
    $wachtwoord = is_string($wachtwoord) ? $wachtwoord : '';

    if (mb_strlen($invoer['voornaam']) < MIN_NAAM_LENGTE || mb_strlen($invoer['voornaam']) > 50) {
        $fouten['voornaam'] = 'Vul je voornaam in (minimaal ' . MIN_NAAM_LENGTE . ' tekens).';
    }
    if (mb_strlen($invoer['achternaam']) < MIN_NAAM_LENGTE || mb_strlen($invoer['achternaam']) > 80) {
        $fouten['achternaam'] = 'Vul je achternaam in (minimaal ' . MIN_NAAM_LENGTE . ' tekens).';
    }
    if (!filter_var($invoer['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($invoer['email']) > 120) {
        $fouten['email'] = 'Vul een geldig e-mailadres in.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM gebruikers WHERE email = ?');
        $stmt->execute([strtolower($invoer['email'])]);
        if ((int) $stmt->fetchColumn() > 0) {
            $fouten['email'] = 'Dit e-mailadres is al in gebruik.';
        }
    }
    if ($invoer['telefoon'] !== '' && !preg_match('/^[0-9 +()-]{6,20}$/', $invoer['telefoon'])) {
        $fouten['telefoon'] = 'Vul een geldig telefoonnummer in of laat het leeg.';
    }
    $zwak = valideerWachtwoord($wachtwoord);
    if ($zwak !== []) {
        $fouten['wachtwoord'] = 'Wachtwoord te zwak: nodig is ' . implode(', ', $zwak) . '.';
    }
    if ($wachtwoord !== $wachtwoord2) {
        $fouten['wachtwoord2'] = 'De wachtwoorden zijn niet gelijk.';
    }

    if ($fouten === []) {
        $stmt = $pdo->prepare("INSERT INTO gebruikers (voornaam, achternaam, email, telefoon, wachtwoord, rol) VALUES (?, ?, ?, ?, ?, 'klant')");
        $stmt->execute([$invoer['voornaam'], $invoer['achternaam'], strtolower($invoer['email']),
            $invoer['telefoon'] === '' ? null : $invoer['telefoon'], password_hash($wachtwoord, PASSWORD_DEFAULT)]);
        startSessie((int) $pdo->lastInsertId());
        zetMelding('succes', 'Welkom, je account is aangemaakt!');
        stuurDoor('index.php');
    }
}

$paginaTitel = 'Account aanmaken';
require __DIR__ . '/includes/header.php';

?>
<div class="container pagina pagina-smal">
    <h1>Account aanmaken</h1>
    <p>Met een account reserveer je sneller en beheer je je reserveringen. Heb je al een account? <a href="inloggen.php">Inloggen</a>.</p>
    <form class="formulier" method="post" action="registreren.php" novalidate>
        <?= csrfVeld() ?>
        <?php toonVeld('voornaam', 'Voornaam', 'text', $invoer['voornaam'], $fouten, 'maxlength="50" autocomplete="given-name" required'); ?>
        <?php toonVeld('achternaam', 'Achternaam', 'text', $invoer['achternaam'], $fouten, 'maxlength="80" autocomplete="family-name" required'); ?>
        <?php toonVeld('email', 'E-mailadres', 'email', $invoer['email'], $fouten, 'maxlength="120" autocomplete="email" required'); ?>
        <?php toonVeld('telefoon', 'Telefoonnummer (niet verplicht)', 'tel', $invoer['telefoon'], $fouten, 'maxlength="20" autocomplete="tel"'); ?>
        <?php toonVeld('wachtwoord', 'Wachtwoord', 'password', '', $fouten, 'autocomplete="new-password" required'); ?>
        <p class="hulp">Minimaal <?= MIN_WACHTWOORD_LENGTE ?> tekens, met een kleine letter, een hoofdletter en een cijfer.</p>
        <?php toonVeld('wachtwoord2', 'Herhaal wachtwoord', 'password', '', $fouten, 'autocomplete="new-password" required'); ?>
        <p class="hulp">Zie ons <a href="privacy.php">privacystatement</a> voor wat we met je gegevens doen.</p>
        <button class="knop knop-primair" type="submit">Account aanmaken</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
