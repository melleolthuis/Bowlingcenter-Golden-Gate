<?php
// DEEL: Klant. Nieuwe reservering door de klant zelf (ingelogd). Gebruikt de gedeelde reserveerregels en functies
// uit includes/medewerker_functies.php en het formulierdeel uit includes/medewerker_reservering_formulier.php.
// Verschil met de medewerker: het account is de ingelogde klant, geen baankeuze, geen gast-velden.
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'klant');
require_once __DIR__ . '/includes/medewerker_functies.php';
require_once __DIR__ . '/includes/medewerker_reservering_formulier.php';
$paginaTitel = 'Baan reserveren';
$extraCss = ['css/medewerker.css'];
$extraJs = ['js/medewerker_reservering.js'];   // alleen voor "kinderpartij of vrijgezellenfeest, niet allebei"
$mailStatus = null;
$mailStatusBekend = false;

$banen = medewerkerAlleBanen($pdo);
$klant = medewerkerKlantMetId($pdo, (int) $gebruiker['id']);   // eigen gegevens uit de database
$vandaag = date('Y-m-d');

// Na het opslaan: bevestigingspagina. Alleen de eigen reservering is te zien.
$klaar = null;
if (getWaarde('klaar') !== '') {
    $r = medewerkerReserveringMetId($pdo, (int) getWaarde('klaar'));
    if ($r !== null && (int) $r['klant_id'] === (int) $gebruiker['id']) {
        $klaar = $r;
        try {
            $stmt = $pdo->prepare('SELECT status FROM uitgaande_mail WHERE reservering_id = ?');
            $stmt->execute([(int) $r['id']]);
            $status = $stmt->fetchColumn();
            $mailStatus = is_string($status) ? $status : null;
            $mailStatusBekend = true;
        } catch (PDOException) {
            error_log('E-mailstatus van reservering kon niet worden opgehaald.');
        }
    }
}

$mailOpnieuwVersturen = $klaar !== null && isPost() && postWaarde('actie') === 'mail_opnieuw';
if ($mailOpnieuwVersturen) {
    controleerCsrf();
    if ($mailStatus !== 'verzonden' && $mailStatus !== 'verzenden' && $klant !== null) {
        try {
            $naam = $klant['voornaam'] . ' ' . $klant['achternaam'];
            verstuurMail(
                $pdo,
                $klant['email'],
                'Bevestiging van je reservering',
                medewerkerBevestigingsTekst($naam, $klaar),
                (int) $klaar['id'],
                medewerkerBevestigingsHtml($naam, $klaar)
            );
        } catch (Throwable) {
            error_log('Opnieuw versturen van reserveringsbevestiging is mislukt.');
        }
    }
    stuurDoor('reserveren.php?klaar=' . (int) $klaar['id']);
}

$w = [
    'klant_telefoon' => '',
    'datum' => medewerkerGeldigeDatum(getWaarde('datum')) ? getWaarde('datum') : $vandaag,
    'start_uur' => (string) max(OPEN_UUR, min(23, (int) getWaarde('uur'))),
    'uren' => '1',
    'baan' => '0',   // de klant kiest geen baan: het systeem zoekt een vrije
    'alleen_hekjes' => '', 'volwassenen' => '2', 'kinderen' => '0', 'snackpakket' => 'geen',
    'kinderpartij' => '', 'vrijgezellenfeest' => '', 'opmerking' => '',
];
$fouten = [];
$waarschuwingen = [];
$samenvatting = null;

if ($klaar === null && isPost()) {
    controleerCsrf();
    foreach (array_keys($w) as $veld) {
        $w[$veld] = postWaarde($veld);
    }
    $w['baan'] = '0';   // nooit een baan uit het formulier overnemen
    $actie = postWaarde('actie') === 'opslaan' ? 'opslaan' : 'controleren';

    $fouten = medewerkerValideerContact('account', ['klant_id' => (string) $gebruiker['id'], 'klant_telefoon' => $w['klant_telefoon']])
        + medewerkerValideerReservering($w);

    if (!$fouten) {
        $start = (int) $w['start_uur'];
        $uren = (int) $w['uren'];
        $alleenHekjes = $w['alleen_hekjes'] === '1';
        $vrijeBanen = medewerkerBeschikbareBanen($pdo, $w['datum'], $start, $uren, $alleenHekjes);
        if (!$vrijeBanen) {
            $fouten['starttijd'] = 'Op dit tijdstip is geen baan meer vrij. Kies een andere tijd of dag.';
        }
        if (!$fouten && (int) $w['kinderen'] > 0) {
            $waarschuwingen[] = 'Er spelen kinderen mee: we zetten jullie zo mogelijk op een baan met hekjes.';
        }
        if (!$fouten && $actie === 'controleren') {
            $samenvatting = true;
        }
    }

    if (!$fouten && $actie === 'opslaan') {
        $gegevens = medewerkerContactGegevens('account', ['klant_id' => (string) $gebruiker['id'], 'klant_telefoon' => $w['klant_telefoon']]) + [
            'baan_nummer' => 0, 'alleen_hekjes' => $w['alleen_hekjes'] === '1',
            'datum' => $w['datum'], 'start_uur' => (int) $w['start_uur'], 'uren' => (int) $w['uren'],
            'volwassenen' => (int) $w['volwassenen'], 'kinderen' => (int) $w['kinderen'],
            'snackpakket' => $w['snackpakket'], 'kinderpartij' => $w['kinderpartij'] === '1',
            'vrijgezellenfeest' => $w['vrijgezellenfeest'] === '1', 'opmerking' => $w['opmerking'],
            'gemaakt_door' => (int) $gebruiker['id'],
        ];
        try {
            $nieuwId = medewerkerMaakReservering($pdo, $gegevens);
        } catch (BaanBezetException $e) {
            $fouten['starttijd'] = 'Net voordat je bevestigde is de laatste baan op dit tijdstip bezet geraakt. Kies een andere tijd.';
            $nieuwId = null;
        }
        if ($nieuwId !== null) {
            $r = medewerkerReserveringMetId($pdo, $nieuwId);
            try {
                $mailVerzonden = verstuurMail($pdo, $klant['email'], 'Bevestiging van je reservering',
                    medewerkerBevestigingsTekst($klant['voornaam'] . ' ' . $klant['achternaam'], $r),
                    $nieuwId,
                    medewerkerBevestigingsHtml($klant['voornaam'] . ' ' . $klant['achternaam'], $r));
            } catch (Throwable) {
                error_log('Bevestigingsmail kon niet worden verwerkt.');
            }
            stuurDoor('reserveren.php?klaar=' . $nieuwId);
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
<?php if ($klaar !== null): $tot = $klaar['start_uur'] + $klaar['uren']; ?>
    <h1>Gelukt, je baan is gereserveerd</h1>
    <section class="samenvatting res-samenvatting" aria-label="Je reservering">
        <p class="samenvatting-regel"><span>Dag</span> <strong><?= e(dagNaam($klaar['datum'])) ?> <?= e(formatDatum($klaar['datum'])) ?></strong></p>
        <p class="samenvatting-regel"><span>Tijd</span> <strong><?= e(formatTijd((int) $klaar['start_uur'])) ?> tot <?= e(formatTijd((int) $tot)) ?></strong></p>
        <p class="samenvatting-regel"><span>Baan</span> <strong>Baan <?= e($klaar['baan_nummer']) ?></strong></p>
        <p class="samenvatting-regel"><span>Gasten</span> <strong><?= e($klaar['volwassenen']) ?> volw., <?= e($klaar['kinderen']) ?> kind.</strong></p>
        <p class="samenvatting-regel samenvatting-totaal"><span>Totaalprijs</span> <strong><?= e(formatEuro((float) $klaar['prijs'])) ?></strong></p>
    </section>
    <?php if ($mailStatus === 'verzonden'): ?>
        <p class="melding melding-succes" role="status">De bevestiging is per e-mail verzonden.</p>
    <?php elseif ($mailStatus === 'mislukt'): ?>
        <p class="melding melding-waarschuwing" role="status">Je reservering is opgeslagen, maar de bevestigingsmail kon niet worden verzonden. Neem contact met ons op als je vragen hebt.</p>
    <?php elseif ($mailStatus === 'verzenden' || $mailStatus === 'opgeslagen'): ?>
        <p class="melding melding-info" role="status">De reservering is opgeslagen. De e-mailstatus is nog niet definitief.</p>
    <?php elseif (!$mailStatusBekend): ?>
        <p class="melding melding-waarschuwing" role="status">De reservering is opgeslagen, maar de e-mailstatus kon niet worden opgehaald.</p>
    <?php else: ?>
        <p class="melding melding-waarschuwing" role="status">Er is nog geen e-mailstatus voor deze reservering opgeslagen.</p>
    <?php endif; ?>
    <?php if ($mailStatusBekend && $mailStatus !== 'verzonden' && $mailStatus !== 'verzenden'): ?>
        <form method="post" action="reserveren.php?klaar=<?= e($klaar['id']) ?>">
            <?= csrfVeld() ?>
            <input type="hidden" name="actie" value="mail_opnieuw">
            <button class="knop knop-secundair" type="submit">
                <?= $mailStatus === 'mislukt' ? 'Bevestigingsmail opnieuw versturen' : 'Bevestigingsmail versturen' ?>
            </button>
        </form>
    <?php endif; ?>
    <p class="knoppenrij">
        <a class="knop knop-primair" href="mijn_reserveringen.php">Mijn reserveringen</a>
        <a class="knop knop-secundair" href="reserveren.php">Nog een baan reserveren</a>
    </p>
<?php else: ?>
    <h1>Baan reserveren</h1>
    <p class="hulp">Kies een dag en tijd. Wij zoeken een vrije baan voor je.</p>
<?php if ($fouten) { echo meldingHtml('fout', 'Er klopt iets niet. Kijk bij de rode meldingen hieronder.'); } ?>
<?php foreach ($waarschuwingen as $tekst) { echo meldingHtml('waarschuwing', $tekst); } ?>

    <form class="formulier nieuwe-reservering" method="post" action="reserveren.php" novalidate>
        <?= csrfVeld() ?>
        <fieldset class="res-deel">
            <legend>1. Wanneer en met hoeveel?</legend>
<?php toonReserveringVelden($w, $fouten, $banen, true, false); ?>
        </fieldset>

        <fieldset class="res-deel">
            <legend>2. Bereikbaar op</legend>
            <p class="hulp">We bellen of mailen je op de gegevens van je account.</p>
<?php toonVeld('klant_telefoon', 'Ander telefoonnummer voor deze reservering (niet verplicht)', 'tel', $w['klant_telefoon'], $fouten, 'maxlength="25" inputmode="tel" autocomplete="tel"'); ?>
        </fieldset>

        <fieldset class="res-deel">
            <legend>3. Controleren</legend>
            <button class="knop knop-secundair knop-blok" type="submit" name="actie" value="controleren">Controleren en prijs tonen</button>
<?php if ($samenvatting !== null): $start = (int) $w['start_uur']; $uren = (int) $w['uren']; ?>
            <section class="samenvatting res-samenvatting" aria-label="Samenvatting van je reservering">
                <p class="samenvatting-regel"><span>Dag</span> <strong><?= e(dagNaam($w['datum'])) ?> <?= e(formatDatum($w['datum'])) ?></strong></p>
                <p class="samenvatting-regel"><span>Tijd</span> <strong><?= e(formatTijd($start)) ?> tot <?= e(formatTijd($start + $uren)) ?></strong></p>
                <p class="samenvatting-regel"><span>Gasten</span> <strong><?= e($w['volwassenen']) ?> volw., <?= e($w['kinderen']) ?> kind.</strong></p>
                <p class="samenvatting-regel"><span>Snackpakket</span> <strong><?= e(SNACKPAKKETTEN[$w['snackpakket']]) ?></strong></p>
<?php for ($u = $start; $u < $start + $uren; $u++): ?>
                <p class="samenvatting-regel"><span>Tarief <?= e(formatTijd($u)) ?> tot <?= e(formatTijd($u + 1)) ?></span> <strong><?= e(formatEuro(tariefVoorUur($w['datum'], $u))) ?></strong></p>
<?php endfor; ?>
                <p class="samenvatting-regel samenvatting-totaal"><span>Totaalprijs</span> <strong><?= e(formatEuro(berekenPrijs($w['datum'], $start, $uren))) ?></strong></p>
<?php if (heeftMagicBowlen($w['datum'], $start, $uren)): ?>
                <p class="res-magic">Let op: vanaf 22:00 is het magic bowlen.</p>
<?php endif; ?>
                <button class="knop knop-geel knop-blok" type="submit" name="actie" value="opslaan">Bevestigen en reserveren</button>
            </section>
<?php endif; ?>
        </fieldset>
    </form>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
