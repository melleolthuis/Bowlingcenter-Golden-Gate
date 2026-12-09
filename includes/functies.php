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

/** Op deze testomgeving is geen mailserver: de mail wordt in de tabel uitgaande_mail bewaard. */
function verstuurMail(PDO $pdo, string $aan, string $onderwerp, string $tekst): void
{
    $onderwerp = trim(str_replace(["\r", "\n"], ' ', $onderwerp));
    $stmt = $pdo->prepare('INSERT INTO uitgaande_mail (aan, onderwerp, tekst) VALUES (?, ?, ?)');
    $stmt->execute([$aan, mb_substr($onderwerp, 0, 150), $tekst]);
}
