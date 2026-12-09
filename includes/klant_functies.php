<?php
// Eigen functies en SQL van het deel "klant". Laad in je eigen pagina met: require_once __DIR__ . '/includes/klant_functies.php';
// Gebruik Nederlandse camelCase-namen met een voorvoegsel dat past bij jouw deel.

// --- Reserveren door de klant: concept tussen formulier en controlepagina ---
// Het concept (alleen gevalideerde formulierwaarden) staat in $_SESSION. Prijs en baan staan er bewust niet in:
// die rekent de server bij het bevestigen opnieuw uit.

/** De velden die de klant invult. Alles wat niet in deze lijst staat (baan, prijs, ...) wordt genegeerd. */
const KLANT_CONCEPT_VELDEN = [
    'klant_telefoon', 'datum', 'start_uur', 'uren', 'alleen_hekjes', 'volwassenen', 'kinderen',
    'snackpakket', 'kinderpartij', 'vrijgezellenfeest', 'opmerking',
];

/** Alleen de bekende velden, als tekst; de baan is altijd automatisch (0). Pure functie. */
function klantConceptWaarden(array $invoer): array
{
    $w = [];
    foreach (KLANT_CONCEPT_VELDEN as $veld) {
        $w[$veld] = trim((string) ($invoer[$veld] ?? ''));
    }
    $w['baan'] = '0';
    return $w;
}

/** Zet de waarden om naar de gegevens voor medewerkerMaakReservering(). Pure functie. */
function klantConceptNaarGegevens(int $klantId, array $w): array
{
    return [
        'klant_id' => $klantId, 'gast_naam' => null, 'gast_email' => null,
        'gast_telefoon' => $w['klant_telefoon'] === '' ? null : $w['klant_telefoon'],
        'baan_nummer' => 0, 'alleen_hekjes' => $w['alleen_hekjes'] === '1',
        'datum' => $w['datum'], 'start_uur' => (int) $w['start_uur'], 'uren' => (int) $w['uren'],
        'volwassenen' => (int) $w['volwassenen'], 'kinderen' => (int) $w['kinderen'],
        'snackpakket' => $w['snackpakket'], 'kinderpartij' => $w['kinderpartij'] === '1',
        'vrijgezellenfeest' => $w['vrijgezellenfeest'] === '1', 'opmerking' => $w['opmerking'],
        'gemaakt_door' => $klantId,
    ];
}

/** Volledige controle van een concept: velden en beschikbaarheid. Geeft fouten per veld (leeg = goed). */
function klantValideerConcept(PDO $pdo, int $klantId, array $w): array
{
    $fouten = medewerkerValideerContact('account', ['klant_id' => (string) $klantId, 'klant_telefoon' => $w['klant_telefoon']])
        + medewerkerValideerReservering($w);
    if (!$fouten && !medewerkerBeschikbareBanen($pdo, $w['datum'], (int) $w['start_uur'], (int) $w['uren'], $w['alleen_hekjes'] === '1')) {
        $fouten['starttijd'] = 'Op dit tijdstip is geen baan meer vrij. Kies een andere tijd of dag.';
    }
    return $fouten;
}

/** Bewaar een gevalideerd concept voor de controlepagina (gedeelde sessiehelpers in medewerker_functies.php). */
function klantBewaarConcept(int $klantId, array $w): void
{
    medewerkerBewaarSessieConcept('klant_concept', $klantId, klantConceptWaarden($w));
}

/** Het concept van deze klant, of null. */
function klantLeesConcept(int $klantId): ?array
{
    $w = medewerkerLeesSessieConcept('klant_concept', $klantId);
    return $w === null ? null : klantConceptWaarden($w);
}

function klantWisConcept(): void
{
    medewerkerWisSessieConcept('klant_concept');
}

/** Haal het concept op en wis het meteen: een tweede (dubbele) klik vindt niets meer en maakt dus geen tweede reservering. */
function klantNeemConcept(int $klantId): ?array
{
    $w = medewerkerNeemSessieConcept('klant_concept', $klantId);
    return $w === null ? null : klantConceptWaarden($w);
}

/** Onthoud kort welke reservering net is gemaakt, zodat een dubbele klik ook op de bevestiging uitkomt. */
function klantOnthoudKlaar(int $klantId, int $reserveringId): void
{
    $_SESSION['klant_klaar'] = ['klant_id' => $klantId, 'id' => $reserveringId, 'tijd' => time()];
}

/** Id van de reservering die minder dan 30 seconden geleden is gemaakt, anders null. */
function klantRecenteKlaar(int $klantId, ?int $nu = null): ?int
{
    $k = $_SESSION['klant_klaar'] ?? null;
    if (!is_array($k) || ($k['klant_id'] ?? null) !== $klantId || (($nu ?? time()) - (int) ($k['tijd'] ?? 0)) > 30) {
        return null;
    }
    return (int) $k['id'];
}
