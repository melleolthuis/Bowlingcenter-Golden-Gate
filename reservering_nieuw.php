<?php
// Nieuwe reservering namens een klant (medewerker en beheerder), eis 15 en eis 13 (maken).
// Werkwijze: invullen (deze pagina) -> reservering_nieuw_controleren.php (samenvatting met prijs, "Bevestigen en opslaan")
// -> reserveringen.php?id=ID. Het concept staat tussendoor in de sessie (helpers in medewerker_functies.php).
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'medewerker');
require_once __DIR__ . '/includes/medewerker_functies.php';
require_once __DIR__ . '/includes/medewerker_reservering_formulier.php';   // gedeelde velden (ook voor wijzigen)
$paginaTitel = 'Nieuwe reservering';
$extraCss = ['css/medewerker.css'];
$extraJs = ['js/medewerker_reservering.js'];   // toont alleen het deel van de gekozen soort klant

$banen = medewerkerAlleBanen($pdo);
$klanten = medewerkerAlleKlanten($pdo);
$vandaag = date('Y-m-d');
$medewerkerId = (int) $gebruiker['id'];

// --- 1. Beginwaarden: uit de link van bezetting.php (?datum=&baan=&uur=&uren=) of standaard ---
$w = [
    'soort' => 'gast', 'klant_id' => '', 'klant_telefoon' => '',
    'gast_naam' => '', 'gast_telefoon' => '', 'gast_email' => '',
    'datum' => medewerkerGeldigeDatum(getWaarde('datum')) ? getWaarde('datum') : $vandaag,
    'start_uur' => (string) max(OPEN_UUR, min(23, (int) getWaarde('uur'))),
    'uren' => (string) max(MIN_UREN, min(MAX_UREN, (int) getWaarde('uren'))),
    'baan' => (string) max(0, min(AANTAL_BANEN, (int) getWaarde('baan'))),
    'alleen_hekjes' => '', 'volwassenen' => '2', 'kinderen' => '0', 'snackpakket' => 'geen',
    'kinderpartij' => '', 'vrijgezellenfeest' => '', 'opmerking' => '',
];
$fouten = [];

// "Terug en aanpassen" vanaf de controlepagina (of na een mislukte opslag): de eerder ingevulde waarden terugzetten.
if (!isPost() && getWaarde('aanpassen') === '1') {
    $concept = medewerkerLeesSessieConcept('medewerker_concept', $medewerkerId);
    if ($concept !== null) {
        $w = medewerkerConceptWaarden($concept);
    }
}

// --- 2. Verwerken als het formulier is verstuurd: alles op de server controleren, dan naar de controlepagina ---
if (isPost()) {
    controleerCsrf();
    $w = medewerkerConceptWaarden($_POST);   // alleen bekende velden; de prijs komt nooit uit het formulier
    $w = medewerkerPasBaanAan($w, $banen);   // alleen hekjes + baan zonder hekjes: automatisch een hekjesbaan zoeken
    $fouten = medewerkerValideerConcept($pdo, $w)['fouten'];
    if (!$fouten) {
        medewerkerBewaarSessieConcept('medewerker_concept', $medewerkerId, $w);
        stuurDoor('reservering_nieuw_controleren.php');
    }
}

$heeftFouten = $fouten !== [];
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina reservering-pagina">
    <h1>Nieuwe reservering</h1>
<?php if ($heeftFouten) { echo meldingHtml('fout', 'Er klopt iets niet. Kijk bij de rode meldingen hieronder.'); } ?>

    <form class="formulier nieuwe-reservering" method="post" action="reservering_nieuw.php" novalidate>
        <?= csrfVeld() ?>

        <!-- Deel 1: wie -->
        <fieldset class="res-deel">
            <legend>1. Wie is de klant?</legend>
            <div class="res-keuzes">
                <label class="keuzekaart"><input type="radio" name="soort" value="gast"<?= gekozen($w['soort'], 'gast', ' checked') ?>>
                    <span class="keuzekaart-inhoud"><span>Klant zonder account (telefonisch of aan de balie)</span></span></label>
                <label class="keuzekaart"><input type="radio" name="soort" value="account"<?= gekozen($w['soort'], 'account', ' checked') ?>>
                    <span class="keuzekaart-inhoud"><span>Klant met account</span></span></label>
            </div>
            <?= veldFout($fouten, 'soort') ?>

            <!-- Alleen het blok van de gekozen soort klant is zichtbaar (de JS wisselt dat bij het kiezen) -->
            <div class="res-blok" data-soort="gast"<?= $w['soort'] === 'gast' ? '' : ' hidden' ?>>
                <h2>Zonder account</h2>
<?php
toonVeld('gast_naam', 'Naam van de klant', 'text', $w['gast_naam'], $fouten, 'maxlength="100" autocomplete="off"');
toonVeld('gast_telefoon', 'Telefoonnummer', 'tel', $w['gast_telefoon'], $fouten, 'maxlength="25" inputmode="tel" autocomplete="off"');
toonVeld('gast_email', 'E-mailadres (niet verplicht)', 'email', $w['gast_email'], $fouten, 'maxlength="120" autocomplete="off"');
?>
            </div>

            <div class="res-blok" data-soort="account"<?= $w['soort'] === 'account' ? '' : ' hidden' ?>>
                <h2>Met account</h2>
                <div class="veld<?= isset($fouten['klant_id']) ? ' veld-met-fout' : '' ?>">
                    <label for="klant_id">Klant</label>
                    <select id="klant_id" name="klant_id">
                        <option value="">Kies een klant</option>
<?php foreach ($klanten as $k): ?>
                        <option value="<?= e($k['id']) ?>"<?= gekozen($w['klant_id'], $k['id']) ?>><?= e($k['achternaam'] . ', ' . $k['voornaam'] . ' (' . $k['email'] . ')') ?></option>
<?php endforeach; ?>
                    </select>
                    <?= veldFout($fouten, 'klant_id') ?>
                </div>
<?php toonVeld('klant_telefoon', 'Ander telefoonnummer voor deze reservering (niet verplicht)', 'tel', $w['klant_telefoon'], $fouten, 'maxlength="25" inputmode="tel" autocomplete="off"'); ?>
            </div>
        </fieldset>

        <!-- Deel 2: wanneer en waar -->
        <fieldset class="res-deel">
            <legend>2. Wanneer en waar?</legend>
<?php toonReserveringVelden($w, $fouten, $banen, true); ?>
        </fieldset>

        <button class="knop knop-primair knop-blok" type="submit">Verder naar controleren</button>
    </form>
    <p><a class="knop knop-secundair" href="bezetting.php?datum=<?= e($w['datum']) ?>">Terug naar de bezetting</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
