<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/regels.php';
require __DIR__ . '/../includes/functies.php';
require __DIR__ . '/../includes/medewerker_functies.php';
require __DIR__ . '/../includes/klant_functies.php';

$gelukt = 0;
$mislukt = 0;

function controleerKlant(string $naam, bool $geslaagd): void
{
    global $gelukt, $mislukt;
    $geslaagd ? $gelukt++ : $mislukt++;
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

printf("\n%d geslaagd, %d mislukt\n", $gelukt, $mislukt);
exit($mislukt === 0 ? 0 : 1);
