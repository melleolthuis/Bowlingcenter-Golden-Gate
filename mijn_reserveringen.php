<?php
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'klant');
require_once __DIR__ . '/includes/medewerker_functies.php';
require_once __DIR__ . '/includes/medewerker_reservering_formulier.php';
require_once __DIR__ . '/includes/klant_functies.php';

$klantId = (int) $gebruiker['id'];
$paginaTitel = 'Mijn reserveringen';
$extraCss = ['css/klant.css?v=' . filemtime(__DIR__ . '/css/klant.css')];
$extraJs = ['js/klant_reserveringen.js'];
$fouten = [];
$wijzigId = null;
$beheerId = null;
$annuleerId = null;
$wijzigWaarden = null;
$wijzigSleutel = '';
$wijzigVoorvertoning = null;
$wijzigVoorvertoningRijen = [];

if (isPost()) {
    controleerCsrf();
    $actie = postWaarde('actie');
    $id = filter_var(postWaarde('id'), FILTER_VALIDATE_INT);

    if ($id === false || $id < 1) {
        $fouten['reservering'] = 'Deze reservering is niet gevonden.';
    } elseif ($actie === 'annuleren') {
        $resultaat = klantAnnuleerReservering($pdo, $id, $klantId);
        if ($resultaat === true) {
            $reserveringVoorMail = klantReserveringOphalen($pdo, $id, $klantId);
            if ($reserveringVoorMail === null) {
                error_log('Reservering voor annuleringsbevestiging kon niet worden opgehaald: ' . $id . '.');
                zetMelding('waarschuwing', 'Je reservering is geannuleerd, maar de annuleringsmail kon niet worden verzonden.');
            } else {
                $naam = $reserveringVoorMail['klant_voornaam'] . ' ' . $reserveringVoorMail['klant_achternaam'];
                try {
                    $mailVerzonden = verstuurMail(
                        $pdo,
                        $reserveringVoorMail['klant_email'],
                        'Bevestiging van je annulering',
                        klantAnnuleringTekst($naam, $reserveringVoorMail),
                        $id,
                        klantAnnuleringHtml($naam, $reserveringVoorMail),
                        'annulering'
                    );
                    zetMelding(
                        $mailVerzonden ? 'succes' : 'waarschuwing',
                        $mailVerzonden
                            ? 'Je reservering is geannuleerd. De annuleringsbevestiging is per e-mail verzonden.'
                            : 'Je reservering is geannuleerd, maar de e-mail is niet als verzonden bevestigd.'
                    );
                } catch (Throwable) {
                    error_log('Annuleringsbevestiging kon niet worden aangemaakt voor reservering ' . $id . '.');
                    zetMelding('waarschuwing', 'Je reservering is geannuleerd, maar de annuleringsmail kon niet worden verzonden.');
                }
            }
            stuurDoor('mijn_reserveringen.php');
        }
        $fouten = $resultaat;
        $annuleerId = $id;
    } elseif (in_array($actie, ['wijzigen_controleren', 'wijzigen_terug', 'wijzigen_bevestigen'], true)) {
        $wijzigId = $id;
        $wijzigWaarden = [];
        foreach (KLANT_WIJZIGVELDEN as $veld) {
            $wijzigWaarden[$veld] = postWaarde($veld);
        }
        $wijzigSleutel = postWaarde('wijziging_sleutel');

        if (!preg_match('/\A[a-f0-9]{32}\z/', $wijzigSleutel)) {
            $fouten['reservering'] = 'Deze wijzigingsaanvraag is verlopen. Open de reservering opnieuw en probeer het nog eens.';
        } elseif ($actie === 'wijzigen_controleren') {
            $controle = klantWijzigReserveringControleren($pdo, $id, $klantId, $wijzigWaarden);
            $fouten = $controle['fouten'];
            if (!$fouten) {
                $huidig = $controle['huidig'];
                $nieuw = $controle['nieuw'];
                $nieuwePrijs = formatEuro((float) $nieuw['prijs']);
                $prijsVerschil = round((float) $nieuw['prijs'] - (float) $huidig['prijs'], 2);
                if ($prijsVerschil !== 0.0) {
                    $nieuwePrijs .= ' (' . ($prijsVerschil > 0 ? '+' : '−')
                        . ' ' . formatEuro(abs($prijsVerschil)) . ')';
                }

                $vergelijking = [
                    'Datum' => [formatDatum($huidig['datum']), formatDatum($nieuw['datum'])],
                    'Tijd' => [
                        formatTijd((int) $huidig['start_uur']) . '–' . formatTijd((int) $huidig['start_uur'] + (int) $huidig['uren']),
                        formatTijd((int) $nieuw['start_uur']) . '–' . formatTijd((int) $nieuw['start_uur'] + (int) $nieuw['uren']),
                    ],
                    'Bowlingbaan' => ['Baan ' . $huidig['baan_nummer'], 'Baan ' . $nieuw['baan_nummer']],
                    'Volwassenen' => [(string) $huidig['volwassenen'], (string) $nieuw['volwassenen']],
                    'Kinderen' => [(string) $huidig['kinderen'], (string) $nieuw['kinderen']],
                    'Snackpakket' => [
                        SNACKPAKKETTEN[$huidig['snackpakket']] ?? 'Geen snackpakket',
                        SNACKPAKKETTEN[$nieuw['snackpakket']] ?? 'Geen snackpakket',
                    ],
                    'Arrangementen en extra opties' => [
                        klantReserveringOpties($huidig),
                        klantReserveringOpties($nieuw),
                    ],
                    'Opmerking' => [
                        ($huidig['opmerking'] ?? '') !== '' ? $huidig['opmerking'] : 'Geen',
                        ($nieuw['opmerking'] ?? '') !== '' ? $nieuw['opmerking'] : 'Geen',
                    ],
                    'Totaalprijs' => [formatEuro((float) $huidig['prijs']), $nieuwePrijs],
                ];
                foreach ($vergelijking as $label => $waarden) {
                    if ($waarden[0] !== $waarden[1]) {
                        $wijzigVoorvertoningRijen[$label] = $waarden;
                    }
                }
                if ($wijzigVoorvertoningRijen === []) {
                    $fouten['reservering'] = 'Je hebt geen wijzigingen aangebracht.';
                } else {
                    $wijzigVoorvertoning = true;
                }
            }
        } elseif ($actie === 'wijzigen_bevestigen') {
            $resultaat = klantWijzigReservering($pdo, $id, $klantId, $wijzigWaarden);
            if ($resultaat === true) {
                $reserveringVoorMail = klantReserveringOphalen($pdo, $id, $klantId);
                if ($reserveringVoorMail === null) {
                    error_log('Reservering voor wijzigingsbevestiging kon niet worden opgehaald: ' . $id . '.');
                    zetMelding('waarschuwing', 'Je reservering is bijgewerkt, maar de e-mailbevestiging kon niet worden verzonden.');
                } else {
                    $naam = $reserveringVoorMail['klant_voornaam'] . ' ' . $reserveringVoorMail['klant_achternaam'];
                    try {
                        $mailVerzonden = verstuurMail(
                            $pdo,
                            $reserveringVoorMail['klant_email'],
                            'Bevestiging van je reserveringswijziging',
                            klantWijzigingTekst($naam, $reserveringVoorMail),
                            $id,
                            klantWijzigingHtml($naam, $reserveringVoorMail),
                            'wijziging',
                            $wijzigSleutel
                        );
                        zetMelding(
                            $mailVerzonden ? 'succes' : 'waarschuwing',
                            $mailVerzonden
                                ? 'Je reservering is bijgewerkt. De bevestiging is per e-mail verzonden.'
                                : 'Je reservering is bijgewerkt, maar de wijzigingsmail kon niet worden verzonden.'
                        );
                    } catch (Throwable) {
                        error_log('Wijzigingsbevestiging kon niet worden aangemaakt voor reservering ' . $id . '.');
                        zetMelding('waarschuwing', 'Je reservering is bijgewerkt, maar de wijzigingsmail kon niet worden verzonden.');
                    }
                }
                stuurDoor('mijn_reserveringen.php');
            }
            $fouten = $resultaat;
        }
    } else {
        $fouten['reservering'] = 'Deze actie is niet geldig.';
    }
}

if (!isPost()) {
    $id = filter_var(getWaarde('wijzigen'), FILTER_VALIDATE_INT);
    if ($id !== false && $id > 0) {
        $wijzigId = $id;
    }
    $beheerWaarde = getWaarde('beheer') !== '' ? getWaarde('beheer') : getWaarde('annuleer');
    $id = filter_var($beheerWaarde, FILTER_VALIDATE_INT);
    if ($id !== false && $id > 0) {
        $beheerId = $id;
    }
    $id = filter_var(getWaarde('bevestig_annuleren'), FILTER_VALIDATE_INT);
    if ($id !== false && $id > 0) {
        $annuleerId = $id;
    }
}

$reserveringen = klantReserveringen($pdo, $klantId);
$aankomend = [];
$geannuleerd = [];
$nu = time();
foreach ($reserveringen as $reservering) {
    $start = strtotime($reservering['datum'] . ' ' . sprintf('%02d:00:00', $reservering['start_uur']));
    if ($reservering['status'] === 'actief' && $start > $nu) {
        $aankomend[] = $reservering;
    } elseif ($reservering['status'] === 'geannuleerd') {
        $geannuleerd[] = $reservering;
    }
}
usort($aankomend, static function (array $a, array $b): int {
    return strcmp($a['datum'] . ' ' . $a['start_uur'], $b['datum'] . ' ' . $b['start_uur']);
});
usort($geannuleerd, static function (array $a, array $b): int {
    return (strtotime($b['geannuleerd_op'] ?? '') ?: 0) <=> (strtotime($a['geannuleerd_op'] ?? '') ?: 0);
});

$wijzigReservering = $wijzigId !== null
    ? klantReserveringOphalen($pdo, $wijzigId, $klantId)
    : null;
$beheerReservering = $beheerId !== null
    ? klantReserveringOphalen($pdo, $beheerId, $klantId)
    : null;
$annuleerReservering = $annuleerId !== null
    ? klantReserveringOphalen($pdo, $annuleerId, $klantId)
    : null;
$banen = medewerkerAlleBanen($pdo);

if (($wijzigId !== null && $wijzigReservering === null) ||
    ($beheerId !== null && $beheerReservering === null) ||
    ($annuleerId !== null && $annuleerReservering === null)) {
    $fouten['reservering'] = 'Deze reservering is niet gevonden.';
}
if ($wijzigReservering !== null && !klantMagReserveringWijzigen($wijzigReservering)) {
    $fouten['reservering'] = 'Je kunt deze reservering alleen tot 1 uur voor aanvang wijzigen.';
}
if ($beheerReservering !== null && !klantMagReserveringAnnuleren($beheerReservering)) {
    $fouten['reservering'] = 'Je kunt deze reservering alleen tot 1 uur voor aanvang annuleren.';
}
if ($annuleerReservering !== null && !klantMagReserveringAnnuleren($annuleerReservering)) {
    $fouten['reservering'] = 'Je kunt deze reservering alleen tot 1 uur voor aanvang annuleren.';
}
$beheerWijzigenToegestaan = $beheerReservering !== null
    && klantMagReserveringWijzigen($beheerReservering);
$beheerAnnulerenToegestaan = $beheerReservering !== null
    && klantMagReserveringAnnuleren($beheerReservering);
$bevestigAnnulerenToegestaan = $annuleerReservering !== null
    && klantMagReserveringAnnuleren($annuleerReservering);
$beheerModalWaarden = $beheerReservering === null ? null : [
    'nummer' => '#' . $beheerReservering['id'],
    'status' => 'Actief',
    'datum' => formatDatum($beheerReservering['datum']),
    'tijd' => formatTijd((int) $beheerReservering['start_uur']) . '–'
        . formatTijd((int) $beheerReservering['start_uur'] + (int) $beheerReservering['uren']),
    'baan' => 'Baan ' . $beheerReservering['baan_nummer'],
    'personen' => ((int) $beheerReservering['volwassenen'] + (int) $beheerReservering['kinderen']) . ' personen',
    'opties' => klantReserveringOpties($beheerReservering),
    'prijs' => formatEuro((float) $beheerReservering['prijs']),
    'uiterlijk' => date('d-m-Y H:i', strtotime($beheerReservering['datum'] . ' ' . sprintf('%02d:00:00', $beheerReservering['start_uur'])) - MIN_UREN_VOORAF_KLANT * 3600),
];
$annuleerModalWaarden = $annuleerReservering === null ? null : [
    'nummer' => '#' . $annuleerReservering['id'],
    'status' => 'Actief',
    'datum' => formatDatum($annuleerReservering['datum']),
    'tijd' => formatTijd((int) $annuleerReservering['start_uur']) . '–'
        . formatTijd((int) $annuleerReservering['start_uur'] + (int) $annuleerReservering['uren']),
    'baan' => 'Baan ' . $annuleerReservering['baan_nummer'],
    'personen' => ((int) $annuleerReservering['volwassenen'] + (int) $annuleerReservering['kinderen']) . ' personen',
    'opties' => klantReserveringOpties($annuleerReservering),
    'prijs' => formatEuro((float) $annuleerReservering['prijs']),
    'uiterlijk' => date('d-m-Y H:i', strtotime($annuleerReservering['datum'] . ' ' . sprintf('%02d:00:00', $annuleerReservering['start_uur'])) - MIN_UREN_VOORAF_KLANT * 3600),
];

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
if ($wijzigId !== null && $wijzigSleutel === '') {
    $wijzigSleutel = bin2hex(random_bytes(16));
}

// Tijdens het wijzigen tonen we alleen het formulier of de controle, niet de lijsten.
$bezigMetWijzigen = $wijzigReservering !== null && klantMagReserveringWijzigen($wijzigReservering);

require __DIR__ . '/includes/header.php';
?>
<div class="container pagina<?= $bezigMetWijzigen ? ' reservering-pagina klant-wijzig-pagina' : '' ?>">
    <h1><?= $bezigMetWijzigen ? 'Reservering wijzigen' : 'Mijn reserveringen' ?></h1>
    <?= toonMelding() ?>
    <?php if ($fouten): ?>
        <?= meldingHtml('fout', implode(' ', $fouten)) ?>
    <?php endif; ?>

    <dialog id="klantBeheerModal" class="klant-modal" aria-labelledby="klantBeheerTitel" aria-describedby="klantBeheerUitleg"
            data-reservering-id="<?= e($beheerReservering['id'] ?? '') ?>"
            data-wijzigen-toegestaan="<?= $beheerWijzigenToegestaan ? '1' : '0' ?>"
            data-reservering-status="<?= e($beheerModalWaarden['status'] ?? '') ?>"
            data-reservering-datum="<?= e($beheerModalWaarden['datum'] ?? '') ?>"
            data-reservering-tijd="<?= e($beheerModalWaarden['tijd'] ?? '') ?>"
            data-reservering-baan="<?= e($beheerModalWaarden['baan'] ?? '') ?>"
            data-reservering-personen="<?= e($beheerModalWaarden['personen'] ?? '') ?>"
            data-reservering-opties="<?= e($beheerModalWaarden['opties'] ?? '') ?>"
            data-reservering-prijs="<?= e($beheerModalWaarden['prijs'] ?? '') ?>"
            data-reservering-uiterlijk="<?= e($beheerModalWaarden['uiterlijk'] ?? '') ?>"
            <?= $beheerAnnulerenToegestaan ? 'open' : '' ?>>
        <form class="klant-modal-sluit-form" method="dialog" data-klant-sluit-dialog>
            <button class="klant-modal-sluit" type="submit" aria-label="Sluiten">
                <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </form>
        <div class="klant-modal-kop">
            <span class="klant-modal-kalender" aria-hidden="true">
                <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" focusable="false"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
            </span>
            <h2 id="klantBeheerTitel">Reservering beheren</h2>
        </div>
        <p id="klantBeheerUitleg" class="klant-modal-intro">Controleer de gegevens en kies wat je wilt doen.</p>
        <dl class="klant-modal-reservering">
            <div><dt>Reserveringsnummer</dt><dd id="klantBeheerNummer"><?= e($beheerModalWaarden['nummer'] ?? '') ?></dd></div>
            <div><dt>Status</dt><dd><span id="klantBeheerStatus" class="klant-modal-status"><?= e($beheerModalWaarden['status'] ?? '') ?></span></dd></div>
            <div><dt>Datum</dt><dd id="klantBeheerDatum"><?= e($beheerModalWaarden['datum'] ?? '') ?></dd></div>
            <div><dt>Tijd</dt><dd id="klantBeheerTijd"><?= e($beheerModalWaarden['tijd'] ?? '') ?></dd></div>
            <div><dt>Bowlingbaan</dt><dd id="klantBeheerBaan"><?= e($beheerModalWaarden['baan'] ?? '') ?></dd></div>
            <div><dt>Personen</dt><dd id="klantBeheerPersonen"><?= e($beheerModalWaarden['personen'] ?? '') ?></dd></div>
            <div><dt>Opties</dt><dd id="klantBeheerOpties"><?= e($beheerModalWaarden['opties'] ?? '') ?></dd></div>
            <div><dt>Totaalprijs</dt><dd id="klantBeheerPrijs"><?= e($beheerModalWaarden['prijs'] ?? '') ?></dd></div>
        </dl>
        <p class="klant-modal-deadline">
            <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
            <span>Wijzigen en annuleren kan tot <strong id="klantBeheerUiterlijk"><?= e($beheerModalWaarden['uiterlijk'] ?? '') ?></strong>.</span>
        </p>
        <div class="klant-modal-acties klant-modal-acties-drie">
            <a id="klantBeheerWijzigen" class="klant-modal-knop klant-modal-knop-wijzigen" href="mijn_reserveringen.php?wijzigen=<?= e($beheerReservering['id'] ?? '') ?>"<?= $beheerWijzigenToegestaan ? '' : ' hidden' ?>>
                <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="m15 5 4 4M4 20l4-.8L19 8a2.1 2.1 0 0 0-3-3L5 16z"/></svg>
                <span>Reservering wijzigen</span>
            </a>
            <a id="klantBeheerAnnuleren" class="klant-modal-knop klant-modal-knop-annuleren" href="mijn_reserveringen.php?bevestig_annuleren=<?= e($beheerReservering['id'] ?? '') ?>" data-klant-open-annuleren data-reservering-id="<?= e($beheerReservering['id'] ?? '') ?>">
                <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/></svg>
                <span>Reservering annuleren</span>
            </a>
            <form method="dialog" data-klant-sluit-dialog>
                <button class="klant-modal-knop klant-modal-knop-neutraal" type="submit">
                    <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="m14 5-7 7 7 7M7 12h13"/></svg>
                    <span>Reservering behouden</span>
                </button>
            </form>
        </div>
    </dialog>

    <dialog id="klantAnnuleerModal" class="klant-modal" aria-labelledby="klantAnnuleerTitel" aria-describedby="klantAnnuleerTekst"
            data-reservering-id="<?= e($annuleerReservering['id'] ?? '') ?>"
        data-reservering-status="<?= e($annuleerModalWaarden['status'] ?? '') ?>"
            data-reservering-datum="<?= e($annuleerModalWaarden['datum'] ?? '') ?>"
            data-reservering-tijd="<?= e($annuleerModalWaarden['tijd'] ?? '') ?>"
            data-reservering-baan="<?= e($annuleerModalWaarden['baan'] ?? '') ?>"
            data-reservering-personen="<?= e($annuleerModalWaarden['personen'] ?? '') ?>"
        data-reservering-opties="<?= e($annuleerModalWaarden['opties'] ?? '') ?>"
        data-reservering-prijs="<?= e($annuleerModalWaarden['prijs'] ?? '') ?>"
        data-reservering-uiterlijk="<?= e($annuleerModalWaarden['uiterlijk'] ?? '') ?>"
            <?= $bevestigAnnulerenToegestaan ? 'open' : '' ?>>
        <form class="klant-modal-sluit-form" method="dialog" data-klant-sluit-dialog>
            <button class="klant-modal-sluit" type="submit" aria-label="Sluiten">
                <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </form>
    <div class="klant-modal-kop">
        <span class="klant-modal-kalender" aria-hidden="true">
            <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" focusable="false"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
        </span>
        <h2 id="klantAnnuleerTitel">Reservering annuleren?</h2>
    </div>
    <p id="klantAnnuleerTekst" class="klant-modal-intro">Weet je zeker dat je deze reservering wilt annuleren? Je gereserveerde bowlingbaan wordt daarna vrijgegeven. Deze actie kan niet ongedaan worden gemaakt.</p>
        <dl class="klant-modal-reservering">
        <div><dt>Reserveringsnummer</dt><dd id="klantAnnuleerNummer"><?= e($annuleerModalWaarden['nummer'] ?? '') ?></dd></div>
        <div><dt>Status</dt><dd><span id="klantAnnuleerStatus" class="klant-modal-status"><?= e($annuleerModalWaarden['status'] ?? '') ?></span></dd></div>
            <div><dt>Datum</dt><dd id="klantAnnuleerDatum"><?= e($annuleerModalWaarden['datum'] ?? '') ?></dd></div>
            <div><dt>Tijd</dt><dd id="klantAnnuleerTijd"><?= e($annuleerModalWaarden['tijd'] ?? '') ?></dd></div>
            <div><dt>Bowlingbaan</dt><dd id="klantAnnuleerBaan"><?= e($annuleerModalWaarden['baan'] ?? '') ?></dd></div>
            <div><dt>Personen</dt><dd id="klantAnnuleerPersonen"><?= e($annuleerModalWaarden['personen'] ?? '') ?></dd></div>
        <div><dt>Opties</dt><dd id="klantAnnuleerOpties"><?= e($annuleerModalWaarden['opties'] ?? '') ?></dd></div>
        <div><dt>Totaalprijs</dt><dd id="klantAnnuleerPrijs"><?= e($annuleerModalWaarden['prijs'] ?? '') ?></dd></div>
        </dl>
    <p class="klant-modal-deadline">
        <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
        <span>Wijzigen en annuleren kan tot <strong id="klantAnnuleerUiterlijk"><?= e($annuleerModalWaarden['uiterlijk'] ?? '') ?></strong>.</span>
    </p>
        <div class="klant-modal-acties klant-modal-acties-twee">
            <form method="post" action="mijn_reserveringen.php">
                <?= csrfVeld() ?>
                <input id="klantAnnuleerId" type="hidden" name="id" value="<?= e($annuleerReservering['id'] ?? '') ?>">
                <input type="hidden" name="actie" value="annuleren">
                <button class="klant-modal-knop klant-modal-knop-annuleren" type="submit">
                    <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/></svg>
                    <span>Ja, definitief annuleren</span>
                </button>
            </form>
            <form method="dialog" data-klant-sluit-dialog>
                <button class="klant-modal-knop klant-modal-knop-neutraal" type="submit">
                    <svg class="klant-modal-icoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="m7 7 10 10M17 7 7 17"/></svg>
                    <span>Nee, reservering behouden</span>
                </button>
            </form>
        </div>
    </dialog>

    <?php if ($wijzigReservering !== null && klantMagReserveringWijzigen($wijzigReservering)): ?>
        <?php if ($wijzigVoorvertoning !== null): ?>
            <section class="kaart klant-wijzig-preview" aria-labelledby="klantWijzigPreviewTitel">
                <h2 id="klantWijzigPreviewTitel">Controleer je wijzigingen</h2>
                <p>Controleer de gewijzigde gegevens en de nieuwe totaalprijs voordat je de reservering bijwerkt.</p>
                <dl>
                    <?php foreach ($wijzigVoorvertoningRijen as $label => $waarden): ?>
                        <div class="klant-wijzig-preview-rij">
                            <dt><?= e($label) ?></dt>
                            <dd>
                                <span class="klant-wijzig-preview-oud"><?= e($waarden[0]) ?></span>
                                <strong><?= e($waarden[1]) ?></strong>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
                <div class="klant-wijzig-preview-formulieren">
                    <form method="post" action="mijn_reserveringen.php?wijzigen=<?= e($wijzigId) ?>">
                        <?= csrfVeld() ?>
                        <input type="hidden" name="id" value="<?= e($wijzigId) ?>">
                        <input type="hidden" name="actie" value="wijzigen_bevestigen">
                        <input type="hidden" name="wijziging_sleutel" value="<?= e($wijzigSleutel) ?>">
                        <?php foreach (KLANT_WIJZIGVELDEN as $veld): ?>
                            <input type="hidden" name="<?= e($veld) ?>" value="<?= e($wijzigWaarden[$veld] ?? '') ?>">
                        <?php endforeach; ?>
                        <button class="knop knop-primair" type="submit">Wijzigingen definitief opslaan</button>
                    </form>
                    <form method="post" action="mijn_reserveringen.php?wijzigen=<?= e($wijzigId) ?>">
                        <?= csrfVeld() ?>
                        <input type="hidden" name="id" value="<?= e($wijzigId) ?>">
                        <input type="hidden" name="actie" value="wijzigen_terug">
                        <input type="hidden" name="wijziging_sleutel" value="<?= e($wijzigSleutel) ?>">
                        <?php foreach (KLANT_WIJZIGVELDEN as $veld): ?>
                            <input type="hidden" name="<?= e($veld) ?>" value="<?= e($wijzigWaarden[$veld] ?? '') ?>">
                        <?php endforeach; ?>
                        <button class="knop knop-secundair" type="submit">Terug naar aanpassen</button>
                    </form>
                </div>
            </section>
        <?php else: ?>
            <section class="kaart klant-reservering-formulier">
                <p class="hulp">Je kunt je reservering tot één uur voor aanvang wijzigen. De beschikbaarheid en prijs worden opnieuw gecontroleerd.</p>
                <form class="formulier nieuwe-reservering" method="post" action="mijn_reserveringen.php?wijzigen=<?= e($wijzigId) ?>">
                    <?= csrfVeld() ?>
                    <input type="hidden" name="id" value="<?= e($wijzigId) ?>">
                    <input type="hidden" name="actie" value="wijzigen_controleren">
                    <input type="hidden" name="wijziging_sleutel" value="<?= e($wijzigSleutel) ?>">
                    <fieldset class="res-deel">
                        <legend>Gegevens van je reservering</legend>
                        <?php toonReserveringVelden($wijzigWaarden, $fouten, $banen, false, true); ?>
                    </fieldset>
                    <div class="knoppenrij">
                        <button class="knop knop-primair" type="submit">Wijzigingen controleren</button>
                        <a class="knop knop-secundair" href="mijn_reserveringen.php">Terug naar mijn reserveringen</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!$bezigMetWijzigen): ?>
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

    <section class="sectie klant-eerdere-bezoeken">
        <h2>Eerdere bezoeken</h2>
        <p>Je hebt nog geen eerdere bezoeken.</p>
        <p class="klant-aanwezigheid-uitleg">Aanwezigheid wordt momenteel niet geregistreerd. Daarom tonen we verlopen reserveringen niet automatisch als afgeronde bezoeken.</p>
    </section>

    <details class="klant-annuleringen">
        <summary>Geannuleerde reserveringen bekijken (<?= e(count($geannuleerd)) ?>)</summary>
        <?php if ($geannuleerd): ?>
            <ul class="klant-annuleringen-lijst">
                <?php foreach ($geannuleerd as $reservering): ?>
                    <?php klantToonGeannuleerdeReservering($reservering); ?>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>Je hebt geen geannuleerde reserveringen.</p>
        <?php endif; ?>
    </details>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
