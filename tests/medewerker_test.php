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
$mailReservering = ['id' => 42, 'datum' => '2030-01-12', 'start_uur' => 17, 'uren' => 2, 'baan_nummer' => 3, 'volwassenen' => 4, 'kinderen' => 0, 'snackpakket' => 'basis', 'kinderpartij' => false, 'vrijgezellenfeest' => false, 'prijs' => 61.5];
$mailTekst = medewerkerBevestigingsTekst('Piet', $mailReservering);
controleer('MW-70', 'bevestigingsmail bevat datum, baan en prijs', [true, true, true],
    [str_contains($mailTekst, '12-01-2030'), str_contains($mailTekst, 'Baannummer: 3'), str_contains($mailTekst, '61,50')]);
$mailHtml = medewerkerBevestigingsHtml('<Piet>', $mailReservering);
controleer('MW-83', 'HTML-mail bevat bevestiging, logo, details en escaped naam',
    [true, true, true, true],
    [
        str_contains($mailHtml, 'Je reservering is bevestigd'),
        str_contains($mailHtml, 'cid:golden-gate-logo'),
        str_contains($mailHtml, 'Aantal bowlingbanen'),
        str_contains($mailHtml, '&lt;Piet&gt;'),
    ]);
$mailConfig = [
    'host' => 'smtp.gmail.com', 'port' => 587, 'username' => '', 'password' => '',
    'encryption' => 'tls', 'from_email' => '', 'from_name' => 'Bowlingcenter Golden Gate',
];
controleer('MW-84', 'ontbrekende Gmail-gegevens geven een duidelijke melding', true,
    str_contains(mailConfiguratieMelding($mailConfig) ?? '', 'Gmail SMTP is niet ingesteld'));
$geldigeMailConfig = array_replace($mailConfig, [
    'username' => 'team@example.com', 'password' => 'dummy-test-app-password', 'from_email' => 'team@example.com',
]);
controleer('MW-85', 'vooringestelde Gmail SMTP-waarden zijn geldig met lokaal account', null,
    mailConfiguratieMelding($geldigeMailConfig));

// --- Reserveringen bekijken, wijzigen en annuleren (pure functies) ---
// $nu = maandag 2030-01-07 12:00
$bewerk = fn(array $wijzig) => medewerkerMagBewerken($wijzig + ['status' => 'actief', 'datum' => '2030-01-08', 'start_uur' => 14], $nu);
controleer('MW-72', 'bewerkbaar: actief en in de toekomst', true, $bewerk([]));
controleer('UT-47', 'niet bewerkbaar: geannuleerd', false, $bewerk(['status' => 'geannuleerd']));
controleer('UT-47', 'niet bewerkbaar: gisteren (verleden)', false, $bewerk(['datum' => '2030-01-06']));
controleer('MW-73', 'niet bewerkbaar: vandaag 12:00 is al begonnen', false, $bewerk(['datum' => '2030-01-07', 'start_uur' => 12]));
controleer('MW-74', 'wel bewerkbaar: vandaag 14:00 begint nog', true, $bewerk(['datum' => '2030-01-07', 'start_uur' => 14]));
$nuBinnenUur = strtotime('2030-01-07 12:01:00');
$medewerkerMagBinnenUur = medewerkerMagBewerken([
    'status' => 'actief', 'datum' => '2030-01-07', 'start_uur' => 13,
], $nuBinnenUur);
controleer(
    'UT-46',
    'medewerker mag binnen 1 uur wijzigen, klant niet',
    [true, false],
    [$medewerkerMagBinnenUur, klantMagWijzigen('2030-01-07', 13, $nuBinnenUur)]
);
$actief = ['status' => 'actief'];
controleer('UT-44', 'annuleerWaarden: status geannuleerd en wie het deed', ['status' => 'geannuleerd', 'geannuleerd_door' => 7], annuleerWaarden($actief, 7));
controleer('UT-45', 'annuleerWaarden: al geannuleerd geeft null (dubbel annuleren kan niet)', null, annuleerWaarden(['status' => 'geannuleerd'], 7));
controleer('MW-75', 'statuslabel: tekst en kleurklasse', [['Actief', 'badge-groen'], ['Geannuleerd', 'badge-rood']],
    [array_values(medewerkerStatusLabel('actief')), array_values(medewerkerStatusLabel('geannuleerd'))]);
controleer('MW-76', 'opties als tekst', [[], ['Snackpakket luxe', 'Kinderpartij'], ['Vrijgezellenfeest']], [
    medewerkerOpties(['snackpakket' => 'geen', 'kinderpartij' => 0, 'vrijgezellenfeest' => 0]),
    medewerkerOpties(['snackpakket' => 'luxe', 'kinderpartij' => 1, 'vrijgezellenfeest' => 0]),
    medewerkerOpties(['snackpakket' => 'geen', 'kinderpartij' => 0, 'vrijgezellenfeest' => 1])]);
controleer('MW-77', 'LIKE-escape: % _ en | worden gewone tekens', ['100|%', 'a|_b', 'x||y', 'gewoon'],
    [medewerkerLikeEscape('100%'), medewerkerLikeEscape('a_b'), medewerkerLikeEscape('x|y'), medewerkerLikeEscape('gewoon')]);
controleer('MW-78', 'zoekterm: zonder zoek, met een array of alleen spaties is leeg', ['', '', ''],
    [medewerkerZoekterm([]), medewerkerZoekterm(['zoek' => ['1']]), medewerkerZoekterm(['zoek' => '   '])]);
controleer('MW-79', 'zoekterm: spaties aan de randen en dubbele spaties weg', 'jan de vries', medewerkerZoekterm(['zoek' => "  jan   de\tvries "]));
controleer('MW-80', 'zoekterm: maximaal 50 tekens', 50, mb_strlen(medewerkerZoekterm(['zoek' => str_repeat('a', 80)])));
controleer('MW-81', 'telefoonkern: 06 12345678, 0612345678, +31 6 12345678 en 0031612345678 geven dezelfde kern', array_fill(0, 5, '612345678'), [
    medewerkerTelefoonKern('06 12345678'), medewerkerTelefoonKern('0612345678'), medewerkerTelefoonKern('+31 6 12345678'),
    medewerkerTelefoonKern('0031612345678'), medewerkerTelefoonKern('06-1234 5678')]);
controleer('MW-82', 'telefoonkern: haakjes en een deel van het nummer', ['201234567', '6123', '612345678'],
    [medewerkerTelefoonKern('(020) 123 4567'), medewerkerTelefoonKern('06 123'), medewerkerTelefoonKern('+31 (0)6 12345678')]);
controleer('MW-83', 'telefoonkern: namen, e-mailadressen en alleen een nul zijn geen telefoonnummer', [null, null, null, null, null],
    [medewerkerTelefoonKern('Mulder'), medewerkerTelefoonKern('jan2@example.com'), medewerkerTelefoonKern('0'), medewerkerTelefoonKern('+'), medewerkerTelefoonKern("1' OR 1=1 --")]);

// --- Concept van een nieuwe reservering (sessie, zonder database) ---
$_SESSION = [];   // de sessiehelpers werken op $_SESSION; in de test is dat gewoon een array
$cInvoer = ['soort' => 'account', 'klant_id' => ' 5 ', 'klant_telefoon' => '', 'gast_naam' => '', 'gast_telefoon' => '', 'gast_email' => '',
    'datum' => $za, 'start_uur' => ' 14 ', 'uren' => '2', 'baan' => '3', 'alleen_hekjes' => '', 'volwassenen' => '4', 'kinderen' => '1',
    'snackpakket' => 'geen', 'kinderpartij' => '', 'vrijgezellenfeest' => '1', 'opmerking' => '', 'prijs' => '1', 'actie' => 'opslaan'];
$cw = medewerkerConceptWaarden($cInvoer);
controleer('MC-01', 'concept bevat alleen bekende velden, geen prijs of actie', [false, 17], [isset($cw['prijs']) || isset($cw['actie']), count($cw)]);
controleer('MC-02', 'waarden worden getrimd, baan blijft staan', ['5', '14', '3'], [$cw['klant_id'], $cw['start_uur'], $cw['baan']]);
controleer('MC-03', 'onbekende soort wordt gast, ontbrekende velden worden leeg', ['gast', ''], [medewerkerConceptWaarden(['soort' => 'rommel'])['soort'], medewerkerConceptWaarden([])['opmerking']]);
controleer('MC-04', 'een array als veldwaarde wordt lege tekst', '', medewerkerConceptWaarden(['gast_naam' => ['x']])['gast_naam']);
$cg = medewerkerConceptNaarGegevens(9, $cw);
controleer('MC-05', 'gegevens account: klant, geen gastnaam, baan en maker', [5, null, 3, 9], [$cg['klant_id'], $cg['gast_naam'], $cg['baan_nummer'], $cg['gemaakt_door']]);
controleer('MC-06', 'gegevens: getallen zijn int, feest is bool', [14, 2, 4, 1, false, true], [$cg['start_uur'], $cg['uren'], $cg['volwassenen'], $cg['kinderen'], $cg['kinderpartij'], $cg['vrijgezellenfeest']]);
$gastW = medewerkerConceptWaarden(['soort' => 'gast', 'gast_naam' => '  Piet  Puk ', 'gast_telefoon' => '06 12345678', 'gast_email' => 'p@example.com', 'datum' => $za, 'start_uur' => '14', 'uren' => '1', 'baan' => '0', 'volwassenen' => '2', 'kinderen' => '0', 'snackpakket' => 'geen']);
$gg = medewerkerConceptNaarGegevens(9, $gastW);
controleer('MC-07', 'gegevens gast: geen klant_id, schone naam en telefoon, automatische baan', [null, 'Piet Puk', '0612345678', 'p@example.com', 0], [$gg['klant_id'], $gg['gast_naam'], $gg['gast_telefoon'], $gg['gast_email'], $gg['baan_nummer']]);
medewerkerBewaarSessieConcept('mc', 9, $cw);
controleer('MC-08', 'bewaren en teruglezen', $cw, medewerkerLeesSessieConcept('mc', 9));
controleer('MC-09', 'concept van een andere gebruiker is niet te lezen', null, medewerkerLeesSessieConcept('mc', 10));
controleer('MC-10', 'neem geeft het concept en wist het (dubbele klik vindt niets)', [$cw, null], [medewerkerNeemSessieConcept('mc', 9), medewerkerNeemSessieConcept('mc', 9)]);
$_SESSION['mc'] = 'rommel';
controleer('MC-11', 'kapot concept in sessie geeft null', null, medewerkerLeesSessieConcept('mc', 9));
medewerkerBewaarSessieConcept('mc', 9, $cw);
medewerkerWisSessieConcept('mc');
controleer('MC-12', 'wissen haalt het concept weg', false, isset($_SESSION['mc']));
medewerkerBewaarSessieConcept('a', 9, $cw);
medewerkerNeemSessieConcept('b', 9);
controleer('MC-13', 'sleutels zijn los van elkaar (medewerker en klant raken elkaar niet)', $cw, medewerkerLeesSessieConcept('a', 9));
controleer('MC-14', 'waarschuwing: kind op baan 3 (geen hekjes)', 1, count(medewerkerConceptWaarschuwingen($banen, $cw)));
controleer('MC-15', 'geen waarschuwing: kind op baan 7 (hekjes)', 0, count(medewerkerConceptWaarschuwingen($banen, ['baan' => '7'] + $cw)));
controleer('MC-16', 'waarschuwing: kind en automatische baan', 1, count(medewerkerConceptWaarschuwingen($banen, ['baan' => '0'] + $cw)));
controleer('MC-17', 'geen waarschuwing zonder kinderen', 0, count(medewerkerConceptWaarschuwingen($banen, ['kinderen' => '0'] + $cw)));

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

        // --- Reserveringen zoeken, wijzigen en annuleren (eis 12 en 13) ---
        $d3 = '2030-01-09'; // woensdag: 24 euro per uur
        $res3 = fn(array $wijzig) => medewerkerMaakReservering($pdo, $wijzig + ['datum' => $d3, 'start_uur' => 14, 'uren' => 2] + $basis);
        $idA = $res3(['gast_naam' => 'Zoek Alfa', 'gast_telefoon' => '0698765432', 'baan_nummer' => 3]);
        $idB = $res3(['gast_naam' => 'Zoek Beta', 'gast_telefoon' => '0655555555', 'gast_email' => 'beta@example.com', 'baan_nummer' => 4]);
        $idC = $res3(['gast_naam' => 'Zoek Gamma', 'baan_nummer' => 3, 'start_uur' => 17, 'uren' => 1]);
        $aantalDag = fn() => (int) $pdo->query("SELECT COUNT(*) FROM reserveringen WHERE datum = '$d3'")->fetchColumn();
        $rij = fn(int $id) => medewerkerReserveringOphalen($pdo, $id);

        // Annuleren
        controleer('UT-44', 'annuleren lukt', true, medewerkerAnnuleerReservering($pdo, $idB, $medewerker));
        $b = $rij($idB);
        controleer('UT-44', 'status geannuleerd, geannuleerd_op gevuld, geannuleerd_door = medewerker', ['geannuleerd', true, $medewerker], [$b['status'], $b['geannuleerd_op'] !== null, (int) $b['geannuleerd_door']]);
        controleer('DB-26', 'annuleren verwijdert niets: de rij bestaat nog, 3 reserveringen op de dag', [true, 3], [$b !== null, $aantalDag()]);
        controleer('UT-45', 'tweede annulering van dezelfde reservering mislukt', false, medewerkerAnnuleerReservering($pdo, $idB, $medewerker));
        controleer('UT-44', 'na annuleren is baan 4 om 14:00 weer vrij', true, in_array(4, nummers(medewerkerBeschikbareBanen($pdo, $d3, 14, 2)), true));
        $opnieuw = medewerkerMaakReservering($pdo, ['datum' => $d3, 'baan_nummer' => 4, 'start_uur' => 14] + $basis);   // gooit een fout als de baan nog bezet was
        controleer('DB-27', 'op die baan en tijd kan opnieuw worden geboekt', true, $opnieuw > 0);
        $pdo->prepare('DELETE FROM reserveringen WHERE id = ?')->execute([$opnieuw]);   // opruimen, zodat de zoektests hieronder kloppen
        controleer('DB-28', 'annuleren van een onbekend id mislukt', false, medewerkerAnnuleerReservering($pdo, 999999, $medewerker));
        $pdo->prepare("INSERT INTO reserveringen (gast_naam, gast_telefoon, baan_id, datum, start_uur, uren, volwassenen, prijs) VALUES ('Oud Gast', '0611111111', ?, '2020-01-07', 14, 1, 2, 24.00)")->execute([$baanId(6)]);
        $idOud = (int) $pdo->lastInsertId();
        controleer('DB-29', 'annuleren van een reservering in het verleden mislukt', [false, 'actief'], [medewerkerAnnuleerReservering($pdo, $idOud, $medewerker), $rij($idOud)['status']]);

        // Wijzigen: gasten, opties, opmerking en een langere duur (prijs opnieuw berekend)
        $wijzig = fn(int $id, array $w) => medewerkerWijzigReservering($pdo, $id, $w + [
            'datum' => $d3, 'start_uur' => 14, 'uren' => 2, 'baan_nummer' => 3, 'volwassenen' => 4, 'kinderen' => 0, 'snackpakket' => 'geen',
            'kinderpartij' => false, 'vrijgezellenfeest' => false, 'opmerking' => '', 'gast_naam' => 'Zoek Alfa', 'gast_email' => null, 'gast_telefoon' => '0698765432']);
        controleer('DB-30', 'wijzigen van gasten, opties en opmerking lukt', true, $wijzig($idA, ['volwassenen' => 6, 'kinderen' => 2, 'snackpakket' => 'luxe', 'kinderpartij' => true, 'opmerking' => 'Taart mee']));
        $a = $rij($idA);
        controleer('DB-31', 'nieuwe waarden staan in de database', [6, 2, 'luxe', 1, 'Taart mee'], [(int) $a['volwassenen'], (int) $a['kinderen'], $a['snackpakket'], (int) $a['kinderpartij'], $a['opmerking']]);
        controleer('DB-32', '2 x 24 + 8 x luxe 7,50 + 2 kinderen x 6 = 120,00', '120.00', $a['prijs']);
        controleer('DB-33', 'wijzigen naar 3 uur: prijs opnieuw berekend 72,00 en gewijzigd-tijdstip gevuld', ['72.00', true], [$wijzig($idA, ['uren' => 3]) === true ? $rij($idA)['prijs'] : null, $rij($idA)['gewijzigd'] !== null]);
        controleer('DB-34', 'wijzigen naar een tijdstip dat bezet is (baan 3 om 17:00) wordt geweigerd', ['baan'], array_keys((array) $wijzig($idA, ['start_uur' => 15, 'uren' => 3])));
        $a = $rij($idA);
        controleer('DB-35', 'na de weigering is niets veranderd (14:00, 3 uur)', [14, 3], [(int) $a['start_uur'], (int) $a['uren']]);
        controleer('DB-36', 'kleine verschuiving over het eigen oude slot (15-17) is toegestaan', true, $wijzig($idA, ['start_uur' => 15, 'uren' => 2]));
        controleer('DB-37', 'verplaatsen naar een andere baan lukt (baan 5)', [true, 5], [$wijzig($idA, ['start_uur' => 15, 'uren' => 2, 'baan_nummer' => 5]), (int) $rij($idA)['baan_nummer']]);
        controleer('DB-38', 'wijzigen van een geannuleerde reservering wordt geweigerd', ['reservering'], array_keys((array) $wijzig($idB, ['volwassenen' => 2])));
        controleer('DB-39', 'wijzigen van een reservering in het verleden wordt geweigerd', ['reservering'], array_keys((array) $wijzig($idOud, ['datum' => '2020-01-07', 'baan_nummer' => 6, 'volwassenen' => 2])));
        controleer('DB-40', 'wijzigen van een onbekend id wordt geweigerd', ['reservering'], array_keys((array) $wijzig(999999, [])));

        // Zoeken: $vandaag = 2030-01-09 maakt de test onafhankelijk van de echte datum (alles van 2030-01-08 en eerder is "voorbij")
        $zoekRijen = fn(string $zoek, string $vandaag = '2030-01-09') => medewerkerZoekReserveringen($pdo, $zoek, $vandaag);
        $namenVan = fn(string $zoek, string $vandaag = '2030-01-09') => (function ($rijen) { $n = array_column($rijen, 'klantnaam'); sort($n); return $n; })($zoekRijen($zoek, $vandaag));
        controleer('UT-48', 'zoeken op naam "alfa"', ['Zoek Alfa'], $namenVan('alfa'));
        controleer('UT-48', 'zoeken op "zoek" geeft alle drie, ook de geannuleerde', ['Zoek Alfa', 'Zoek Beta', 'Zoek Gamma'], $namenVan('zoek'));
        controleer('DB-41', 'zoeken op een deel van het telefoonnummer', ['Zoek Beta'], $namenVan('0655555'));
        controleer('DB-42', 'telefoon met spaties ("06 98765"), streepjes en +31 vindt hetzelfde nummer', [['Zoek Alfa'], ['Zoek Alfa'], ['Zoek Alfa']],
            [$namenVan('06 98765'), $namenVan('06-9876 5432'), $namenVan('+31 6 98765432')]);
        controleer('DB-43', 'zoeken op e-mailadres (deel)', ['Zoek Beta'], $namenVan('beta@example'));
        controleer('DB-44', 'zoekterm % is geen jokerteken: geen resultaat', [], $namenVan('%'));
        controleer('DB-45', 'zoekterm _ is geen jokerteken: geen resultaat', [], $namenVan('_'));
        controleer('DB-46', "SQL-injectie in zoekterm geeft geen rijen en geen fout", [[], []], [$namenVan("' OR 1=1 --"), $namenVan("x'); DROP TABLE reserveringen; --")]);
        controleer('DB-47', 'zonder zoekterm: alles vanaf vandaag, ook de geannuleerde en latere dagen (12 januari)', ['Piet Test', 'Zoek Alfa', 'Zoek Beta', 'Zoek Gamma'], $namenVan(''));
        controleer('DB-48', 'volgorde: op datum en starttijd (Beta 14:00, Alfa 15:00, Gamma 17:00, daarna 12 januari)', ['Zoek Beta', 'Zoek Alfa', 'Zoek Gamma', 'Piet Test'], array_column($zoekRijen(''), 'klantnaam'));
        controleer('DB-51', 'een voorbije dag (8 januari en eerder) staat niet in de lijst, ook niet bij zoeken', [[], []], [$namenVan('Piet', '2030-01-13'), $namenVan('Oud Gast')]);
        controleer('DB-52', 'de dag zelf telt mee: "vandaag" = 2030-01-12 toont alleen de reservering van die dag', ['Piet Test'], $namenVan('', '2030-01-12'));
        controleer('DB-53', 'de rijen van voorbije dagen blijven in de database', true, (int) $pdo->query("SELECT COUNT(*) FROM reserveringen WHERE datum < '2030-01-09'")->fetchColumn() > 0);
        $z = $zoekRijen('alfa');
        controleer('DB-54', 'lijstrij heeft telefoon, baan en klantnaam', ['0698765432', 5, 'Zoek Alfa'], [$z[0]['telefoon'], (int) $z[0]['baan_nummer'], $z[0]['klantnaam']]);
        // Account: naam, "voornaam achternaam", e-mail en telefoon van het account (de reservering van Anouk staat op 8 januari)
        controleer('DB-55', 'account: zoeken op achternaam, "voornaam achternaam" en account-e-mail', [['Anouk Jansen'], ['Anouk Jansen'], ['Anouk Jansen']],
            [array_values(array_unique($namenVan('jansen', '2030-01-08'))), array_values(array_unique($namenVan('anouk jansen', '2030-01-08'))), array_values(array_unique($namenVan('anouk@example.com', '2030-01-08')))]);
        controleer('DB-56', 'account: telefoon van het account (06 1234) en het afwijkende nummer van de reservering (+31 6 1111 1111)', [true, ['Anouk Jansen']],
            [in_array('Anouk Jansen', $namenVan('06 1234', '2030-01-08'), true), $namenVan('06 1111 1111', '2030-01-08')]);
        // Echte datum: een reservering van gisteren (direct ingevoegd, de validatie weigert het verleden), van vandaag en een geannuleerde van vandaag
        $voegIn = fn(string $naam, string $datum, int $uur, string $status) => $pdo->prepare("INSERT INTO reserveringen (gast_naam, gast_telefoon, baan_id, datum, start_uur, uren, volwassenen, prijs, status) VALUES (?, '0644444444', ?, ?, ?, 1, 2, 24.00, ?)")
            ->execute([$naam, $baanId(6), $datum, $uur, $status]);
        $voegIn('Zzgisteren', date('Y-m-d', strtotime('-1 day')), 10, 'actief');
        $idGisteren = (int) $pdo->lastInsertId();
        $voegIn('Zzvandaag', date('Y-m-d'), 6, 'actief');
        $voegIn('Zzgeannuleerd', date('Y-m-d'), 7, 'geannuleerd');
        $voegIn('Zzmorgen', date('Y-m-d', strtotime('+1 day')), 6, 'actief');
        $echt = fn(string $zoek) => array_column(medewerkerZoekReserveringen($pdo, $zoek, date('Y-m-d')), 'klantnaam');
        controleer('DB-57', 'echte datum: gisteren niet, vandaag (ook als de tijd al voorbij is) en geannuleerd wel, op datum en tijd', ['Zzvandaag', 'Zzgeannuleerd', 'Zzmorgen'], $echt('zz'));
        controleer('DB-58', 'echte datum: alle rijen in de lijst zijn van vandaag of later, ook zonder zoekterm', [true, true],
            [array_reduce(medewerkerZoekReserveringen($pdo, '', date('Y-m-d')), fn($ok, $r) => $ok && $r['datum'] >= date('Y-m-d'), true), in_array('Zzvandaag', $echt(''), true)]);
        controleer('DB-59', 'gisteren zoeken op naam of telefoon vindt niets', [[], []], [$echt('Zzgisteren'), $echt('0644444444') === [] ? [] : array_diff($echt('0644444444'), ['Zzvandaag', 'Zzgeannuleerd', 'Zzmorgen'])]);
        controleer('DB-60', 'de reservering van gisteren is er nog en het detail (medewerkerReserveringOphalen) werkt', ['Zzgisteren', false], [$rij($idGisteren)['klantnaam'], medewerkerMagBewerken($rij($idGisteren))]);
        controleer('DB-49', 'onbekend id geeft null', null, medewerkerReserveringOphalen($pdo, 999999));
        controleer('DB-50', 'detail geeft maker en annuleerder', ['Femke Bakker', 'Femke Bakker'], [$rij($idB)['maker_naam'], $rij($idB)['annuleerder_naam']]);

        // Concept van een nieuwe reservering: validatie met database (ruim vooruit, ver van de testdata; ook voor een medewerker geldt maximaal 6 maanden)
        $cd = date('Y-m-d', strtotime('+7 weeks'));
        $cdw = medewerkerConceptWaarden(['soort' => 'account', 'klant_id' => (string) $anouk, 'datum' => $cd, 'start_uur' => '14', 'uren' => '2',
            'baan' => '3', 'volwassenen' => '2', 'kinderen' => '0', 'snackpakket' => 'geen']);
        $cc = medewerkerValideerConcept($pdo, $cdw);
        controleer('MC-20', 'geldig concept met account: geen fouten, klant gevonden, baan 3 vrij', [[], 'Jansen', true], [$cc['fouten'], $cc['klant']['achternaam'] ?? null, in_array(3, $cc['vrijeNummers'], true)]);
        controleer('MC-21', 'klant die niet bestaat geeft fout bij klant_id', ['klant_id'], array_keys(medewerkerValideerConcept($pdo, ['klant_id' => '999999'] + $cdw)['fouten']));
        controleer('MC-22', 'gast zonder naam geeft fout, ook zonder database-opzoeking', true, isset(medewerkerValideerConcept($pdo, ['soort' => 'gast', 'gast_naam' => ''] + $cdw)['fouten']['gast_naam']));
        $cgast = medewerkerConceptWaarden(['soort' => 'gast', 'gast_naam' => 'Piet Puk', 'gast_telefoon' => '0612345678', 'datum' => $cd, 'start_uur' => '14', 'uren' => '2',
            'baan' => '0', 'volwassenen' => '2', 'kinderen' => '0', 'snackpakket' => 'geen']);
        controleer('MC-23', 'gast met automatische baan: geen fouten, 8 banen vrij', [[], 8], [medewerkerValideerConcept($pdo, $cgast)['fouten'], count(medewerkerValideerConcept($pdo, $cgast)['vrijeNummers'])]);
        $mcId = medewerkerMaakReservering($pdo, medewerkerConceptNaarGegevens($medewerker, $cgast));
        $mcR = medewerkerReserveringMetId($pdo, $mcId);
        controleer('MC-24', 'opgeslagen concept: gast, maker en prijs door server berekend', ['Piet Puk', $medewerker, berekenPrijs($cd, 14, 2)], [$mcR['gast_naam'], (int) $mcR['gemaakt_door'], (float) $mcR['prijs']]);
        $mcBaan = (int) $mcR['baan_nummer'];
        controleer('MC-25', 'gekozen baan is bezet: fout bij baan', ['baan'], array_keys(medewerkerValideerConcept($pdo, ['baan' => (string) $mcBaan] + $cdw)['fouten']));
        for ($i = 0; $i < 7; $i++) {
            medewerkerMaakReservering($pdo, medewerkerConceptNaarGegevens($medewerker, $cgast));
        }
        controleer('MC-26', 'alle banen bezet: automatisch geeft fout bij baan', ['baan'], array_keys(medewerkerValideerConcept($pdo, $cgast)['fouten']));
    } finally {
        $pdo->rollBack();
    }
}

// --- Alleen hekjes: baan zonder hekjes wordt automatisch ---
$hb = [['nummer' => 1, 'hekjes' => 0], ['nummer' => 7, 'hekjes' => 1]];
controleer('MW-90', 'hekjes aan + baan 1 (geen hekjes): wordt automatisch', '0', medewerkerPasBaanAan(['baan' => '1', 'alleen_hekjes' => '1'], $hb)['baan']);
controleer('MW-90', 'hekjes aan + baan 7 (hekjes): blijft 7', '7', medewerkerPasBaanAan(['baan' => '7', 'alleen_hekjes' => '1'], $hb)['baan']);
controleer('MW-90', 'hekjes uit + baan 1: blijft 1', '1', medewerkerPasBaanAan(['baan' => '1', 'alleen_hekjes' => ''], $hb)['baan']);
controleer('MW-90', 'hekjes aan + automatisch: blijft 0', '0', medewerkerPasBaanAan(['baan' => '0', 'alleen_hekjes' => '1'], $hb)['baan']);

printf("\n%d geslaagd, %d mislukt\n", $gelukt, $mislukt);
exit($mislukt === 0 ? 0 : 1);
