<?php
// Unittests voor includes/medewerker_functies.php. Starten: php tests/medewerker_test.php
// Deel 1 is zonder database. Deel 2 gebruikt de database 'bowling' (alles in een transactie die wordt teruggedraaid).
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/regels.php';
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
    } finally {
        $pdo->rollBack();
    }
}

printf("\n%d geslaagd, %d mislukt\n", $gelukt, $mislukt);
exit($mislukt === 0 ? 0 : 1);
