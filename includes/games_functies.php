<?php
// Eigen functies en SQL van het deel "games". Laad in je eigen pagina met: require_once __DIR__ . '/includes/games_functies.php';
// Gebruik Nederlandse camelCase-namen met een voorvoegsel dat past bij jouw deel.

/**
 * Eis 6: de reserveringen die de ingelogde gebruiker op de gamespagina mag zien.
 * Een klant ziet alleen zijn eigen reserveringen; een medewerker of beheerder ziet ze allemaal.
 * Per reservering ook het aantal spelers en games (voor de eisen 7 t/m 10).
 */
function gamesReserveringenVoorGebruiker(PDO $pdo, array $gebruiker): array
{
    $sql = 'SELECT r.id, r.datum, r.start_uur, r.uren, r.volwassenen, r.kinderen, r.status, b.nummer AS baan,
                   COALESCE(CONCAT(g.voornaam, \' \', g.achternaam), r.gast_naam, \'Onbekend\') AS klant_naam,
                   (SELECT COUNT(*) FROM spelers s WHERE s.reservering_id = r.id) AS aantal_spelers,
                   (SELECT COUNT(*) FROM games ga WHERE ga.reservering_id = r.id) AS aantal_games
            FROM reserveringen r
            JOIN banen b ON b.id = r.baan_id
            LEFT JOIN gebruikers g ON g.id = r.klant_id';
    $parameters = [];
    if ($gebruiker['rol'] === 'klant') {
        $sql .= ' WHERE r.klant_id = ?';
        $parameters[] = $gebruiker['id'];
    }
    $sql .= ' ORDER BY r.datum DESC, r.start_uur DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parameters);
    return $stmt->fetchAll();
}

// --- Eis 7: medespelers ------------------------------------------------------

const GAMES_MAX_NAAM_LENGTE = 60;   // past bij spelers.naam VARCHAR(60)

/**
 * Eén reservering, alleen als de gebruiker die mag zien: een klant alleen de eigen, een medewerker alles.
 * Geeft null als de reservering niet bestaat of niet van deze klant is.
 */
function gamesHaalReservering(PDO $pdo, int $reserveringId, array $gebruiker): ?array
{
    $sql = 'SELECT r.id, r.klant_id, r.datum, r.start_uur, r.uren, r.volwassenen, r.kinderen, r.status, b.nummer AS baan,
                   COALESCE(CONCAT(g.voornaam, \' \', g.achternaam), r.gast_naam, \'Onbekend\') AS klant_naam
            FROM reserveringen r
            JOIN banen b ON b.id = r.baan_id
            LEFT JOIN gebruikers g ON g.id = r.klant_id
            WHERE r.id = ?';
    $parameters = [$reserveringId];
    if ($gebruiker['rol'] === 'klant') {
        $sql .= ' AND r.klant_id = ?';
        $parameters[] = $gebruiker['id'];
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parameters);
    return $stmt->fetch() ?: null;
}

/** Alle spelers van een reservering, in volgorde van toevoegen. */
function gamesSpelers(PDO $pdo, int $reserveringId): array
{
    $stmt = $pdo->prepare('SELECT id, naam FROM spelers WHERE reservering_id = ? ORDER BY id');
    $stmt->execute([$reserveringId]);
    return $stmt->fetchAll();
}

/**
 * Hoeveel invulvakken voor spelers er komen: het aantal gereserveerde personen,
 * minimaal 1, maximaal MAX_SPELERS_PER_RESERVERING. Staan er al meer spelers in, dan zoveel vakken.
 */
function gamesAantalSpelerVakken(int $personen, int $aantalSpelers): int
{
    return max(1, min(MAX_SPELERS_PER_RESERVERING, max($personen, $aantalSpelers)));
}

/**
 * Controleert de ingevulde namen (zonder database, getest in tests/games_test.php).
 * $invoer: wat er uit het formulier komt (spelers[0], spelers[1], ...). Alleen vakken 0 t/m $aantalVakken-1 tellen.
 * Geeft ['namen' => [vak => naam of ''], 'fouten' => [vak => melding]].
 */
function gamesVerwerkSpelerInvoer(mixed $invoer, int $aantalVakken): array
{
    $invoer = is_array($invoer) ? $invoer : [];
    $uitkomst = ['namen' => [], 'fouten' => []];
    $gezien = [];
    for ($vak = 0; $vak < $aantalVakken; $vak++) {
        $waarde = $invoer[$vak] ?? '';
        $naam = is_string($waarde) ? trim($waarde) : '';
        $uitkomst['namen'][$vak] = $naam;
        if ($naam === '') {
            continue;   // leeg vak: geen speler
        }
        if (mb_strlen($naam) > GAMES_MAX_NAAM_LENGTE) {
            $uitkomst['fouten'][$vak] = 'De naam mag maximaal ' . GAMES_MAX_NAAM_LENGTE . ' tekens hebben.';
        } elseif (isset($gezien[mb_strtolower($naam)])) {
            $uitkomst['fouten'][$vak] = 'Deze naam staat er al. Gebruik bijvoorbeeld ook een achternaam.';
        }
        $gezien[mb_strtolower($naam)] = true;
    }
    return $uitkomst;
}

/**
 * Slaat de spelerslijst op in één transactie. Vak 1 hoort bij de eerste bestaande speler, enzovoort.
 * Naam veranderd: de naam wordt aangepast (scores blijven). Vak leeg gemaakt: de speler en zijn scores
 * worden verwijderd (ON DELETE CASCADE). Nieuw vak ingevuld: de speler wordt toegevoegd.
 */
function gamesSlaSpelersOp(PDO $pdo, int $reserveringId, array $bestaande, array $namen): void
{
    $toevoegen = $pdo->prepare('INSERT INTO spelers (reservering_id, naam) VALUES (?, ?)');
    $wijzigen = $pdo->prepare('UPDATE spelers SET naam = ? WHERE id = ? AND reservering_id = ?');
    $verwijderen = $pdo->prepare('DELETE FROM spelers WHERE id = ? AND reservering_id = ?');
    $pdo->beginTransaction();
    try {
        foreach ($namen as $vak => $naam) {
            $speler = $bestaande[$vak] ?? null;
            if ($speler === null) {
                if ($naam !== '') {
                    $toevoegen->execute([$reserveringId, $naam]);
                }
            } elseif ($naam === '') {
                $verwijderen->execute([(int) $speler['id'], $reserveringId]);
            } elseif ($naam !== $speler['naam']) {
                $wijzigen->execute([$naam, (int) $speler['id'], $reserveringId]);
            }
        }
        $pdo->commit();
    } catch (Throwable $fout) {
        $pdo->rollBack();
        throw $fout;
    }
}

// --- Eis 8: scores -------------------------------------------------------------

/** Alle games van een reservering, op volgnummer. */
function gamesGames(PDO $pdo, int $reserveringId): array
{
    $stmt = $pdo->prepare('SELECT id, volgnummer FROM games WHERE reservering_id = ? ORDER BY volgnummer');
    $stmt->execute([$reserveringId]);
    return $stmt->fetchAll();
}

// --- Eis 9: games toevoegen en verwijderen --------------------------------------

/**
 * Het volgnummer voor een nieuwe game (zonder database, getest in tests/games_test.php).
 * $volgnummers zijn de volgnummers van de games die er al zijn.
 * Geeft null als het maximum (MAX_GAMES_PER_RESERVERING) al bereikt is.
 */
function gamesVolgendeVolgnummer(array $volgnummers): ?int
{
    if (count($volgnummers) >= MAX_GAMES_PER_RESERVERING) {
        return null;
    }
    return $volgnummers === [] ? 1 : max(array_map('intval', $volgnummers)) + 1;
}

/**
 * Nieuwe volgnummers na het verwijderen van een game, zodat de games weer 1, 2, 3 ... heten
 * (zonder database, getest). $games op volgorde van volgnummer. Geeft alleen de games die
 * een ander nummer krijgen: [game_id => nieuw volgnummer].
 */
function gamesHernummer(array $games): array
{
    $wijzigingen = [];
    $nummer = 1;
    foreach ($games as $game) {
        if ((int) $game['volgnummer'] !== $nummer) {
            $wijzigingen[(int) $game['id']] = $nummer;
        }
        $nummer++;
    }
    return $wijzigingen;
}

/** Voegt een game toe. Geeft het nieuwe volgnummer, of null als er al het maximum aan games is. */
function gamesVoegGameToe(PDO $pdo, int $reserveringId): ?int
{
    $volgnummer = gamesVolgendeVolgnummer(array_column(gamesGames($pdo, $reserveringId), 'volgnummer'));
    if ($volgnummer === null) {
        return null;
    }
    $stmt = $pdo->prepare('INSERT INTO games (reservering_id, volgnummer) VALUES (?, ?)');
    $stmt->execute([$reserveringId, $volgnummer]);
    return $volgnummer;
}

/**
 * Verwijdert een game van deze reservering; de scores gaan mee (ON DELETE CASCADE).
 * Daarna worden de overige games opnieuw genummerd. Alles in één transactie.
 * Geeft false als de game niet bij deze reservering hoort.
 */
function gamesVerwijderGame(PDO $pdo, int $reserveringId, int $gameId): bool
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('DELETE FROM games WHERE id = ? AND reservering_id = ?');
        $stmt->execute([$gameId, $reserveringId]);
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return false;
        }
        // Van laag naar hoog: dan is het nieuwe nummer altijd vrij (UNIQUE-sleutel).
        $hernummer = $pdo->prepare('UPDATE games SET volgnummer = ? WHERE id = ? AND reservering_id = ?');
        foreach (gamesHernummer(gamesGames($pdo, $reserveringId)) as $id => $nummer) {
            $hernummer->execute([$nummer, $id, $reserveringId]);
        }
        $pdo->commit();
        return true;
    } catch (Throwable $fout) {
        $pdo->rollBack();
        throw $fout;
    }
}

/** Alle scores van een reservering als [game_id][speler_id] => punten. */
function gamesScores(PDO $pdo, int $reserveringId): array
{
    $stmt = $pdo->prepare('SELECT sc.game_id, sc.speler_id, sc.punten
                           FROM scores sc JOIN games ga ON ga.id = sc.game_id
                           WHERE ga.reservering_id = ?');
    $stmt->execute([$reserveringId]);
    $scores = [];
    foreach ($stmt->fetchAll() as $rij) {
        $scores[(int) $rij['game_id']][(int) $rij['speler_id']] = (int) $rij['punten'];
    }
    return $scores;
}

/**
 * Controleert het scoreformulier (zonder database, getest in tests/games_test.php).
 * $invoer komt uit $_POST['score'] als [game_id][speler_id] => tekst. Alleen ids uit $gameIds en
 * $spelerIds tellen mee, zodat niemand scores bij een andere reservering kan zetten.
 * Een leeg veld betekent: geen score (een bestaande score wordt dan gewist).
 * Geeft ['scores' => [game_id][speler_id] => int|null, 'invoer' => tekst per veld, 'fouten' => [game_id][speler_id] => true].
 */
function gamesVerwerkScoreInvoer(mixed $invoer, array $gameIds, array $spelerIds): array
{
    $uitkomst = ['scores' => [], 'invoer' => [], 'fouten' => []];
    $invoer = is_array($invoer) ? $invoer : [];
    foreach ($gameIds as $gameId) {
        foreach ($spelerIds as $spelerId) {
            $waarde = $invoer[$gameId][$spelerId] ?? '';
            $tekst = is_string($waarde) ? trim($waarde) : '';
            $uitkomst['invoer'][$gameId][$spelerId] = $tekst;
            if ($tekst === '') {
                $uitkomst['scores'][$gameId][$spelerId] = null;
                continue;
            }
            $punten = valideerScore($tekst);
            if ($punten === null) {
                $uitkomst['fouten'][$gameId][$spelerId] = true;
            } else {
                $uitkomst['scores'][$gameId][$spelerId] = $punten;
            }
        }
    }
    return $uitkomst;
}

/** Slaat de scores op in één transactie: invoeren, wijzigen of (bij null) wissen. */
function gamesSlaScoresOp(PDO $pdo, array $scores): void
{
    $opslaan = $pdo->prepare('INSERT INTO scores (game_id, speler_id, punten) VALUES (?, ?, ?)
                              ON DUPLICATE KEY UPDATE punten = VALUES(punten)');
    $wissen = $pdo->prepare('DELETE FROM scores WHERE game_id = ? AND speler_id = ?');
    $pdo->beginTransaction();
    try {
        foreach ($scores as $gameId => $perSpeler) {
            foreach ($perSpeler as $spelerId => $punten) {
                if ($punten === null) {
                    $wissen->execute([$gameId, $spelerId]);
                } else {
                    $opslaan->execute([$gameId, $spelerId, $punten]);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $fout) {
        $pdo->rollBack();
        throw $fout;
    }
}

/** Totaal, aantal gespeelde games en beste score per speler: [speler_id] => ['totaal', 'aantal', 'beste']. */
function gamesSpelerStatistiek(array $scores, array $spelerIds): array
{
    $statistiek = [];
    foreach ($spelerIds as $spelerId) {
        $punten = [];
        foreach ($scores as $perSpeler) {
            if (isset($perSpeler[$spelerId])) {
                $punten[] = $perSpeler[$spelerId];
            }
        }
        $statistiek[$spelerId] = [
            'totaal' => array_sum($punten),
            'aantal' => count($punten),
            'beste'  => $punten === [] ? null : max($punten),
        ];
    }
    return $statistiek;
}

// --- Eis 10: grafiek per baan ------------------------------------------------

/** Gemiddelde score, afgerond op een heel getal. Geeft null als er nog geen scores zijn. */
function gamesGemiddelde(int $totaal, int $aantal): ?int
{
    return $aantal === 0 ? null : (int) round($totaal / $aantal);
}

/**
 * De gemiddelde score per baan, voor alle banen (ook banen zonder scores).
 * Een klant ziet alleen de scores van zijn eigen reserveringen, een medewerker alle scores.
 * Geeft per baan ['baan' => nummer, 'totaal' => som, 'aantal' => aantal scores].
 */
function gamesScoresPerBaan(PDO $pdo, array $gebruiker): array
{
    // Het klantfilter staat in de ON, zodat banen zonder scores toch in de lijst blijven.
    $sql = 'SELECT b.nummer AS baan, COALESCE(SUM(sc.punten), 0) AS totaal, COUNT(sc.punten) AS aantal
            FROM banen b
            LEFT JOIN reserveringen r ON r.baan_id = b.id' . ($gebruiker['rol'] === 'klant' ? ' AND r.klant_id = ?' : '') . '
            LEFT JOIN games ga ON ga.reservering_id = r.id
            LEFT JOIN scores sc ON sc.game_id = ga.id
            GROUP BY b.id, b.nummer
            ORDER BY b.nummer';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($gebruiker['rol'] === 'klant' ? [$gebruiker['id']] : []);
    return $stmt->fetchAll();
}

/** Rijen voor de grafiek op het overzicht: één staaf per baan met de gemiddelde score. */
function gamesGrafiekBanen(array $perBaan): array
{
    $rijen = [];
    foreach ($perBaan as $baan) {
        $aantal = (int) $baan['aantal'];
        $rijen[] = [
            'label'  => 'Baan ' . (int) $baan['baan'],
            'waarde' => gamesGemiddelde((int) $baan['totaal'], $aantal),
            'extra'  => $aantal . ($aantal === 1 ? ' score' : ' scores'),
        ];
    }
    return $rijen;
}

/** Rijen voor de grafiek bij één reservering (één baan): één staaf per speler met zijn gemiddelde. */
function gamesGrafiekSpelers(array $spelers, array $statistiek): array
{
    $rijen = [];
    foreach ($spelers as $speler) {
        $st = $statistiek[(int) $speler['id']] ?? ['totaal' => 0, 'aantal' => 0];
        $rijen[] = [
            'label'  => $speler['naam'],
            'waarde' => gamesGemiddelde((int) $st['totaal'], (int) $st['aantal']),
            'extra'  => $st['aantal'] . ($st['aantal'] === 1 ? ' game' : ' games'),
        ];
    }
    return $rijen;
}

/**
 * Tekent een liggende staafgrafiek als SVG (zonder JavaScript en zonder inline style, past bij de CSP).
 * De as loopt altijd van 0 tot MAX_SCORE, zodat grafieken met elkaar te vergelijken zijn.
 * $rijen: [['label' => tekst, 'waarde' => int|null, 'extra' => tekst], ...]
 */
function gamesGrafiekSvg(array $rijen, string $id, string $titel): string
{
    $h = fn(string $t): string => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
    $breedte = 360; $labelBreedte = 96; $staafRuimte = 216; $boven = 24; $rijHoogte = 30; $staafHoogte = 16;
    $hoogte = $boven + count($rijen) * $rijHoogte + 6;
    $svg = '<svg class="games-grafiek" viewBox="0 0 ' . $breedte . ' ' . $hoogte . '" role="img" aria-labelledby="' . $h($id) . '-titel">'
         . '<title id="' . $h($id) . '-titel">' . $h($titel) . '</title>';
    // rasterlijnen en getallen langs de as: 0, 100, 200, 300
    for ($stap = 0; $stap <= MAX_SCORE; $stap += 100) {
        $x = $labelBreedte + (int) round($stap / MAX_SCORE * $staafRuimte);
        $svg .= '<line class="games-grafiek-raster" x1="' . $x . '" y1="' . ($boven - 6) . '" x2="' . $x . '" y2="' . ($hoogte - 4) . '"/>'
              . '<text class="games-grafiek-as" x="' . $x . '" y="14" text-anchor="middle">' . $stap . '</text>';
    }
    foreach ($rijen as $i => $rij) {
        $y = $boven + $i * $rijHoogte + (int) (($rijHoogte - $staafHoogte) / 2);
        $midden = $y + (int) ($staafHoogte / 2) + 5;
        $label = mb_strlen($rij['label']) > 11 ? mb_substr($rij['label'], 0, 10) . '…' : $rij['label'];
        $tip = $rij['label'] . ': ' . ($rij['waarde'] === null ? 'nog geen scores' : 'gemiddeld ' . $rij['waarde'] . ' (' . $rij['extra'] . ')');
        $svg .= '<g class="games-grafiek-rij"><title>' . $h($tip) . '</title>'
              . '<text class="games-grafiek-label" x="' . ($labelBreedte - 10) . '" y="' . $midden . '" text-anchor="end">' . $h($label) . '</text>';
        if ($rij['waarde'] === null) {
            $svg .= '<text class="games-grafiek-leeg" x="' . ($labelBreedte + 6) . '" y="' . $midden . '">nog geen scores</text>';
        } else {
            $lengte = max(4, (int) round(min($rij['waarde'], MAX_SCORE) / MAX_SCORE * $staafRuimte));
            $svg .= '<rect class="games-grafiek-staaf" x="' . $labelBreedte . '" y="' . $y . '" width="' . $lengte . '" height="' . $staafHoogte . '" rx="4"/>'
                  . '<text class="games-grafiek-waarde" x="' . ($labelBreedte + $lengte + 6) . '" y="' . $midden . '">' . (int) $rij['waarde'] . '</text>';
        }
        $svg .= '</g>';
    }
    return $svg . '</svg>';
}

/**
 * Het blok met de grafiek, plus dezelfde gegevens als tabel (voor schermlezers en wie liever getallen leest).
 * Zonder scores komt er alleen een korte uitleg in plaats van een lege grafiek.
 */
function gamesGrafiekSectie(array $rijen, string $id, string $titel, bool $heeftScores): string
{
    $h = fn(string $t): string => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
    $html = '<section class="kaart-formulier games-grafiek-blok" id="' . $h($id) . '"><h2>' . $h($titel) . '</h2>';
    if (!$heeftScores) {
        return $html . '<p>Er zijn nog geen scores, dus er is nog geen grafiek. Vul eerst scores in.</p></section>';
    }
    $html .= '<p class="hulp">Elke staaf is de gemiddelde score per game (0 tot en met ' . MAX_SCORE . ').</p>'
           . gamesGrafiekSvg($rijen, $id, $titel)
           . '<details class="games-grafiek-tabel"><summary>Bekijk als tabel</summary><div class="tabel-wrap">'
           . '<table class="tabel tabel-gestreept"><thead><tr><th scope="col">Naam</th><th scope="col" class="getal">Gemiddelde</th><th scope="col" class="getal">Aantal</th></tr></thead><tbody>';
    foreach ($rijen as $rij) {
        $html .= '<tr><th scope="row">' . $h($rij['label']) . '</th><td class="getal">'
               . ($rij['waarde'] === null ? '&ndash;' : (int) $rij['waarde']) . '</td><td class="getal">' . $h($rij['extra']) . '</td></tr>';
    }
    return $html . '</tbody></table></div></details></section>';
}
