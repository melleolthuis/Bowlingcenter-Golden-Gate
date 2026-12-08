<?php
// Unittests voor includes/medewerker_functies.php. Starten: php tests/medewerker_test.php
// Deel 1 is zonder database. Deel 2 gebruikt de database 'bowling' (alles in een transactie die wordt teruggedraaid).
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/regels.php';
require __DIR__ . '/../includes/functies.php';
require __DIR__ . '/../includes/medewerker_functies.php';

$gelukt = 0; $mislukt = 0;
function controleer(string $id, string $omschrijving, $verwacht, $werkelijk): void
{
    global $gelukt, $mislukt;
    $ok = $verwacht === $werkelijk;
    $ok ? $gelukt++ : $mislukt++;
    printf("%-4s %-7s %s%s\n", $ok ? 'OK' : 'FOUT', $id, $omschrijving,
        $ok ? '' : ' (verwacht ' . var_export($verwacht, true) . ', kreeg ' . var_export($werkelijk, true) . ')');
}

/** Maak een testreservering. */
function res(int $id, int $baanId, int $start, int $uren, string $status = 'actief'): array
{
    return ['id' => $id, 'baan_id' => $baanId, 'start_uur' => $start, 'uren' => $uren, 'status' => $status];
}
/** De baannummers uit een lijst banen. */
function nummers(array $banen): array
{
    return array_map(fn($b) => (int) $b['nummer'], $banen);
}

// Vaste data: 2030-01-07 = maandag, 2030-01-12 = zaterdag
$ma = '2030-01-07'; $za = '2030-01-12';
// Acht banen zoals in de database; baan 7 en 8 hebben hekjes
$banen = [];
for ($i = 1; $i <= 8; $i++) {
    $banen[] = ['id' => $i, 'nummer' => $i, 'hekjes' => $i >= 7 ? 1 : 0];
}

// --- Beschikbare banen ---
controleer('UT-34', 'lege dag: alle 8 banen vrij', [1, 2, 3, 4, 5, 6, 7, 8], nummers(medewerkerVrijeBanen($banen, [], 14, 1)));
$r = [res(1, 1, 14, 2)];
controleer('UT-35', 'baan 1 bezet 14-16: niet vrij om 15', [2, 3, 4, 5, 6, 7, 8], nummers(medewerkerVrijeBanen($banen, $r, 15, 1)));
controleer('UT-35', 'baan 1 bezet 14-16: wel vrij om 16', [1, 2, 3, 4, 5, 6, 7, 8], nummers(medewerkerVrijeBanen($banen, $r, 16, 1)));
controleer('UT-36', 'geannuleerde reservering telt niet mee', [1, 2, 3, 4, 5, 6, 7, 8], nummers(medewerkerVrijeBanen($banen, [res(1, 1, 14, 2, 'geannuleerd')], 15, 1)));
controleer('UT-37', 'zoek 15-17, reservering 16-17: baan 1 niet vrij', false, in_array(1, nummers(medewerkerVrijeBanen($banen, [res(1, 1, 16, 1)], 15, 2)), true));

// --- Conflict (UT-38 en UT-39 gebruiken medewerkerIsBaanVrij: vrij = geen conflict) ---
controleer('UT-38', 'bestaande 14-16, nieuw 15-17 op dezelfde baan: conflict', false, medewerkerIsBaanVrij([res(1, 1, 14, 2)], 15, 2));
controleer('UT-38', 'andere baan heeft geen conflict', true, medewerkerIsBaanVrij([], 15, 2));
controleer('UT-39', 'wijzigen 14-16 naar 15-17 met eigen id negeren: vrij', true, medewerkerIsBaanVrij([res(1, 1, 14, 2)], 15, 2, 1));
controleer('MW-01', 'wijzigen: ander id negeren helpt niet', false, medewerkerIsBaanVrij([res(1, 1, 14, 2)], 15, 2, 99));
controleer('MW-02', 'direct aansluitend 16-18 na 14-16 is vrij', true, medewerkerIsBaanVrij([res(1, 1, 14, 2)], 16, 2));
controleer('MW-03', 'omsloten slot 15-16 in 14-18 is bezet', false, medewerkerIsBaanVrij([res(1, 1, 14, 4)], 15, 1));

// --- Hekjesfilter ---
controleer('MW-04', 'hekjesfilter op lege dag: baan 7 en 8', [7, 8], nummers(medewerkerVrijeBanen($banen, [], 14, 1, true)));
controleer('MW-05', 'hekjesfilter met baan 7 bezet: alleen 8', [8], nummers(medewerkerVrijeBanen($banen, [res(1, 7, 14, 2)], 15, 1, true)));
controleer('MW-06', 'negeerId in vrijeBanen: eigen baan weer vrij', true, in_array(1, nummers(medewerkerVrijeBanen($banen, [res(5, 1, 14, 2)], 15, 2, false, 5)), true));

// --- Bezettingsgraad ---
controleer('UT-40', 'maandag zonder reserveringen = 0%', 0, medewerkerBezettingsgraad([], $ma));
// maandag: 8 banen x 8 uur (14-22) = 64 baanuren; 4 reserveringen van 4 uur = 16 bezet
$vier = [res(1, 1, 14, 4), res(2, 2, 14, 4), res(3, 3, 14, 4), res(4, 4, 14, 4)];
controleer('UT-41', 'maandag 16 van 64 baanuren = 25%', 25, medewerkerBezettingsgraad($vier, $ma));
// zaterdag: 8 banen x 10 uur (14-24) = 80 baanuren; 5 reserveringen van 4 uur = 20 bezet
$vijf = [res(1, 1, 14, 4), res(2, 2, 14, 4), res(3, 3, 14, 4), res(4, 4, 14, 4), res(5, 5, 14, 4)];
controleer('UT-42', 'zaterdag 20 van 80 baanuren = 25%', 25, medewerkerBezettingsgraad($vijf, $za));
controleer('UT-43', 'geannuleerd telt niet mee: 2 van 64 = 3%', 3, medewerkerBezettingsgraad([res(1, 1, 14, 2), res(2, 2, 14, 2, 'geannuleerd')], $ma));
controleer('UT-43', 'bezette baanuren: alleen de actieve (2)', 2, medewerkerBezetteBaanuren([res(1, 1, 14, 2), res(2, 2, 14, 2, 'geannuleerd')], $ma));

// Volle dag en grenzen
$vol = [];
for ($b = 1; $b <= 8; $b++) { $vol[] = res($b, $b, 14, 4); $vol[] = res(10 + $b, $b, 18, 4); }
controleer('MW-07', 'volle maandag (14-22 op alle banen) = 100%', 100, medewerkerBezettingsgraad($vol, $ma));
$volZa = $vol;
for ($b = 1; $b <= 8; $b++) { $volZa[] = res(20 + $b, $b, 22, 2); }
controleer('MW-08', 'volle zaterdag (14-24 op alle banen) = 100%', 100, medewerkerBezettingsgraad($volZa, $za));
controleer('MW-09', 'maandag: eerste uur 14:00 telt mee', 1, medewerkerBezetteBaanuren([res(1, 1, 14, 1)], $ma));
controleer('MW-10', 'maandag: laatste uur 21-22 telt mee', 1, medewerkerBezetteBaanuren([res(1, 1, 21, 1)], $ma));
controleer('MW-11', 'maandag: uren na sluiting (21-23) tellen niet mee', 1, medewerkerBezetteBaanuren([res(1, 1, 21, 2)], $ma));
controleer('MW-12', 'zaterdag: magic-bowlenuren 22-24 tellen mee', 2, medewerkerBezetteBaanuren([res(1, 1, 22, 2)], $za));
controleer('MW-13', 'zaterdag: 2 magic-uren van 80 baanuren = 3%', 3, medewerkerBezettingsgraad([res(1, 1, 22, 2)], $za));
controleer('MW-14', 'weekend heeft 10 openingsuren, doordeweeks 8', [10, 8], [sluitUur($za) - OPEN_UUR, sluitUur($ma) - OPEN_UUR]);
controleer('MW-15', 'magic bowlen: zaterdag 22-24 ja, maandag 21-22 nee', [true, false], [heeftMagicBowlen($za, 22, 2), heeftMagicBowlen($ma, 21, 1)]);

// --- Raster ---
$raster = medewerkerBouwRaster([res(1, 3, 15, 2), res(2, 3, 18, 1), res(3, 4, 14, 1, 'geannuleerd')]);
controleer('MW-16', 'raster: 2-uurs reservering staat op uur 15 en 16', [15, 16, 18], array_keys($raster[3]));
controleer('MW-17', 'raster: uur 15 wijst naar reservering 1', 1, $raster[3][15]['id']);
controleer('MW-18', 'raster: geannuleerde reservering ontbreekt', false, isset($raster[4]));
controleer('MW-19', 'raster: lege lijst geeft leeg raster', [], medewerkerBouwRaster([]));

// --- Deel 2: database (alleen als er verbinding is) ---
try {
    $pdo = new PDO('mysql:host=localhost;dbname=bowling;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $fout) {
    $pdo = null;
    echo "\nDB-tests overgeslagen (geen databaseverbinding)\n";
}

// --- Cellen voor het rooster (bezetting.php) ---
// Doordeweeks 14-22 = 8 uren. Reservering 15-17 op baan 1: vrij, bezet(2), dan vrij tot 22.
$rasterTest = medewerkerBouwRaster([res(1, 1, 15, 2), res(2, 2, 14, 1), res(3, 3, 14, 3, 'geannuleerd')]);
$cellen = medewerkerCellenVoorBaan($rasterTest[1], 14, 22);
controleer('MW-20', 'cellen: vrij, bezet (span 2), dan 5 keer vrij = 7 cellen', 7, count($cellen));
controleer('MW-21', 'cellen: tweede cel is bezet met span 2 vanaf 15', ['bezet', 15, 2], [$cellen[1]['soort'], $cellen[1]['uur'], $cellen[1]['span']]);
controleer('MW-22', 'cellen: de spans samen zijn altijd het aantal openingsuren', 8, array_sum(array_column($cellen, 'span')));
controleer('MW-23', 'baan zonder reserveringen: 8 vrije cellen', 8, count(medewerkerCellenVoorBaan([], 14, 22)));
controleer('MW-24', 'geannuleerde reservering geeft geen bezette cel', 8, count(medewerkerCellenVoorBaan($rasterTest[3] ?? [], 14, 22)));
$lang = medewerkerBouwRaster([res(4, 1, 20, 4)]);
$celLang = medewerkerCellenVoorBaan($lang[1], 14, 22);
controleer('MW-25', 'reservering over sluitingstijd heen wordt afgekapt (20-22 = span 2)', 2, end($celLang)['span']);
controleer('MW-26', 'geldige datum', true, medewerkerGeldigeDatum('2030-01-07'));
controleer('MW-27', '30 februari is ongeldig', false, medewerkerGeldigeDatum('2026-02-30'));
controleer('MW-28', 'tekst en lege datum zijn ongeldig', [false, false], [medewerkerGeldigeDatum('abc'), medewerkerGeldigeDatum('')]);
controleer('MW-29', 'datum met rommel erachter is ongeldig', false, medewerkerGeldigeDatum('2030-01-07"><script>'));
controleer('MW-30', 'een dag verder over de maandgrens', '2030-02-01', medewerkerVerschuifDatum('2030-01-31', 1));
controleer('MW-31', 'een dag terug over de jaargrens', '2029-12-31', medewerkerVerschuifDatum('2030-01-01', -1));

// --- Nieuwe reservering: telefoon, naam en contact (pure functies) ---
controleer('MW-32', 'telefoon: 06 12345678 wordt 0612345678', '0612345678', medewerkerNormaliseerTelefoon('06 12345678'));
controleer('MW-33', 'telefoon: +31 6 12345678 houdt de plus', '+31612345678', medewerkerNormaliseerTelefoon('+31 6 12345678'));
controleer('MW-34', 'telefoon: (020) 123 4567 wordt 0201234567', '0201234567', medewerkerNormaliseerTelefoon('(020) 123 4567'));
controleer('MW-35', 'telefoon: letters zijn ongeldig', null, medewerkerNormaliseerTelefoon('abc'));
controleer('MW-36', 'telefoon: 12 is te kort', null, medewerkerNormaliseerTelefoon('12'));
controleer('MW-37', 'telefoon: 16 cijfers is te lang', null, medewerkerNormaliseerTelefoon('1234567890123456'));
controleer('MW-38', 'telefoon: grenzen 9 en 15 cijfers zijn geldig, 8 niet', ['123456789', '123456789012345', null], [medewerkerNormaliseerTelefoon('123456789'), medewerkerNormaliseerTelefoon('123456789012345'), medewerkerNormaliseerTelefoon('12345678')]);
controleer('MW-39', 'telefoon: plus midden in het nummer is ongeldig', null, medewerkerNormaliseerTelefoon('06+12345678'));
controleer('MW-40', 'telefoon: leeg en script-tekst zijn ongeldig', [null, null], [medewerkerNormaliseerTelefoon(''), medewerkerNormaliseerTelefoon('<script>0612345678')]);
controleer('MW-41', 'naam: 1 teken is te kort, 2 is goed', ['De naam moet tussen 2 en 100 tekens zijn.', null], [medewerkerValideerNaam('A'), medewerkerValideerNaam('Jo')]);
controleer('MW-42', 'naam: 100 tekens goed, 101 te lang', [null, 'De naam moet tussen 2 en 100 tekens zijn.'], [medewerkerValideerNaam(str_repeat('a', 100)), medewerkerValideerNaam(str_repeat('a', 101))]);
controleer('MW-43', 'naam: alleen spaties is leeg', 'Vul de naam van de klant in.', medewerkerValideerNaam('   '));
controleer('MW-44', 'naam: dubbele spaties worden een spatie', 'Piet Test', medewerkerSchoonNaam("  Piet   Test "));
$gastOk = ['gast_naam' => 'Piet Test', 'gast_telefoon' => '06 12345678', 'gast_email' => ''];
controleer('MW-45', 'contact gast met naam en telefoon: geen fouten', [], medewerkerValideerContact('gast', $gastOk));
controleer('MW-46', 'contact gast zonder naam en telefoon: twee fouten', ['gast_naam', 'gast_telefoon'], array_keys(medewerkerValideerContact('gast', ['gast_naam' => '', 'gast_telefoon' => '', 'gast_email' => ''])));
controleer('MW-47', 'contact gast met ongeldig e-mailadres: fout bij gast_email', ['gast_email'], array_keys(medewerkerValideerContact('gast', ['gast_email' => 'geen-mail'] + $gastOk)));
controleer('MW-48', 'contact account zonder telefoon: geen fouten (optioneel)', [], medewerkerValideerContact('account', ['klant_id' => '3', 'klant_telefoon' => '']));
controleer('MW-49', 'contact account met ongeldig telefoon: fout', ['klant_telefoon'], array_keys(medewerkerValideerContact('account', ['klant_id' => '3', 'klant_telefoon' => 'abc'])));
controleer('MW-50', 'contact account zonder klant gekozen: fout', ['klant_id'], array_keys(medewerkerValideerContact('account', ['klant_id' => '', 'klant_telefoon' => ''])));
controleer('MW-51', 'contact met onbekende soort: fout', ['soort'], array_keys(medewerkerValideerContact('rommel', [])));
controleer('MW-52', 'gegevens gast: klant_id leeg, telefoon genormaliseerd', [null, 'Piet Test', null, '0612345678'], array_values(array_intersect_key(medewerkerContactGegevens('gast', $gastOk), array_flip(['klant_id', 'gast_naam', 'gast_telefoon', 'gast_email']))));
controleer('MW-53', 'gegevens account: klant_id gevuld, eigen telefoon bewaard', [3, null, '+31612345678'], (function () {
    $g = medewerkerContactGegevens('account', ['klant_id' => '3', 'klant_telefoon' => '+31 6 12345678']);
    return [$g['klant_id'], $g['gast_naam'], $g['gast_telefoon']];
})());

// --- Nieuwe reservering: validatie van de invoer ---
// $nu = vaste tijd: maandag 2030-01-07 12:00
$nu = strtotime('2030-01-07 12:00:00');
$goed = ['datum' => '2030-01-08', 'start_uur' => '16', 'uren' => '2', 'baan' => '0', 'volwassenen' => '4', 'kinderen' => '0', 'snackpakket' => 'geen', 'opmerking' => ''];
$fout = fn(array $wijzig) => array_keys(medewerkerValideerReservering($wijzig + $goed, $nu));
controleer('MW-54', 'reservering: goede invoer geeft geen fouten', [], $fout([]));
controleer('MW-55', 'reservering: 9 volwassenen mag niet', ['volwassenen'], $fout(['volwassenen' => '9']));
controleer('MW-56', 'reservering: 7 volwassenen + 1 kind mag niet', ['volwassenen'], $fout(['volwassenen' => '7', 'kinderen' => '1']));
controleer('MW-57', 'reservering: 6 volwassenen + 5 kinderen mag niet', ['kinderen'], $fout(['volwassenen' => '6', 'kinderen' => '5']));
controleer('MW-58', 'reservering: 6 + 4 en 8 + 0 mogen wel', [[], []], [$fout(['volwassenen' => '6', 'kinderen' => '4']), $fout(['volwassenen' => '8'])]);
controleer('MW-59', 'reservering: starttijd 13:00 is voor opening', ['starttijd'], $fout(['start_uur' => '13']));
controleer('MW-60', 'reservering: dinsdag 21:00 met 2 uur sluit te laat', ['starttijd'], $fout(['start_uur' => '21']));
controleer('MW-61', 'reservering: 5 uur is te lang', ['uren'], $fout(['uren' => '5']));
controleer('MW-62', 'reservering: datum in het verleden', ['datum'], $fout(['datum' => '2030-01-06']));
controleer('MW-63', 'reservering: vandaag later op de dag mag (geen 24-uursgrens)', [], $fout(['datum' => '2030-01-07', 'start_uur' => '14']));
controleer('MW-64', 'reservering: vandaag een uur dat al bezig is mag niet', ['starttijd'], $fout(['datum' => '2030-01-07', 'start_uur' => '12', 'uren' => '1']));
controleer('MW-65', 'reservering: ongeldige datum 30 februari', ['datum'], $fout(['datum' => '2030-02-30']));
controleer('MW-66', 'reservering: onbekend snackpakket', ['snackpakket'], $fout(['snackpakket' => 'mega']));
controleer('MW-67', 'reservering: baan 9 bestaat niet, baan 8 wel', [['baan'], []], [$fout(['baan' => '9']), $fout(['baan' => '8'])]);
controleer('MW-68', 'reservering: opmerking 500 goed, 501 te lang', [[], ['opmerking']], [$fout(['opmerking' => str_repeat('x', 500)]), $fout(['opmerking' => str_repeat('x', 501)])]);
controleer('MW-69', 'reservering: tekst bij aantal volwassenen geeft een fout', ['volwassenen'], $fout(['volwassenen' => 'abc']));
controleer('MW-71', 'feest: beide samen geeft een fout, een van de twee of geen is goed', [['feest'], [], [], []],
    [$fout(['kinderpartij' => '1', 'vrijgezellenfeest' => '1']), $fout(['kinderpartij' => '1']), $fout(['vrijgezellenfeest' => '1']), $fout([])]);
controleer('MW-70', 'bevestigingsmail bevat datum, baan en prijs', [true, true, true], (function () {
    $t = medewerkerBevestigingsTekst('Piet', ['datum' => '2030-01-12', 'start_uur' => 17, 'uren' => 2, 'baan_nummer' => 3, 'volwassenen' => 4, 'kinderen' => 0, 'snackpakket' => 'basis', 'prijs' => 61.5]);
    return [str_contains($t, '12-01-2030'), str_contains($t, 'Baan: 3'), str_contains($t, '61,50')];
})());

if ($pdo !== null) {
    echo "\n-- Database-tests (in een transactie, wordt teruggedraaid) --\n";
    $pdo->beginTransaction();
    try {
        $dag = '2030-01-07'; // ver weg: de testdata uit bowling.sql staat rond vandaag
        $anouk = (int) $pdo->query("SELECT id FROM gebruikers WHERE email = 'anouk@example.com'")->fetchColumn();
        $baanId = fn(int $nummer) => (int) $pdo->query("SELECT id FROM banen WHERE nummer = $nummer")->fetchColumn();
        $voeg = $pdo->prepare(
            "INSERT INTO reserveringen (klant_id, gast_naam, baan_id, datum, start_uur, uren, volwassenen, prijs, status)
             VALUES (?, ?, ?, ?, ?, ?, 2, 24.00, ?)"
        );
        $voeg->execute([$anouk, null, $baanId(1), $dag, 14, 2, 'actief']);
        $idAnouk = (int) $pdo->lastInsertId();
        $voeg->execute([null, 'Jeroen Mulder', $baanId(7), $dag, 16, 2, 'actief']);
        $voeg->execute([null, 'Geannuleerde Gast', $baanId(2), $dag, 14, 4, 'geannuleerd']);

        controleer('DB-01', '8 banen uit de database', 8, count(medewerkerAlleBanen($pdo)));
        $van = medewerkerReserveringenVanDag($pdo, $dag);
        controleer('DB-02', 'dag heeft 3 reserveringen (ook geannuleerd)', 3, count($van));
        $namen = array_column($van, 'klantnaam');
        sort($namen);
        controleer('DB-03', 'klantnaam: account of gast', ['Anouk Jansen', 'Geannuleerde Gast', 'Jeroen Mulder'], $namen);
        controleer('DB-04', 'andere dag zonder reserveringen is leeg', [], medewerkerReserveringenVanDag($pdo, '2030-01-08'));
        controleer('DB-05', 'bezetting uit de database: 2 + 2 = 4 van 64 = 6%', 6, medewerkerBezettingsgraad($van, $dag));
        controleer('DB-06', 'vrij om 15: baan 1 bezet, baan 2 vrij (was geannuleerd)', [2, 3, 4, 5, 6, 7, 8], nummers(medewerkerBeschikbareBanen($pdo, $dag, 15, 1)));
        controleer('DB-07', 'hekjes 17-18: baan 7 bezet, alleen 8', [8], nummers(medewerkerBeschikbareBanen($pdo, $dag, 17, 1, true)));
        controleer('DB-08', 'wijzigen met eigen id: baan 1 weer vrij 15-17', true, in_array(1, nummers(medewerkerBeschikbareBanen($pdo, $dag, 15, 2, false, $idAnouk)), true));
        controleer('DB-09', 'zonder eigen id is baan 1 niet vrij 15-17', false, in_array(1, nummers(medewerkerBeschikbareBanen($pdo, $dag, 15, 2)), true));
        // Een SQL-injectiepoging als datum geeft gewoon niets terug (prepared statement)
        controleer('DB-10', "datum \"' OR 1=1 --\" geeft geen rijen", [], medewerkerReserveringenVanDag($pdo, "' OR 1=1 -- "));

        // --- Nieuwe reservering maken (medewerkerMaakReservering) ---
        $dag2 = '2030-01-08'; // dinsdag
        $medewerker = (int) $pdo->query("SELECT id FROM gebruikers WHERE email = 'femke@goldengate.example'")->fetchColumn();
        $basis = ['klant_id' => null, 'gast_naam' => 'Piet Test', 'gast_email' => null, 'gast_telefoon' => '0612345678',
            'baan_nummer' => 3, 'alleen_hekjes' => false, 'datum' => $dag2, 'start_uur' => 14, 'uren' => 2, 'volwassenen' => 4,
            'kinderen' => 0, 'snackpakket' => 'geen', 'kinderpartij' => false, 'vrijgezellenfeest' => false, 'opmerking' => '',
            'gemaakt_door' => $medewerker];
        $conflict = function (array $g) use ($pdo): bool {
            try { medewerkerMaakReservering($pdo, $g); return false; } catch (BaanBezetException $e) { return true; }
        };
        $nieuwId = medewerkerMaakReservering($pdo, $basis);
        $rij = medewerkerReserveringMetId($pdo, $nieuwId);
        controleer('DB-11', 'reservering maken lukt: id, baan 3, status actief', [true, 3, 'actief'], [$nieuwId > 0, (int) $rij['baan_nummer'], $rij['status']]);
        controleer('DB-12', 'gast_naam en gast_telefoon worden opgeslagen, klant_id leeg', ['Piet Test', '0612345678', null], [$rij['gast_naam'], $rij['gast_telefoon'], $rij['klant_id']]);
        controleer('DB-13', 'prijs 2 uur dinsdag = 48,00 en gemaakt_door = medewerker', ['48.00', $medewerker], [$rij['prijs'], (int) $rij['gemaakt_door']]);
        controleer('DB-14', 'zelfde baan, overlappend tijdstip (15-17) wordt geweigerd', true, $conflict(['start_uur' => 15] + $basis));
        controleer('DB-15', 'zelfde baan, exact zelfde tijdstip wordt geweigerd', true, $conflict($basis));
        controleer('DB-16', 'aansluitend tijdstip 16-18 op dezelfde baan mag', false, $conflict(['start_uur' => 16] + $basis));
        controleer('DB-17', 'andere baan op hetzelfde tijdstip mag', false, $conflict(['baan_nummer' => 4] + $basis));
        controleer('DB-18', 'na de weigering zijn er geen extra rijen: baan 3 heeft er 2', 2, (int) $pdo->query("SELECT COUNT(*) FROM reserveringen r JOIN banen b ON b.id = r.baan_id WHERE r.datum = '$dag2' AND b.nummer = 3")->fetchColumn());
        $pdo->prepare("UPDATE reserveringen SET status = 'geannuleerd' WHERE id = ?")->execute([$nieuwId]);
        controleer('DB-19', 'geannuleerde reservering blokkeert niet meer', false, $conflict($basis));
        // Account: klant_id gevuld, afwijkend telefoonnummer in gast_telefoon
        $idAcc = medewerkerMaakReservering($pdo, ['klant_id' => $anouk, 'gast_naam' => null, 'gast_telefoon' => '+31611111111', 'baan_nummer' => 5] + $basis);
        $acc = medewerkerReserveringMetId($pdo, $idAcc);
        controleer('DB-20', 'account: klant_id en afwijkend telefoonnummer opgeslagen', [$anouk, '+31611111111', null], [(int) $acc['klant_id'], $acc['gast_telefoon'], $acc['gast_naam']]);
        // Automatisch: eerste vrije baan, bij kinderen eerst hekjes
        $autoBasis = ['baan_nummer' => 0, 'start_uur' => 18, 'uren' => 1] + $basis;
        $a1 = medewerkerReserveringMetId($pdo, medewerkerMaakReservering($pdo, $autoBasis));
        $a2 = medewerkerReserveringMetId($pdo, medewerkerMaakReservering($pdo, $autoBasis));
        controleer('DB-21', 'automatisch zonder kinderen: baan 1 en dan baan 2', [1, 2], [(int) $a1['baan_nummer'], (int) $a2['baan_nummer']]);
        $a3 = medewerkerReserveringMetId($pdo, medewerkerMaakReservering($pdo, ['kinderen' => 2] + $autoBasis));
        controleer('DB-22', 'automatisch met kinderen: eerst een hekjesbaan (7)', 7, (int) $a3['baan_nummer']);
        $a4 = medewerkerReserveringMetId($pdo, medewerkerMaakReservering($pdo, ['alleen_hekjes' => true] + $autoBasis));
        controleer('DB-23', 'alleen hekjes: baan 8 (7 is bezet)', 8, (int) $a4['baan_nummer']);
        controleer('DB-24', 'alle hekjesbanen bezet: geweigerd', true, $conflict(['alleen_hekjes' => true] + $autoBasis));
        controleer('DB-25', 'weekendprijs over 18:00: za 17-19 = 28 + 33,50', ['61.50'], [medewerkerReserveringMetId($pdo, medewerkerMaakReservering($pdo, ['datum' => '2030-01-12', 'start_uur' => 17, 'baan_nummer' => 1] + $basis))['prijs']]);
    } finally {
        $pdo->rollBack();
    }
}

printf("\n%d geslaagd, %d mislukt\n", $gelukt, $mislukt);
exit($mislukt === 0 ? 0 : 1);
