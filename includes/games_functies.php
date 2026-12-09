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
    $sql = 'SELECT r.id, r.datum, r.start_uur, r.uren, r.status, b.nummer AS baan,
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
    $sql = 'SELECT r.id, r.klant_id, r.datum, r.start_uur, r.uren, r.status, b.nummer AS baan,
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
 * Controleert de naam van een nieuwe speler (zonder database, getest in tests/games_test.php).
 * $bestaandeNamen: de namen die al in de spelerslijst staan. Geeft een foutmelding of null als het goed is.
 */
function gamesValideerSpelerNaam(string $naam, array $bestaandeNamen): ?string
{
    $lengte = mb_strlen($naam);
    if ($lengte < 1) {
        return 'Vul de naam van de speler in.';
    }
    if ($lengte > GAMES_MAX_NAAM_LENGTE) {
        return 'De naam mag maximaal ' . GAMES_MAX_NAAM_LENGTE . ' tekens hebben.';
    }
    if (count($bestaandeNamen) >= MAX_SPELERS_PER_RESERVERING) {
        return 'Er kunnen maximaal ' . MAX_SPELERS_PER_RESERVERING . ' spelers bij een reservering.';
    }
    foreach ($bestaandeNamen as $bestaand) {
        if (mb_strtolower($bestaand) === mb_strtolower($naam)) {
            return 'Er staat al een speler met deze naam in de lijst.';
        }
    }
    return null;
}

/** Voegt een speler toe aan een reservering. */
function gamesVoegSpelerToe(PDO $pdo, int $reserveringId, string $naam): void
{
    $stmt = $pdo->prepare('INSERT INTO spelers (reservering_id, naam) VALUES (?, ?)');
    $stmt->execute([$reserveringId, $naam]);
}

/**
 * Verwijdert een speler, maar alleen als die bij deze reservering hoort.
 * Zijn scores gaan mee (ON DELETE CASCADE). Geeft true als er echt iets is verwijderd.
 */
function gamesVerwijderSpeler(PDO $pdo, int $reserveringId, int $spelerId): bool
{
    $stmt = $pdo->prepare('DELETE FROM spelers WHERE id = ? AND reservering_id = ?');
    $stmt->execute([$spelerId, $reserveringId]);
    return $stmt->rowCount() > 0;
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
