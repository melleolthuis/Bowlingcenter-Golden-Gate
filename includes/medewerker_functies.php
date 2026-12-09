<?php
// Eigen functies en SQL van het deel "medewerker" (beschikbare banen en bezetting).
// Laad in je eigen pagina met: require_once __DIR__ . '/includes/medewerker_functies.php';
//
// Een reservering is in deze functies een rij (array) met minimaal:
//   id, baan_id, start_uur, uren, status ('actief' of 'geannuleerd')
// De eindtijd is start_uur + uren (exclusief): 14 + 2 = 16 betekent 14:00 tot 16:00.

// ---------------------------------------------------------------------------
// Pure functies (geen database): getest in tests/medewerker_test.php
// ---------------------------------------------------------------------------

/** Alleen de actieve reserveringen (geannuleerde tellen nergens mee). */
function medewerkerActieve(array $reserveringen): array
{
    return array_values(array_filter($reserveringen, fn($r) => $r['status'] === 'actief'));
}

/**
 * Hoeveel baanuren zijn er bezet op deze dag? Een baanuur = 1 baan gedurende 1 uur.
 * Uren buiten de openingstijden tellen niet mee (voor het geval er rommel in de data zit).
 */
function medewerkerBezetteBaanuren(array $reserveringen, string $datum): int
{
    $open = OPEN_UUR;
    $sluit = sluitUur($datum);
    $totaal = 0;
    foreach (medewerkerActieve($reserveringen) as $r) {
        $van = max($r['start_uur'], $open);
        $tot = min($r['start_uur'] + $r['uren'], $sluit);
        $totaal += max(0, $tot - $van);
    }
    return $totaal;
}

/** Bezettingsgraad van de dag in hele procenten: bezette baanuren / beschikbare baanuren. */
function medewerkerBezettingsgraad(array $reserveringen, string $datum): int
{
    $beschikbaar = AANTAL_BANEN * (sluitUur($datum) - OPEN_UUR);
    $bezet = medewerkerBezetteBaanuren($reserveringen, $datum);
    return (int) round($bezet / $beschikbaar * 100);
}

/**
 * Rooster voor het dagoverzicht: $raster[baan_id][uur] = de reservering die dat uur de baan bezet.
 * Een reservering van 2 uur komt dus op 2 plaatsen in het rooster. Lege uren ontbreken.
 */
function medewerkerBouwRaster(array $reserveringen): array
{
    $raster = [];
    foreach (medewerkerActieve($reserveringen) as $r) {
        for ($uur = $r['start_uur']; $uur < $r['start_uur'] + $r['uren']; $uur++) {
            $raster[$r['baan_id']][$uur] = $r;
        }
    }
    return $raster;
}

/**
 * Is deze baan vrij voor het tijdslot? $reserveringenOpBaan zijn de reserveringen van die ene baan op die dag.
 * $negeerId: bij wijzigen telt de reservering zelf niet als botsing.
 */
function medewerkerIsBaanVrij(array $reserveringenOpBaan, int $startUur, int $uren, ?int $negeerId = null): bool
{
    foreach (medewerkerActieve($reserveringenOpBaan) as $r) {
        if ($negeerId !== null && (int) $r['id'] === $negeerId) {
            continue;
        }
        if (tijdenOverlappen($startUur, $uren, (int) $r['start_uur'], (int) $r['uren'])) {
            return false;
        }
    }
    return true;
}

/**
 * Welke banen zijn vrij? $banen: rijen met id, nummer en hekjes. $reserveringen: alle reserveringen van de dag.
 * Met $alleenHekjes krijg je alleen banen met automatische hekjes (voor kinderen).
 */
function medewerkerVrijeBanen(array $banen, array $reserveringen, int $startUur, int $uren, bool $alleenHekjes = false, ?int $negeerId = null): array
{
    $vrij = [];
    foreach ($banen as $baan) {
        if ($alleenHekjes && !$baan['hekjes']) {
            continue;
        }
        $opDezeBaan = array_filter($reserveringen, fn($r) => (int) $r['baan_id'] === (int) $baan['id']);
        if (medewerkerIsBaanVrij($opDezeBaan, $startUur, $uren, $negeerId)) {
            $vrij[] = $baan;
        }
    }
    return $vrij;
}

/**
 * Maakt van een baan een rij cellen voor het rooster, van $openUur tot $sluitUur.
 * $rasterBaan is $raster[baan_id] uit medewerkerBouwRaster() (uur => reservering).
 * Een lege uur wordt een cel 'vrij'. Een reservering wordt EEN cel 'bezet' met 'span' = aantal uren
 * (de pagina gebruikt dat als colspan). Een reservering die voor opening begint of na sluiting eindigt wordt afgekapt.
 */
function medewerkerCellenVoorBaan(array $rasterBaan, int $openUur, int $sluitUur): array
{
    $cellen = [];
    $uur = $openUur;
    while ($uur < $sluitUur) {
        if (isset($rasterBaan[$uur])) {
            $r = $rasterBaan[$uur];
            $eind = min($r['start_uur'] + $r['uren'], $sluitUur);
            $cellen[] = ['soort' => 'bezet', 'uur' => $uur, 'span' => $eind - $uur, 'reservering' => $r];
            $uur = $eind;
        } else {
            $cellen[] = ['soort' => 'vrij', 'uur' => $uur, 'span' => 1];
            $uur++;
        }
    }
    return $cellen;
}

/** Is dit een echte kalenderdatum in de vorm JJJJ-MM-DD? (2026-02-30 en 'abc' zijn niet geldig) */
function medewerkerGeldigeDatum(string $datum): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $datum);
    return $d !== false && $d->format('Y-m-d') === $datum;
}

/** De datum een aantal dagen verder (of terug met een negatief getal), bijvoorbeeld voor de knoppen vorige/volgende dag. */
function medewerkerVerschuifDatum(string $datum, int $dagen): string
{
    return date('Y-m-d', strtotime($datum . ' ' . sprintf('%+d', $dagen) . ' days'));
}

// ---------------------------------------------------------------------------
// Database-functies (prepared statements)
// ---------------------------------------------------------------------------

/** Alle reserveringen van een dag (ook geannuleerde), met baannummer en klantnaam (account of gast). */
function medewerkerReserveringenVanDag(PDO $pdo, string $datum): array
{
    $stmt = $pdo->prepare(
        "SELECT r.*, b.nummer AS baan_nummer, b.hekjes,
                COALESCE(CONCAT(g.voornaam, ' ', g.achternaam), r.gast_naam) AS klantnaam
         FROM reserveringen r
         JOIN banen b ON b.id = r.baan_id
         LEFT JOIN gebruikers g ON g.id = r.klant_id
         WHERE r.datum = ?
         ORDER BY r.start_uur, b.nummer"
    );
    $stmt->execute([$datum]);
    return $stmt->fetchAll();
}

/** Alle banen, op nummer. */
function medewerkerAlleBanen(PDO $pdo): array
{
    return $pdo->query('SELECT id, nummer, hekjes FROM banen ORDER BY nummer')->fetchAll();
}

/** Vrije banen voor een datum en tijdslot: haalt de data op en laat medewerkerVrijeBanen() rekenen. */
function medewerkerBeschikbareBanen(PDO $pdo, string $datum, int $startUur, int $uren, bool $alleenHekjes = false, ?int $negeerReserveringId = null): array
{
    return medewerkerVrijeBanen(
        medewerkerAlleBanen($pdo),
        medewerkerReserveringenVanDag($pdo, $datum),
        $startUur,
        $uren,
        $alleenHekjes,
        $negeerReserveringId
    );
}

// ===========================================================================
// Nieuwe reservering namens een klant (eis 15, reservering_nieuw.php)
// ===========================================================================

/** Wordt gegooid als de gekozen baan (of elke baan) op dat tijdslot al bezet is. */
class BaanBezetException extends Exception
{
}

// ---------------------------------------------------------------------------
// Pure functies (geen database): getest in tests/medewerker_test.php
// ---------------------------------------------------------------------------

/** Een heel getal uit een tekstveld, of null als het geen getal is (bijv. 'abc' of '2.5'). */
function medewerkerGetal(string $tekst): ?int
{
    return preg_match('/^-?\d{1,4}$/', trim($tekst)) ? (int) $tekst : null;
}

/**
 * Maakt een telefoonnummer schoon: alleen cijfers, met een + vooraan als die er stond.
 * '(020) 123 4567' wordt '0201234567' en '+31 6 12345678' wordt '+31612345678'.
 * Geeft null als het geen geldig nummer is: alleen cijfers, spaties, +, - en haakjes
 * (de + alleen vooraan) en 9 tot 15 cijfers.
 */
function medewerkerNormaliseerTelefoon(string $telefoon): ?string
{
    $t = trim($telefoon);
    if (!preg_match('/^\+?[0-9 ()\-]+$/', $t)) {
        return null;
    }
    $cijfers = preg_replace('/\D/', '', $t);
    if (strlen($cijfers) < 9 || strlen($cijfers) > 15) {
        return null;
    }
    return ($t[0] === '+' ? '+' : '') . $cijfers;
}

/** Naam netjes maken: spaties aan de randen weg en dubbele spaties tot een. */
function medewerkerSchoonNaam(string $naam): string
{
    return trim(preg_replace('/\s+/u', ' ', $naam));
}

/** Foutmelding voor een naam (2 tot 100 tekens), of null als de naam goed is. */
function medewerkerValideerNaam(string $naam): ?string
{
    $naam = medewerkerSchoonNaam($naam);
    if ($naam === '') {
        return 'Vul de naam van de klant in.';
    }
    if (mb_strlen($naam) < MIN_NAAM_LENGTE || mb_strlen($naam) > 100) {
        return 'De naam moet tussen ' . MIN_NAAM_LENGTE . ' en 100 tekens zijn.';
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $naam)) {
        return 'De naam bevat tekens die niet mogen.';
    }
    return null;
}

/** Foutmelding voor een telefoonnummer, of null. Bij $verplicht = false mag het leeg zijn. */
function medewerkerValideerTelefoon(string $telefoon, bool $verplicht): ?string
{
    if (trim($telefoon) === '') {
        return $verplicht ? 'Vul een telefoonnummer in, zodat we de klant kunnen bereiken.' : null;
    }
    if (medewerkerNormaliseerTelefoon($telefoon) === null) {
        return 'Dit is geen geldig telefoonnummer. Gebruik 9 tot 15 cijfers (spaties, +, - en haakjes mogen).';
    }
    return null;
}

/** Foutmelding voor een optioneel e-mailadres, of null. */
function medewerkerValideerEmail(string $email): ?string
{
    $email = trim($email);
    if ($email === '') {
        return null;
    }
    if (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Dit is geen geldig e-mailadres.';
    }
    return null;
}

/**
 * Fouten bij de gegevens van de klant. $soort is 'account' of 'gast'.
 * $invoer bevat de velden klant_id, klant_telefoon, gast_naam, gast_telefoon en gast_email (tekst).
 * Zonder account (gast) zijn naam en telefoon verplicht; met account hoeft er niets ingevuld.
 * Of het account echt bestaat controleert de pagina met de database (medewerkerKlantMetId).
 */
function medewerkerValideerContact(string $soort, array $invoer): array
{
    $fouten = [];
    if ($soort === 'account') {
        if (medewerkerGetal((string) ($invoer['klant_id'] ?? '')) === null || (int) $invoer['klant_id'] < 1) {
            $fouten['klant_id'] = 'Kies een klant uit de lijst.';
        }
        $fout = medewerkerValideerTelefoon((string) ($invoer['klant_telefoon'] ?? ''), false);
        if ($fout !== null) {
            $fouten['klant_telefoon'] = $fout;
        }
    } elseif ($soort === 'gast') {
        $controles = [
            'gast_naam'      => medewerkerValideerNaam((string) ($invoer['gast_naam'] ?? '')),
            'gast_telefoon'  => medewerkerValideerTelefoon((string) ($invoer['gast_telefoon'] ?? ''), true),
            'gast_email'     => medewerkerValideerEmail((string) ($invoer['gast_email'] ?? '')),
        ];
        foreach ($controles as $veld => $fout) {
            if ($fout !== null) {
                $fouten[$veld] = $fout;
            }
        }
    } else {
        $fouten['soort'] = 'Kies of de klant een account heeft.';
    }
    return $fouten;
}

/**
 * De klantgegevens zoals ze in de reserveringsrij komen (alleen aanroepen als medewerkerValideerContact() geen fouten gaf).
 * Gast: klant_id leeg, naam, e-mail en telefoon in gast_*. Account: klant_id gevuld en alleen een eventueel afwijkend telefoonnummer.
 */
function medewerkerContactGegevens(string $soort, array $invoer): array
{
    if ($soort === 'account') {
        $tel = trim((string) $invoer['klant_telefoon']);
        return [
            'klant_id'      => (int) $invoer['klant_id'],
            'gast_naam'     => null,
            'gast_email'    => null,
            'gast_telefoon' => $tel === '' ? null : medewerkerNormaliseerTelefoon($tel),
        ];
    }
    $email = trim((string) $invoer['gast_email']);
    return [
        'klant_id'      => null,
        'gast_naam'     => medewerkerSchoonNaam((string) $invoer['gast_naam']),
        'gast_email'    => $email === '' ? null : $email,
        'gast_telefoon' => medewerkerNormaliseerTelefoon((string) $invoer['gast_telefoon']),
    ];
}

/**
 * Fouten bij het deel "wanneer en waar". $invoer bevat tekstvelden:
 * datum, start_uur, uren, baan (0 of leeg = automatisch), volwassenen, kinderen, snackpakket, opmerking.
 * Medewerkers hebben geen 24-uursgrens, maar het tijdslot mag niet in het verleden liggen ($nu is voor de test).
 */
function medewerkerValideerReservering(array $invoer, ?int $nu = null): array
{
    $fouten = [];
    $start = medewerkerGetal((string) ($invoer['start_uur'] ?? ''));
    $uren = medewerkerGetal((string) ($invoer['uren'] ?? ''));
    $volw = medewerkerGetal((string) ($invoer['volwassenen'] ?? ''));
    $kind = medewerkerGetal((string) ($invoer['kinderen'] ?? ''));
    $datum = (string) ($invoer['datum'] ?? '');

    // Tijdslot: valideerTijdslot (regels.php) kent de openingstijden en het verleden
    if ($start === null) {
        $fouten['starttijd'] = 'Kies een starttijd.';
    }
    if ($uren === null) {
        $fouten['uren'] = 'Kies het aantal uren.';
    }
    if ($start !== null && $uren !== null) {
        $fouten += valideerTijdslot($datum, $start, $uren, $nu);
    } elseif (!medewerkerGeldigeDatum($datum)) {
        $fouten['datum'] = 'Kies een geldige datum.';
    }

    // Gasten: valideerGasten (regels.php) kent de maxima (8, 6+4)
    if ($volw === null) {
        $fouten['volwassenen'] = 'Vul het aantal volwassenen in (een heel getal).';
    }
    if ($kind === null) {
        $fouten['kinderen'] = 'Vul het aantal kinderen in (0 als er geen zijn).';
    }
    if ($volw !== null && $kind !== null) {
        $fouten += valideerGasten($volw, $kind);
    }

    if (!array_key_exists((string) ($invoer['snackpakket'] ?? ''), SNACKPAKKETTEN)) {
        $fouten['snackpakket'] = 'Kies een snackpakket uit de lijst.';
    }
    // Feest: een kinderpartij en een vrijgezellenfeest tegelijk kan niet, kies er hoogstens één
    $isAan = fn($sleutel) => in_array($invoer[$sleutel] ?? '', ['1', 1, true], true);
    if ($isAan('kinderpartij') && $isAan('vrijgezellenfeest')) {
        $fouten['feest'] = 'Kies een kinderpartij of een vrijgezellenfeest, niet allebei.';
    }
    $baan = trim((string) ($invoer['baan'] ?? ''));
    if ($baan !== '' && (medewerkerGetal($baan) === null || (int) $baan < 0 || (int) $baan > AANTAL_BANEN)) {
        $fouten['baan'] = 'Deze baan bestaat niet.';
    }
    if (mb_strlen((string) ($invoer['opmerking'] ?? '')) > 500) {
        $fouten['opmerking'] = 'De opmerking mag maximaal 500 tekens zijn.';
    }
    return $fouten;
}

/** De tekst van de bevestigingsmail. $r: datum, start_uur, uren, baan_nummer, volwassenen, kinderen, snackpakket, prijs. */
function medewerkerBevestigingsTekst(string $naam, array $r): string
{
    $tot = $r['start_uur'] + $r['uren'];
    $tekst = "Beste $naam,\n\n"
        . "Je reservering bij " . SITE_NAAM . " is gemaakt.\n\n"
        . 'Reserveringsnummer: #' . $r['id'] . "\n"
        . 'Datum: ' . dagNaam($r['datum']) . ' ' . formatDatum($r['datum']) . "\n"
        . 'Tijd: ' . formatTijd($r['start_uur']) . ' tot ' . formatTijd($tot) . "\n"
        . "Aantal bowlingbanen: 1\n"
        . 'Baannummer: ' . $r['baan_nummer'] . "\n"
        . 'Gasten: ' . $r['volwassenen'] . ' volwassenen, ' . $r['kinderen'] . " kinderen\n"
        . 'Snackpakket: ' . SNACKPAKKETTEN[$r['snackpakket']] . "\n"
        . 'Kinderpartij: ' . ($r['kinderpartij'] ? 'ja' : 'nee') . "\n"
        . 'Vrijgezellenfeest: ' . ($r['vrijgezellenfeest'] ? 'ja' : 'nee') . "\n"
        . 'Totaalprijs: ' . formatEuro((float) $r['prijs']) . "\n";
    if (!empty($r['opmerking'])) {
        $tekst .= 'Opmerking: ' . $r['opmerking'] . "\n";
    }
    return $tekst . "\nTot ziens!\n" . SITE_NAAM;
}

/** HTML-bevestiging met dezelfde reserveringsgegevens als de tekstversie. */
function medewerkerBevestigingsHtml(string $naam, array $r): string
{
    $opties = [];
    if ($r['snackpakket'] !== 'geen') {
        $opties[] = SNACKPAKKETTEN[$r['snackpakket']] ?? 'Snackpakket';
    }
    if (!empty($r['kinderpartij'])) {
        $opties[] = 'Kinderpartij';
    }
    if (!empty($r['vrijgezellenfeest'])) {
        $opties[] = 'Vrijgezellenfeest';
    }
    if ($opties === []) {
        $opties[] = 'Geen arrangementen of extra opties';
    }

    $tot = (int) $r['start_uur'] + (int) $r['uren'];
    $regels = [
        'Reserveringsnummer' => '#' . $r['id'],
        'Datum' => dagNaam($r['datum']) . ' ' . formatDatum($r['datum']),
        'Tijd' => formatTijd((int) $r['start_uur']) . ' tot ' . formatTijd($tot),
        'Volwassenen' => (string) $r['volwassenen'],
        'Kinderen' => (string) $r['kinderen'],
        'Aantal bowlingbanen' => '1',
        'Baannummer' => (string) $r['baan_nummer'],
        'Arrangementen en extra opties' => implode(', ', $opties),
        'Totaalprijs' => formatEuro((float) $r['prijs']),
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
        . '<title>Reservering bevestigd</title></head>'
        . '<body style="margin:0;padding:24px;background:#f1f1f1;font-family:Arial,Helvetica,sans-serif;color:#292929;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#ffffff;border-collapse:collapse;">'
        . '<tr><td align="center" style="padding:24px 20px 16px;background:#ffffff;">'
        . '<img src="cid:golden-gate-logo" width="230" height="64" alt="Bowlingcenter Golden Gate" style="display:block;width:230px;height:64px;border:0;">'
        . '</td></tr>'
        . '<tr><td style="height:6px;background:#CE0930;"></td></tr>'
        . '<tr><td style="padding:28px 28px 12px;">'
        . '<h1 style="margin:0 0 16px;color:#CE0930;font-size:26px;">Je reservering is bevestigd</h1>'
        . '<p style="margin:0 0 12px;">Beste ' . e($naam) . ',</p>'
        . '<p style="margin:0 0 20px;">Bedankt voor je reservering. We hebben je bowlingbaan succesvol gereserveerd.</p>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">'
        . $rijen
        . '</table>'
        . '<p style="margin:24px 0 8px;">We kijken ernaar uit je te verwelkomen!</p>'
        . '<p style="margin:0;">Met vriendelijke groet,<br><strong>' . e(SITE_NAAM) . '</strong></p>'
        . '</td></tr>'
        . '<tr><td style="height:6px;background:#FFC52B;"></td></tr>'
        . '</table></body></html>';
}

// ---------------------------------------------------------------------------
// Database-functies (prepared statements)
// ---------------------------------------------------------------------------

/** Alle klanten met een account (rol klant), alfabetisch, voor de keuzelijst. */
function medewerkerAlleKlanten(PDO $pdo): array
{
    return $pdo->query("SELECT id, voornaam, achternaam, email, telefoon FROM gebruikers WHERE rol = 'klant' ORDER BY achternaam, voornaam")->fetchAll();
}

/** Een klant met account (rol klant) op id, of null. */
function medewerkerKlantMetId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT id, voornaam, achternaam, email, telefoon FROM gebruikers WHERE id = ? AND rol = 'klant'");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Maakt de reservering aan en geeft het nieuwe id terug. Gooit BaanBezetException als er geen vrije baan is.
 *
 * $g: klant_id, gast_naam, gast_email, gast_telefoon, baan_nummer (0 = automatisch), alleen_hekjes (bool),
 *     datum, start_uur, uren, volwassenen, kinderen, snackpakket, kinderpartij, vrijgezellenfeest, opmerking, gemaakt_door.
 * De gegevens moeten al gevalideerd zijn. Welke baan het werd en de prijs lees je daarna met medewerkerReserveringMetId().
 *
 * Waarom een transactie met FOR UPDATE? Twee medewerkers kunnen tegelijk dezelfde baan boeken. Zonder slot
 * lezen allebei "vrij" en schrijven allebei een reservering. Met FOR UPDATE wacht de tweede tot de eerste klaar is,
 * leest dan pas de reserveringen (nu inclusief de nieuwe) en ziet dus het conflict.
 */
function medewerkerMaakReservering(PDO $pdo, array $g): int
{
    // In de unittests draait alles al in een transactie: dan beginnen en eindigen we er geen eigen.
    $eigenTransactie = !$pdo->inTransaction();
    if ($eigenTransactie) {
        $pdo->beginTransaction();
    }
    try {
        // 1. Vergrendel de baanrij(en). Bij 'automatisch' alle banen, anders alleen de gekozen baan.
        if ((int) $g['baan_nummer'] > 0) {
            $stmt = $pdo->prepare('SELECT id, nummer, hekjes FROM banen WHERE nummer = ? FOR UPDATE');
            $stmt->execute([(int) $g['baan_nummer']]);
        } else {
            $stmt = $pdo->query('SELECT id, nummer, hekjes FROM banen ORDER BY nummer FOR UPDATE');
        }
        $banen = $stmt->fetchAll();

        // 2. Pas NA het slot de reserveringen van die dag lezen (anders kan er al iets veranderd zijn)
        $reserveringen = medewerkerReserveringenVanDag($pdo, $g['datum']);

        // 3. Welke baan wordt het? Bij automatisch: eerst hekjesbanen als er kinderen zijn, anders de laagste nummer.
        $vrij = medewerkerVrijeBanen($banen, $reserveringen, (int) $g['start_uur'], (int) $g['uren'], !empty($g['alleen_hekjes']));
        if ($vrij && (int) $g['kinderen'] > 0 && (int) $g['baan_nummer'] === 0) {
            $metHekjes = array_values(array_filter($vrij, fn($b) => $b['hekjes']));
            $vrij = $metHekjes ?: $vrij;
        }
        if (!$vrij) {
            throw new BaanBezetException('Deze baan is al bezet op dat tijdstip.');
        }
        $baan = $vrij[0];

        // 4. Opslaan. De prijs rekent de server zelf uit, nooit uit het formulier.
        $prijs = berekenPrijs($g['datum'], (int) $g['start_uur'], (int) $g['uren']);
        $stmt = $pdo->prepare(
            "INSERT INTO reserveringen (klant_id, gast_naam, gast_email, gast_telefoon, baan_id, datum, start_uur, uren,
                 volwassenen, kinderen, snackpakket, kinderpartij, vrijgezellenfeest, opmerking, prijs, status, gemaakt_door)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'actief', ?)"
        );
        $stmt->execute([
            $g['klant_id'], $g['gast_naam'], $g['gast_email'], $g['gast_telefoon'], $baan['id'], $g['datum'],
            $g['start_uur'], $g['uren'], $g['volwassenen'], $g['kinderen'], $g['snackpakket'],
            empty($g['kinderpartij']) ? 0 : 1, empty($g['vrijgezellenfeest']) ? 0 : 1,
            ($g['opmerking'] ?? '') === '' ? null : $g['opmerking'], $prijs, $g['gemaakt_door'],
        ]);
        $id = (int) $pdo->lastInsertId();

        if ($eigenTransactie) {
            $pdo->commit();
        }
        return $id;
    } catch (Throwable $fout) {
        if ($eigenTransactie && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $fout;
    }
}

/** Een reservering met baannummer en prijs op id (voor de bevestiging), of null. */
function medewerkerReserveringMetId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT r.*, b.nummer AS baan_nummer FROM reserveringen r JOIN banen b ON b.id = r.baan_id WHERE r.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

// ===========================================================================
// Reserveringen bekijken, wijzigen en annuleren (eis 12 en 13, reserveringen.php)
// ===========================================================================

// ---------------------------------------------------------------------------
// Pure functies (geen database): getest in tests/medewerker_test.php
// ---------------------------------------------------------------------------

/**
 * Mag de medewerker deze reservering nog wijzigen of annuleren?
 * Alleen als hij actief is en nog niet is begonnen. Een medewerker heeft geen 24-uursgrens (dat is alleen voor klanten).
 * $nu is een parameter zodat de test een vaste tijd kan geven.
 */
function medewerkerMagBewerken(array $reservering, ?int $nu = null): bool
{
    $nu = $nu ?? time();
    if ($reservering['status'] !== 'actief') {
        return false;
    }
    $start = strtotime($reservering['datum'] . ' ' . sprintf('%02d:00:00', (int) $reservering['start_uur']));
    return $start > $nu;
}

/**
 * De waarden die bij annuleren in de reservering komen, of null als annuleren niet kan (al geannuleerd).
 * De tijd van annuleren (geannuleerd_op) zet de database zelf met NOW().
 */
function annuleerWaarden(array $reservering, int $medewerkerId): ?array
{
    if ($reservering['status'] !== 'actief') {
        return null;
    }
    return ['status' => 'geannuleerd', 'geannuleerd_door' => $medewerkerId];
}

/** Leesbaar label en kleurklasse voor de status. Het label is tekst, de kleur is alleen extra. */
function medewerkerStatusLabel(string $status): array
{
    return $status === 'actief'
        ? ['tekst' => 'Actief', 'klasse' => 'badge-groen']
        : ['tekst' => 'Geannuleerd', 'klasse' => 'badge-rood'];
}

/** De opties van een reservering als lijstje tekst, bijvoorbeeld ['Snackpakket basis', 'Kinderpartij']. Leeg = geen opties. */
function medewerkerOpties(array $reservering): array
{
    $opties = [];
    if ($reservering['snackpakket'] !== 'geen') {
        $opties[] = SNACKPAKKETTEN[$reservering['snackpakket']];
    }
    if ($reservering['kinderpartij']) {
        $opties[] = 'Kinderpartij';
    }
    if ($reservering['vrijgezellenfeest']) {
        $opties[] = 'Vrijgezellenfeest';
    }
    return $opties;
}

/** Maakt een zoekterm veilig voor LIKE: % en _ zijn jokertekens en worden gewone tekens. Escape-teken is | (zie de SQL). */
function medewerkerLikeEscape(string $tekst): string
{
    return str_replace(['|', '%', '_'], ['||', '|%', '|_'], $tekst);
}

/**
 * De zoekterm uit de GET-waarden: tekst (geen array), spaties aan de randen weg, dubbele spaties tot een, maximaal 50 tekens.
 * Geen zoekterm (of een array in de URL) geeft een lege tekst.
 */
function medewerkerZoekterm(array $get): string
{
    $zoek = is_string($get['zoek'] ?? null) ? $get['zoek'] : '';
    return trim(preg_replace('/\s+/u', ' ', mb_substr(trim($zoek), 0, 50)));
}

/**
 * Het stuk van een telefoonnummer waarop gezocht wordt, of null als de zoekterm geen telefoonnummer lijkt.
 * Alleen cijfers: spaties, streepjes en haakjes vallen weg, en de landcode (+31 of 0031) en de nul vooraan
 * ook, zodat '06 12345678', '0612345678' en '+31 6 12345678' allemaal '612345678' worden.
 * In de database worden dezelfde tekens weggehaald, dus het maakt niet uit hoe het nummer is opgeslagen.
 */
function medewerkerTelefoonKern(string $zoek): ?string
{
    $zoek = trim($zoek);
    if (!preg_match('/^\+?[0-9 ()\-]+$/', $zoek)) {
        return null;
    }
    $cijfers = preg_replace('/\D/', '', $zoek);
    if ($zoek[0] === '+' && str_starts_with($cijfers, '31')) {
        $cijfers = substr($cijfers, 2);
    } elseif (str_starts_with($cijfers, '0031')) {
        $cijfers = substr($cijfers, 4);
    }
    $cijfers = ltrim($cijfers, '0');   // de nul van 06 (en 0 tussen haakjes bij +31 (0)6)
    return $cijfers === '' ? null : $cijfers;
}

// ---------------------------------------------------------------------------
// Database-functies (prepared statements)
// ---------------------------------------------------------------------------

/** Een reservering met alle gegevens voor het detail (klant, baan, wie maakte/annuleerde), of null als het id niet bestaat. */
function medewerkerReserveringOphalen(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        "SELECT r.*, b.nummer AS baan_nummer, b.hekjes,
                COALESCE(CONCAT(g.voornaam, ' ', g.achternaam), r.gast_naam) AS klantnaam,
                COALESCE(r.gast_telefoon, g.telefoon) AS telefoon,
                COALESCE(r.gast_email, g.email) AS email,
                CONCAT(m.voornaam, ' ', m.achternaam) AS maker_naam,
                CONCAT(a.voornaam, ' ', a.achternaam) AS annuleerder_naam
         FROM reserveringen r
         JOIN banen b ON b.id = r.baan_id
         LEFT JOIN gebruikers g ON g.id = r.klant_id
         LEFT JOIN gebruikers m ON m.id = r.gemaakt_door
         LEFT JOIN gebruikers a ON a.id = r.geannuleerd_door
         WHERE r.id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * De reserveringen voor de lijst: alleen vandaag en later (datum >= $vandaag), op datum en starttijd.
 * Een voorbije dag is niet meer te zien, maar de rijen blijven in de database. Geannuleerde reserveringen blijven zichtbaar.
 * Met een zoekterm: naam (gast of account, ook "voornaam achternaam"), e-mailadres of telefoonnummer, een deel is genoeg.
 * Er is geen limiet: alle reserveringen die voldoen worden teruggegeven.
 * De SQL bestaat uit vaste stukjes met een ? per waarde: er komt nooit invoer in de SQL zelf.
 */
function medewerkerZoekReserveringen(PDO $pdo, string $zoek, string $vandaag): array
{
    $waar = ['r.datum >= ?'];
    $waarden = [$vandaag];
    if ($zoek !== '') {
        $patroon = '%' . medewerkerLikeEscape($zoek) . '%';
        $delen = ["CONCAT(g.voornaam, ' ', g.achternaam) LIKE ? ESCAPE '|'", "r.gast_naam LIKE ? ESCAPE '|'",
                  "g.email LIKE ? ESCAPE '|'", "r.gast_email LIKE ? ESCAPE '|'"];
        $waarden = array_merge($waarden, [$patroon, $patroon, $patroon, $patroon]);
        $kern = medewerkerTelefoonKern($zoek);
        if ($kern !== null) {
            // Telefoon: in de database eerst spaties, streepjes, haakjes en plus weghalen, dan pas vergelijken
            $schoon = fn(string $kolom) => "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($kolom, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '')";
            $delen[] = $schoon('g.telefoon') . " LIKE ? ESCAPE '|'";
            $delen[] = $schoon('r.gast_telefoon') . " LIKE ? ESCAPE '|'";
            $kernPatroon = '%' . medewerkerLikeEscape($kern) . '%';
            array_push($waarden, $kernPatroon, $kernPatroon);
        }
        $waar[] = '(' . implode(' OR ', $delen) . ')';
    }
    $stmt = $pdo->prepare(
        "SELECT r.*, b.nummer AS baan_nummer,
                COALESCE(CONCAT(g.voornaam, ' ', g.achternaam), r.gast_naam) AS klantnaam,
                COALESCE(r.gast_telefoon, g.telefoon) AS telefoon
         FROM reserveringen r JOIN banen b ON b.id = r.baan_id LEFT JOIN gebruikers g ON g.id = r.klant_id
         WHERE " . implode(' AND ', $waar) . "
         ORDER BY r.datum, r.start_uur, b.nummer"
    );
    $stmt->execute($waarden);
    return $stmt->fetchAll();
}

/**
 * Wijzigt een reservering. Geeft true terug, of een array met foutmeldingen (sleutel = veld).
 * $g: datum, start_uur, uren, baan_nummer, volwassenen, kinderen, snackpakket, kinderpartij, vrijgezellenfeest,
 *     opmerking, gast_naam, gast_email, gast_telefoon. De klant zelf (klant_id) verandert niet. Al gevalideerd.
 *
 * Zelfde aanpak als medewerkerMaakReservering: transactie, eerst de baanrij vergrendelen (FOR UPDATE),
 * daarna pas de reserveringen lezen. Verschil: de reservering negeert zichzelf bij de overlapcontrole ($negeerId),
 * anders botst 15-17 met zijn eigen oude slot 14-16.
 */
function medewerkerWijzigReservering(PDO $pdo, int $id, array $g, ?int $klantId = null, ?int $nu = null): bool|array
{
    $eigenTransactie = !$pdo->inTransaction();
    if ($eigenTransactie) {
        $pdo->beginTransaction();
    }
    try {
        // 1. Vergrendel de gekozen baan
        $stmt = $pdo->prepare('SELECT id FROM banen WHERE nummer = ? FOR UPDATE');
        $stmt->execute([(int) $g['baan_nummer']]);
        $baanId = $stmt->fetchColumn();

        // 2. Lees de reservering (ook vergrendeld) en controleer of wijzigen nog mag
        $stmt = $pdo->prepare('SELECT * FROM reserveringen WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $huidig = $stmt->fetch();

        $fouten = [];
        if (!$baanId) {
            $fouten['baan'] = 'Deze baan bestaat niet.';
        } elseif (!$huidig) {
            $fouten['reservering'] = 'Deze reservering bestaat niet (meer).';
        } elseif ($klantId !== null && (int) $huidig['klant_id'] !== $klantId) {
            $fouten['reservering'] = 'Deze reservering is niet gevonden.';
        } elseif ($klantId !== null && !klantMagWijzigen($huidig['datum'], (int) $huidig['start_uur'], $nu)) {
            $fouten['reservering'] = 'Je kunt deze reservering alleen tot 24 uur voor aanvang wijzigen.';
        } elseif (!medewerkerMagBewerken($huidig, $nu)) {
            $fouten['reservering'] = 'Deze reservering is geannuleerd of al begonnen en kan niet meer worden gewijzigd.';
        } else {
            // 3. Overlapcontrole op de gekozen baan, de reservering zelf telt niet mee
            $opDezeBaan = array_filter(medewerkerReserveringenVanDag($pdo, $g['datum']), fn($r) => (int) $r['baan_id'] === (int) $baanId);
            if (!medewerkerIsBaanVrij($opDezeBaan, (int) $g['start_uur'], (int) $g['uren'], $id)) {
                $fouten['baan'] = 'Deze baan is al bezet op dat tijdstip. Kies een andere baan of tijd.';
            }
        }
        if ($fouten) {
            if ($eigenTransactie) {
                $pdo->rollBack();
            }
            return $fouten;
        }

        // 4. Opslaan. De prijs rekent de server opnieuw uit (het tijdslot kan veranderd zijn).
        $prijs = berekenPrijs($g['datum'], (int) $g['start_uur'], (int) $g['uren']);
        $sql = "UPDATE reserveringen SET gast_naam = ?, gast_email = ?, gast_telefoon = ?, baan_id = ?, datum = ?, start_uur = ?, uren = ?,
                volwassenen = ?, kinderen = ?, snackpakket = ?, kinderpartij = ?, vrijgezellenfeest = ?, opmerking = ?, prijs = ?
                WHERE id = ? AND status = 'actief'";
        $waarden = [
            $g['gast_naam'], $g['gast_email'], $g['gast_telefoon'], $baanId, $g['datum'], $g['start_uur'], $g['uren'],
            $g['volwassenen'], $g['kinderen'], $g['snackpakket'],
            empty($g['kinderpartij']) ? 0 : 1, empty($g['vrijgezellenfeest']) ? 0 : 1,
            ($g['opmerking'] ?? '') === '' ? null : $g['opmerking'], $prijs, $id,
        ];
        if ($klantId !== null) {
            $sql .= ' AND klant_id = ?';
            $waarden[] = $klantId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($waarden);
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

/**
 * Annuleert een reservering: de rij blijft bewaard, alleen de status verandert (geen DELETE).
 * Geeft true als het gelukt is, false als de reservering niet bestaat, al geannuleerd is of al begonnen is.
 * De baan komt vanzelf weer vrij: alle beschikbaarheidscontroles negeren reserveringen met status 'geannuleerd'.
 */
function medewerkerAnnuleerReservering(PDO $pdo, int $id, int $medewerkerId): bool
{
    $eigenTransactie = !$pdo->inTransaction();
    if ($eigenTransactie) {
        $pdo->beginTransaction();
    }
    try {
        // De rij vergrendelen, zodat twee medewerkers niet tegelijk annuleren
        $stmt = $pdo->prepare('SELECT * FROM reserveringen WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $huidig = $stmt->fetch();
        $waarden = $huidig ? annuleerWaarden($huidig, $medewerkerId) : null;

        $gelukt = false;
        if ($waarden !== null && medewerkerMagBewerken($huidig)) {
            // "AND status = 'actief'": een tweede annulering past er niet meer in en wijzigt geen rij
            $stmt = $pdo->prepare(
                "UPDATE reserveringen SET status = ?, geannuleerd_op = NOW(), geannuleerd_door = ? WHERE id = ? AND status = 'actief'"
            );
            $stmt->execute([$waarden['status'], $waarden['geannuleerd_door'], $id]);
            $gelukt = $stmt->rowCount() === 1;
        }
        if ($eigenTransactie) {
            $gelukt ? $pdo->commit() : $pdo->rollBack();
        }
        return $gelukt;
    } catch (Throwable $fout) {
        if ($eigenTransactie && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $fout;
    }
}


// --- Concept van een nieuwe reservering tussen formulier en controlepagina (sessie) ---
// Deze vier helpers zijn generiek: ook klant_functies.php gebruikt ze, met een eigen sleutel.

/** Bewaar gevalideerde waarden in $_SESSION[$sleutel], gekoppeld aan de ingelogde gebruiker ($eigenaarId). */
function medewerkerBewaarSessieConcept(string $sleutel, int $eigenaarId, array $waarden): void
{
    $_SESSION[$sleutel] = ['klant_id' => $eigenaarId, 'waarden' => $waarden];
}

/** De bewaarde waarden van deze gebruiker, of null (niets bewaard, ander persoon of kapotte sessiedata). */
function medewerkerLeesSessieConcept(string $sleutel, int $eigenaarId): ?array
{
    $c = $_SESSION[$sleutel] ?? null;
    if (!is_array($c) || ($c['klant_id'] ?? null) !== $eigenaarId || !is_array($c['waarden'] ?? null)) {
        return null;
    }
    return $c['waarden'];
}

function medewerkerWisSessieConcept(string $sleutel): void
{
    unset($_SESSION[$sleutel]);
}

/** Lees en wis in een keer: een tweede (dubbele) klik vindt niets meer en maakt dus geen tweede reservering. */
function medewerkerNeemSessieConcept(string $sleutel, int $eigenaarId): ?array
{
    $w = medewerkerLeesSessieConcept($sleutel, $eigenaarId);
    medewerkerWisSessieConcept($sleutel);
    return $w;
}

// --- Nieuwe reservering door een medewerker: concept ---

/** De velden van het formulier reservering_nieuw.php. Alles wat hier niet in staat (prijs, actie, ...) wordt genegeerd. */
const MEDEWERKER_CONCEPT_VELDEN = [
    'soort', 'klant_id', 'klant_telefoon', 'gast_naam', 'gast_telefoon', 'gast_email',
    'datum', 'start_uur', 'uren', 'baan', 'alleen_hekjes', 'volwassenen', 'kinderen',
    'snackpakket', 'kinderpartij', 'vrijgezellenfeest', 'opmerking',
];

/** Alleen de bekende velden, als getrimde tekst; soort is 'account' of anders 'gast'. Pure functie. */
function medewerkerConceptWaarden(array $invoer): array
{
    $w = [];
    foreach (MEDEWERKER_CONCEPT_VELDEN as $veld) {
        $waarde = $invoer[$veld] ?? '';
        $w[$veld] = is_string($waarde) || is_int($waarde) ? trim((string) $waarde) : '';
    }
    if ($w['soort'] !== 'account') {
        $w['soort'] = 'gast';
    }
    return $w;
}

/**
 * Is "alleen hekjes" aangevinkt en is er een baan zonder hekjes gekozen? Dan wordt de keuze "automatisch" (0):
 * het systeem zoekt zelf een vrije baan met hekjes. Een gekozen baan mét hekjes blijft staan. Pure functie.
 */
function medewerkerPasBaanAan(array $w, array $banen): array
{
    $baan = (int) $w['baan'];
    if (($w['alleen_hekjes'] ?? '') === '1' && $baan > 0) {
        foreach ($banen as $b) {
            if ((int) $b['nummer'] === $baan && !$b['hekjes']) {
                $w['baan'] = '0';
            }
        }
    }
    return $w;
}

/** Zet het concept om naar de gegevens voor medewerkerMaakReservering(). Alleen na goede validatie. Pure functie. */
function medewerkerConceptNaarGegevens(int $medewerkerId, array $w): array
{
    return medewerkerContactGegevens($w['soort'], $w) + [
        'baan_nummer' => (int) $w['baan'], 'alleen_hekjes' => $w['alleen_hekjes'] === '1',
        'datum' => $w['datum'], 'start_uur' => (int) $w['start_uur'], 'uren' => (int) $w['uren'],
        'volwassenen' => (int) $w['volwassenen'], 'kinderen' => (int) $w['kinderen'],
        'snackpakket' => $w['snackpakket'], 'kinderpartij' => $w['kinderpartij'] === '1',
        'vrijgezellenfeest' => $w['vrijgezellenfeest'] === '1', 'opmerking' => $w['opmerking'],
        'gemaakt_door' => $medewerkerId,
    ];
}

/**
 * Volledige controle van een concept: velden, bestaat de klant, en is de gekozen baan (of een willekeurige baan) vrij.
 * Geeft ['fouten' => per veld (leeg = goed), 'klant' => accountrij of null, 'vrijeNummers' => vrije banen].
 */
function medewerkerValideerConcept(PDO $pdo, array $w): array
{
    $fouten = medewerkerValideerContact($w['soort'], $w) + medewerkerValideerReservering($w);
    $klant = null;
    if ($w['soort'] === 'account' && !isset($fouten['klant_id'])) {
        $klant = medewerkerKlantMetId($pdo, (int) $w['klant_id']);
        if ($klant === null) {
            $fouten['klant_id'] = 'Deze klant bestaat niet (meer). Kies een klant uit de lijst.';
        }
    }
    $vrijeNummers = [];
    if (!$fouten) {
        $vrij = medewerkerBeschikbareBanen($pdo, $w['datum'], (int) $w['start_uur'], (int) $w['uren'], $w['alleen_hekjes'] === '1');
        $vrijeNummers = array_map(fn($b) => (int) $b['nummer'], $vrij);
        $baan = (int) $w['baan'];
        if ($baan > 0 && !in_array($baan, $vrijeNummers, true)) {
            $fouten['baan'] = 'Baan ' . $baan . ' is al bezet of heeft geen hekjes terwijl je dat vroeg. Kies een andere baan.';
        } elseif ($baan === 0 && !$vrijeNummers) {
            $fouten['baan'] = 'Er is op dit tijdstip geen vrije baan.';
        }
    }
    return ['fouten' => $fouten, 'klant' => $klant, 'vrijeNummers' => $vrijeNummers];
}

/** Waarschuwingen (geen fouten) bij kinderen en hekjes. $banen komt uit medewerkerAlleBanen(). Pure functie. */
function medewerkerConceptWaarschuwingen(array $banen, array $w): array
{
    $kinderen = (int) $w['kinderen'];
    $baanNummer = (int) $w['baan'];
    $tekst = [];
    if ($kinderen > 0 && $baanNummer > 0) {
        foreach ($banen as $b) {
            if ((int) $b['nummer'] === $baanNummer && !$b['hekjes']) {
                $tekst[] = 'Er spelen kinderen mee: een baan met hekjes (baan 7 of 8) is beter.';
            }
        }
    }
    if ($kinderen > 0 && $baanNummer === 0) {
        $tekst[] = 'Er spelen kinderen mee: bij "automatisch" wordt eerst een baan met hekjes gekozen.';
    }
    return $tekst;
}
