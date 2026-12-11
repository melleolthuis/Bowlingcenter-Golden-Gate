<?php
// DEEL: Medewerker. Pagina: reserveringen bekijken, wijzigen en annuleren.
// Eis 11: alleen een ingelogde medewerker (of beheerder) komt hier.
// Eis 12: de details van een reservering inzien en aanpassen.
// Eis 13: een reservering wijzigen (verplaatsen) en annuleren. Annuleren verwijdert niets.
// Eis 14: de lijst vanaf vandaag, met zoeken op naam, e-mailadres of telefoonnummer.
// Volgorde: ophalen, er iets mee doen, laten zien.
//   reserveringen.php                       -> de lijst (?zoek=...)
//   reserveringen.php?id=5                  -> detail van reservering 5
//   reserveringen.php?id=5&actie=wijzigen   -> wijzigformulier
//   reserveringen.php?id=5&actie=annuleren  -> bevestigingsscherm
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'medewerker');
require_once __DIR__ . '/melle/medewerker_functies.php';
require_once __DIR__ . '/melle/medewerker_reservering_formulier.php';   // dezelfde velden als bij een nieuwe reservering
$paginaTitel = 'Reserveringen';
$extraCss = ['melle/medewerker.css'];
$extraJs = ['melle/medewerker_reservering.js'];

/** Datum met dagnaam, bijvoorbeeld "maandag 14-12-2026". */
function datumMetDag(string $datum): string
{
    return dagNaam($datum) . ' ' . formatDatum($datum);
}

/** Tijd van een reservering, bijvoorbeeld "16:00 tot 19:00". */
function tijdTekst(array $r): string
{
    return formatTijd((int) $r['start_uur']) . ' tot ' . formatTijd((int) $r['start_uur'] + (int) $r['uren']);
}

/** De gasten als tekst: "4 volwassenen" of "4 volwassenen en 2 kinderen". */
function gastenTekst(array $r): string
{
    return $r['volwassenen'] . ' volwassenen' . ($r['kinderen'] > 0 ? ' en ' . $r['kinderen'] . ' kinderen' : '');
}

$weergave = 'lijst';
$fouten = [];
$detailFout = '';

// =============================================================================
// A. Eén reservering gekozen (er staat een id in de URL)
// =============================================================================
if (array_key_exists('id', $_GET)) {

    // --- 1. Haal op: welke reservering en welke actie? -----------------------
    if (!preg_match('/^[1-9][0-9]{0,9}$/', getWaarde('id'))) {
        toonFoutpagina(404);   // geen geldig nummer
    }
    $id = (int) getWaarde('id');
    $actie = getWaarde('actie');
    if (!in_array($actie, ['', 'wijzigen', 'annuleren'], true)) {
        toonFoutpagina(404);
    }

    // --- 2. Haal op: de reservering uit de database --------------------------
    $stmt = $pdo->prepare(
        "SELECT r.*, b.nummer AS baan_nummer, b.hekjes,
                COALESCE(CONCAT(g.voornaam, ' ', g.achternaam), r.gast_naam) AS klantnaam,
                COALESCE(r.gast_telefoon, g.telefoon) AS telefoon,
                COALESCE(r.gast_email, g.email) AS email,
                CONCAT(m.voornaam, ' ', m.achternaam) AS maker_naam,
                CONCAT(a.voornaam, ' ', a.achternaam) AS annuleerder_naam
         FROM reserveringen r
         JOIN banen b ON b.id = r.baan_id
         LEFT JOIN gebruikers g ON g.id = r.klant_id
         LEFT JOIN gebruikers m ON m.id = r.gemaakt_door
         LEFT JOIN gebruikers a ON a.id = r.geannuleerd_door
         WHERE r.id = ?"
    );
    $stmt->execute([$id]);
    $res = $stmt->fetch();
    if (!$res) {
        toonFoutpagina(404);   // deze reservering bestaat niet
    }

    if (isPost()) {
        controleerCsrf();   // komt het formulier echt van onze website?
    }
    $weergave = 'detail';
    $detailUrl = 'reserveringen.php?id=' . $id;
    $magBewerken = medewerkerMagBewerken($res);   // actief en nog niet begonnen
    $soort = $res['klant_id'] ? 'account' : 'gast';

    if ($actie !== '' && !$magBewerken) {
        if (!isPost()) {
            stuurDoor($detailUrl);
        }
        $detailFout = 'Deze reservering is geannuleerd of al begonnen en kan niet meer worden gewijzigd of geannuleerd.';

    // --- 3. Doe er iets mee: annuleren (eis 13) ------------------------------
    } elseif ($actie === 'annuleren') {
        $weergave = 'annuleren';
        if (isPost()) {
            // Niet verwijderen, alleen de status aanpassen. De baan is daarna weer vrij.
            $stmt = $pdo->prepare(
                "UPDATE reserveringen SET status = 'geannuleerd', geannuleerd_op = NOW(), geannuleerd_door = ?
                 WHERE id = ? AND status = 'actief'"
            );
            $stmt->execute([(int) $gebruiker['id'], $id]);
            if ($stmt->rowCount() === 1) {
                stuurDoor($detailUrl);
            }
            $weergave = 'detail';
            $detailFout = 'Annuleren is niet gelukt: de reservering is al geannuleerd of begonnen.';
        }

    // --- 4. Doe er iets mee: wijzigen (eis 12 en 13) -------------------------
    } elseif ($actie === 'wijzigen') {
        $weergave = 'wijzigen';

        // 4a. Haal op: alle banen, voor de keuzelijst
        $stmt = $pdo->query('SELECT id, nummer, hekjes FROM banen ORDER BY nummer');
        $banen = $stmt->fetchAll();

        // 4b. Zet de gegevens van nu in het formulier
        $w = [
            'klant_id' => (string) $res['klant_id'],
            'klant_telefoon' => (string) $res['gast_telefoon'],
            'gast_naam' => (string) $res['gast_naam'],
            'gast_telefoon' => (string) $res['gast_telefoon'],
            'gast_email' => (string) $res['gast_email'],
            'datum' => $res['datum'],
            'start_uur' => (string) $res['start_uur'],
            'uren' => (string) $res['uren'],
            'baan' => (string) $res['baan_nummer'],
            'volwassenen' => (string) $res['volwassenen'],
            'kinderen' => (string) $res['kinderen'],
            'snackpakket' => $res['snackpakket'],
            'kinderpartij' => $res['kinderpartij'] ? '1' : '',
            'vrijgezellenfeest' => $res['vrijgezellenfeest'] ? '1' : '',
            'opmerking' => (string) $res['opmerking'],
        ];

        if (isPost()) {
            // 4c. Haal op: wat is er ingevuld? De klant zelf (klant_id) kan niet veranderen.
            foreach (array_keys($w) as $veld) {
                if ($veld !== 'klant_id') {
                    $w[$veld] = postWaarde($veld);
                }
            }

            // 4d. Controleer de invoer
            $fouten = medewerkerValideerContact($soort, $w) + medewerkerValideerReservering($w);
            if (!isset($fouten['baan']) && (int) $w['baan'] < 1) {
                $fouten['baan'] = 'Kies een baan.';
            }

            // 4e. Opslaan. Deze functie controleert ook of de baan vrij is.
            if (!$fouten) {
                $contact = medewerkerContactGegevens($soort, $w);
                $resultaat = medewerkerWijzigReservering($pdo, $id, [
                    'gast_naam' => $contact['gast_naam'],
                    'gast_email' => $contact['gast_email'],
                    'gast_telefoon' => $contact['gast_telefoon'],
                    'datum' => $w['datum'],
                    'start_uur' => (int) $w['start_uur'],
                    'uren' => (int) $w['uren'],
                    'baan_nummer' => (int) $w['baan'],
                    'volwassenen' => (int) $w['volwassenen'],
                    'kinderen' => (int) $w['kinderen'],
                    'snackpakket' => $w['snackpakket'],
                    'kinderpartij' => $w['kinderpartij'] === '1',
                    'vrijgezellenfeest' => $w['vrijgezellenfeest'] === '1',
                    'opmerking' => $w['opmerking'],
                ]);
                if ($resultaat === true) {
                    stuurDoor($detailUrl);
                }
                $fouten = $resultaat;   // bijvoorbeeld: baan bezet
            }
            if (isset($fouten['reservering'])) {
                $weergave = 'detail';
                $detailFout = $fouten['reservering'];
                $fouten = [];
            }
        }
    }

// =============================================================================
// B. Geen id: de lijst met reserveringen (eis 14)
// =============================================================================
} else {

    // --- 1. Haal op: waar wordt op gezocht? (uit de URL) ---------------------
    $zoekterm = medewerkerZoekterm($_GET);

    // --- 2. Doe er iets mee: de voorwaarden voor de zoekopdracht maken -------
    $waar = ['r.datum >= ?'];          // altijd: vandaag en later
    $waarden = [date('Y-m-d')];
    if ($zoekterm !== '') {
        // Zoeken op naam en e-mailadres, van klanten met en zonder account
        $patroon = '%' . medewerkerLikeEscape($zoekterm) . '%';
        $delen = [
            "CONCAT(g.voornaam, ' ', g.achternaam) LIKE ? ESCAPE '|'",
            "r.gast_naam LIKE ? ESCAPE '|'",
            "g.email LIKE ? ESCAPE '|'",
            "r.gast_email LIKE ? ESCAPE '|'",
        ];
        array_push($waarden, $patroon, $patroon, $patroon, $patroon);

        // Lijkt het op een telefoonnummer? Dan ook zoeken zonder spaties, streepjes, haakjes en plus
        $nummer = medewerkerTelefoonKern($zoekterm);
        if ($nummer !== null) {
            foreach (['g.telefoon', 'r.gast_telefoon'] as $kolom) {
                $delen[] = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($kolom, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '') LIKE ? ESCAPE '|'";
                $waarden[] = '%' . medewerkerLikeEscape($nummer) . '%';
            }
        }
        $waar[] = '(' . implode(' OR ', $delen) . ')';
    }

    // --- 3. Haal op: de reserveringen uit de database ------------------------
    // In de SQL staan alleen vaste stukjes en vraagtekens, de invoer gaat apart mee
    $stmt = $pdo->prepare(
        "SELECT r.*, b.nummer AS baan_nummer,
                COALESCE(CONCAT(g.voornaam, ' ', g.achternaam), r.gast_naam) AS klantnaam,
                COALESCE(r.gast_telefoon, g.telefoon) AS telefoon
         FROM reserveringen r
         JOIN banen b ON b.id = r.baan_id
         LEFT JOIN gebruikers g ON g.id = r.klant_id
         WHERE " . implode(' AND ', $waar) . "
         ORDER BY r.datum, r.start_uur, b.nummer"
    );
    $stmt->execute($waarden);
    $rijen = $stmt->fetchAll();
}

// =============================================================================
// C. Laat het zien
// =============================================================================
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
<?php if ($weergave === 'lijst'): ?>
    <h1>Reserveringen</h1>
    <p><a class="knop knop-primair" href="reservering_nieuw.php">Nieuwe reservering</a></p>


    <!-- Zoeken: een GET-formulier (alleen lezen, dus geen CSRF-token nodig) -->
    <form class="zoekbalk" method="get" action="reserveringen.php" role="search" novalidate>
        <label class="zoekbalk-label" for="zoek">Zoek op naam, e-mailadres of telefoonnummer</label>
        <div class="zoekbalk-rij">
            <div class="zoekbalk-invoer">
                <svg class="zoekbalk-icoon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="6.5" fill="none" stroke="currentColor" stroke-width="3"/><path d="M15 15l6 6" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <input type="search" id="zoek" name="zoek" value="<?= e($zoekterm) ?>" maxlength="50" autocomplete="off" placeholder="Zoek op naam, e-mail of telefoon">
            </div>
            <button class="knop knop-primair" type="submit">Zoeken</button>
<?php if ($zoekterm !== ''): ?>
            <a class="knop zoekbalk-alles" href="reserveringen.php">Alles tonen</a>
<?php endif; ?>
        </div>
    </form>

<?php if (!$rijen): ?>
    <p class="rl-aantal" role="status">Geen reserveringen gevonden.</p>
<?php else: ?>
    <p class="rl-aantal" aria-live="polite"><?= e(count($rijen)) ?> <?= count($rijen) === 1 ? 'reservering' : 'reserveringen' ?></p>
<?php endif; ?>
    <ul class="rl-lijst">
<?php foreach ($rijen as $r):
    $status = medewerkerStatusLabel($r['status']);
    $opties = medewerkerOpties($r);
?>
        <li class="rl-kaart<?= $r['status'] === 'geannuleerd' ? ' rl-kaart-geannuleerd' : '' ?>">
            <p class="rl-kop"><strong><?= e(datumMetDag($r['datum'])) ?>, <?= e(tijdTekst($r)) ?></strong>
                <span class="badge <?= e($status['klasse']) ?>"><?= e($status['tekst']) ?></span></p>
            <p class="rl-klant"><?= e($r['klantnaam'] ?? 'Onbekend') ?><?= $r['klant_id'] ? '' : ' (zonder account)' ?></p>
            <p class="rl-meta">Baan <?= e($r['baan_nummer']) ?> &middot; <?= e(gastenTekst($r)) ?> &middot; <?= e(formatEuro((float) $r['prijs'])) ?></p>
            <p class="rl-meta">Telefoon: <?= e($r['telefoon'] ?? 'niet bekend') ?></p>
            <p class="rl-meta">Opties: <?= e($opties ? implode(', ', $opties) : 'geen') ?></p>
            <p><a class="knop knop-secundair" href="reserveringen.php?id=<?= e($r['id']) ?>">Details<span class="sr-only"> van reservering <?= e($r['id']) ?></span></a></p>
        </li>
<?php endforeach; ?>
    </ul>

<?php elseif ($weergave === 'detail'):
    $status = medewerkerStatusLabel($res['status']);
    $opties = medewerkerOpties($res);
?>
    <h1>Reservering <?= e($res['id']) ?></h1>
    <p><span class="badge <?= e($status['klasse']) ?>"><?= e($status['tekst']) ?></span></p>
<?php if ($detailFout !== '') { echo meldingHtml('fout', $detailFout); } ?>

    <section class="rd-blok" aria-labelledby="rd-klant">
        <h2 id="rd-klant">Klant</h2>
        <dl class="rd-lijst">
            <dt>Naam</dt><dd><?= e($res['klantnaam'] ?? 'Onbekend') ?> (<?= $res['klant_id'] ? 'met account' : 'zonder account' ?>)</dd>
            <dt>Telefoon</dt><dd><?= e($res['telefoon'] ?? 'niet bekend') ?></dd>
            <dt>E-mail</dt><dd><?= e($res['email'] ?? 'niet bekend') ?></dd>
        </dl>
    </section>

    <section class="rd-blok" aria-labelledby="rd-planning">
        <h2 id="rd-planning">Planning en opties</h2>
        <dl class="rd-lijst">
            <dt>Datum</dt><dd><?= e(datumMetDag($res['datum'])) ?></dd>
            <dt>Tijd</dt><dd><?= e(tijdTekst($res)) ?> (<?= e($res['uren']) ?> uur)</dd>
            <dt>Baan</dt><dd>Baan <?= e($res['baan_nummer']) ?><?= $res['hekjes'] ? ' (met hekjes)' : '' ?></dd>
            <dt>Gasten</dt><dd><?= e(gastenTekst($res)) ?></dd>
            <dt>Opties</dt><dd><?= e($opties ? implode(', ', $opties) : 'geen') ?></dd>
            <dt>Opmerking</dt><dd><?= e($res['opmerking'] ?? 'geen') ?></dd>
            <dt>Prijs</dt><dd><strong><?= e(formatEuro((float) $res['prijs'])) ?></strong></dd>
        </dl>
    </section>

    <section class="rd-blok" aria-labelledby="rd-historie">
        <h2 id="rd-historie">Geschiedenis</h2>
        <dl class="rd-lijst">
            <dt>Status</dt><dd><?= e($status['tekst']) ?></dd>
            <dt>Gemaakt door</dt><dd><?= e($res['maker_naam'] ?? 'onbekend') ?> op <?= e(date('d-m-Y H:i', strtotime($res['aangemaakt']))) ?></dd>
<?php if ($res['gewijzigd'] !== null): ?>
            <dt>Laatst gewijzigd</dt><dd><?= e(date('d-m-Y H:i', strtotime($res['gewijzigd']))) ?></dd>
<?php endif; ?>
<?php if ($res['status'] === 'geannuleerd'): ?>
            <dt>Geannuleerd</dt><dd><?= e($res['geannuleerd_op'] ? date('d-m-Y H:i', strtotime($res['geannuleerd_op'])) : 'onbekend') ?> door <?= e($res['annuleerder_naam'] ?? 'onbekend') ?></dd>
<?php endif; ?>
        </dl>
    </section>

    <div class="rd-acties">
<?php if ($magBewerken): ?>
        <a class="knop knop-primair" href="<?= e($detailUrl) ?>&amp;actie=wijzigen">Wijzigen</a>
        <a class="knop knop-gevaar" href="<?= e($detailUrl) ?>&amp;actie=annuleren">Annuleren</a>
<?php endif; ?>
        <a class="knop knop-secundair" href="bezetting.php?datum=<?= e($res['datum']) ?>">Bezetting van die dag</a>
        <a class="knop knop-secundair" href="reserveringen.php">Terug naar de lijst</a>
    </div>
<?php if (!$magBewerken): ?>
    <p class="hulp">Deze reservering is <?= $res['status'] === 'geannuleerd' ? 'geannuleerd' : 'al begonnen of voorbij' ?>: de gegevens blijven bewaard, maar wijzigen en annuleren kan niet meer.</p>
<?php endif; ?>

<?php elseif ($weergave === 'wijzigen'): ?>
    <h1>Reservering <?= e($res['id']) ?> wijzigen</h1>
<?php if ($fouten) { echo meldingHtml('fout', 'Er klopt iets niet. Kijk bij de rode meldingen hieronder.'); } ?>
    <form class="formulier nieuwe-reservering" method="post" action="<?= e($detailUrl) ?>&amp;actie=wijzigen" novalidate>
        <?= csrfVeld() ?>
        <fieldset class="res-deel">
            <legend>1. Klant</legend>
<?php if ($soort === 'account'): ?>
            <p><strong><?= e($res['klantnaam']) ?></strong> (met account, niet te wijzigen)</p>
<?php toonVeld('klant_telefoon', 'Ander telefoonnummer voor deze reservering (niet verplicht)', 'tel', $w['klant_telefoon'], $fouten, 'maxlength="25" inputmode="tel" autocomplete="off"'); ?>
<?php else:
    toonVeld('gast_naam', 'Naam van de klant', 'text', $w['gast_naam'], $fouten, 'maxlength="100" autocomplete="off"');
    toonVeld('gast_telefoon', 'Telefoonnummer', 'tel', $w['gast_telefoon'], $fouten, 'maxlength="25" inputmode="tel" autocomplete="off"');
    toonVeld('gast_email', 'E-mailadres (niet verplicht)', 'email', $w['gast_email'], $fouten, 'maxlength="120" autocomplete="off"');
endif; ?>
        </fieldset>
        <fieldset class="res-deel">
            <legend>2. Wanneer en waar?</legend>
<?php toonReserveringVelden($w, $fouten, $banen, false); ?>
        </fieldset>
        <div class="rd-acties">
            <button class="knop knop-geel" type="submit">Opslaan</button>
            <a class="knop knop-secundair" href="<?= e($detailUrl) ?>">Terug zonder opslaan</a>
        </div>
    </form>

<?php else: /* annuleren */ ?>
    <h1>Reservering <?= e($res['id']) ?> annuleren</h1>
    <section class="rd-blok" aria-label="Samenvatting van de reservering">
        <p><strong>Weet je zeker dat je deze reservering wilt annuleren?</strong></p>
        <dl class="rd-lijst">
            <dt>Klant</dt><dd><?= e($res['klantnaam'] ?? 'Onbekend') ?></dd>
            <dt>Datum</dt><dd><?= e(datumMetDag($res['datum'])) ?></dd>
            <dt>Tijd</dt><dd><?= e(tijdTekst($res)) ?></dd>
            <dt>Baan</dt><dd>Baan <?= e($res['baan_nummer']) ?></dd>
            <dt>Prijs</dt><dd><?= e(formatEuro((float) $res['prijs'])) ?></dd>
        </dl>
        <p class="hulp">De gegevens blijven bewaard en krijgen de status geannuleerd. De baan wordt weer vrij voor anderen.</p>
    </section>
    <form class="rd-acties" method="post" action="<?= e($detailUrl) ?>&amp;actie=annuleren">
        <?= csrfVeld() ?>
        <button class="knop knop-primair" type="submit">Ja, annuleren</button>
        <a class="knop knop-secundair" href="<?= e($detailUrl) ?>">Terug</a>
    </form>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
