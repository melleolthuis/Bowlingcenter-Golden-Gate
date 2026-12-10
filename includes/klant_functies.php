<?php
// Eigen functies en SQL van het deel "klant". Laad in je eigen pagina met: require_once __DIR__ . '/includes/klant_functies.php';
// Gebruik Nederlandse camelCase-namen met een voorvoegsel dat past bij jouw deel.

const KLANT_WIJZIGVELDEN = [
    'datum', 'start_uur', 'uren', 'baan', 'volwassenen', 'kinderen',
    'snackpakket', 'kinderpartij', 'vrijgezellenfeest', 'opmerking',
];

function klantReserveringen(PDO $pdo, int $klantId): array
{
    $stmt = $pdo->prepare(
        'SELECT r.*, b.nummer AS baan_nummer
         FROM reserveringen r
         JOIN banen b ON b.id = r.baan_id
         WHERE r.klant_id = ?
         ORDER BY r.datum DESC, r.start_uur DESC'
    );
    $stmt->execute([$klantId]);
    return $stmt->fetchAll();
}

function klantReserveringOpties(array $reservering): string
{
    $opties = [SNACKPAKKETTEN[$reservering['snackpakket']] ?? 'Geen snackpakket'];
    if ($reservering['kinderpartij']) {
        $opties[] = 'Kinderpartij';
    }
    if ($reservering['vrijgezellenfeest']) {
        $opties[] = 'Vrijgezellenfeest';
    }
    return implode(', ', $opties);
}

function klantToonReservering(array $reservering, ?int $nu = null): void
{
    $nu = $nu ?? time();
    $startTijd = strtotime($reservering['datum'] . ' ' . sprintf('%02d:00:00', $reservering['start_uur']));
    $magWijzigen = klantMagReserveringWijzigen($reservering, $nu);
    $magAnnuleren = klantMagReserveringAnnuleren($reservering, $nu);
    $uiterlijk = date('d-m-Y H:i', $startTijd - MIN_UREN_VOORAF_KLANT * 3600);
    $reserveringTijd = formatTijd((int) $reservering['start_uur'])
        . '–' . formatTijd((int) $reservering['start_uur'] + (int) $reservering['uren']);
    $aantalPersonen = (int) $reservering['volwassenen'] + (int) $reservering['kinderen'];
    $opties = klantReserveringOpties($reservering);
    ?>
    <article class="kaart klant-reservering">
        <div class="klant-reservering-kop">
            <h3>Reservering #<?= e($reservering['id']) ?></h3>
            <span class="badge badge-groen">Actief</span>
        </div>
        <dl class="klant-reservering-details">
            <dt>Datum</dt><dd><?= e(formatDatum($reservering['datum'])) ?></dd>
            <dt>Tijd</dt><dd><?= e(formatTijd((int) $reservering['start_uur'])) ?>–<?= e(formatTijd((int) $reservering['start_uur'] + (int) $reservering['uren'])) ?></dd>
            <dt>Baan</dt><dd><?= e($reservering['baan_nummer']) ?></dd>
            <dt>Personen</dt><dd><?= e($reservering['volwassenen']) ?> volwassenen, <?= e($reservering['kinderen']) ?> kinderen</dd>
            <dt>Opties</dt><dd><?= e($opties) ?></dd>
            <dt>Totaalprijs</dt><dd><?= e(formatEuro((float) $reservering['prijs'])) ?></dd>
        </dl>
        <?php if ($magWijzigen || $magAnnuleren): ?>
            <a class="knop knop-primair klant-reservering-beheer"
               href="mijn_reserveringen.php?beheer=<?= e($reservering['id']) ?>"
               data-klant-beheer
               data-reservering-id="<?= e($reservering['id']) ?>"
               data-wijzigen-toegestaan="<?= $magWijzigen ? '1' : '0' ?>"
               data-reservering-status="Actief"
               data-reservering-datum="<?= e(formatDatum($reservering['datum'])) ?>"
               data-reservering-tijd="<?= e($reserveringTijd) ?>"
               data-reservering-baan="<?= e($reservering['baan_nummer']) ?>"
               data-reservering-personen="<?= e($aantalPersonen) ?>"
               data-reservering-opties="<?= e($opties) ?>"
               data-reservering-prijs="<?= e(formatEuro((float) $reservering['prijs'])) ?>"
               data-reservering-uiterlijk="<?= e($uiterlijk) ?>"
               aria-haspopup="dialog">Reservering beheren</a>
            <?php if ($magWijzigen && $magAnnuleren): ?>
                <p class="hulp">Je kunt deze reservering nog wijzigen of annuleren tot <?= e($uiterlijk) ?>.</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="hulp">Je reservering begint binnen één uur. Je kunt deze daarom niet meer wijzigen of annuleren.</p>
        <?php endif; ?>
    </article>
    <?php
}

function klantToonGeannuleerdeReservering(array $reservering): void
{
    $annuleerdOp = !empty($reservering['geannuleerd_op'])
        ? date('d-m-Y H:i', strtotime($reservering['geannuleerd_op']))
        : 'Onbekend';
    ?>
    <li class="klant-annulering-regel">
        <strong>Reservering #<?= e($reservering['id']) ?></strong>
        <span><?= e(formatDatum($reservering['datum'])) ?>, <?= e(formatTijd((int) $reservering['start_uur'])) ?>–<?= e(formatTijd((int) $reservering['start_uur'] + (int) $reservering['uren'])) ?></span>
        <span>Geannuleerd op <?= e($annuleerdOp) ?></span>
    </li>
    <?php
}

function klantReserveringOphalen(PDO $pdo, int $reserveringId, int $klantId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT r.*, b.nummer AS baan_nummer,
                u.voornaam AS klant_voornaam, u.achternaam AS klant_achternaam, u.email AS klant_email
         FROM reserveringen r
         JOIN banen b ON b.id = r.baan_id
         JOIN gebruikers u ON u.id = r.klant_id
         WHERE r.id = ? AND r.klant_id = ?'
    );
    $stmt->execute([$reserveringId, $klantId]);
    return $stmt->fetch() ?: null;
}

function klantMagReserveringWijzigen(array $reservering, ?int $nu = null): bool
{
    return $reservering['status'] === 'actief'
        && klantMagWijzigen($reservering['datum'], (int) $reservering['start_uur'], $nu);
}

function klantMagReserveringAnnuleren(array $reservering, ?int $nu = null): bool
{
    return $reservering['status'] === 'actief'
        && klantMagAnnuleren($reservering['datum'], (int) $reservering['start_uur'], $nu);
}

function klantWijzigReserveringControleren(
    PDO $pdo,
    int $reserveringId,
    int $klantId,
    array $invoer,
    ?int $nu = null
): array {
    $huidig = klantReserveringOphalen($pdo, $reserveringId, $klantId);
    if ($huidig === null) {
        return ['fouten' => ['reservering' => 'Deze reservering is niet gevonden.']];
    }
    if (!klantMagReserveringWijzigen($huidig, $nu)) {
        return ['fouten' => ['reservering' => 'Je kunt deze reservering alleen tot 1 uur voor aanvang wijzigen.']];
    }

    $fouten = medewerkerValideerReservering($invoer, $nu);
    $baanNummer = medewerkerGetal((string) ($invoer['baan'] ?? ''));
    if ($baanNummer === null || $baanNummer < 1) {
        $fouten['baan'] = 'Kies een geldige bowlingbaan.';
    }
    if ($fouten) {
        return ['fouten' => $fouten];
    }

    $vrijeBanen = medewerkerBeschikbareBanen(
        $pdo,
        (string) $invoer['datum'],
        (int) $invoer['start_uur'],
        (int) $invoer['uren'],
        false,
        $reserveringId
    );
    $baanBeschikbaar = false;
    foreach ($vrijeBanen as $baan) {
        if ((int) $baan['nummer'] === $baanNummer) {
            $baanBeschikbaar = true;
            break;
        }
    }
    if (!$baanBeschikbaar) {
        return ['fouten' => ['baan' => 'Deze baan is al bezet op dat tijdstip. Kies een andere baan of tijd.']];
    }

    $nieuw = array_merge($huidig, [
        'datum' => (string) $invoer['datum'],
        'start_uur' => (int) $invoer['start_uur'],
        'uren' => (int) $invoer['uren'],
        'baan_nummer' => $baanNummer,
        'volwassenen' => (int) $invoer['volwassenen'],
        'kinderen' => (int) $invoer['kinderen'],
        'snackpakket' => (string) $invoer['snackpakket'],
        'kinderpartij' => ($invoer['kinderpartij'] ?? '') === '1',
        'vrijgezellenfeest' => ($invoer['vrijgezellenfeest'] ?? '') === '1',
        'opmerking' => (string) ($invoer['opmerking'] ?? ''),
        'prijs' => berekenPrijs((string) $invoer['datum'], (int) $invoer['start_uur'], (int) $invoer['uren']),
    ]);

    return ['fouten' => [], 'huidig' => $huidig, 'nieuw' => $nieuw];
}

function klantWijzigReservering(
    PDO $pdo,
    int $reserveringId,
    int $klantId,
    array $invoer,
    ?int $nu = null
): bool|array {
    $fouten = medewerkerValideerReservering($invoer, $nu);
    $baanNummer = medewerkerGetal((string) ($invoer['baan'] ?? ''));
    if ($baanNummer === null || $baanNummer < 1) {
        $fouten['baan'] = 'Kies een geldige bowlingbaan.';
    }
    if ($fouten) {
        return $fouten;
    }

    $huidig = klantReserveringOphalen($pdo, $reserveringId, $klantId);
    if ($huidig === null) {
        return ['reservering' => 'Deze reservering is niet gevonden.'];
    }

    return medewerkerWijzigReservering($pdo, $reserveringId, [
        'datum' => $invoer['datum'],
        'start_uur' => medewerkerGetal($invoer['start_uur']),
        'uren' => medewerkerGetal($invoer['uren']),
        'baan_nummer' => $baanNummer,
        'volwassenen' => medewerkerGetal($invoer['volwassenen']),
        'kinderen' => medewerkerGetal($invoer['kinderen']),
        'snackpakket' => $invoer['snackpakket'],
        'kinderpartij' => ($invoer['kinderpartij'] ?? '') === '1',
        'vrijgezellenfeest' => ($invoer['vrijgezellenfeest'] ?? '') === '1',
        'opmerking' => $invoer['opmerking'] ?? '',
        'gast_naam' => $huidig['gast_naam'],
        'gast_email' => $huidig['gast_email'],
        'gast_telefoon' => $huidig['gast_telefoon'],
    ], $klantId, $nu);
}

function klantAnnuleerReservering(PDO $pdo, int $reserveringId, int $klantId, ?int $nu = null): bool|array
{
    $eigenTransactie = !$pdo->inTransaction();
    if ($eigenTransactie) {
        $pdo->beginTransaction();
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT status, datum, start_uur
             FROM reserveringen
             WHERE id = ? AND klant_id = ?
             FOR UPDATE'
        );
        $stmt->execute([$reserveringId, $klantId]);
        $reservering = $stmt->fetch();

        if ($reservering === false) {
            $fouten = ['reservering' => 'Deze reservering is niet gevonden.'];
        } elseif (!klantMagReserveringAnnuleren($reservering, $nu)) {
            $fouten = ['reservering' => 'Je kunt deze reservering alleen tot 1 uur voor aanvang annuleren.'];
        } else {
            $stmt = $pdo->prepare(
                "UPDATE reserveringen
                 SET status = 'geannuleerd', geannuleerd_op = NOW(), geannuleerd_door = ?
                 WHERE id = ? AND klant_id = ? AND status = 'actief'"
            );
            $stmt->execute([$klantId, $reserveringId, $klantId]);
            $fouten = $stmt->rowCount() === 1
                ? []
                : ['reservering' => 'Deze reservering kan niet meer worden geannuleerd.'];
        }

        if ($fouten) {
            if ($eigenTransactie) {
                $pdo->rollBack();
            }
            return $fouten;
        }

        if ($eigenTransactie) {
            $pdo->commit();
        }
        return true;
    } catch (Throwable $fout) {
        if ($eigenTransactie && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $fout;
    }
}

function klantAnnuleringTekst(string $naam, array $reservering): string
{
    $eindtijd = (int) $reservering['start_uur'] + (int) $reservering['uren'];

    return "Beste $naam,\n\n"
        . 'Je reservering bij ' . SITE_NAAM . " is geannuleerd.\n\n"
        . 'Reserveringsnummer: #' . $reservering['id'] . "\n"
        . 'Datum: ' . dagNaam($reservering['datum']) . ' ' . formatDatum($reservering['datum']) . "\n"
        . 'Tijd: ' . formatTijd((int) $reservering['start_uur']) . ' tot ' . formatTijd($eindtijd) . "\n"
        . 'Bowlingbaan: ' . $reservering['baan_nummer'] . "\n\n"
        . 'De reservering is definitief geannuleerd. Deze blijft zichtbaar in je reserveringsgeschiedenis.'
        . "\n\nMet vriendelijke groet,\n" . SITE_NAAM;
}

function klantAnnuleringHtml(string $naam, array $reservering): string
{
    $eindtijd = (int) $reservering['start_uur'] + (int) $reservering['uren'];
    $regels = [
        'Reserveringsnummer' => '#' . $reservering['id'],
        'Datum' => dagNaam($reservering['datum']) . ' ' . formatDatum($reservering['datum']),
        'Tijd' => formatTijd((int) $reservering['start_uur']) . ' tot ' . formatTijd($eindtijd),
        'Bowlingbaan' => (string) $reservering['baan_nummer'],
    ];

    $rijen = '';
    foreach ($regels as $label => $waarde) {
        $rijen .= '<tr><th align="left" style="padding:10px;border-bottom:1px solid #eeeeee;color:#555555;">'
            . e($label)
            . '</th><td align="right" style="padding:10px;border-bottom:1px solid #eeeeee;font-weight:bold;">'
            . e($waarde)
            . '</td></tr>';
    }

    return '<!doctype html><html lang="nl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Reservering geannuleerd</title></head>'
        . '<body style="margin:0;padding:24px;background:#f1f1f1;font-family:Arial,Helvetica,sans-serif;color:#292929;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#ffffff;border-collapse:collapse;">'
        . '<tr><td align="center" style="padding:24px 20px 16px;background:#ffffff;">'
        . '<img src="cid:golden-gate-logo" width="230" height="64" alt="Bowlingcenter Golden Gate" style="display:block;width:230px;height:64px;border:0;">'
        . '</td></tr>'
        . '<tr><td style="height:6px;background:#CE0930;"></td></tr>'
        . '<tr><td style="padding:28px 28px 12px;">'
        . '<h1 style="margin:0 0 16px;color:#CE0930;font-size:26px;">Je reservering is geannuleerd</h1>'
        . '<p style="margin:0 0 12px;">Beste ' . e($naam) . ',</p>'
        . '<p style="margin:0 0 20px;">Hierbij bevestigen we dat je reservering is geannuleerd.</p>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">'
        . $rijen
        . '</table>'
        . '<p style="margin:24px 0 8px;">De reservering blijft zichtbaar in je reserveringsgeschiedenis.</p>'
        . '<p style="margin:0;">Met vriendelijke groet,<br><strong>' . e(SITE_NAAM) . '</strong></p>'
        . '</td></tr>'
        . '<tr><td style="height:6px;background:#FFC52B;"></td></tr>'
        . '</table></body></html>';
}

function klantWijzigingTekst(string $naam, array $reservering): string
{
    $eindtijd = (int) $reservering['start_uur'] + (int) $reservering['uren'];

    return "Beste $naam,\n\n"
        . 'Je reservering bij ' . SITE_NAAM . " is gewijzigd.\n\n"
        . 'Reserveringsnummer: #' . $reservering['id'] . "\n"
        . 'Datum: ' . dagNaam($reservering['datum']) . ' ' . formatDatum($reservering['datum']) . "\n"
        . 'Tijd: ' . formatTijd((int) $reservering['start_uur']) . ' tot ' . formatTijd($eindtijd) . "\n"
        . 'Bowlingbaan: ' . $reservering['baan_nummer'] . "\n"
        . 'Volwassenen: ' . $reservering['volwassenen'] . "\n"
        . 'Kinderen: ' . $reservering['kinderen'] . "\n"
        . 'Arrangementen en extra opties: ' . klantReserveringOpties($reservering) . "\n"
        . 'Totaalprijs: ' . formatEuro((float) $reservering['prijs']) . "\n\n"
        . "Je reserveringsnummer blijft hetzelfde. Tot ziens!\n\nMet vriendelijke groet,\n" . SITE_NAAM;
}

function klantWijzigingHtml(string $naam, array $reservering): string
{
    $eindtijd = (int) $reservering['start_uur'] + (int) $reservering['uren'];
    $regels = [
        'Reserveringsnummer' => '#' . $reservering['id'],
        'Datum' => dagNaam($reservering['datum']) . ' ' . formatDatum($reservering['datum']),
        'Tijd' => formatTijd((int) $reservering['start_uur']) . ' tot ' . formatTijd($eindtijd),
        'Bowlingbaan' => (string) $reservering['baan_nummer'],
        'Volwassenen' => (string) $reservering['volwassenen'],
        'Kinderen' => (string) $reservering['kinderen'],
        'Arrangementen en extra opties' => klantReserveringOpties($reservering),
        'Totaalprijs' => formatEuro((float) $reservering['prijs']),
    ];

    $rijen = '';
    foreach ($regels as $label => $waarde) {
        $rijen .= '<tr><th align="left" style="padding:10px;border-bottom:1px solid #eeeeee;color:#555555;">'
            . e($label)
            . '</th><td align="right" style="padding:10px;border-bottom:1px solid #eeeeee;font-weight:bold;">'
            . e($waarde)
            . '</td></tr>';
    }

    return '<!doctype html><html lang="nl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Reservering gewijzigd</title></head>'
        . '<body style="margin:0;padding:24px;background:#f1f1f1;font-family:Arial,Helvetica,sans-serif;color:#292929;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#ffffff;border-collapse:collapse;">'
        . '<tr><td align="center" style="padding:24px 20px 16px;background:#ffffff;">'
        . '<img src="cid:golden-gate-logo" width="230" height="64" alt="Bowlingcenter Golden Gate" style="display:block;width:230px;height:64px;border:0;">'
        . '</td></tr>'
        . '<tr><td style="height:6px;background:#CE0930;"></td></tr>'
        . '<tr><td style="padding:28px 28px 12px;">'
        . '<h1 style="margin:0 0 16px;color:#CE0930;font-size:26px;">Je reservering is gewijzigd</h1>'
        . '<p style="margin:0 0 12px;">Beste ' . e($naam) . ',</p>'
        . '<p style="margin:0 0 20px;">Hierbij bevestigen we de bijgewerkte gegevens van je reservering.</p>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">'
        . $rijen
        . '</table>'
        . '<p style="margin:24px 0 8px;">Je reserveringsnummer blijft hetzelfde.</p>'
        . '<p style="margin:0;">Met vriendelijke groet,<br><strong>' . e(SITE_NAAM) . '</strong></p>'
        . '</td></tr>'
        . '<tr><td style="height:6px;background:#FFC52B;"></td></tr>'
        . '</table></body></html>';
}

// --- Reserveren door de klant: concept tussen formulier en controlepagina ---
// Het concept (alleen gevalideerde formulierwaarden) staat in $_SESSION. Prijs en baan staan er bewust niet in:
// die rekent de server bij het bevestigen opnieuw uit.

/** De velden die de klant invult. Alles wat niet in deze lijst staat (baan, prijs, ...) wordt genegeerd. */
const KLANT_CONCEPT_VELDEN = [
    'klant_telefoon', 'datum', 'start_uur', 'uren', 'alleen_hekjes', 'volwassenen', 'kinderen',
    'snackpakket', 'kinderpartij', 'vrijgezellenfeest', 'opmerking',
];

/** Alleen de bekende velden, als tekst; de baan is altijd automatisch (0). Pure functie. */
function klantConceptWaarden(array $invoer): array
{
    $w = [];
    foreach (KLANT_CONCEPT_VELDEN as $veld) {
        $w[$veld] = trim((string) ($invoer[$veld] ?? ''));
    }
    $w['baan'] = '0';
    return $w;
}

/** Zet de waarden om naar de gegevens voor medewerkerMaakReservering(). Pure functie. */
function klantConceptNaarGegevens(int $klantId, array $w): array
{
    return [
        'klant_id' => $klantId, 'gast_naam' => null, 'gast_email' => null,
        'gast_telefoon' => $w['klant_telefoon'] === '' ? null : $w['klant_telefoon'],
        'baan_nummer' => 0, 'alleen_hekjes' => $w['alleen_hekjes'] === '1',
        'datum' => $w['datum'], 'start_uur' => (int) $w['start_uur'], 'uren' => (int) $w['uren'],
        'volwassenen' => (int) $w['volwassenen'], 'kinderen' => (int) $w['kinderen'],
        'snackpakket' => $w['snackpakket'], 'kinderpartij' => $w['kinderpartij'] === '1',
        'vrijgezellenfeest' => $w['vrijgezellenfeest'] === '1', 'opmerking' => $w['opmerking'],
        'gemaakt_door' => $klantId,
    ];
}

/** Volledige controle van een concept: velden en beschikbaarheid. Geeft fouten per veld (leeg = goed). */
function klantValideerConcept(PDO $pdo, int $klantId, array $w): array
{
    $fouten = medewerkerValideerContact('account', ['klant_id' => (string) $klantId, 'klant_telefoon' => $w['klant_telefoon']])
        + medewerkerValideerReservering($w);
    if (!$fouten && !medewerkerBeschikbareBanen($pdo, $w['datum'], (int) $w['start_uur'], (int) $w['uren'], $w['alleen_hekjes'] === '1')) {
        $fouten['starttijd'] = 'Op dit tijdstip is geen baan meer vrij. Kies een andere tijd of dag.';
    }
    return $fouten;
}

/** Bewaar een gevalideerd concept voor de controlepagina (gedeelde sessiehelpers in medewerker_functies.php). */
function klantBewaarConcept(int $klantId, array $w): void
{
    medewerkerBewaarSessieConcept('klant_concept', $klantId, klantConceptWaarden($w));
}

/** Het concept van deze klant, of null. */
function klantLeesConcept(int $klantId): ?array
{
    $w = medewerkerLeesSessieConcept('klant_concept', $klantId);
    return $w === null ? null : klantConceptWaarden($w);
}

function klantWisConcept(): void
{
    medewerkerWisSessieConcept('klant_concept');
}

/** Haal het concept op en wis het meteen: een tweede (dubbele) klik vindt niets meer en maakt dus geen tweede reservering. */
function klantNeemConcept(int $klantId): ?array
{
    $w = medewerkerNeemSessieConcept('klant_concept', $klantId);
    return $w === null ? null : klantConceptWaarden($w);
}

/** Onthoud kort welke reservering net is gemaakt, zodat een dubbele klik ook op de bevestiging uitkomt. */
function klantOnthoudKlaar(int $klantId, int $reserveringId): void
{
    $_SESSION['klant_klaar'] = ['klant_id' => $klantId, 'id' => $reserveringId, 'tijd' => time()];
}

/** Id van de reservering die minder dan 30 seconden geleden is gemaakt, anders null. */
function klantRecenteKlaar(int $klantId, ?int $nu = null): ?int
{
    $k = $_SESSION['klant_klaar'] ?? null;
    if (!is_array($k) || ($k['klant_id'] ?? null) !== $klantId || (($nu ?? time()) - (int) ($k['tijd'] ?? 0)) > 30) {
        return null;
    }
    return (int) $k['id'];
}
