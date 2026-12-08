<?php
// Nieuwe reservering namens een klant (medewerker en beheerder), eis 15 en eis 13 (maken).
// Werkwijze: invullen -> "Controleren" (samenvatting met prijs) -> "Bevestigen en opslaan" -> terug naar de bezetting.
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'medewerker');
require_once __DIR__ . '/includes/medewerker_functies.php';
$paginaTitel = 'Nieuwe reservering';
$extraCss = ['css/medewerker.css'];
$extraJs = ['js/medewerker_reservering.js'];   // toont alleen het deel van de gekozen soort klant

$banen = medewerkerAlleBanen($pdo);
$klanten = medewerkerAlleKlanten($pdo);
$vandaag = date('Y-m-d');

/** Is dit de gekozen waarde? Geeft het attribuut voor een select of radio. */
function gekozen($waarde, $keuze, string $attribuut = ' selected'): string
{
    return (string) $waarde === (string) $keuze ? $attribuut : '';
}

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
$waarschuwingen = [];
$samenvatting = null;   // wordt gevuld als de invoer klopt en de medewerker mag bevestigen

// --- 2. Verwerken als het formulier is verstuurd ---
if (isPost()) {
    controleerCsrf();
    foreach (array_keys($w) as $veld) {
        $w[$veld] = postWaarde($veld);
    }
    if ($w['soort'] !== 'account') {
        $w['soort'] = 'gast';
    }
    $actie = postWaarde('actie') === 'opslaan' ? 'opslaan' : 'controleren';

    // Alle controles op de server (de browser kan omzeild worden)
    $fouten = medewerkerValideerContact($w['soort'], $w) + medewerkerValideerReservering($w);

    // Bij een account: bestaat die klant echt?
    $klant = null;
    if ($w['soort'] === 'account' && !isset($fouten['klant_id'])) {
        $klant = medewerkerKlantMetId($pdo, (int) $w['klant_id']);
        if ($klant === null) {
            $fouten['klant_id'] = 'Deze klant bestaat niet (meer). Kies een klant uit de lijst.';
        }
    }

    if (!$fouten) {
        $start = (int) $w['start_uur'];
        $uren = (int) $w['uren'];
        $kinderen = (int) $w['kinderen'];
        $baanNummer = (int) $w['baan'];
        $alleenHekjes = $w['alleen_hekjes'] === '1';
        $vrijeBanen = medewerkerBeschikbareBanen($pdo, $w['datum'], $start, $uren, $alleenHekjes);
        $vrijeNummers = array_map(fn($b) => (int) $b['nummer'], $vrijeBanen);

        if ($actie === 'controleren') {
            // Vooraf al melden dat de baan bezet is. Bij opslaan beslist de transactie (stap 3).
            if ($baanNummer > 0 && !in_array($baanNummer, $vrijeNummers, true)) {
                $fouten['baan'] = 'Baan ' . $baanNummer . ' is al bezet of heeft geen hekjes terwijl je dat vroeg. Kies een andere baan.';
            } elseif ($baanNummer === 0 && !$vrijeBanen) {
                $fouten['baan'] = 'Er is op dit tijdstip geen vrije baan.';
            }
        }

        // Alleen een waarschuwing: kinderen op een baan zonder hekjes
        if ($kinderen > 0 && $baanNummer > 0) {
            foreach ($banen as $b) {
                if ((int) $b['nummer'] === $baanNummer && !$b['hekjes']) {
                    $waarschuwingen[] = 'Er spelen kinderen mee: een baan met hekjes (baan 7 of 8) is beter.';
                }
            }
        }
        if ($kinderen > 0 && $baanNummer === 0) {
            $waarschuwingen[] = 'Er spelen kinderen mee: bij "automatisch" wordt eerst een baan met hekjes gekozen.';
        }

        if (!$fouten && $actie === 'controleren') {
            $samenvatting = ['vrijeNummers' => $vrijeNummers, 'klant' => $klant];
        }
    }

    // --- 3. Opslaan (met overlapcontrole in een transactie, zie medewerker_functies.php) ---
    if (!$fouten && $actie === 'opslaan') {
        $gegevens = medewerkerContactGegevens($w['soort'], $w) + [
            'baan_nummer' => (int) $w['baan'], 'alleen_hekjes' => $w['alleen_hekjes'] === '1',
            'datum' => $w['datum'], 'start_uur' => (int) $w['start_uur'], 'uren' => (int) $w['uren'],
            'volwassenen' => (int) $w['volwassenen'], 'kinderen' => (int) $w['kinderen'],
            'snackpakket' => $w['snackpakket'], 'kinderpartij' => $w['kinderpartij'] === '1',
            'vrijgezellenfeest' => $w['vrijgezellenfeest'] === '1', 'opmerking' => $w['opmerking'],
            'gemaakt_door' => (int) $gebruiker['id'],
        ];
        try {
            $nieuwId = medewerkerMaakReservering($pdo, $gegevens);
        } catch (BaanBezetException $e) {
            $fouten['baan'] = 'Deze baan is al bezet op dat tijdstip. Kies een andere baan of tijd.';
            $nieuwId = null;
        }

        if ($nieuwId !== null) {
            $r = medewerkerReserveringMetId($pdo, $nieuwId);
            // Bevestigingsmail als er een e-mailadres is (gast_email of het account); een mailfout mag de reservering niet ongedaan maken
            $mailAan = $gegevens['gast_email'] ?? ($klant['email'] ?? null);
            if ($mailAan !== null) {
                $naam = $gegevens['gast_naam'] ?? ($klant['voornaam'] . ' ' . $klant['achternaam']);
                try {
                    verstuurMail($pdo, $mailAan, 'Bevestiging van je reservering', medewerkerBevestigingsTekst($naam, $r));
                } catch (Throwable $e) {
                    // bewust niets loggen: de mail bevat persoonsgegevens
                }
            }
            // Geen succesmelding: de nieuwe reservering is direct zichtbaar in het rooster
            // reserveringen.php (detailpagina) is nog niet af, daarom terug naar de bezetting van die dag
            stuurDoor('bezetting.php?datum=' . urlencode($r['datum']));
        }
    }
}

$heeftFouten = $fouten !== [];
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
    <h1>Nieuwe reservering</h1>
    <p class="hulp">Voor een klant die belt of aan de balie staat. Je kunt een naam en telefoonnummer invullen, een account is niet nodig.</p>
<?php if ($heeftFouten) { echo meldingHtml('fout', 'Er klopt iets niet. Kijk bij de rode meldingen hieronder.'); } ?>
<?php foreach ($waarschuwingen as $tekst) { echo meldingHtml('waarschuwing', $tekst); } ?>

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
toonVeld('gast_email', 'E-mailadres (niet verplicht, voor de bevestiging)', 'email', $w['gast_email'], $fouten, 'maxlength="120" autocomplete="off"');
?>
                <p class="hulp">Naam en telefoonnummer zijn verplicht bij een klant zonder account.</p>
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
                <p class="hulp">Alleen invullen als de klant op een ander nummer bereikbaar is dan in het account.</p>
            </div>
        </fieldset>

        <!-- Deel 2: wanneer en waar -->
        <fieldset class="res-deel">
            <legend>2. Wanneer en waar?</legend>
<?php toonVeld('datum', 'Datum', 'date', $w['datum'], $fouten); ?>
            <div class="res-twee">
                <div class="veld<?= isset($fouten['starttijd']) ? ' veld-met-fout' : '' ?>">
                    <label for="start_uur">Starttijd</label>
                    <select id="start_uur" name="start_uur">
<?php for ($uur = OPEN_UUR; $uur < SLUIT_WEEKEND; $uur++): ?>
                        <option value="<?= e($uur) ?>"<?= gekozen($w['start_uur'], $uur) ?>><?= e(formatTijd($uur)) ?></option>
<?php endfor; ?>
                    </select>
                    <?= veldFout($fouten, 'starttijd') ?>
                </div>
                <div class="veld<?= isset($fouten['uren']) ? ' veld-met-fout' : '' ?>">
                    <label for="uren">Aantal uren</label>
                    <select id="uren" name="uren">
<?php for ($u = MIN_UREN; $u <= MAX_UREN; $u++): ?>
                        <option value="<?= e($u) ?>"<?= gekozen($w['uren'], $u) ?>><?= e($u) ?> uur</option>
<?php endfor; ?>
                    </select>
                    <?= veldFout($fouten, 'uren') ?>
                </div>
            </div>
            <div class="veld<?= isset($fouten['baan']) ? ' veld-met-fout' : '' ?>">
                <label for="baan">Baan</label>
                <select id="baan" name="baan">
                    <option value="0"<?= gekozen($w['baan'], '0') ?>>Automatisch een vrije baan</option>
<?php foreach ($banen as $b): ?>
                    <option value="<?= e($b['nummer']) ?>"<?= gekozen($w['baan'], $b['nummer']) ?>>Baan <?= e($b['nummer']) ?><?= $b['hekjes'] ? ' (met hekjes)' : '' ?></option>
<?php endforeach; ?>
                </select>
                <?= veldFout($fouten, 'baan') ?>
            </div>
            <label class="vink"><input type="checkbox" name="alleen_hekjes" value="1"<?= gekozen($w['alleen_hekjes'], '1', ' checked') ?>> <span>Alleen een baan met hekjes (voor kinderen)</span></label>

            <div class="res-twee">
<?php
toonVeld('volwassenen', 'Volwassenen', 'number', $w['volwassenen'], $fouten, 'min="0" max="20" inputmode="numeric"');
toonVeld('kinderen', 'Kinderen', 'number', $w['kinderen'], $fouten, 'min="0" max="20" inputmode="numeric"');
?>
            </div>
            <p class="hulp">Maximaal 8 volwassenen per baan. Met kinderen: maximaal 6 volwassenen en 4 kinderen.</p>

            <!-- Snackpakket: drie keuzes naast elkaar (korte namen, de legenda legt uit waar het over gaat) -->
            <div class="veld<?= isset($fouten['snackpakket']) ? ' veld-met-fout' : '' ?>">
                <span class="label">Snackpakket</span>
                <div class="res-drie">
<?php foreach (['geen' => 'Geen', 'basis' => 'Basis', 'luxe' => 'Luxe'] as $sleutel => $naam): ?>
                    <label class="keuzekaart res-optie"><input type="radio" name="snackpakket" value="<?= e($sleutel) ?>"<?= gekozen($w['snackpakket'], $sleutel, ' checked') ?>>
                        <span class="keuzekaart-inhoud"><strong><?= e($naam) ?></strong></span></label>
<?php endforeach; ?>
                </div>
                <?= veldFout($fouten, 'snackpakket') ?>
            </div>

            <!-- Partijen: twee keuzekaarten naast elkaar, beide aan te vinken -->
            <div class="veld">
                <span class="label">Feest (niet verplicht)</span>
                <div class="res-twee">
                    <label class="keuzekaart res-optie res-partij"><input type="checkbox" name="kinderpartij" value="1"<?= gekozen($w['kinderpartij'], '1', ' checked') ?>>
                        <span class="keuzekaart-inhoud"><strong>Kinderpartij</strong><small>Chips, cola en een verrassing</small></span></label>
                    <label class="keuzekaart res-optie res-partij"><input type="checkbox" name="vrijgezellenfeest" value="1"<?= gekozen($w['vrijgezellenfeest'], '1', ' checked') ?>>
                        <span class="keuzekaart-inhoud"><strong>Vrijgezellenfeest</strong><small>Voor de groep van de bruid of bruidegom</small></span></label>
                </div>
                <p class="hulp">Je kunt één feest kiezen. Klik je op het andere feest, dan vervalt de eerste keuze.</p>
                <?= veldFout($fouten, 'feest') ?>
            </div>

            <div class="veld<?= isset($fouten['opmerking']) ? ' veld-met-fout' : '' ?>">
                <label for="opmerking">Opmerking (niet verplicht, maximaal 500 tekens)</label>
                <textarea id="opmerking" name="opmerking" maxlength="500" rows="3"><?= e($w['opmerking']) ?></textarea>
                <?= veldFout($fouten, 'opmerking') ?>
            </div>
        </fieldset>

        <!-- Deel 3: controleren en bevestigen -->
        <fieldset class="res-deel">
            <legend>3. Controleren</legend>
            <button class="knop knop-secundair knop-blok" type="submit" name="actie" value="controleren">Controleren en prijs tonen</button>
<?php if ($samenvatting !== null):
    $start = (int) $w['start_uur'];
    $uren = (int) $w['uren'];
    $klant = $samenvatting['klant'];
?>
            <section class="samenvatting res-samenvatting" aria-label="Samenvatting van de reservering">
                <p class="samenvatting-regel"><span>Klant</span> <strong><?= e($klant ? $klant['voornaam'] . ' ' . $klant['achternaam'] : medewerkerSchoonNaam($w['gast_naam'])) ?></strong></p>
<?php if ($klant): ?>
                <p class="samenvatting-regel"><span>Telefoon in account</span> <strong><?= e($klant['telefoon'] ?? 'niet bekend') ?></strong></p>
                <p class="samenvatting-regel"><span>Telefoon voor deze reservering</span> <strong><?= e($w['klant_telefoon'] === '' ? 'zelfde als account' : medewerkerNormaliseerTelefoon($w['klant_telefoon'])) ?></strong></p>
<?php else: ?>
                <p class="samenvatting-regel"><span>Telefoon</span> <strong><?= e(medewerkerNormaliseerTelefoon($w['gast_telefoon'])) ?></strong></p>
<?php if ($w['gast_email'] !== ''): ?>
                <p class="samenvatting-regel"><span>E-mail (bevestiging)</span> <strong><?= e($w['gast_email']) ?></strong></p>
<?php endif; ?>
<?php endif; ?>
                <p class="samenvatting-regel"><span>Dag</span> <strong><?= e(dagNaam($w['datum'])) ?> <?= e(formatDatum($w['datum'])) ?></strong></p>
                <p class="samenvatting-regel"><span>Tijd</span> <strong><?= e(formatTijd($start)) ?> tot <?= e(formatTijd($start + $uren)) ?></strong></p>
                <p class="samenvatting-regel"><span>Baan</span> <strong><?= (int) $w['baan'] > 0 ? 'Baan ' . e($w['baan']) : 'Automatisch (vrij: ' . e(implode(', ', $samenvatting['vrijeNummers'])) . ')' ?></strong></p>
                <p class="samenvatting-regel"><span>Gasten</span> <strong><?= e($w['volwassenen']) ?> volw., <?= e($w['kinderen']) ?> kind.</strong></p>
                <p class="samenvatting-regel"><span>Snackpakket</span> <strong><?= e(SNACKPAKKETTEN[$w['snackpakket']]) ?></strong></p>
<?php for ($u = $start; $u < $start + $uren; $u++): ?>
                <p class="samenvatting-regel"><span>Tarief <?= e(formatTijd($u)) ?> tot <?= e(formatTijd($u + 1)) ?></span> <strong><?= e(formatEuro(tariefVoorUur($w['datum'], $u))) ?></strong></p>
<?php endfor; ?>
                <p class="samenvatting-regel samenvatting-totaal"><span>Totaalprijs</span> <strong><?= e(formatEuro(berekenPrijs($w['datum'], $start, $uren))) ?></strong></p>
<?php if (heeftMagicBowlen($w['datum'], $start, $uren)): ?>
                <p class="res-magic">Let op: vanaf 22:00 is het magic bowlen.</p>
<?php endif; ?>
                <button class="knop knop-geel knop-blok" type="submit" name="actie" value="opslaan">Bevestigen en opslaan</button>
            </section>
<?php endif; ?>
        </fieldset>
    </form>
    <p><a class="knop knop-secundair" href="bezetting.php?datum=<?= e($w['datum']) ?>">Terug naar de bezetting</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
