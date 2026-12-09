<?php
// DEEL: Games. Eigenaar van dit bestand: de student van dat deel (zie docs/werkafspraken.md).
// Eis 6: alleen ingelogde gebruikers komen hier. Niet ingelogd? beveiligPagina() stuurt naar inloggen.php
// en na het inloggen komt de klant vanzelf terug op deze pagina.
// Eis 7: games.php?reservering=ID toont de spelerslijst van één reservering: per speler een invulvak onder elkaar.
// Eis 9: op dezelfde pagina games toevoegen en verwijderen.
// Eis 10: grafiek per baan (overzicht: gemiddelde per baan; reservering: gemiddelde per speler op die baan).
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, ['klant', 'medewerker']);
require_once __DIR__ . '/includes/games_functies.php';

$isKlant = $gebruiker['rol'] === 'klant';

// --- Eén reservering gekozen? ------------------------------------------------
$reservering = null;
$reserveringId = filter_var($_GET['reservering'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($reserveringId !== false) {
    $reservering = gamesHaalReservering($pdo, $reserveringId, $gebruiker);
    if ($reservering === null) {
        toonFoutpagina(404);   // bestaat niet, of is van een andere klant
    }
}

$spelerFouten = [];

if ($reservering !== null) {
    $terugUrl = 'games.php?reservering=' . (int) $reservering['id'];
    $magWijzigen = $reservering['status'] === 'actief';
    $spelers = gamesSpelers($pdo, (int) $reservering['id']);
    $games = gamesGames($pdo, (int) $reservering['id']);
    $scores = gamesScores($pdo, (int) $reservering['id']);
    $spelerIds = array_map('intval', array_column($spelers, 'id'));
    $gameIds = array_map('intval', array_column($games, 'id'));
    $scoreInvoer = null;    // ingevulde tekst na een fout, zodat niets verloren gaat
    $scoreFouten = [];
    $personen = (int) $reservering['volwassenen'] + (int) $reservering['kinderen'];
    $aantalVakken = gamesAantalSpelerVakken($personen, count($spelers));
    $spelerInvoer = array_column($spelers, 'naam');   // na een fout: wat de gebruiker had ingevuld

    if (isPost()) {
        controleerCsrf();
        if (!$magWijzigen) {
            zetMelding('fout', 'Deze reservering is geannuleerd; spelers, games en scores kunnen niet meer worden gewijzigd.');
            stuurDoor($terugUrl);
        }
        $actie = postWaarde('actie');

        if ($actie === 'spelers_opslaan') {
            $uitkomst = gamesVerwerkSpelerInvoer($_POST['spelers'] ?? [], $aantalVakken);
            if ($uitkomst['fouten'] === []) {
                gamesSlaSpelersOp($pdo, (int) $reservering['id'], $spelers, $uitkomst['namen']);
                zetMelding('succes', 'De spelerslijst is opgeslagen.');
                stuurDoor($terugUrl);
            }
            $spelerInvoer = $uitkomst['namen'];
            $spelerFouten = $uitkomst['fouten'];
        } elseif ($actie === 'game_toevoegen') {
            // Eis 9: game toevoegen (krijgt het volgende volgnummer)
            $volgnummer = gamesVoegGameToe($pdo, (int) $reservering['id']);
            if ($volgnummer === null) {
                zetMelding('fout', 'Er kunnen maximaal ' . MAX_GAMES_PER_RESERVERING . ' games bij een reservering.');
            } else {
                zetMelding('succes', 'Game ' . $volgnummer . ' is toegevoegd.');
            }
            stuurDoor($terugUrl . '#games');
        } elseif ($actie === 'game_verwijderen') {
            // Eis 9: game verwijderen, de scores van die game gaan mee
            $gameId = filter_var($_POST['game_id'] ?? '', FILTER_VALIDATE_INT);
            if ($gameId !== false && gamesVerwijderGame($pdo, (int) $reservering['id'], $gameId)) {
                zetMelding('succes', 'De game en de scores van die game zijn verwijderd.');
            } else {
                zetMelding('fout', 'Deze game bestaat niet (meer).');
            }
            stuurDoor($terugUrl . '#games');
        } elseif ($actie === 'scores_opslaan') {
            // Eis 8: scores invoeren en wijzigen (leeg veld = score wissen)
            $uitkomst = gamesVerwerkScoreInvoer($_POST['score'] ?? [], $gameIds, $spelerIds);
            if ($uitkomst['fouten'] === []) {
                gamesSlaScoresOp($pdo, $uitkomst['scores']);
                zetMelding('succes', 'De scores zijn opgeslagen.');
                stuurDoor($terugUrl . '#scores');
            }
            $scoreInvoer = $uitkomst['invoer'];
            $scoreFouten = $uitkomst['fouten'];
        }
    }
    $statistiek = gamesSpelerStatistiek($scores, $spelerIds);
    // Eis 10: grafiek van de spelers op deze baan
    $grafiekRijen = gamesGrafiekSpelers($spelers, $statistiek);
    $grafiekTitel = 'Gemiddelde score per speler op baan ' . (int) $reservering['baan'];
} else {
    $reserveringen = gamesReserveringenVoorGebruiker($pdo, $gebruiker);
    // Eis 10: grafiek met de gemiddelde score per baan
    $grafiekRijen = gamesGrafiekBanen(gamesScoresPerBaan($pdo, $gebruiker));
    $grafiekTitel = $isKlant ? 'Mijn gemiddelde score per baan' : 'Gemiddelde score per baan (alle reserveringen)';
}
$heeftGrafiekScores = array_filter(array_column($grafiekRijen, 'waarde'), fn($w) => $w !== null) !== [];

$paginaTitel = 'Games en scores';
$extraCss = ['css/games.css'];
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
<?php if ($reservering === null): ?>
    <h1>Games en scores</h1>

    <section class="kaart-formulier games-account">
        <h2>Welkom, <?= e($gebruiker['voornaam']) ?></h2>
        <p>Je bent ingelogd als <strong><?= e($gebruiker['email']) ?></strong> <span class="badge badge-geel"><?= e($gebruiker['rol']) ?></span></p>
        <div class="knoppenrij">
            <a class="knop knop-secundair" href="mijn_account.php">Mijn account</a>
        </div>
    </section>

    <h2><?= $isKlant ? 'Mijn reserveringen' : 'Alle reserveringen' ?></h2>
<?php if ($reserveringen === []): ?>
    <p class="melding melding-info">
        Er zijn nog geen reserveringen.<?php if ($isKlant): ?> <a href="reserveren.php">Maak een reservering</a> om games en scores bij te houden.<?php endif; ?>
    </p>
<?php else: ?>
    <div class="tabel-wrap">
        <table class="tabel tabel-gestreept">
            <thead>
                <tr>
                    <th scope="col">Datum</th>
                    <th scope="col">Tijd</th>
                    <th scope="col">Baan</th>
<?php if (!$isKlant): ?>
                    <th scope="col">Klant</th>
<?php endif; ?>
                    <th scope="col" class="getal">Spelers</th>
                    <th scope="col" class="getal">Games</th>
                    <th scope="col">Status</th>
                    <th scope="col"><span class="sr-only">Actie</span></th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($reserveringen as $r): ?>
                <tr>
                    <td><?= e(dagNaam($r['datum'])) ?> <?= e(formatDatum($r['datum'])) ?></td>
                    <td><?= e(formatTijd((int) $r['start_uur'])) ?> - <?= e(formatTijd((int) $r['start_uur'] + (int) $r['uren'])) ?></td>
                    <td><?= (int) $r['baan'] ?></td>
<?php if (!$isKlant): ?>
                    <td><?= e($r['klant_naam']) ?></td>
<?php endif; ?>
                    <td class="getal"><?= (int) $r['aantal_spelers'] ?> van <?= gamesAantalSpelerVakken((int) $r['volwassenen'] + (int) $r['kinderen'], (int) $r['aantal_spelers']) ?></td>
                    <td class="getal"><?= (int) $r['aantal_games'] ?></td>
                    <td>
<?php if ($r['status'] === 'geannuleerd'): ?>
                        <span class="badge badge-grijs">Geannuleerd</span>
<?php else: ?>
                        <span class="badge badge-groen">Actief</span>
<?php endif; ?>
                    </td>
                    <td><a class="knop knop-secundair knop-klein" href="games.php?reservering=<?= (int) $r['id'] ?>">Spelers</a></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?= gamesGrafiekSectie($grafiekRijen, 'grafiek-banen', $grafiekTitel, $heeftGrafiekScores) ?>

<?php else: ?>
    <p><a href="games.php">&larr; Terug naar het overzicht</a></p>
    <h1>Spelers en games</h1>
    <p>
        Reservering van <strong><?= e(dagNaam($reservering['datum'])) ?> <?= e(formatDatum($reservering['datum'])) ?></strong>,
        <?= e(formatTijd((int) $reservering['start_uur'])) ?> - <?= e(formatTijd((int) $reservering['start_uur'] + (int) $reservering['uren'])) ?>,
        baan <?= (int) $reservering['baan'] ?><?php if (!$isKlant): ?>, klant <?= e($reservering['klant_naam']) ?><?php endif; ?>.
    </p>
<?php if (!$magWijzigen): ?>
    <p class="melding melding-info">Deze reservering is geannuleerd. Je kunt de spelers alleen bekijken.</p>
<?php endif; ?>

<?php
    // Spelers: net zo opgemaakt als het reserveerformulier (klassen uit style.css en retro.css).
    $volwassenen = (int) $reservering['volwassenen'];
    $kinderen = (int) $reservering['kinderen'];
?>
    <form class="formulier nieuwe-reservering games-spelers-formulier" id="spelers" method="post" action="<?= e($terugUrl) ?>#spelers" novalidate>
        <?= csrfVeld() ?>
        <input type="hidden" name="actie" value="spelers_opslaan">
        <fieldset class="res-deel"<?= $magWijzigen ? '' : ' disabled' ?>>
            <legend>Spelers (<?= count($spelers) ?> van <?= $aantalVakken ?>)</legend>
            <p class="games-personen">
                Op deze reservering: <strong><?= $volwassenen ?> <?= $volwassenen === 1 ? 'volwassene' : 'volwassenen' ?></strong>
                en <strong><?= $kinderen ?> <?= $kinderen === 1 ? 'kind' : 'kinderen' ?></strong>,
                dus <strong><?= $aantalVakken ?> <?= $aantalVakken === 1 ? 'speler' : 'spelers' ?></strong>.
            </p>
<?php if ($personen > MAX_SPELERS_PER_RESERVERING): ?>
            <p class="hulp">Er zijn <?= $personen ?> personen gereserveerd, maar het maximaal aantal spelers is <?= MAX_SPELERS_PER_RESERVERING ?>.</p>
<?php endif; ?>
<?php if ($spelerFouten !== []): ?>
            <p class="melding melding-fout" role="alert">Niet opgeslagen: verbeter de rode vakken.</p>
<?php endif; ?>
            <ol class="games-spelervakken">
<?php for ($vak = 0; $vak < $aantalVakken; $vak++): $veldId = 'speler-' . ($vak + 1); $fout = $spelerFouten[$vak] ?? null; ?>
                <li class="veld<?= $fout !== null ? ' veld-met-fout' : '' ?>">
                    <label for="<?= $veldId ?>">Speler <?= $vak + 1 ?></label>
                    <input type="text" id="<?= $veldId ?>" name="spelers[<?= $vak ?>]" value="<?= e($spelerInvoer[$vak] ?? '') ?>"
                           maxlength="<?= GAMES_MAX_NAAM_LENGTE ?>" autocomplete="off" placeholder="Naam van speler <?= $vak + 1 ?>"<?= $fout !== null ? ' aria-describedby="fout-' . $veldId . '"' : '' ?>>
<?php if ($fout !== null): ?>
                    <p class="veld-fout" id="fout-<?= $veldId ?>"><?= e($fout) ?></p>
<?php endif; ?>
                </li>
<?php endfor; ?>
            </ol>
<?php if ($magWijzigen): ?>
            <p class="hulp">Typ alleen de namen en klik op Spelers opslaan. Een leeg vak telt niet mee.
                Let op: maak je het vak van een speler leeg, dan worden ook zijn scores verwijderd.</p>
            <button class="knop knop-primair knop-blok" type="submit">Spelers opslaan</button>
<?php else: ?>
            <p class="hulp">Deze reservering is geannuleerd, dus de spelers kunnen niet meer veranderen.</p>
<?php endif; ?>
        </fieldset>
    </form>

    <section class="kaart-formulier games-games" id="games">
        <h2>Games (<?= count($games) ?> van <?= MAX_GAMES_PER_RESERVERING ?>)</h2>
<?php if ($games === []): ?>
        <p>Er zijn nog geen games.</p>
<?php else: ?>
        <ul class="games-spelers">
<?php foreach ($games as $game): $gid = (int) $game['id']; $aantalScores = count($scores[$gid] ?? []); ?>
            <li>
                <span class="games-speler-naam">Game <?= (int) $game['volgnummer'] ?>
                    <span class="hulp">(<?= $aantalScores ?> <?= $aantalScores === 1 ? 'score' : 'scores' ?>)</span></span>
<?php if ($magWijzigen): ?>
                <form method="post" action="<?= e($terugUrl) ?>#games">
                    <?= csrfVeld() ?>
                    <input type="hidden" name="actie" value="game_verwijderen">
                    <input type="hidden" name="game_id" value="<?= $gid ?>">
                    <button class="knop knop-gevaar knop-klein" type="submit">Verwijder<span class="sr-only"> game <?= (int) $game['volgnummer'] ?></span></button>
                </form>
<?php endif; ?>
            </li>
<?php endforeach; ?>
        </ul>
<?php if ($magWijzigen): ?>
        <p class="hulp">Let op: als je een game verwijdert, worden ook de scores van die game verwijderd. De andere games worden opnieuw genummerd.</p>
<?php endif; ?>
<?php endif; ?>
<?php if ($magWijzigen): ?>
<?php if (count($games) >= MAX_GAMES_PER_RESERVERING): ?>
        <p>Het maximum van <?= MAX_GAMES_PER_RESERVERING ?> games is bereikt. Verwijder eerst een game.</p>
<?php else: ?>
        <form method="post" action="<?= e($terugUrl) ?>#games">
            <?= csrfVeld() ?>
            <input type="hidden" name="actie" value="game_toevoegen">
            <button class="knop knop-primair" type="submit">Game <?= (int) gamesVolgendeVolgnummer(array_column($games, 'volgnummer')) ?> toevoegen</button>
        </form>
<?php endif; ?>
<?php endif; ?>
    </section>

    <section class="games-scores" id="scores">
        <h2>Scores</h2>
<?php if ($games === []): ?>
        <p>Er zijn nog geen games bij deze reservering. Voeg hierboven bij Games eerst een game toe om scores in te vullen.</p>
<?php elseif ($spelers === []): ?>
        <p>Voeg eerst spelers toe om scores in te vullen.</p>
<?php else: ?>
<?php if ($scoreFouten !== []): ?>
        <?= meldingHtml('fout', 'Een score is een heel getal van 0 tot en met ' . MAX_SCORE . '. Controleer de rood gemarkeerde vakken.') ?>
<?php endif; ?>
<?php if ($magWijzigen): ?>
        <form method="post" action="<?= e($terugUrl) ?>#scores" novalidate>
            <?= csrfVeld() ?>
            <input type="hidden" name="actie" value="scores_opslaan">
<?php endif; ?>
            <div class="tabel-wrap">
                <table class="tabel tabel-gestreept games-scoretabel">
                    <caption class="sr-only">Scores per speler en per game</caption>
                    <thead>
                        <tr>
                            <th scope="col">Speler</th>
<?php foreach ($games as $game): ?>
                            <th scope="col" class="getal">Game <?= (int) $game['volgnummer'] ?></th>
<?php endforeach; ?>
                            <th scope="col" class="getal">Totaal</th>
                            <th scope="col" class="getal">Beste</th>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach ($spelers as $speler): $sid = (int) $speler['id']; ?>
                        <tr>
                            <th scope="row"><?= e($speler['naam']) ?></th>
<?php foreach ($games as $game): $gid = (int) $game['id'];
    $heeftFout = isset($scoreFouten[$gid][$sid]);
    $waarde = $scoreInvoer !== null ? $scoreInvoer[$gid][$sid] : (isset($scores[$gid][$sid]) ? (string) $scores[$gid][$sid] : ''); ?>
                            <td class="getal">
<?php if ($magWijzigen): ?>
                                <label class="sr-only" for="score-<?= $gid ?>-<?= $sid ?>">Score <?= e($speler['naam']) ?>, game <?= (int) $game['volgnummer'] ?></label>
                                <input class="games-score-invoer<?= $heeftFout ? ' games-score-fout' : '' ?>" type="text" inputmode="numeric" maxlength="3"
                                       id="score-<?= $gid ?>-<?= $sid ?>" name="score[<?= $gid ?>][<?= $sid ?>]" value="<?= e($waarde) ?>"<?= $heeftFout ? ' aria-invalid="true"' : '' ?>>
<?php else: ?>
                                <?= $waarde === '' ? '&ndash;' : e($waarde) ?>
<?php endif; ?>
                            </td>
<?php endforeach; ?>
                            <td class="getal"><?= (int) $statistiek[$sid]['totaal'] ?></td>
                            <td class="getal"><?= $statistiek[$sid]['beste'] === null ? '&ndash;' : (int) $statistiek[$sid]['beste'] ?></td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php if ($magWijzigen): ?>
            <button class="knop knop-primair games-scores-knop" type="submit">Scores opslaan</button>
        </form>
<?php endif; ?>
<?php endif; ?>
    </section>
<?= gamesGrafiekSectie($grafiekRijen, 'grafiek-spelers', $grafiekTitel, $heeftGrafiekScores) ?>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
