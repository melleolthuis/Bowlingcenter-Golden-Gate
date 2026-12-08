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
