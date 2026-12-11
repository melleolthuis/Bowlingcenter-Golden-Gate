<?php
// DEEL: Medewerker. Pagina: bezettingsoverzicht van een dag.
// Eis 11: alleen een ingelogde medewerker (of beheerder) komt hier.
// Eis 14: per baan en per uur zien wat bezet en vrij is, met de bezettingsgraad.
// Volgorde: ophalen, er iets mee doen, laten zien.
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'medewerker');
require_once __DIR__ . '/melle/medewerker_functies.php';
$paginaTitel = 'Bezetting';
$extraCss = ['melle/medewerker.css'];

// --- 1. Haal op: welke dag? (uit de URL, ?datum=JJJJ-MM-DD) ------------------
$vandaag = date('Y-m-d');
$datum = getWaarde('datum');
if (!medewerkerGeldigeDatum($datum)) {
    $datum = $vandaag;   // leeg of ongeldig: toon vandaag
}

// --- 2. Haal op: alle banen --------------------------------------------------
$stmt = $pdo->query('SELECT id, nummer, hekjes FROM banen ORDER BY nummer');
$banen = $stmt->fetchAll();

// --- 3. Haal op: de reserveringen van die dag, met de naam van de klant ------
$stmt = $pdo->prepare(
    "SELECT r.*, b.nummer AS baan_nummer, b.hekjes,
            COALESCE(CONCAT(g.voornaam, ' ', g.achternaam), r.gast_naam) AS klantnaam
     FROM reserveringen r
     JOIN banen b ON b.id = r.baan_id
     LEFT JOIN gebruikers g ON g.id = r.klant_id
     WHERE r.datum = ?
     ORDER BY r.start_uur, b.nummer"
);
$stmt->execute([$datum]);
$reserveringen = $stmt->fetchAll();

// --- 4. Doe er iets mee: het rooster en de cijfers van de dag ----------------
$open = OPEN_UUR;
$sluit = sluitUur($datum);
$raster = medewerkerBouwRaster($reserveringen);
$aantalActief = count(medewerkerActieve($reserveringen));
$aantalGeannuleerd = count($reserveringen) - $aantalActief;
$graad = medewerkerBezettingsgraad($reserveringen, $datum);
$bezetUren = medewerkerBezetteBaanuren($reserveringen, $datum);
$totaalUren = AANTAL_BANEN * ($sluit - $open);
$vrijeUren = $totaalUren - $bezetUren;

// --- 5. Laat het zien --------------------------------------------------------
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
    <h1>Bezetting</h1>

    <!-- Datumkiezer: vorige dag, vandaag, volgende dag en een datumveld (allemaal GET) -->
    <section class="bezetting-datum" aria-label="Kies een dag">
        <p class="bezetting-dag"><?= e(dagNaam($datum)) ?> <?= e(formatDatum($datum)) ?></p>
        <div class="bezetting-knoppen">
            <a class="knop knop-secundair" href="bezetting.php?datum=<?= e(medewerkerVerschuifDatum($datum, -1)) ?>">Vorige dag</a>
            <a class="knop knop-secundair" href="bezetting.php?datum=<?= e($vandaag) ?>">Vandaag</a>
            <a class="knop knop-secundair" href="bezetting.php?datum=<?= e(medewerkerVerschuifDatum($datum, 1)) ?>">Volgende dag</a>
        </div>
        <form class="bezetting-datumformulier" method="get" action="bezetting.php">
            <div class="veld">
                <label for="datum">Ga naar datum</label>
                <input type="date" id="datum" name="datum" value="<?= e($datum) ?>">
            </div>
            <button class="knop knop-primair" type="submit">Toon</button>
        </form>
    </section>

    <!-- Samenvatting: bezettingsgraad en aantallen (geannuleerd telt niet mee in de graad) -->
    <section class="samenvatting bezetting-samenvatting" aria-label="Samenvatting van de dag">
        <p class="samenvatting-regel"><span>Bezettingsgraad</span> <strong><?= e($graad) ?>%</strong></p>
        <p class="samenvatting-regel"><span>Actieve reserveringen</span> <strong><?= e($aantalActief) ?></strong></p>
        <p class="samenvatting-regel"><span>Bezette baanuren</span> <strong><?= e($bezetUren) ?> van <?= e($totaalUren) ?></strong></p>
        <p class="samenvatting-regel"><span>Vrije baanuren</span> <strong><?= e($vrijeUren) ?></strong></p>
        <p class="samenvatting-regel"><span>Geannuleerd (telt niet mee)</span> <strong><?= e($aantalGeannuleerd) ?></strong></p>
        <p class="samenvatting-regel"><span>Open</span> <strong><?= e($open) ?>:00 - <?= e($sluit) ?>:00</strong></p>
    </section>

    <!-- Het rooster: banen onder elkaar, uren naast elkaar -->
    <h2>Rooster</h2>
    <div class="tabel-wrap bezetting-wrap" tabindex="0" role="region" aria-label="Rooster van de banen, scroll zijwaarts voor alle uren">
        <table class="bezetting-tabel">
            <caption class="sr-only">Bezetting per baan en per uur op <?= e(dagNaam($datum)) ?> <?= e(formatDatum($datum)) ?></caption>
            <thead>
                <tr>
                    <th scope="col" class="bezetting-baankop">Baan</th>
<?php for ($uur = $open; $uur < $sluit; $uur++): ?>
                    <th scope="col"><?= e($uur) ?>:00<?php if (isMagicBowlen($datum, $uur)): ?><span class="bezetting-magic">Magic</span><?php endif; ?></th>
<?php endfor; ?>
                </tr>
            </thead>
            <tbody>
<?php foreach ($banen as $baan): ?>
                <tr>
                    <th scope="row" class="bezetting-baankop">Baan <?= e($baan['nummer']) ?><?php if ($baan['hekjes']): ?><span class="bezetting-hekjes">hekjes</span><?php endif; ?></th>
<?php foreach (medewerkerCellenVoorBaan($raster[$baan['id']] ?? [], $open, $sluit) as $cel): ?>
<?php if ($cel['soort'] === 'bezet'): $r = $cel['reservering']; ?>
                    <td class="bezetting-bezet" colspan="<?= e($cel['span']) ?>">
                        <a href="reserveringen.php?id=<?= e($r['id']) ?>" aria-label="Baan <?= e($baan['nummer']) ?>, bezet, <?= e($r['klantnaam'] ?? 'onbekend') ?>, <?= e(formatTijd((int) $r['start_uur'])) ?> tot <?= e(formatTijd((int) $r['start_uur'] + (int) $r['uren'])) ?>, details openen">
                            <strong><?= e($r['klantnaam'] ?? 'Onbekend') ?></strong>
                            <span><?= e((int) $r['volwassenen'] + (int) $r['kinderen']) ?> pers.</span>
                        </a>
                    </td>
<?php elseif (valideerTijdslot($datum, $cel['uur'], 1) === []): ?>
                    <td class="bezetting-vrij">
                        <a href="reservering_nieuw.php?datum=<?= e($datum) ?>&amp;baan=<?= e($baan['nummer']) ?>&amp;uur=<?= e($cel['uur']) ?>" aria-label="Baan <?= e($baan['nummer']) ?>, <?= e(formatTijd($cel['uur'])) ?> vrij, nieuwe reservering maken">Vrij</a>
                    </td>
<?php else: ?>
                    <td class="bezetting-vrij bezetting-voorbij"><span>Vrij</span></td>
<?php endif; ?>
<?php endforeach; ?>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Alleen een knop voor een nieuwe reservering op de gekozen dag -->
    <p class="bezetting-nieuw"><a class="knop knop-primair" href="reservering_nieuw.php?datum=<?= e($datum) ?>">Nieuwe reservering</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
