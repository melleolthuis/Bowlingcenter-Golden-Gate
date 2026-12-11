<?php

function medewerkerActieve(array $reserveringen): array
{
    return array_values(array_filter($reserveringen, fn($r) => $r['status'] === 'actief'));
}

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

function medewerkerBezettingsgraad(array $reserveringen, string $datum): int
{
    $beschikbaar = AANTAL_BANEN * (sluitUur($datum) - OPEN_UUR);
    $bezet = medewerkerBezetteBaanuren($reserveringen, $datum);
    return (int) round($bezet / $beschikbaar * 100);
}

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

function medewerkerGeldigeDatum(string $datum): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $datum);
    return $d !== false && $d->format('Y-m-d') === $datum;
}

function medewerkerVerschuifDatum(string $datum, int $dagen): string
{
    return date('Y-m-d', strtotime($datum . ' ' . sprintf('%+d', $dagen) . ' days'));
}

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

function medewerkerAlleBanen(PDO $pdo): array
{
    return $pdo->query('SELECT id, nummer, hekjes FROM banen ORDER BY nummer')->fetchAll();
}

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

class BaanBezetException extends Exception
{
}

function medewerkerGetal(string $tekst): ?int
{
    return preg_match('/^-?\d{1,4}$/', trim($tekst)) ? (int) $tekst : null;
}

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

function medewerkerSchoonNaam(string $naam): string
{
    return trim(preg_replace('/\s+/u', ' ', $naam));
}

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

function medewerkerValideerReservering(array $invoer, ?int $nu = null): array
{
    $fouten = [];
    $start = medewerkerGetal((string) ($invoer['start_uur'] ?? ''));
    $uren = medewerkerGetal((string) ($invoer['uren'] ?? ''));
    $volw = medewerkerGetal((string) ($invoer['volwassenen'] ?? ''));
    $kind = medewerkerGetal((string) ($invoer['kinderen'] ?? ''));
    $datum = (string) ($invoer['datum'] ?? '');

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

function medewerkerKlantMetId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT id, voornaam, achternaam, email, telefoon FROM gebruikers WHERE id = ? AND rol = 'klant'");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function medewerkerMaakReservering(PDO $pdo, array $g): int
{

    $eigenTransactie = !$pdo->inTransaction();
    if ($eigenTransactie) {
        $pdo->beginTransaction();
    }
    try {

        if ((int) $g['baan_nummer'] > 0) {
            $stmt = $pdo->prepare('SELECT id, nummer, hekjes FROM banen WHERE nummer = ? FOR UPDATE');
            $stmt->execute([(int) $g['baan_nummer']]);
        } else {
            $stmt = $pdo->query('SELECT id, nummer, hekjes FROM banen ORDER BY nummer FOR UPDATE');
        }
        $banen = $stmt->fetchAll();

        $reserveringen = medewerkerReserveringenVanDag($pdo, $g['datum']);

        $vrij = medewerkerVrijeBanen($banen, $reserveringen, (int) $g['start_uur'], (int) $g['uren'], !empty($g['alleen_hekjes']));
        if ($vrij && (int) $g['kinderen'] > 0 && (int) $g['baan_nummer'] === 0) {
            $metHekjes = array_values(array_filter($vrij, fn($b) => $b['hekjes']));
            $vrij = $metHekjes ?: $vrij;
        }
        if (!$vrij) {
            throw new BaanBezetException('Deze baan is al bezet op dat tijdstip.');
        }
        $baan = $vrij[0];

        $prijs = berekenTotaalPrijs($g);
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

function medewerkerReserveringMetId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT r.*, b.nummer AS baan_nummer FROM reserveringen r JOIN banen b ON b.id = r.baan_id WHERE r.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function medewerkerMagBewerken(array $reservering, ?int $nu = null): bool
{
    $nu = $nu ?? time();
    if ($reservering['status'] !== 'actief') {
        return false;
    }
    $start = strtotime($reservering['datum'] . ' ' . sprintf('%02d:00:00', (int) $reservering['start_uur']));
    return $start > $nu;
}

function medewerkerStatusLabel(string $status): array
{
    return $status === 'actief'
        ? ['tekst' => 'Actief', 'klasse' => 'badge-groen']
        : ['tekst' => 'Geannuleerd', 'klasse' => 'badge-rood'];
}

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

function medewerkerLikeEscape(string $tekst): string
{
    return str_replace(['|', '%', '_'], ['||', '|%', '|_'], $tekst);
}

function medewerkerZoekterm(array $get): string
{
    $zoek = is_string($get['zoek'] ?? null) ? $get['zoek'] : '';
    return trim(preg_replace('/\s+/u', ' ', mb_substr(trim($zoek), 0, 50)));
}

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
    $cijfers = ltrim($cijfers, '0');
    return $cijfers === '' ? null : $cijfers;
}

function medewerkerWijzigReservering(PDO $pdo, int $id, array $g, ?int $klantId = null, ?int $nu = null): bool|array
{
    $eigenTransactie = !$pdo->inTransaction();
    if ($eigenTransactie) {
        $pdo->beginTransaction();
    }
    try {

        $stmt = $pdo->prepare('SELECT id FROM banen WHERE nummer = ? FOR UPDATE');
        $stmt->execute([(int) $g['baan_nummer']]);
        $baanId = $stmt->fetchColumn();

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
            $fouten['reservering'] = 'Je kunt deze reservering alleen tot 1 uur voor aanvang wijzigen.';
        } elseif (!medewerkerMagBewerken($huidig, $nu)) {
            $fouten['reservering'] = 'Deze reservering is geannuleerd of al begonnen en kan niet meer worden gewijzigd.';
        } else {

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

        $prijs = berekenTotaalPrijs($g);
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

function medewerkerBewaarSessieConcept(string $sleutel, int $eigenaarId, array $waarden): void
{
    $_SESSION[$sleutel] = ['klant_id' => $eigenaarId, 'waarden' => $waarden];
}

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

function medewerkerNeemSessieConcept(string $sleutel, int $eigenaarId): ?array
{
    $w = medewerkerLeesSessieConcept($sleutel, $eigenaarId);
    medewerkerWisSessieConcept($sleutel);
    return $w;
}

const MEDEWERKER_CONCEPT_VELDEN = [
    'soort', 'klant_id', 'klant_telefoon', 'gast_naam', 'gast_telefoon', 'gast_email',
    'datum', 'start_uur', 'uren', 'baan', 'alleen_hekjes', 'volwassenen', 'kinderen',
    'snackpakket', 'kinderpartij', 'vrijgezellenfeest', 'opmerking',
];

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
