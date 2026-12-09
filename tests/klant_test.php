<?php
// Unittests voor includes/klant_functies.php. Starten: php tests/klant_test.php
// De database-tests draaien in transacties die aan het einde worden teruggedraaid.
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/regels.php';
require __DIR__ . '/../includes/functies.php';
require __DIR__ . '/../includes/medewerker_functies.php';
require __DIR__ . '/../includes/klant_functies.php';

$klantGelukt = 0;
$klantMislukt = 0;

function controleerKlant(string $naam, bool $geslaagd): void
{
    global $klantGelukt, $klantMislukt;
    $geslaagd ? $klantGelukt++ : $klantMislukt++;
    echo ($geslaagd ? 'OK   ' : 'FOUT ') . $naam . "\n";
}

$nu = strtotime('2030-01-07 12:00:00');
$reservering = ['status' => 'actief', 'datum' => '2030-01-08', 'start_uur' => 12];
controleerKlant('klant mag precies 24 uur vooraf wijzigen', klantMagReserveringBeheren($reservering, $nu));
$reservering['start_uur'] = 11;
controleerKlant('klant mag niet binnen 24 uur wijzigen', !klantMagReserveringBeheren($reservering, $nu));
$reservering['status'] = 'geannuleerd';
controleerKlant('geannuleerde reservering kan niet meer worden beheerd', !klantMagReserveringBeheren($reservering, $nu));

try {
    $pdo = new PDO('mysql:host=localhost;dbname=bowling;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException) {
    $pdo = null;
    echo "Database-tests overgeslagen: geen databaseverbinding.\n";
}

if ($pdo !== null) {
    $pdo->beginTransaction();
    try {
        $klantId = (int) $pdo->query("SELECT id FROM gebruikers WHERE email = 'anouk@example.com'")->fetchColumn();
        $andereKlantId = (int) $pdo->query("SELECT id FROM gebruikers WHERE email = 'kees@example.com'")->fetchColumn();
        $datum = date('Y-m-d', strtotime('+30 days'));
        $vrijeBanen = medewerkerBeschikbareBanen($pdo, $datum, 14, 1);
        $baan = $vrijeBanen[0] ?? null;

        if ($klantId < 1 || $andereKlantId < 1 || $baan === null) {
            controleerKlant('database bevat klantaccounts en een vrije baan voor de test', false);
        } else {
            $gegevens = [
                'klant_id' => $klantId,
                'gast_naam' => null,
                'gast_email' => null,
                'gast_telefoon' => null,
                'baan_nummer' => (int) $baan['nummer'],
                'alleen_hekjes' => false,
                'datum' => $datum,
                'start_uur' => 14,
                'uren' => 1,
                'volwassenen' => 2,
                'kinderen' => 0,
                'snackpakket' => 'geen',
                'kinderpartij' => false,
                'vrijgezellenfeest' => false,
                'opmerking' => '',
                'gemaakt_door' => $klantId,
            ];
            $id = medewerkerMaakReservering($pdo, $gegevens);
            controleerKlant('klant ziet eigen reservering', in_array($id, array_column(klantReserveringen($pdo, $klantId), 'id')));
            controleerKlant('andere klant kan reservering niet ophalen', klantReserveringOphalen($pdo, $id, $andereKlantId) === null);

            $invoer = [
                'datum' => date('Y-m-d', strtotime('+31 days')),
                'start_uur' => '15',
                'uren' => '1',
                'baan' => (string) $baan['nummer'],
                'volwassenen' => '3',
                'kinderen' => '0',
                'snackpakket' => 'luxe',
                'kinderpartij' => '',
                'vrijgezellenfeest' => '',
                'opmerking' => 'Aangepast door klant',
            ];
            $anderResultaat = klantWijzigReservering($pdo, $id, $andereKlantId, $invoer);
            controleerKlant('andere klant kan reservering niet wijzigen', is_array($anderResultaat));
            $eigenResultaat = klantWijzigReservering($pdo, $id, $klantId, $invoer);
            $gewijzigd = klantReserveringOphalen($pdo, $id, $klantId);
            controleerKlant('eigen reservering wijzigen lukt', $eigenResultaat === true);
            controleerKlant(
                'wijziging bewaart opties en herberekent de prijs',
                $gewijzigd['snackpakket'] === 'luxe'
                    && $gewijzigd['opmerking'] === 'Aangepast door klant'
                    && (float) $gewijzigd['prijs'] === berekenPrijs($invoer['datum'], 15, 1)
            );

            $annuleringDoorAnder = klantAnnuleerReservering($pdo, $id, $andereKlantId);
            controleerKlant('andere klant kan reservering niet annuleren', is_array($annuleringDoorAnder));
            $annulering = klantAnnuleerReservering($pdo, $id, $klantId);
            $naAnnuleren = klantReserveringOphalen($pdo, $id, $klantId);
            controleerKlant('eigen reservering annuleren lukt', $annulering === true);
            controleerKlant(
                'annuleren bewaart de reservering en zet status',
                $naAnnuleren !== null && $naAnnuleren['status'] === 'geannuleerd'
            );
        }
    } finally {
        $pdo->rollBack();
    }
}
printf("\nKlantbeheer: %d geslaagd, %d mislukt\n", $klantGelukt, $klantMislukt);

$gelukt = 0; $mislukt = 0;
function controleer(string $id, string $omschrijving, $verwacht, $werkelijk): void
{
    global $gelukt, $mislukt;
    $ok = $verwacht === $werkelijk;
    $ok ? $gelukt++ : $mislukt++;
    printf("%-4s %-7s %s%s\n", $ok ? 'OK' : 'FOUT', $id, $omschrijving,
        $ok ? '' : ' (verwacht ' . var_export($verwacht, true) . ', kreeg ' . var_export($werkelijk, true) . ')');
}

$_SESSION = [];   // de sessiefuncties werken op $_SESSION; in de test is dat gewoon een array
$za = '2030-01-12';
$invoer = ['datum' => $za, 'start_uur' => ' 14 ', 'uren' => '2', 'volwassenen' => '2', 'kinderen' => '1', 'snackpakket' => 'geen',
    'klant_telefoon' => '', 'baan' => '5', 'prijs' => '1', 'actie' => 'x'];

// --- Deel 1: zonder database ---
$w = klantConceptWaarden($invoer);
controleer('KL-01', 'concept bevat alleen bekende velden, geen prijs of actie', false, isset($w['prijs']) || isset($w['actie']));
controleer('KL-02', 'baan is altijd automatisch (0), ook als het formulier 5 stuurt', '0', $w['baan']);
controleer('KL-03', 'waarden worden getrimd', '14', $w['start_uur']);
controleer('KL-04', 'ontbrekende velden worden lege tekst', '', $w['opmerking']);
$g = klantConceptNaarGegevens(7, $w);
controleer('KL-05', 'gegevens: klant, baan automatisch en maker', [7, 0, 7], [$g['klant_id'], $g['baan_nummer'], $g['gemaakt_door']]);
controleer('KL-06', 'gegevens: getallen zijn int, hekjes/feest zijn bool', [14, 2, 1, false, false], [$g['start_uur'], $g['uren'], $g['kinderen'], $g['alleen_hekjes'], $g['kinderpartij']]);
controleer('KL-07', 'gegevens: leeg telefoonnummer wordt null', null, $g['gast_telefoon']);
controleer('KL-08', 'gegevens: kinderpartij 1 wordt true', true, klantConceptNaarGegevens(7, klantConceptWaarden($invoer + ['kinderpartij' => '1']))['kinderpartij']);

klantBewaarConcept(7, $invoer);
controleer('KL-09', 'bewaren en teruglezen', $w, klantLeesConcept(7));
controleer('KL-10', 'concept van een andere klant is niet te lezen', null, klantLeesConcept(8));
controleer('KL-11', 'neem geeft het concept', $w, klantNeemConcept(7));
controleer('KL-12', 'na nemen is het concept weg (dubbele klik vindt niets)', null, klantNeemConcept(7));
$_SESSION['klant_concept'] = 'rommel';
controleer('KL-13', 'kapot concept in sessie geeft null', null, klantLeesConcept(7));
klantWisConcept();
controleer('KL-14', 'wissen haalt het concept weg', false, isset($_SESSION['klant_concept']));

klantOnthoudKlaar(7, 99);
$nu = time();
controleer('KL-15', 'recente reservering wordt teruggegeven', 99, klantRecenteKlaar(7, $nu));
controleer('KL-16', 'na 31 seconden niet meer', null, klantRecenteKlaar(7, $nu + 31));
controleer('KL-17', 'andere klant krijgt hem niet', null, klantRecenteKlaar(8, $nu));

// --- Deel 2: met database ---
try {
    $pdo = new PDO('mysql:host=localhost;dbname=bowling;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    $pdo = null;
}
if ($pdo === null) {
    echo "\nDatabase niet bereikbaar: databasetests overgeslagen.\n";
} else {
    $pdo->beginTransaction();
    try {
        $klantId = (int) $pdo->query("SELECT id FROM gebruikers WHERE email = 'anouk@example.com'")->fetchColumn();
        // Klanten mogen maar 6 maanden vooruit: voor de validatie een datum relatief aan vandaag (tijdslot 5 weken verder, ver van de seeddata)
        $za = date('Y-m-d', strtotime('+5 weeks'));
        $invoer['datum'] = $za;
        $w = klantConceptWaarden($invoer);
        controleer('KL-20', 'geldig concept op lege dag: geen fouten', [], klantValideerConcept($pdo, $klantId, $w));
        controleer('KL-21', 'ongeldig aantal uren geeft fout', true, isset(klantValideerConcept($pdo, $klantId, ['uren' => '0'] + $w)['uren']));

        $id = medewerkerMaakReservering($pdo, klantConceptNaarGegevens($klantId, $w));
        $r = medewerkerReserveringMetId($pdo, $id);
        controleer('KL-22', 'reservering van klant, prijs door server berekend', [$klantId, berekenPrijs($za, 14, 2)], [(int) $r['klant_id'], (float) $r['prijs']]);
        controleer('KL-23', 'kind erbij: hekjesbaan (7 of 8)', true, in_array((int) $r['baan_nummer'], [7, 8], true));

        // Alle banen vol op een ander tijdstip: dan geeft de validatie een starttijd-fout
        $w2 = $w; $w2['start_uur'] = '18'; $w2['uren'] = '1'; $w2['kinderen'] = '0';
        for ($i = 0; $i < 8; $i++) {
            medewerkerMaakReservering($pdo, klantConceptNaarGegevens($klantId, $w2));
        }
        controleer('KL-24', 'alle banen bezet: fout bij starttijd', true, isset(klantValideerConcept($pdo, $klantId, $w2)['starttijd']));
        $bezet = false;
        try {
            medewerkerMaakReservering($pdo, klantConceptNaarGegevens($klantId, $w2));
        } catch (BaanBezetException $e) {
            $bezet = true;
        }
        controleer('KL-25', 'negende reservering geeft BaanBezetException', true, $bezet);
    } finally {
        $pdo->rollBack();
    }
}

printf("\n%d geslaagd, %d mislukt\n", $gelukt, $mislukt);
exit($mislukt === 0 ? 0 : 1);
