<?php
// Algemene hulpfuncties: opmaak, meldingen, CSRF, mail. Geen SQL van een specifiek deel.
// (dagNaam() staat in regels.php.)

// --- Opmaak ----------------------------------------------------------------

/** Escape voor HTML. Gebruik dit voor ALLES wat je uitvoert. */
function e($tekst): string
{
    return htmlspecialchars((string) $tekst, ENT_QUOTES, 'UTF-8');
}

function formatEuro(float $bedrag): string
{
    return '€ ' . number_format($bedrag, 2, ',', '.');
}

function formatDatum(string $datum): string
{
    return date('d-m-Y', strtotime($datum));
}

function formatTijd(int $uur): string
{
    return sprintf('%02d:00', $uur);
}

function postWaarde(string $naam): string
{
    $waarde = $_POST[$naam] ?? '';
    return is_string($waarde) ? trim($waarde) : '';
}

function getWaarde(string $naam): string
{
    $waarde = $_GET[$naam] ?? '';
    return is_string($waarde) ? trim($waarde) : '';
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

// --- Headers en foutpagina's -----------------------------------------------

function stuurBeveiligingsHeaders(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; "
        . "script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
}

/** Nette foutpagina (403, 404, 500) zonder details, en stopt het script. */
function toonFoutpagina(int $code): void
{
    $teksten = [
        403 => ['Geen toegang', 'Je hebt geen rechten om deze pagina te bekijken.'],
        404 => ['Pagina niet gevonden', 'Deze pagina bestaat niet (meer). Misschien is de link verouderd.'],
        500 => ['Er ging iets mis', 'Er is een fout opgetreden. Probeer het later opnieuw.'],
    ];
    [$titel, $tekst] = $teksten[$code] ?? $teksten[500];
    http_response_code($code);
    if (!headers_sent()) {
        stuurBeveiligingsHeaders();
    }
    $naam = defined('SITE_NAAM') ? SITE_NAAM : 'Bowlingcenter';
    // Bewust zelfstandige pagina: werkt ook als de database of sessie niet beschikbaar is.
    echo '<!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($titel . ' - ' . $naam) . '</title>'
        . '<link rel="icon" type="image/svg+xml" href="img/logo-icoon.svg"><link rel="stylesheet" href="css/style.css"></head><body><main class="container fout-pagina">'
        . '<p class="eyebrow">Fout ' . $code . '</p><h1>' . e($titel) . '</h1><p>' . e($tekst) . '</p>'
        . '<p><a class="knop knop-primair" href="index.php">Naar de homepage</a></p></main></body></html>';
    exit;
}

// --- Meldingen -------------------------------------------------------------

/** Een melding bewaren voor de volgende pagina. Type: succes, fout, info of waarschuwing. */
function zetMelding(string $type, string $tekst): void
{
    $_SESSION['melding'] = ['type' => $type, 'tekst' => $tekst];
}

function toonMelding(): string
{
    if (empty($_SESSION['melding'])) {
        return '';
    }
    $melding = $_SESSION['melding'];
    unset($_SESSION['melding']);
    return meldingHtml($melding['type'], $melding['tekst']);
}

function meldingHtml(string $type, string $tekst): string
{
    $rol = $type === 'fout' ? 'alert' : 'status';
    return '<p class="melding melding-' . e($type) . '" role="' . $rol . '">' . e($tekst) . '</p>';
}

function veldFout(array $fouten, string $veld): string
{
    return isset($fouten[$veld]) ? '<p class="veld-fout" id="fout-' . e($veld) . '">' . e($fouten[$veld]) . '</p>' : '';
}

// --- Formulieren ---------------------------------------------------------

/** Eén invoerveld met label en foutmelding. */
function toonVeld(string $naam, string $label, string $type, string $waarde, array $fouten, string $extra = ''): void
{
    echo '<div class="veld' . (isset($fouten[$naam]) ? ' veld-met-fout' : '') . '">'
        . '<label for="' . e($naam) . '">' . e($label) . '</label>'
        . '<input type="' . e($type) . '" id="' . e($naam) . '" name="' . e($naam) . '" value="' . e($waarde) . '" ' . $extra
        . (isset($fouten[$naam]) ? ' aria-describedby="fout-' . e($naam) . '"' : '') . '>'
        . veldFout($fouten, $naam) . '</div>';
}

// --- CSRF ------------------------------------------------------------------

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Verborgen veld voor in elk POST-formulier. */
function csrfVeld(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

/** Zet dit bovenaan elke pagina die een POST verwerkt: stopt met 403 bij een ontbrekend of fout token. */
function controleerCsrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        toonFoutpagina(403);
    }
}

// --- Mail ------------------------------------------------------------------

function mailInstellingen(): array
{
    $instellingen = [
        'host' => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
        'port' => (int) (getenv('SMTP_PORT') ?: 587),
        'username' => getenv('SMTP_USER') ?: '',
        'password' => getenv('SMTP_PASS') ?: '',
        'encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls',
        'from_email' => getenv('MAIL_FROM') ?: '',
        'from_name' => getenv('MAIL_FROM_NAME') ?: SITE_NAAM,
    ];
    $lokaalBestand = __DIR__ . '/mail_config.local.php';
    if (is_file($lokaalBestand)) {
        $lokaal = require $lokaalBestand;
        if (!is_array($lokaal)) {
            throw new RuntimeException('De lokale mailinstellingen zijn ongeldig.');
        }
        $instellingen = array_replace($instellingen, $lokaal);
    }
    $instellingen['username'] = trim((string) $instellingen['username']);
    $instellingen['password'] = preg_replace('/\s+/', '', (string) $instellingen['password']);
    $instellingen['from_email'] = trim((string) $instellingen['from_email']);
    if ($instellingen['from_email'] === '') {
        $instellingen['from_email'] = $instellingen['username'];
    }
    return $instellingen;
}

/** Geef alleen een veilige melding terug; deel nooit SMTP-waarden met de pagina. */
function mailConfiguratieMelding(array $instellingen): ?string
{
    if ($instellingen['username'] === '' || $instellingen['password'] === '') {
        return 'Gmail SMTP is niet ingesteld. Maak includes/mail_config.local.php aan vanuit het voorbeeldbestand en vul het Gmail-adres en app-wachtwoord in.';
    }
    if (
        $instellingen['host'] === ''
        || !filter_var($instellingen['from_email'], FILTER_VALIDATE_EMAIL)
        || (int) $instellingen['port'] < 1
        || (int) $instellingen['port'] > 65535
        || !in_array($instellingen['encryption'], ['tls', 'ssl'], true)
    ) {
        return 'De SMTP-configuratie is onvolledig of ongeldig. Controleer includes/mail_config.local.php.';
    }
    return null;
}

function verstuurMail(
    PDO $pdo,
    string $aan,
    string $onderwerp,
    string $tekst,
    ?int $reserveringId = null,
    ?string $html = null,
    string $mailType = 'bevestiging',
    string $mailSleutel = ''
): bool
{
    if ($pdo->inTransaction()) {
        throw new LogicException('Verstuur e-mail nadat de reserveringstransactie is afgerond.');
    }
    if (!in_array($mailType, ['bevestiging', 'wijziging', 'annulering'], true)) {
        throw new InvalidArgumentException('Ongeldig type uitgaande reserveringsmail.');
    }
    if (($mailType === 'wijziging' && !preg_match('/\A[a-f0-9]{32}\z/', $mailSleutel))
        || ($mailType !== 'wijziging' && $mailSleutel !== '')
    ) {
        throw new InvalidArgumentException('Ongeldige sleutel voor uitgaande reserveringsmail.');
    }

    $onderwerp = mb_substr(trim(str_replace(["\r", "\n"], ' ', $onderwerp)), 0, 150);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO uitgaande_mail (reservering_id, mail_type, mail_sleutel, aan, onderwerp, tekst, status)
             VALUES (?, ?, ?, ?, ?, ?, 'verzenden')
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"
        );
        $stmt->execute([$reserveringId, $mailType, $mailSleutel, $aan, $onderwerp, $tekst]);
        $nieuwBericht = $stmt->rowCount() === 1;
        $mailId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare('SELECT status FROM uitgaande_mail WHERE id = ? FOR UPDATE');
        $stmt->execute([$mailId]);
        $status = $stmt->fetchColumn();

        if ($status === 'verzonden') {
            $pdo->commit();
            return true;
        }
        if ($status === 'verzenden' && !$nieuwBericht) {
            $pdo->commit();
            return false;
        }
        if ($mailType === 'wijziging' && !$nieuwBericht) {
            $pdo->commit();
            return false;
        }
        if (!$nieuwBericht) {
            $pdo->prepare("UPDATE uitgaande_mail SET status = 'verzenden', foutmelding = NULL WHERE id = ?")
                ->execute([$mailId]);
        }
        $pdo->commit();
    } catch (Throwable $fout) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Uitgaande e-mail kon niet in de wachtrij worden opgeslagen.');
        throw $fout;
    }

    try {
        $instellingen = mailInstellingen();
        $configuratieMelding = mailConfiguratieMelding($instellingen);
        if ($configuratieMelding !== null) {
            throw new RuntimeException('MAIL_CONFIG:' . $configuratieMelding);
        }
        require_once __DIR__ . '/../vendor/autoload.php';

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $instellingen['host'];
        $mail->Port = (int) $instellingen['port'];
        $mail->Timeout = 10;
        $mail->SMTPAuth = true;
        $mail->Username = $instellingen['username'];
        $mail->Password = $instellingen['password'];
        $mail->SMTPSecure = $instellingen['encryption'];
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($instellingen['from_email'], $instellingen['from_name']);
        $mail->addAddress($aan);
        $mail->Subject = $onderwerp;
        $mail->isHTML($html !== null);
        $mail->Body = $html ?? $tekst;
        $mail->AltBody = $tekst;
        if ($html !== null) {
            $logo = __DIR__ . '/../img/logo-email.png';
            $mail->addEmbeddedImage($logo, 'golden-gate-logo', 'golden-gate-logo.png', 'base64', 'image/png');
        }
        $mail->send();
    } catch (Throwable $fout) {
        $foutmelding = str_starts_with($fout->getMessage(), 'MAIL_CONFIG:')
            ? substr($fout->getMessage(), strlen('MAIL_CONFIG:'))
            : (stripos($fout->getMessage(), 'authenticat') !== false
                || stripos($fout->getMessage(), 'badcredentials') !== false
                ? 'Gmail heeft de SMTP-aanmelding geweigerd. Controleer het Gmail-adres en app-wachtwoord.'
                : 'SMTP-verzending mislukt. Controleer de host, poort, TLS-instelling en verbinding.');
        try {
            $stmt = $pdo->prepare(
                "UPDATE uitgaande_mail SET status = 'mislukt', foutmelding = ? WHERE id = ?"
            );
            $stmt->execute([$foutmelding, $mailId]);
        } catch (Throwable) {
            error_log('Status van mislukte e-mail kon niet worden bijgewerkt (mail-id ' . $mailId . ').');
        }
        error_log('Uitgaande e-mail kon niet worden verzonden: ' . $foutmelding . ' (mail-id ' . $mailId . ').');
        return false;
    }

    try {
        $stmt = $pdo->prepare(
            "UPDATE uitgaande_mail
             SET status = 'verzonden', foutmelding = NULL, verzonden_op = NOW()
             WHERE id = ?"
        );
        $stmt->execute([$mailId]);
    } catch (Throwable) {
        error_log('E-mail is verzonden, maar de status kon niet worden bijgewerkt (mail-id ' . $mailId . ').');
        return true;
    }
    return true;
}
