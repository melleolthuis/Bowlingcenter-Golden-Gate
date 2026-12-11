<?php
// DEEL: Medewerker. Pagina: nieuwe reservering, stap 2 (controleren en opslaan).
// Eis 11: alleen een ingelogde medewerker (of beheerder) komt hier.
// Eis 13 en 15: de samenvatting met prijs bekijken en de reservering opslaan.
// Na het opslaan gaat er een bevestigingsmail naar de klant.
// Volgorde: ophalen, er iets mee doen, laten zien.
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'medewerker');
require_once __DIR__ . '/melle/medewerker_functies.php';
$paginaTitel = 'Reservering controleren';
$extraCss = ['melle/medewerker.css'];
$medewerkerId = (int) $gebruiker['id'];

// =============================================================================
// A. Er is op "Bevestigen en opslaan" geklikt
// =============================================================================
if (isPost()) {
    controleerCsrf();

    // --- 1. Haal op: de ingevulde gegevens uit de sessie ---------------------
    // Meteen uit de sessie halen en wissen: een tweede klik vindt niets meer en maakt dus geen tweede reservering.
    $concept = medewerkerNeemSessieConcept('medewerker_concept', $medewerkerId);
    if ($concept === null) {
        stuurDoor('reservering_nieuw.php');
    }
    $w = medewerkerConceptWaarden($concept);

    // --- 2. Controleer nog een keer, er kan intussen iets veranderd zijn -----
    $controle = medewerkerValideerConcept($pdo, $w);
    $fouten = $controle['fouten'];
    $klant = $controle['klant'];

    // --- 3. Doe er iets mee: opslaan (eis 15) --------------------------------
    // medewerkerMaakReservering controleert dat de baan niet dubbel geboekt wordt
    $nieuwId = null;
    if (!$fouten) {
        try {
            $nieuwId = medewerkerMaakReservering($pdo, medewerkerConceptNaarGegevens($medewerkerId, $w));
        } catch (BaanBezetException $e) {
            $fouten['baan'] = 'Deze baan is al bezet op dat tijdstip. Kies een andere baan of tijd.';
        }
    }
    if ($nieuwId === null) {
        // Terug naar het formulier met de ingevulde waarden en de foutmelding.
        medewerkerBewaarSessieConcept('medewerker_concept', $medewerkerId, $w);
        zetMelding('fout', reset($fouten));
        stuurDoor('reservering_nieuw.php?aanpassen=1');
    }

    // --- 4. Haal op: de opgeslagen reservering (voor de mail) ----------------
    $stmt = $pdo->prepare('SELECT r.*, b.nummer AS baan_nummer FROM reserveringen r JOIN banen b ON b.id = r.baan_id WHERE r.id = ?');
    $stmt->execute([$nieuwId]);
    $r = $stmt->fetch();

    // --- 5. Doe er iets mee: de bevestigingsmail sturen ----------------------
    // Bevestigingsmail als er een e-mailadres is (gast_email of het account); een mailfout mag de reservering niet ongedaan maken
    $gegevens = medewerkerConceptNaarGegevens($medewerkerId, $w);
    $mailAan = $gegevens['gast_email'] ?? ($klant['email'] ?? null);
    if ($mailAan !== null && $mailAan !== '') {
        $naam = $gegevens['gast_naam'] ?? ($klant['voornaam'] . ' ' . $klant['achternaam']);
        try {
            verstuurMail(
                $pdo,
                $mailAan,
                'Bevestiging van je reservering',
                medewerkerBevestigingsTekst($naam, $r),
                $nieuwId,
                medewerkerBevestigingsHtml($naam, $r)
            );
        } catch (Throwable $e) {
            // Een mailfout maakt de reservering niet ongedaan; log geen persoonsgegevens.
            error_log('Bevestigingsmail kon niet worden verwerkt.');
        }
    }
    // Geen succesmelding: je ziet direct het detail van de nieuwe reservering
    stuurDoor('reserveringen.php?id=' . $nieuwId);
}

// =============================================================================
// B. De samenvatting tonen
// =============================================================================

// --- 1. Haal op: de ingevulde gegevens uit de sessie -------------------------
$concept = medewerkerLeesSessieConcept('medewerker_concept', $medewerkerId);
if ($concept === null) {
    stuurDoor('reservering_nieuw.php');
}
$w = medewerkerConceptWaarden($concept);

// --- 2. Controleer opnieuw: de beschikbaarheid kan sinds het formulier veranderd zijn.
$controle = medewerkerValideerConcept($pdo, $w);
if ($controle['fouten']) {
    zetMelding('fout', reset($controle['fouten']));
    stuurDoor('reservering_nieuw.php?aanpassen=1');
}

// --- 3. Haal op en reken uit wat op de pagina komt ---------------------------
$stmt = $pdo->query('SELECT id, nummer, hekjes FROM banen ORDER BY nummer');
$banen = $stmt->fetchAll();
$klant = $controle['klant'];
$vrijeNummers = $controle['vrijeNummers'];
$waarschuwingen = medewerkerConceptWaarschuwingen($banen, $w);
$heeftMailOntvanger = ($klant !== null && $klant['email'] !== '') || $w['gast_email'] !== '';
$mailConfiguratieBericht = $heeftMailOntvanger ? mailConfiguratieMelding(mailInstellingen()) : null;
$start = (int) $w['start_uur'];
$uren = (int) $w['uren'];

// --- 4. Laat het zien --------------------------------------------------------
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina controle-pagina">
    <h1>Controleer de reservering</h1>
<?php foreach ($waarschuwingen as $tekst) { echo meldingHtml('waarschuwing', $tekst); } ?>
<?php if ($mailConfiguratieBericht !== null) { echo meldingHtml('waarschuwing', $mailConfiguratieBericht . ' De reservering kan nog steeds worden opgeslagen.'); } ?>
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
        <p class="samenvatting-regel"><span>Baan</span> <strong><?= (int) $w['baan'] > 0 ? 'Baan ' . e($w['baan']) : 'Automatisch (vrij: ' . e(implode(', ', $vrijeNummers)) . ')' ?></strong></p>
        <p class="samenvatting-regel"><span>Gasten</span> <strong><?= e($w['volwassenen']) ?> volw., <?= e($w['kinderen']) ?> kind.</strong></p>
        <p class="samenvatting-regel"><span>Snackpakket</span> <strong><?= e(SNACKPAKKETTEN[$w['snackpakket']]) ?></strong></p>
<?php if ($w['kinderpartij'] === '1' || $w['vrijgezellenfeest'] === '1'): ?>
        <p class="samenvatting-regel"><span>Feest</span> <strong><?= $w['kinderpartij'] === '1' ? 'Kinderpartij' : 'Vrijgezellenfeest' ?></strong></p>
<?php endif; ?>
<?php for ($u = $start; $u < $start + $uren; $u++): ?>
        <p class="samenvatting-regel"><span>Tarief <?= e(formatTijd($u)) ?> tot <?= e(formatTijd($u + 1)) ?></span> <strong><?= e(formatEuro(tariefVoorUur($w['datum'], $u))) ?></strong></p>
<?php endfor; ?>
<?php foreach (extraKosten($w) as $omschrijving => $bedrag): ?>
        <p class="samenvatting-regel"><span><?= e($omschrijving) ?></span> <strong><?= e(formatEuro($bedrag)) ?></strong></p>
<?php endforeach; ?>
        <p class="samenvatting-regel samenvatting-totaal"><span>Totaalprijs</span> <strong><?= e(formatEuro(berekenTotaalPrijs($w))) ?></strong></p>
<?php if (heeftMagicBowlen($w['datum'], $start, $uren)): ?>
        <p class="res-magic">Let op: vanaf 22:00 is het magic bowlen.</p>
<?php endif; ?>
    </section>

    <form method="post" action="reservering_nieuw_controleren.php">
        <?= csrfVeld() ?>
        <p class="knoppenrij">
            <button class="knop knop-geel" type="submit">Bevestigen en opslaan</button>
            <a class="knop knop-secundair" href="reservering_nieuw.php?aanpassen=1">Terug en aanpassen</a>
        </p>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
