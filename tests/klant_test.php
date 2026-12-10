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
controleerKlant(
    'klant mag precies 1 uur vooraf wijzigen',
    klantMagReserveringWijzigen($reservering, strtotime('2030-01-08 11:00:00'))
);
controleerKlant(
    'klant mag niet binnen 1 uur wijzigen',
    !klantMagReserveringWijzigen($reservering, strtotime('2030-01-08 11:00:01'))
);
controleerKlant('klant mag precies 1 uur vooraf annuleren', klantMagReserveringAnnuleren($reservering, strtotime('2030-01-08 11:00:00')));
controleerKlant('klant mag niet binnen 1 uur annuleren', !klantMagReserveringAnnuleren($reservering, strtotime('2030-01-08 11:00:01')));
$reservering['start_uur'] = 11;
controleerKlant('klant mag niet binnen 1 uur wijzigen', !klantMagReserveringWijzigen($reservering, strtotime('2030-01-08 10:00:01')));
$reservering['status'] = 'geannuleerd';
controleerKlant('geannuleerde reservering kan niet meer worden gewijzigd', !klantMagReserveringWijzigen($reservering, $nu));
controleerKlant('geannuleerde reservering kan niet meer worden geannuleerd', !klantMagReserveringAnnuleren($reservering, $nu));

$mailReservering = [
    'id' => 42, 'datum' => '2030-01-12', 'start_uur' => 17, 'uren' => 2, 'baan_nummer' => 3,
];
$mailTekst = klantAnnuleringTekst('Piet', $mailReservering);
$mailHtml = klantAnnuleringHtml('<Piet>', $mailReservering);
controleerKlant(
    'annuleringsmail bevat reserveringsgegevens en bevestiging',
    str_contains($mailTekst, '#42')
        && str_contains($mailTekst, '12-01-2030')
        && str_contains($mailTekst, '17:00 tot 19:00')
        && str_contains($mailTekst, 'Bowlingbaan: 3')
        && str_contains($mailTekst, 'is geannuleerd')
);
controleerKlant(
    'HTML-annuleringsmail gebruikt huisstijl en escaped klantnaam',
    str_contains($mailHtml, 'Je reservering is geannuleerd')
        && str_contains($mailHtml, 'cid:golden-gate-logo')
        && str_contains($mailHtml, 'background:#CE0930')
        && str_contains($mailHtml, '&lt;Piet&gt;')
);
$wijzigMailReservering = [
    'id' => 43, 'datum' => '2030-01-12', 'start_uur' => 17, 'uren' => 2, 'baan_nummer' => 3,
    'volwassenen' => 2, 'kinderen' => 1, 'snackpakket' => 'basis',
    'kinderpartij' => false, 'vrijgezellenfeest' => false, 'prijs' => 61.5,
];
$wijzigMailTekst = klantWijzigingTekst('Piet', $wijzigMailReservering);
$wijzigMailHtml = klantWijzigingHtml('<Piet>', $wijzigMailReservering);
controleerKlant(
    'wijzigingsmail bevat bijgewerkte gegevens, prijs en hetzelfde reserveringsnummer',
    str_contains($wijzigMailTekst, '#43')
        && str_contains($wijzigMailTekst, '12-01-2030')
        && str_contains($wijzigMailTekst, '17:00 tot 19:00')
        && str_contains($wijzigMailTekst, 'Bowlingbaan: 3')
        && str_contains($wijzigMailTekst, 'Snackpakket basis')
        && str_contains($wijzigMailTekst, '€ 61,50')
        && str_contains($wijzigMailTekst, 'reserveringsnummer blijft hetzelfde')
);
controleerKlant(
    'HTML-wijzigingsmail gebruikt Golden Gate-huisstijl en escaped klantnaam',
    str_contains($wijzigMailHtml, 'Je reservering is gewijzigd')
        && str_contains($wijzigMailHtml, 'cid:golden-gate-logo')
        && str_contains($wijzigMailHtml, 'background:#CE0930')
        && str_contains($wijzigMailHtml, '&lt;Piet&gt;')
);
$kaartReservering = [
    'id' => 42, 'status' => 'actief', 'datum' => date('Y-m-d', strtotime('+2 days')),
    'start_uur' => 15, 'uren' => 1, 'baan_nummer' => 3, 'volwassenen' => 2, 'kinderen' => 0,
    'snackpakket' => 'geen', 'kinderpartij' => false, 'vrijgezellenfeest' => false, 'prijs' => 24,
];
ob_start();
klantToonReservering($kaartReservering);
$kaartHtml = (string) ob_get_clean();
controleerKlant(
    'beheeractie opent reserveringsdialoog via toegankelijke trigger',
    str_contains($kaartHtml, 'href="mijn_reserveringen.php?beheer=42"')
        && str_contains($kaartHtml, 'data-klant-beheer')
        && str_contains($kaartHtml, 'aria-haspopup="dialog"')
        && str_contains($kaartHtml, '>Reservering beheren</a>')
        && str_contains($kaartHtml, 'Je kunt deze reservering nog wijzigen of annuleren tot')
);
$kaartReservering['datum'] = '2030-01-08';
$kaartReservering['start_uur'] = 10;
ob_start();
klantToonReservering($kaartReservering, strtotime('2030-01-08 09:00:00'));
$kaartHtml = (string) ob_get_clean();
controleerKlant(
    'precies 1 uur vooraf zijn wijzigen en annuleren beide toegestaan',
    str_contains($kaartHtml, 'data-wijzigen-toegestaan="1"')
        && str_contains($kaartHtml, 'Je kunt deze reservering nog wijzigen of annuleren tot')
);
ob_start();
klantToonReservering($kaartReservering, strtotime('2030-01-08 09:00:01'));
$kaartHtml = (string) ob_get_clean();
controleerKlant(
    'binnen 1 uur zijn beide acties verborgen en staat de juiste termijnmelding',
    !str_contains($kaartHtml, 'data-klant-beheer')
        && str_contains($kaartHtml, 'Je reservering begint binnen één uur. Je kunt deze daarom niet meer wijzigen of annuleren.')
);
$annuleringHtml = '';
ob_start();
klantToonGeannuleerdeReservering($kaartReservering + ['geannuleerd_op' => '2030-01-07 12:00:00']);
$annuleringHtml = (string) ob_get_clean();
controleerKlant(
    'annuleringsarchief toont compacte regel met datum en annuleertijd',
    str_contains($annuleringHtml, 'klant-annulering-regel')
        && str_contains($annuleringHtml, '08-01-2030')
        && str_contains($annuleringHtml, 'Geannuleerd op 07-01-2030 12:00')
);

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
            $eigenReserveringPreview = klantWijzigReserveringControleren($pdo, $id, $klantId, [
                'datum' => $datum,
                'start_uur' => '14',
                'uren' => '1',
                'baan' => (string) $baan['nummer'],
                'volwassenen' => '2',
                'kinderen' => '0',
                'snackpakket' => 'geen',
                'kinderpartij' => '',
                'vrijgezellenfeest' => '',
                'opmerking' => '',
            ]);
            controleerKlant(
                'wijzigingscontrole sluit eigen reservering uit bij baanbeschikbaarheid',
                ($eigenReserveringPreview['fouten'] ?? ['reservering' => 'missing']) === []
            );
            $anderResultaat = klantWijzigReservering($pdo, $id, $andereKlantId, $invoer);
            controleerKlant('andere klant kan reservering niet wijzigen', is_array($anderResultaat));
            $ongeldigeWijziging = klantWijzigReservering(
                $pdo,
                $id,
                $klantId,
                array_replace($invoer, ['datum' => 'not-a-date'])
            );
            $naOngeldigeWijziging = klantReserveringOphalen($pdo, $id, $klantId);
            controleerKlant(
                'ongeldige wijziging bewaart de oorspronkelijke reservering',
                is_array($ongeldigeWijziging)
                    && $naOngeldigeWijziging !== null
                    && $naOngeldigeWijziging['datum'] === $datum
                    && (int) $naOngeldigeWijziging['start_uur'] === 14
            );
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
            $startTijd = strtotime($invoer['datum'] . ' 15:00:00');
            $teLaat = klantAnnuleerReservering($pdo, $id, $klantId, $startTijd - 3599);
            $naTeLatePoging = klantReserveringOphalen($pdo, $id, $klantId);
            controleerKlant(
                'annuleren binnen 1 uur wordt server-side geweigerd',
                is_array($teLaat) && $naTeLatePoging !== null && $naTeLatePoging['status'] === 'actief'
            );
            $annulering = klantAnnuleerReservering($pdo, $id, $klantId, $startTijd - 3600);
            $naAnnuleren = klantReserveringOphalen($pdo, $id, $klantId);
            controleerKlant('eigen reservering annuleren lukt precies 1 uur vooraf', $annulering === true);
            controleerKlant(
                'annuleren bewaart de reservering en zet status',
                $naAnnuleren !== null && $naAnnuleren['status'] === 'geannuleerd'
            );
            controleerKlant(
                'geannuleerde baan is opnieuw beschikbaar',
                in_array(
                    (int) $baan['nummer'],
                    array_column(medewerkerBeschikbareBanen($pdo, $invoer['datum'], 15, 1), 'nummer'),
                    true
                )
            );

            $mailInsert = $pdo->prepare(
                "INSERT INTO uitgaande_mail (reservering_id, mail_type, aan, onderwerp, tekst, status)
                 VALUES (?, ?, ?, ?, ?, 'opgeslagen')"
            );
            $mailInsert->execute([$id, 'bevestiging', 'anouk@example.com', 'Reserveringsbevestiging', 'Test']);
            $mailInsert->execute([$id, 'annulering', 'anouk@example.com', 'Annuleringsbevestiging', 'Test']);
            $mailCount = $pdo->prepare('SELECT COUNT(*) FROM uitgaande_mail WHERE reservering_id = ?');
            $mailCount->execute([$id]);
            $aantalMailTypes = (int) $mailCount->fetchColumn();
            controleerKlant('bevestiging en annulering hebben aparte mailregistraties', $aantalMailTypes === 2);

            $dubbeleAnnuleringGeblokkeerd = false;
            try {
                $mailInsert->execute([$id, 'annulering', 'anouk@example.com', 'Dubbel', 'Test']);
            } catch (PDOException) {
                $dubbeleAnnuleringGeblokkeerd = true;
            }
            controleerKlant('unieke mailregistratie blokkeert dubbele annulering', $dubbeleAnnuleringGeblokkeerd);

            $wijzigMail = $pdo->prepare(
                "INSERT INTO uitgaande_mail (reservering_id, mail_type, mail_sleutel, aan, onderwerp, tekst, status)
                 VALUES (?, 'wijziging', ?, ?, ?, ?, 'opgeslagen')"
            );
            $wijzigMail->execute([$id, str_repeat('a', 32), 'anouk@example.com', 'Wijziging 1', 'Test']);
            $wijzigMail->execute([$id, str_repeat('b', 32), 'anouk@example.com', 'Wijziging 2', 'Test']);
            $meerdereWijzigingen = $pdo->prepare(
                "SELECT COUNT(*) FROM uitgaande_mail WHERE reservering_id = ? AND mail_type = 'wijziging'"
            );
            $meerdereWijzigingen->execute([$id]);
            controleerKlant('afzonderlijke wijzigingsmomenten krijgen eigen mailregistratie', (int) $meerdereWijzigingen->fetchColumn() === 2);
            $dubbeleWijzigingGeblokkeerd = false;
            try {
                $wijzigMail->execute([$id, str_repeat('a', 32), 'anouk@example.com', 'Dubbel', 'Test']);
            } catch (PDOException) {
                $dubbeleWijzigingGeblokkeerd = true;
            }
            controleerKlant('unieke wijzigingssleutel blokkeert dubbele wijzigingsmail', $dubbeleWijzigingGeblokkeerd);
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
