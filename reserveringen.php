<?php
// Reserveringen voor medewerker (en beheerder), eis 12 en 13: lijst, detail, wijzigen en annuleren op een pagina.
// Welke weergave? Dat bepalen de GET-waarden:
//   reserveringen.php                       -> lijst met filters
//   reserveringen.php?id=5                  -> detail van reservering 5
//   reserveringen.php?id=5&actie=wijzigen   -> wijzigformulier (POST slaat op)
//   reserveringen.php?id=5&actie=annuleren  -> bevestigingsscherm (POST annuleert)
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'medewerker');
require_once __DIR__ . '/includes/medewerker_functies.php';
require_once __DIR__ . '/includes/medewerker_reservering_formulier.php';   // gedeelde velden met reservering_nieuw.php
$paginaTitel = 'Reserveringen';
$extraCss = ['css/medewerker.css'];
$extraJs = ['js/medewerker_reservering.js'];   // feest: kinderpartij en vrijgezellenfeest sluiten elkaar uit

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

// --- 1. Welke weergave? Is er een id in de URL, dan is het detail, wijzigen of annuleren ---
if (array_key_exists('id', $_GET)) {
    // Het id moet een positief geheel getal zijn; alles anders (abc, -1, 5x, id[]=1) is een 404
    if (!preg_match('/^[1-9][0-9]{0,9}$/', getWaarde('id'))) {
        toonFoutpagina(404);
    }
    $id = (int) getWaarde('id');
    $actie = getWaarde('actie');
    if (!in_array($actie, ['', 'wijzigen', 'annuleren'], true)) {
        toonFoutpagina(404);
    }
    $res = medewerkerReserveringOphalen($pdo, $id);
    if ($res === null) {
        toonFoutpagina(404);
    }
    if (isPost()) {
        controleerCsrf();   // elke POST heeft een geldig CSRF-token nodig
    }
    $weergave = 'detail';
    $detailUrl = 'reserveringen.php?id=' . $id;
    $magBewerken = medewerkerMagBewerken($res);
    $soort = $res['klant_id'] ? 'account' : 'gast';

    if ($actie !== '' && !$magBewerken) {
        // Geannuleerd of al begonnen: wijzigen en annuleren kan niet. Een POST krijgt een foutmelding, een gewone link gaat terug.
        if (!isPost()) {
            stuurDoor($detailUrl);
        }
        $detailFout = 'Deze reservering is geannuleerd of al begonnen en kan niet meer worden gewijzigd of geannuleerd.';
    } elseif ($actie === 'annuleren') {
        $weergave = 'annuleren';
        if (isPost()) {
            if (medewerkerAnnuleerReservering($pdo, $id, (int) $gebruiker['id'])) {
                stuurDoor($detailUrl);   // Post/Redirect/Get, zonder melding: het detail laat de status zien
            }
            $weergave = 'detail';
            $detailFout = 'Annuleren is niet gelukt: de reservering is al geannuleerd of begonnen.';
        }
    } elseif ($actie === 'wijzigen') {
        $weergave = 'wijzigen';
        $banen = medewerkerAlleBanen($pdo);
        // Beginwaarden uit de database. Bij een account staat het eigen telefoonnummer in klant_telefoon.
        $w = [
            'klant_id' => (string) $res['klant_id'], 'klant_telefoon' => (string) $res['gast_telefoon'],
            'gast_naam' => (string) $res['gast_naam'], 'gast_telefoon' => (string) $res['gast_telefoon'], 'gast_email' => (string) $res['gast_email'],
            'datum' => $res['datum'], 'start_uur' => (string) $res['start_uur'], 'uren' => (string) $res['uren'],
            'baan' => (string) $res['baan_nummer'], 'volwassenen' => (string) $res['volwassenen'], 'kinderen' => (string) $res['kinderen'],
            'snackpakket' => $res['snackpakket'], 'kinderpartij' => $res['kinderpartij'] ? '1' : '',
            'vrijgezellenfeest' => $res['vrijgezellenfeest'] ? '1' : '', 'opmerking' => (string) $res['opmerking'],
        ];
        if (isPost()) {
            // Ingevulde waarden overnemen. De klant zelf (klant_id) komt uit de database, nooit uit het formulier.
            foreach (array_keys($w) as $veld) {
                if ($veld !== 'klant_id') {
                    $w[$veld] = postWaarde($veld);
                }
            }
            $fouten = medewerkerValideerContact($soort, $w) + medewerkerValideerReservering($w);
            if (!isset($fouten['baan']) && (int) $w['baan'] < 1) {
                $fouten['baan'] = 'Kies een baan.';
            }
            if (!$fouten) {
                $contact = medewerkerContactGegevens($soort, $w);
                $resultaat = medewerkerWijzigReservering($pdo, $id, [
                    'gast_naam' => $contact['gast_naam'], 'gast_email' => $contact['gast_email'], 'gast_telefoon' => $contact['gast_telefoon'],
                    'datum' => $w['datum'], 'start_uur' => (int) $w['start_uur'], 'uren' => (int) $w['uren'], 'baan_nummer' => (int) $w['baan'],
                    'volwassenen' => (int) $w['volwassenen'], 'kinderen' => (int) $w['kinderen'], 'snackpakket' => $w['snackpakket'],
                    'kinderpartij' => $w['kinderpartij'] === '1', 'vrijgezellenfeest' => $w['vrijgezellenfeest'] === '1',
                    'opmerking' => $w['opmerking'],
                ]);
                if ($resultaat === true) {
                    stuurDoor($detailUrl);   // Post/Redirect/Get, zonder melding
                }
                $fouten = $resultaat;   // bijvoorbeeld: baan bezet
            }
            if (isset($fouten['reservering'])) {
                $weergave = 'detail';   // niet meer te wijzigen: toon het detail met de foutmelding
                $detailFout = $fouten['reservering'];
                $fouten = [];
            }
        }
    }
} else {
    // --- 2. De lijst: filter uit de URL, zoeken, paginering ---
    $filter = medewerkerNormaliseerFilter($_GET, date('Y-m-d'));
    $fouten = medewerkerValideerFilter($filter);
    $zoek = $fouten ? ['rijen' => [], 'totaal' => 0, 'paginas' => 1, 'pagina' => 1] : medewerkerZoekReserveringen($pdo, $filter, $filter['pagina']);
}

require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
<?php if ($weergave === 'lijst'): ?>
    <h1>Reserveringen</h1>
    <p><a class="knop knop-primair" href="reservering_nieuw.php">Nieuwe reservering</a></p>

    <!-- Filters: een GET-formulier, zodat je de lijst kunt bookmarken en de paginaknoppen het filter behouden -->
    <form class="formulier rl-filter" method="get" action="reserveringen.php" novalidate>
<?php
toonVeld('zoek', 'Zoek op naam, e-mail of telefoonnummer', 'text', $filter['zoek'], [], 'maxlength="50" autocomplete="off"');
?>
        <div class="res-twee">
<?php
toonVeld('van', 'Van datum', 'date', $filter['van'], $fouten);
toonVeld('tot', 'Tot en met', 'date', $filter['tot'], $fouten);
?>
        </div>
        <div class="veld">
            <span class="label">Status</span>
            <div class="res-drie">
<?php foreach (['alle' => 'Alle', 'actief' => 'Actief', 'geannuleerd' => 'Geannuleerd'] as $sleutel => $naam): ?>
                <label class="keuzekaart res-optie"><input type="radio" name="status" value="<?= e($sleutel) ?>"<?= gekozen($filter['status'], $sleutel, ' checked') ?>>
                    <span class="keuzekaart-inhoud"><strong><?= e($naam) ?></strong></span></label>
<?php endforeach; ?>
            </div>
        </div>
        <div class="knoppenrij">
            <button class="knop knop-primair" type="submit">Filter toepassen</button>
            <a class="knop knop-secundair" href="reserveringen.php">Filters wissen</a>
        </div>
    </form>

    <p class="rl-aantal" aria-live="polite"><?= e($zoek['totaal']) ?> <?= $zoek['totaal'] === 1 ? 'reservering' : 'reserveringen' ?> gevonden</p>
<?php if (!$zoek['rijen']): ?>
    <p>Er zijn geen reserveringen die bij dit filter passen.</p>
<?php endif; ?>
    <ul class="rl-lijst">
<?php foreach ($zoek['rijen'] as $r):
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

<?php if ($zoek['paginas'] > 1):
    $link = fn(int $p) => 'reserveringen.php?' . http_build_query(['zoek' => $filter['zoek'], 'van' => $filter['van'], 'tot' => $filter['tot'], 'status' => $filter['status'], 'pagina' => $p]);
?>
    <nav class="rl-pagina" aria-label="Pagina's">
<?php if ($zoek['pagina'] > 1): ?>
        <a class="knop knop-secundair" href="<?= e($link($zoek['pagina'] - 1)) ?>">Vorige</a>
<?php endif; ?>
        <span>Pagina <?= e($zoek['pagina']) ?> van <?= e($zoek['paginas']) ?></span>
<?php if ($zoek['pagina'] < $zoek['paginas']): ?>
        <a class="knop knop-secundair" href="<?= e($link($zoek['pagina'] + 1)) ?>">Volgende</a>
<?php endif; ?>
    </nav>
<?php endif; ?>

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
            <p class="hulp">Alleen invullen als de klant op een ander nummer bereikbaar is dan in het account.</p>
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
    <p class="hulp">De prijs wordt bij het opslaan opnieuw berekend uit datum, tijd en aantal uren.</p>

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
