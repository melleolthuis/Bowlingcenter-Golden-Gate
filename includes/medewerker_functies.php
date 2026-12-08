<?php
// Eigen functies en SQL van het deel "medewerker" (beschikbare banen en bezetting).
// Laad in je eigen pagina met: require_once __DIR__ . '/includes/medewerker_functies.php';
//
// Een reservering is in deze functies een rij (array) met minimaal:
//   id, baan_id, start_uur, uren, status ('actief' of 'geannuleerd')
// De eindtijd is start_uur + uren (exclusief): 14 + 2 = 16 betekent 14:00 tot 16:00.

// ---------------------------------------------------------------------------
// Pure functies (geen database): getest in tests/medewerker_test.php
// ---------------------------------------------------------------------------

/** Alleen de actieve reserveringen (geannuleerde tellen nergens mee). */
function medewerkerActieve(array $reserveringen): array
{
    return array_values(array_filter($reserveringen, fn($r) => $r['status'] === 'actief'));
}

/**
 * Hoeveel baanuren zijn er bezet op deze dag? Een baanuur = 1 baan gedurende 1 uur.
 * Uren buiten de openingstijden tellen niet mee (voor het geval er rommel in de data zit).
 */
function medewerkerBezetteBaanuren(array $reserveringen, string $datum): int
{
    $open = OPEN_UUR;
    $sluit = sluitUur($datum);
    $totaal = 0;
    foreach (medewerkerActieve($reserveringen) as $r) {
        $van = max($r['start_uur'], $open);
        $tot = min($r['start_uur'] + $r['uren'], $sluit);
        $totaal += max(0, $tot - $van);
    }
    return $totaal;
}

/** Bezettingsgraad van de dag in hele procenten: bezette baanuren / beschikbare baanuren. */
function medewerkerBezettingsgraad(array $reserveringen, string $datum): int
{
    $beschikbaar = AANTAL_BANEN * (sluitUur($datum) - OPEN_UUR);
    $bezet = medewerkerBezetteBaanuren($reserveringen, $datum);
    return (int) round($bezet / $beschikbaar * 100);
}

/**
 * Rooster voor het dagoverzicht: $raster[baan_id][uur] = de reservering die dat uur de baan bezet.
 * Een reservering van 2 uur komt dus op 2 plaatsen in het rooster. Lege uren ontbreken.
 */
function medewerkerBouwRaster(array $reserveringen): array
{
    $raster = [];
    foreach (medewerkerActieve($reserveringen) as $r) {
        for ($uur = $r['start_uur']; $uur < $r['start_uur'] + $r['uren']; $uur++) {
            $raster[$r['baan_id']][$uur] = $r;
        }
    }
    return $raster;
}

/**
 * Is deze baan vrij voor het tijdslot? $reserveringenOpBaan zijn de reserveringen van die ene baan op die dag.
 * $negeerId: bij wijzigen telt de reservering zelf niet als botsing.
 */
function medewerkerIsBaanVrij(array $reserveringenOpBaan, int $startUur, int $uren, ?int $negeerId = null): bool
{
    foreach (medewerkerActieve($reserveringenOpBaan) as $r) {
        if ($negeerId !== null && (int) $r['id'] === $negeerId) {
            continue;
        }
        if (tijdenOverlappen($startUur, $uren, (int) $r['start_uur'], (int) $r['uren'])) {
            return false;
        }
    }
    return true;
}

/**
 * Welke banen zijn vrij? $banen: rijen met id, nummer en hekjes. $reserveringen: alle reserveringen van de dag.
 * Met $alleenHekjes krijg je alleen banen met automatische hekjes (voor kinderen).
 */
function medewerkerVrijeBanen(array $banen, array $reserveringen, int $startUur, int $uren, bool $alleenHekjes = false, ?int $negeerId = null): array
{
    $vrij = [];
    foreach ($banen as $baan) {
        if ($alleenHekjes && !$baan['hekjes']) {
            continue;
        }
        $opDezeBaan = array_filter($reserveringen, fn($r) => (int) $r['baan_id'] === (int) $baan['id']);
        if (medewerkerIsBaanVrij($opDezeBaan, $startUur, $uren, $negeerId)) {
            $vrij[] = $baan;
        }
    }
    return $vrij;
}

// ---------------------------------------------------------------------------
// Database-functies (prepared statements)
// ---------------------------------------------------------------------------

/** Alle reserveringen van een dag (ook geannuleerde), met baannummer en klantnaam (account of gast). */
function medewerkerReserveringenVanDag(PDO $pdo, string $datum): array
{
    $stmt = $pdo->prepare(
        "SELECT r.*, b.nummer AS baan_nummer, b.hekjes,
                COALESCE(CONCAT(g.voornaam, ' ', g.achternaam), r.gast_naam) AS klantnaam
         FROM reserveringen r
         JOIN banen b ON b.id = r.baan_id
         LEFT JOIN gebruikers g ON g.id = r.klant_id
         WHERE r.datum = ?
         ORDER BY r.start_uur, b.nummer"
    );
    $stmt->execute([$datum]);
    return $stmt->fetchAll();
}

/** Alle banen, op nummer. */
function medewerkerAlleBanen(PDO $pdo): array
{
    return $pdo->query('SELECT id, nummer, hekjes FROM banen ORDER BY nummer')->fetchAll();
}

/** Vrije banen voor een datum en tijdslot: haalt de data op en laat medewerkerVrijeBanen() rekenen. */
function medewerkerBeschikbareBanen(PDO $pdo, string $datum, int $startUur, int $uren, bool $alleenHekjes = false, ?int $negeerReserveringId = null): array
{
    return medewerkerVrijeBanen(
        medewerkerAlleBanen($pdo),
        medewerkerReserveringenVanDag($pdo, $datum),
        $startUur,
        $uren,
        $alleenHekjes,
        $negeerReserveringId
    );
}
