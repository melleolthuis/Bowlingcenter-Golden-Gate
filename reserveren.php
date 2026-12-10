<?php
// DEEL: Klant. Nieuwe reservering door de klant zelf (ingelogd). Gebruikt de gedeelde reserveerregels en functies
// uit includes/medewerker_functies.php en het formulierdeel uit includes/medewerker_reservering_formulier.php.
// Verschil met de medewerker: het account is de ingelogde klant, geen baankeuze, geen gast-velden.
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'klant');
require_once __DIR__ . '/includes/medewerker_functies.php';
require_once __DIR__ . '/includes/medewerker_reservering_formulier.php';
require_once __DIR__ . '/includes/klant_functies.php';
$paginaTitel = 'Baan reserveren';
$extraCss = ['css/medewerker.css', 'css/klant.css'];
$extraJs = ['js/medewerker_reservering.js'];   // alleen voor "kinderpartij of vrijgezellenfeest, niet allebei"
$mailConfiguratieBericht = mailConfiguratieMelding(mailInstellingen());
$mailStatus = null;
$mailFoutmelding = null;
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
            $stmt = $pdo->prepare("SELECT status, foutmelding FROM uitgaande_mail WHERE reservering_id = ? AND mail_type = 'bevestiging'");
            $stmt->execute([(int) $r['id']]);
            $mail = $stmt->fetch();
            $mailStatus = is_array($mail) ? $mail['status'] : null;
            $mailFoutmelding = is_array($mail) && is_string($mail['foutmelding']) ? $mail['foutmelding'] : null;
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

// "Terug en aanpassen" vanaf de controlepagina: de eerder ingevulde waarden terugzetten.
if ($klaar === null && !isPost() && getWaarde('aanpassen') === '1') {
    $concept = klantLeesConcept((int) $gebruiker['id']);
    if ($concept !== null) {
        $w = $concept;
    }
}

if ($klaar === null && isPost()) {
    controleerCsrf();
    $w = klantConceptWaarden($_POST);   // alleen bekende velden; baan en prijs komen nooit uit het formulier
    $fouten = klantValideerConcept($pdo, (int) $gebruiker['id'], $w);
    if (!$fouten) {
        klantBewaarConcept((int) $gebruiker['id'], $w);
        stuurDoor('reserveren_controleren.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="container pagina reservering-pagina">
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
        <p class="melding melding-waarschuwing" role="status">Je reservering is opgeslagen, maar de bevestigingsmail kon niet worden verzonden. <?= e(($mailFoutmelding !== null && $mailFoutmelding !== '') ? $mailFoutmelding : ($mailConfiguratieBericht ?? 'Controleer de mailinstellingen of probeer het later opnieuw.')) ?></p>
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
<?php if ($mailConfiguratieBericht !== null) { echo meldingHtml('waarschuwing', $mailConfiguratieBericht); } ?>
<?php if ($fouten) { echo meldingHtml('fout', 'Er klopt iets niet. Kijk bij de rode meldingen hieronder.'); } ?>

    <form class="formulier nieuwe-reservering" method="post" action="reserveren.php" novalidate>
        <?= csrfVeld() ?>
        <fieldset class="res-deel">
            <legend>1. Wanneer en met hoeveel?</legend>
<?php toonReserveringVelden($w, $fouten, $banen, true, false); ?>
        </fieldset>

        <fieldset class="res-deel">
            <legend>2. Bereikbaar op</legend>
<?php toonVeld('klant_telefoon', 'Ander telefoonnummer voor deze reservering (niet verplicht)', 'tel', $w['klant_telefoon'], $fouten, 'maxlength="25" inputmode="tel" autocomplete="tel"'); ?>
        </fieldset>

        <button class="knop knop-primair knop-blok" type="submit">Verder naar controleren</button>
    </form>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
