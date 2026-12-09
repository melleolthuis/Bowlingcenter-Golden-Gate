<?php
require __DIR__ . '/includes/start.php';
$gebruiker = huidigeGebruiker($pdo);
$invoer = [
    'naam' => $gebruiker ? $gebruiker['voornaam'] . ' ' . $gebruiker['achternaam'] : '',
    'email' => $gebruiker['email'] ?? '',
    'onderwerp' => '',
    'bericht' => '',
];
$fouten = [];

if (isPost()) {
    controleerCsrf();
    foreach (array_keys($invoer) as $veld) {
        $invoer[$veld] = postWaarde($veld);
    }
    if (postWaarde('website') !== '') {          // honingpot: alleen bots vullen dit in
        stuurDoor('contact.php');
    }
    if (mb_strlen($invoer['naam']) < MIN_NAAM_LENGTE || mb_strlen($invoer['naam']) > 100) {
        $fouten['naam'] = 'Vul je naam in.';
    }
    if (!filter_var($invoer['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($invoer['email']) > 120) {
        $fouten['email'] = 'Vul een geldig e-mailadres in.';
    }
    if ($invoer['onderwerp'] === '' || mb_strlen($invoer['onderwerp']) > 120) {
        $fouten['onderwerp'] = 'Vul een onderwerp in (maximaal 120 tekens).';
    }
    if (mb_strlen($invoer['bericht']) < 10 || mb_strlen($invoer['bericht']) > MAX_BERICHT_LENGTE) {
        $fouten['bericht'] = 'Schrijf een bericht van 10 tot ' . MAX_BERICHT_LENGTE . ' tekens.';
    }
    if ($fouten === []) {
        $stmt = $pdo->prepare('INSERT INTO contactberichten (naam, email, onderwerp, bericht) VALUES (?, ?, ?, ?)');
        $stmt->execute([$invoer['naam'], $invoer['email'], $invoer['onderwerp'], $invoer['bericht']]);
        try {
            $mailVerzonden = verstuurMail(
                $pdo,
                CONTACT_EMAIL,
                'Contactformulier: ' . $invoer['onderwerp'],
                "Van: {$invoer['naam']} <{$invoer['email']}>\n\n{$invoer['bericht']}"
            );
        } catch (Throwable) {
            error_log('E-mailmelding van contactbericht kon niet worden verwerkt.');
            $mailVerzonden = false;
        }
        zetMelding(
            $mailVerzonden ? 'succes' : 'waarschuwing',
            $mailVerzonden
                ? 'Bedankt voor je bericht! We nemen zo snel mogelijk contact met je op.'
                : 'Je bericht is opgeslagen, maar de e-mailmelding kon niet worden verzonden.'
        );
        stuurDoor('contact.php');
    }
}

$paginaTitel = 'Contact';
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina pagina-smal">
    <h1>Contact</h1>
    <p>Een vraag, een groep of een feest? Stuur ons een bericht. Of bel ons: <?= e(TELEFOON) ?>. Adres: <?= e(ADRES) ?>.</p>
<?php if ($fouten !== []): ?>
    <p class="melding melding-fout" role="alert">Controleer de gemarkeerde velden.</p>
<?php endif; ?>
    <form class="formulier" method="post" action="contact.php" novalidate>
        <?= csrfVeld() ?>
        <div class="honingpot" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="veld<?= isset($fouten['naam']) ? ' veld-met-fout' : '' ?>">
            <label for="naam">Naam</label>
            <input type="text" id="naam" name="naam" value="<?= e($invoer['naam']) ?>" maxlength="100" autocomplete="name" required>
            <?= veldFout($fouten, 'naam') ?>
        </div>
        <div class="veld<?= isset($fouten['email']) ? ' veld-met-fout' : '' ?>">
            <label for="email">E-mailadres</label>
            <input type="email" id="email" name="email" value="<?= e($invoer['email']) ?>" maxlength="120" autocomplete="email" required>
            <?= veldFout($fouten, 'email') ?>
        </div>
        <div class="veld<?= isset($fouten['onderwerp']) ? ' veld-met-fout' : '' ?>">
            <label for="onderwerp">Onderwerp</label>
            <input type="text" id="onderwerp" name="onderwerp" value="<?= e($invoer['onderwerp']) ?>" maxlength="120" required>
            <?= veldFout($fouten, 'onderwerp') ?>
        </div>
        <div class="veld<?= isset($fouten['bericht']) ? ' veld-met-fout' : '' ?>">
            <label for="bericht">Bericht</label>
            <textarea id="bericht" name="bericht" maxlength="<?= MAX_BERICHT_LENGTE ?>" required><?= e($invoer['bericht']) ?></textarea>
            <?= veldFout($fouten, 'bericht') ?>
        </div>
        <p class="hulp">We gebruiken je gegevens alleen om je bericht te beantwoorden. Zie ons <a href="privacy.php">privacystatement</a>.</p>
        <button class="knop knop-primair" type="submit">Versturen</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
