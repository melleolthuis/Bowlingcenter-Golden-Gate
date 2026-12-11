<?php
// DEEL: Medewerker. Pagina: nieuwe reservering voor een klant, stap 1 (invullen).
// Eis 11: alleen een ingelogde medewerker (of beheerder) komt hier.
// Eis 13 en 15: een reservering maken voor een klant met of zonder account.
// Stap 2 is reservering_nieuw_controleren.php. Daar zie je de prijs en sla je op.
// Volgorde: ophalen, er iets mee doen, laten zien.
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'medewerker');
require_once __DIR__ . '/melle/medewerker_functies.php';
require_once __DIR__ . '/melle/medewerker_reservering_formulier.php';   // dezelfde velden als bij wijzigen
$paginaTitel = 'Nieuwe reservering';
$extraCss = ['melle/medewerker.css'];
$extraJs = ['melle/medewerker_reservering.js'];
$medewerkerId = (int) $gebruiker['id'];
$vandaag = date('Y-m-d');

// --- 1. Haal op: alle banen, voor de keuzelijst ------------------------------
$stmt = $pdo->query('SELECT id, nummer, hekjes FROM banen ORDER BY nummer');
$banen = $stmt->fetchAll();

// --- 2. Haal op: alle klanten met een account, voor de keuzelijst ------------
$stmt = $pdo->query("SELECT id, voornaam, achternaam, email, telefoon FROM gebruikers WHERE rol = 'klant' ORDER BY achternaam, voornaam");
$klanten = $stmt->fetchAll();

// --- 3. Haal op: de beginwaarden van het formulier ---------------------------
// Uit de link van de bezettingspagina (?datum=&baan=&uur=) of anders standaard
$w = [
    'soort' => 'gast',
    'klant_id' => '',
    'klant_telefoon' => '',
    'gast_naam' => '',
    'gast_telefoon' => '',
    'gast_email' => '',
    'datum' => medewerkerGeldigeDatum(getWaarde('datum')) ? getWaarde('datum') : $vandaag,
    'start_uur' => (string) max(OPEN_UUR, min(23, (int) getWaarde('uur'))),
    'uren' => (string) max(MIN_UREN, min(MAX_UREN, (int) getWaarde('uren'))),
    'baan' => (string) max(0, min(AANTAL_BANEN, (int) getWaarde('baan'))),
    'alleen_hekjes' => '',
    'volwassenen' => '2',
    'kinderen' => '0',
    'snackpakket' => 'geen',
    'kinderpartij' => '',
    'vrijgezellenfeest' => '',
    'opmerking' => '',
];
$fouten = [];

// Kom je terug van de controlepagina? Dan de ingevulde waarden uit de sessie halen
if (!isPost() && getWaarde('aanpassen') === '1') {
    $concept = medewerkerLeesSessieConcept('medewerker_concept', $medewerkerId);
    if ($concept !== null) {
        $w = medewerkerConceptWaarden($concept);
    }
}

// --- 4. Doe er iets mee: controleren en naar de controlepagina ---------------
if (isPost()) {
    controleerCsrf();
    $w = medewerkerConceptWaarden($_POST);     // alleen bekende velden, de prijs komt nooit uit het formulier
    $w = medewerkerPasBaanAan($w, $banen);     // alleen hekjes gevraagd: kies een baan met hekjes
    $fouten = medewerkerValideerConcept($pdo, $w)['fouten'];
    if (!$fouten) {
        medewerkerBewaarSessieConcept('medewerker_concept', $medewerkerId, $w);
        stuurDoor('reservering_nieuw_controleren.php');
    }
}
$heeftFouten = $fouten !== [];

// --- 5. Laat het zien --------------------------------------------------------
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
