<?php
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'klant');
require_once __DIR__ . '/includes/medewerker_functies.php';
require_once __DIR__ . '/includes/medewerker_reservering_formulier.php';
require_once __DIR__ . '/includes/klant_functies.php';

$klantId = (int) $gebruiker['id'];
$paginaTitel = 'Mijn reserveringen';
$extraCss = ['css/klant.css'];
$fouten = [];
$wijzigId = null;
$annuleerId = null;
$wijzigWaarden = null;

if (isPost()) {
    controleerCsrf();
    $actie = postWaarde('actie');
    $id = filter_var(postWaarde('id'), FILTER_VALIDATE_INT);

    if ($id === false || $id < 1) {
        $fouten['reservering'] = 'Deze reservering is niet gevonden.';
    } elseif ($actie === 'annuleren') {
        $resultaat = klantAnnuleerReservering($pdo, $id, $klantId);
        if ($resultaat === true) {
            zetMelding('succes', 'Je reservering is geannuleerd.');
            stuurDoor('mijn_reserveringen.php');
        }
        $fouten = $resultaat;
        $annuleerId = $id;
    } elseif ($actie === 'wijzigen') {
        $wijzigId = $id;
        $wijzigWaarden = [];
        foreach (['datum', 'start_uur', 'uren', 'baan', 'volwassenen', 'kinderen', 'snackpakket', 'kinderpartij', 'vrijgezellenfeest', 'opmerking'] as $veld) {
            $wijzigWaarden[$veld] = postWaarde($veld);
        }

        $resultaat = klantWijzigReservering($pdo, $id, $klantId, $wijzigWaarden);
        if ($resultaat === true) {
            zetMelding('succes', 'Je reservering is bijgewerkt.');
            stuurDoor('mijn_reserveringen.php');
        }
        $fouten = $resultaat;
    } else {
        $fouten['reservering'] = 'Deze actie is niet geldig.';
    }
}

if (!isPost()) {
    $id = filter_var(getWaarde('wijzigen'), FILTER_VALIDATE_INT);
    if ($id !== false && $id > 0) {
        $wijzigId = $id;
    }
    $id = filter_var(getWaarde('annuleer'), FILTER_VALIDATE_INT);
    if ($id !== false && $id > 0) {
        $annuleerId = $id;
    }
}

$reserveringen = klantReserveringen($pdo, $klantId);
$aankomend = [];
$geschiedenis = [];
foreach ($reserveringen as $reservering) {
    $start = strtotime($reservering['datum'] . ' ' . sprintf('%02d:00:00', $reservering['start_uur']));
    if ($reservering['status'] === 'actief' && $start > time()) {
        $aankomend[] = $reservering;
    } else {
        $geschiedenis[] = $reservering;
    }
}
$aankomend = array_reverse($aankomend);

$wijzigReservering = $wijzigId !== null
    ? klantReserveringOphalen($pdo, $wijzigId, $klantId)
    : null;
$annuleerReservering = $annuleerId !== null
    ? klantReserveringOphalen($pdo, $annuleerId, $klantId)
    : null;
$banen = medewerkerAlleBanen($pdo);

if (($wijzigId !== null && $wijzigReservering === null) ||
    ($annuleerId !== null && $annuleerReservering === null)) {
    $fouten['reservering'] = 'Deze reservering is niet gevonden.';
}
if ($wijzigReservering !== null && !klantMagReserveringBeheren($wijzigReservering)) {
    $fouten['reservering'] = 'Je kunt deze reservering alleen tot 24 uur voor aanvang wijzigen of annuleren.';
}
if ($annuleerReservering !== null && !klantMagReserveringBeheren($annuleerReservering)) {
    $fouten['reservering'] = 'Je kunt deze reservering alleen tot 24 uur voor aanvang wijzigen of annuleren.';
}

if ($wijzigReservering !== null && $wijzigWaarden === null) {
    $wijzigWaarden = [
        'datum' => $wijzigReservering['datum'],
        'start_uur' => (string) $wijzigReservering['start_uur'],
        'uren' => (string) $wijzigReservering['uren'],
        'baan' => (string) $wijzigReservering['baan_nummer'],
        'volwassenen' => (string) $wijzigReservering['volwassenen'],
        'kinderen' => (string) $wijzigReservering['kinderen'],
        'snackpakket' => $wijzigReservering['snackpakket'],
        'kinderpartij' => $wijzigReservering['kinderpartij'] ? '1' : '',
        'vrijgezellenfeest' => $wijzigReservering['vrijgezellenfeest'] ? '1' : '',
        'opmerking' => $wijzigReservering['opmerking'] ?? '',
    ];
}

require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
    <h1>Mijn reserveringen</h1>
    <?= toonMelding() ?>
    <?php if ($fouten): ?>
        <?= meldingHtml('fout', implode(' ', $fouten)) ?>
    <?php endif; ?>

    <?php if ($wijzigReservering !== null && klantMagReserveringBeheren($wijzigReservering)): ?>
        <section class="kaart klant-reservering-formulier">
            <h2>Reservering wijzigen</h2>
            <p class="hulp">Je kunt een reservering tot 24 uur voor aanvang wijzigen. De beschikbaarheid en prijs worden opnieuw gecontroleerd.</p>
            <form class="formulier nieuwe-reservering" method="post" action="mijn_reserveringen.php?wijzigen=<?= e($wijzigId) ?>">
                <?= csrfVeld() ?>
                <input type="hidden" name="id" value="<?= e($wijzigId) ?>">
                <input type="hidden" name="actie" value="wijzigen">
                <fieldset class="res-deel">
                    <legend>Gegevens van je reservering</legend>
                    <?php toonReserveringVelden($wijzigWaarden, $fouten, $banen, false, true); ?>
                </fieldset>
                <div class="knoppenrij">
                    <button class="knop knop-primair" type="submit">Wijzigingen opslaan</button>
                    <a class="knop knop-secundair" href="mijn_reserveringen.php">Terug</a>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($annuleerReservering !== null && klantMagReserveringBeheren($annuleerReservering)): ?>
        <section class="kaart klant-annuleer-vraag">
            <h2>Reservering annuleren?</h2>
            <p>Weet je zeker dat je reservering #<?= e($annuleerReservering['id']) ?> wilt annuleren? De reservering blijft in je geschiedenis staan.</p>
            <form method="post" action="mijn_reserveringen.php?annuleer=<?= e($annuleerId) ?>">
                <?= csrfVeld() ?>
                <input type="hidden" name="id" value="<?= e($annuleerId) ?>">
                <input type="hidden" name="actie" value="annuleren">
                <div class="knoppenrij">
                    <button class="knop knop-gevaar" type="submit">Ja, annuleer mijn reservering</button>
                    <a class="knop knop-secundair" href="mijn_reserveringen.php">Nee, terug</a>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="sectie">
        <h2>Aankomende reserveringen</h2>
        <?php if (!$aankomend): ?>
            <p>Je hebt geen aankomende reserveringen.</p>
        <?php else: ?>
            <div class="klant-reserveringen">
                <?php foreach ($aankomend as $reservering): ?>
                    <?php klantToonReservering($reservering); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p><a class="knop knop-primair" href="reserveren.php">Nieuwe reservering</a></p>
    </section>

    <section class="sectie">
        <h2>Reserveringsgeschiedenis</h2>
        <?php if (!$geschiedenis): ?>
            <p>Je reserveringsgeschiedenis is nog leeg.</p>
        <?php else: ?>
            <div class="klant-reserveringen">
                <?php foreach ($geschiedenis as $reservering): ?>
                    <?php klantToonReservering($reservering); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
