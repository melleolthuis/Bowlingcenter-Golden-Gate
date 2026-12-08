<?php
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, ['klant', 'medewerker', 'beheerder']);
$fouten = [];
$formulier = '';   // welk formulier is verstuurd
$invoer = [
    'voornaam' => $gebruiker['voornaam'], 'achternaam' => $gebruiker['achternaam'],
    'email' => $gebruiker['email'], 'telefoon' => (string) $gebruiker['telefoon'],
];

/** Controleert het huidige wachtwoord van de ingelogde gebruiker. */
function wachtwoordKlopt(PDO $pdo, int $id, string $wachtwoord): bool
{
    $stmt = $pdo->prepare('SELECT wachtwoord FROM gebruikers WHERE id = ?');
    $stmt->execute([$id]);
    $hash = $stmt->fetchColumn();
    return is_string($hash) && password_verify($wachtwoord, $hash);
}

if (isPost()) {
    controleerCsrf();
    $formulier = postWaarde('formulier');
    $ruwWachtwoord = static fn(string $naam): string => is_string($_POST[$naam] ?? null) ? $_POST[$naam] : '';

    if ($formulier === 'gegevens') {
        foreach (array_keys($invoer) as $veld) {
            $invoer[$veld] = postWaarde($veld);
        }
        if (mb_strlen($invoer['voornaam']) < MIN_NAAM_LENGTE || mb_strlen($invoer['voornaam']) > 50) {
            $fouten['voornaam'] = 'Vul je voornaam in (minimaal ' . MIN_NAAM_LENGTE . ' tekens).';
        }
        if (mb_strlen($invoer['achternaam']) < MIN_NAAM_LENGTE || mb_strlen($invoer['achternaam']) > 80) {
            $fouten['achternaam'] = 'Vul je achternaam in (minimaal ' . MIN_NAAM_LENGTE . ' tekens).';
        }
        if (!filter_var($invoer['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($invoer['email']) > 120) {
            $fouten['email'] = 'Vul een geldig e-mailadres in.';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM gebruikers WHERE email = ? AND id <> ?');
            $stmt->execute([strtolower($invoer['email']), $gebruiker['id']]);
            if ((int) $stmt->fetchColumn() > 0) {
                $fouten['email'] = 'Dit e-mailadres is al in gebruik.';
            }
        }
        if ($invoer['telefoon'] !== '' && !preg_match('/^[0-9 +()-]{6,20}$/', $invoer['telefoon'])) {
            $fouten['telefoon'] = 'Vul een geldig telefoonnummer in of laat het leeg.';
        }
        if ($fouten === []) {
            $stmt = $pdo->prepare('UPDATE gebruikers SET voornaam = ?, achternaam = ?, email = ?, telefoon = ? WHERE id = ?');
            $stmt->execute([$invoer['voornaam'], $invoer['achternaam'], strtolower($invoer['email']),
                $invoer['telefoon'] === '' ? null : $invoer['telefoon'], $gebruiker['id']]);
            zetMelding('succes', 'Je gegevens zijn opgeslagen.');
            stuurDoor('mijn_account.php');
        }
    } elseif ($formulier === 'wachtwoord') {
        $nieuw = $ruwWachtwoord('nieuw');
        if (!wachtwoordKlopt($pdo, $gebruiker['id'], $ruwWachtwoord('huidig'))) {
            $fouten['huidig'] = 'Je huidige wachtwoord klopt niet.';
        }
        $zwak = valideerWachtwoord($nieuw);
        if ($zwak !== []) {
            $fouten['nieuw'] = 'Wachtwoord te zwak: nodig is ' . implode(', ', $zwak) . '.';
        }
        if ($nieuw !== $ruwWachtwoord('nieuw2')) {
            $fouten['nieuw2'] = 'De wachtwoorden zijn niet gelijk.';
        }
        if ($fouten === []) {
            $stmt = $pdo->prepare('UPDATE gebruikers SET wachtwoord = ? WHERE id = ?');
            $stmt->execute([password_hash($nieuw, PASSWORD_DEFAULT), $gebruiker['id']]);
            session_regenerate_id(true);
            zetMelding('succes', 'Je wachtwoord is gewijzigd.');
            stuurDoor('mijn_account.php');
        }
    } elseif ($formulier === 'verwijderen') {
        if ($gebruiker['rol'] !== 'klant') {
            toonFoutpagina(403);   // personeelsaccounts worden door de beheerder beheerd
        }
        if (postWaarde('bevestig') !== '1') {
            $fouten['bevestig'] = 'Vink aan dat je je account wilt verwijderen.';
        }
        if (!wachtwoordKlopt($pdo, $gebruiker['id'], $ruwWachtwoord('wachtwoord'))) {
            $fouten['wachtwoord'] = 'Je wachtwoord klopt niet.';
        }
        if ($fouten === []) {
            // Reserveringen blijven bestaan zonder koppeling (ON DELETE SET NULL): geanonimiseerd.
            $stmt = $pdo->prepare('DELETE FROM gebruikers WHERE id = ?');
            $stmt->execute([$gebruiker['id']]);
            logUit();
            session_start();
            zetMelding('succes', 'Je account is verwijderd.');
            stuurDoor('index.php');
        }
    }
}

$paginaTitel = 'Mijn account';
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
    <h1>Mijn account</h1>
    <p>Ingelogd als <strong><?= e($gebruiker['email']) ?></strong> <span class="badge badge-geel"><?= e($gebruiker['rol']) ?></span></p>
<?php if ($fouten !== []): ?>
    <p class="melding melding-fout" role="alert">Controleer de gemarkeerde velden.</p>
<?php endif; ?>
    <div class="raster raster-2">
        <section class="kaart-formulier">
            <h2>Mijn gegevens</h2>
            <form class="formulier" method="post" action="mijn_account.php" novalidate>
                <?= csrfVeld() ?>
                <input type="hidden" name="formulier" value="gegevens">
                <?php toonVeld('voornaam', 'Voornaam', 'text', $invoer['voornaam'], $formulier === 'gegevens' ? $fouten : [], 'maxlength="50" required'); ?>
                <?php toonVeld('achternaam', 'Achternaam', 'text', $invoer['achternaam'], $formulier === 'gegevens' ? $fouten : [], 'maxlength="80" required'); ?>
                <?php toonVeld('email', 'E-mailadres', 'email', $invoer['email'], $formulier === 'gegevens' ? $fouten : [], 'maxlength="120" required'); ?>
                <?php toonVeld('telefoon', 'Telefoonnummer', 'tel', $invoer['telefoon'], $formulier === 'gegevens' ? $fouten : [], 'maxlength="20"'); ?>
                <button class="knop knop-primair" type="submit">Opslaan</button>
            </form>
        </section>

        <section class="kaart-formulier">
            <h2>Wachtwoord wijzigen</h2>
            <form class="formulier" method="post" action="mijn_account.php" novalidate>
                <?= csrfVeld() ?>
                <input type="hidden" name="formulier" value="wachtwoord">
                <?php $f = $formulier === 'wachtwoord' ? $fouten : []; ?>
                <?php toonVeld('huidig', 'Huidig wachtwoord', 'password', '', $f, 'autocomplete="current-password" required'); ?>
                <?php toonVeld('nieuw', 'Nieuw wachtwoord', 'password', '', $f, 'autocomplete="new-password" required'); ?>
                <p class="hulp">Minimaal <?= MIN_WACHTWOORD_LENGTE ?> tekens, met een kleine letter, een hoofdletter en een cijfer.</p>
                <?php toonVeld('nieuw2', 'Herhaal nieuw wachtwoord', 'password', '', $f, 'autocomplete="new-password" required'); ?>
                <button class="knop knop-primair" type="submit">Wachtwoord wijzigen</button>
            </form>
        </section>
    </div>

    <section class="kaart-formulier">
        <h2>Account verwijderen</h2>
<?php if ($gebruiker['rol'] === 'klant'): ?>
        <p>Je account en persoonsgegevens worden verwijderd. Je reserveringen blijven zonder naam en e-mail bewaard voor de administratie (zie het <a href="privacy.php">privacystatement</a>). Dit kan niet ongedaan worden gemaakt.</p>
        <form class="formulier" method="post" action="mijn_account.php" novalidate>
            <?= csrfVeld() ?>
            <input type="hidden" name="formulier" value="verwijderen">
            <?php $f = $formulier === 'verwijderen' ? $fouten : []; ?>
            <?php toonVeld('wachtwoord', 'Wachtwoord ter bevestiging', 'password', '', $f, 'autocomplete="current-password" required'); ?>
            <div class="veld<?= isset($f['bevestig']) ? ' veld-met-fout' : '' ?>">
                <label class="vink"><input type="checkbox" name="bevestig" value="1"> <span>Ja, verwijder mijn account.</span></label>
                <?= veldFout($f, 'bevestig') ?>
            </div>
            <button class="knop knop-gevaar" type="submit">Account verwijderen</button>
        </form>
<?php else: ?>
        <p>Personeelsaccounts worden door de beheerder verwijderd. Neem contact op met de beheerder.</p>
<?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
