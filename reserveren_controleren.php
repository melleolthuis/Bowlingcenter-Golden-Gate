<?php
// DEEL: Klant. Stap 2 van het reserveren: controleren en bevestigen. De gegevens komen uit het concept in de sessie
// (door reserveren.php al gevalideerd); hier wordt alles opnieuw gecontroleerd en de prijs en baan door de server bepaald.
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'klant');
require_once __DIR__ . '/includes/medewerker_functies.php';
require_once __DIR__ . '/includes/klant_functies.php';
$paginaTitel = 'Reservering controleren';
$extraCss = ['css/medewerker.css', 'css/klant.css'];
$klantId = (int) $gebruiker['id'];
$mailConfiguratieBericht = mailConfiguratieMelding(mailInstellingen());

if (isPost()) {
    controleerCsrf();
    // Meteen uit de sessie halen en wissen: een tweede klik vindt niets meer en maakt dus geen tweede reservering.
    $w = klantNeemConcept($klantId);
    if ($w === null) {
        $recent = klantRecenteKlaar($klantId);   // dubbele klik: de eerste is al gelukt
        stuurDoor($recent !== null ? 'reserveren.php?klaar=' . $recent : 'reserveren.php');
    }
    $fouten = klantValideerConcept($pdo, $klantId, $w);
    $nieuwId = null;
    if (!$fouten) {
        try {
            $nieuwId = medewerkerMaakReservering($pdo, klantConceptNaarGegevens($klantId, $w));
        } catch (BaanBezetException $e) {
            $fouten['starttijd'] = 'Net voordat je bevestigde is de laatste baan op dit tijdstip bezet geraakt. Kies een andere tijd.';
        }
    }
    if ($nieuwId === null) {
        // Terug naar het formulier met de ingevulde waarden en de foutmelding.
        klantBewaarConcept($klantId, $w);
        zetMelding('fout', reset($fouten));
        stuurDoor('reserveren.php?aanpassen=1');
    }
    klantOnthoudKlaar($klantId, $nieuwId);
    $r = medewerkerReserveringMetId($pdo, $nieuwId);
    $klant = medewerkerKlantMetId($pdo, $klantId);
    try {
        $naam = $klant['voornaam'] . ' ' . $klant['achternaam'];
        verstuurMail(
            $pdo,
            $klant['email'],
            'Bevestiging van je reservering',
            medewerkerBevestigingsTekst($naam, $r),
            $nieuwId,
            medewerkerBevestigingsHtml($naam, $r)
        );
    } catch (Throwable $e) {
        // Een mailfout maakt de reservering niet ongedaan; log geen persoonsgegevens.
        error_log('Bevestigingsmail kon niet worden verwerkt.');
    }
    stuurDoor('reserveren.php?klaar=' . $nieuwId);
}

// GET: zonder concept terug naar het formulier (of naar de bevestiging bij net gemaakte reservering).
$w = klantLeesConcept($klantId);
if ($w === null) {
    $recent = klantRecenteKlaar($klantId);
    stuurDoor($recent !== null ? 'reserveren.php?klaar=' . $recent : 'reserveren.php');
}
// Opnieuw controleren: de beschikbaarheid kan sinds het formulier veranderd zijn.
$fouten = klantValideerConcept($pdo, $klantId, $w);
if ($fouten) {
    zetMelding('fout', reset($fouten));
    stuurDoor('reserveren.php?aanpassen=1');
}
$start = (int) $w['start_uur'];
$uren = (int) $w['uren'];

require __DIR__ . '/includes/header.php';
?>
<div class="container pagina controle-pagina">
    <h1>Controleer je reservering</h1>
<?php if ($mailConfiguratieBericht !== null) { echo meldingHtml('waarschuwing', $mailConfiguratieBericht . ' De reservering kan nog steeds worden geplaatst.'); } ?>
<?php if ((int) $w['kinderen'] > 0) { echo meldingHtml('waarschuwing', 'Er spelen kinderen mee: we zetten jullie zo mogelijk op een baan met hekjes.'); } ?>
    <section class="samenvatting res-samenvatting" aria-label="Samenvatting van je reservering">
        <p class="samenvatting-regel"><span>Dag</span> <strong><?= e(dagNaam($w['datum'])) ?> <?= e(formatDatum($w['datum'])) ?></strong></p>
        <p class="samenvatting-regel"><span>Tijd</span> <strong><?= e(formatTijd($start)) ?> tot <?= e(formatTijd($start + $uren)) ?></strong></p>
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

    <form class="klant-bevestig" method="post" action="reserveren_controleren.php">
        <?= csrfVeld() ?>
        <p class="knoppenrij">
            <button class="knop knop-geel" type="submit">Bevestigen en reserveren</button>
            <a class="knop knop-secundair" href="reserveren.php?aanpassen=1">Terug en aanpassen</a>
        </p>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
