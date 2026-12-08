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
