<?php
// Pure rekenregels en validatie van de casus. Geen database, geen sessie:
// daardoor goed te testen met tests/regels_test.php.

/** Weekend in de zin van de casus: vrijdag, zaterdag en zondag. */
function isWeekend(string $datum): bool
{
    return in_array((int) date('N', strtotime($datum)), [5, 6, 7], true);
}

function sluitUur(string $datum): int
{
    return isWeekend($datum) ? SLUIT_WEEKEND : SLUIT_DOORWEEKS;
}

/** Tarief voor één uur dat begint om $uur. */
function tariefVoorUur(string $datum, int $uur): float
{
    if (!isWeekend($datum)) {
        return TARIEF_DOORWEEKS;
    }
    return $uur < AVOND_TARIEF_VANAF ? TARIEF_WEEKEND_MIDDAG : TARIEF_WEEKEND_AVOND;
}

/** Totaalprijs: elk gespeeld uur wordt apart verrekend (een reservering kan over 18:00 heen lopen). */
function berekenPrijs(string $datum, int $startUur, int $uren): float
{
    $totaal = 0.0;
    for ($u = $startUur; $u < $startUur + $uren; $u++) {
        $totaal += tariefVoorUur($datum, $u);
    }
    return $totaal;
}

/**
 * De extra kosten als regels: omschrijving => bedrag. $g: volwassenen, kinderen, snackpakket, kinderpartij, vrijgezellenfeest.
 * Het snackpakket (eten en drinken) is per persoon, de kinderpartij per kind, het vrijgezellenfeest een vast bedrag.
 */
function extraKosten(array $g): array
{
    $regels = [];
    $personen = (int) ($g['volwassenen'] ?? 0) + (int) ($g['kinderen'] ?? 0);
    $snack = $g['snackpakket'] ?? 'geen';
    if ((SNACKPRIJZEN[$snack] ?? 0) > 0) {
        $regels[SNACKPAKKETTEN[$snack] . ' (' . $personen . ' x ' . formatEuro(SNACKPRIJZEN[$snack]) . ')'] = $personen * SNACKPRIJZEN[$snack];
    }
    if (!empty($g['kinderpartij'])) {
        $kinderen = (int) ($g['kinderen'] ?? 0);
        $regels['Kinderpartij (' . $kinderen . ' x ' . formatEuro(KINDERPARTIJ_PER_KIND) . ')'] = $kinderen * KINDERPARTIJ_PER_KIND;
    }
    if (!empty($g['vrijgezellenfeest'])) {
        $regels['Vrijgezellenfeest'] = VRIJGEZELLENFEEST_PRIJS;
    }
    return $regels;
}

/** Wat de klant betaalt: de baanhuur plus de extra's. */
function berekenTotaalPrijs(array $g): float
{
    return berekenPrijs($g['datum'], (int) $g['start_uur'], (int) $g['uren']) + array_sum(extraKosten($g));
}

/** Magic bowlen: weekend vanaf 22:00. */
function isMagicBowlen(string $datum, int $uur): bool
{
    return isWeekend($datum) && $uur >= MAGIC_VANAF;
}

function heeftMagicBowlen(string $datum, int $startUur, int $uren): bool
{
    return isWeekend($datum) && ($startUur + $uren) > MAGIC_VANAF;
}

/** Fouten bij het aantal gasten. Leeg = goed. */
function valideerGasten(int $volwassenen, int $kinderen): array
{
    $fouten = [];
    if ($volwassenen < 1) {
        $fouten['volwassenen'] = 'Er moet minimaal 1 volwassene meespelen.';
    }
    if ($kinderen < 0) {
        $fouten['kinderen'] = 'Het aantal kinderen kan niet negatief zijn.';
    }
    if ($kinderen > 0) {
        if ($volwassenen > MAX_VOLW_MET_KIND) {
            $fouten['volwassenen'] = 'Met kinderen mogen er maximaal ' . MAX_VOLW_MET_KIND . ' volwassenen op een baan.';
        }
        if ($kinderen > MAX_KINDEREN) {
            $fouten['kinderen'] = 'Er mogen maximaal ' . MAX_KINDEREN . ' kinderen op een baan.';
        }
    } elseif ($volwassenen > MAX_VOLWASSENEN) {
        $fouten['volwassenen'] = 'Er mogen maximaal ' . MAX_VOLWASSENEN . ' volwassenen op een baan.';
    }
    return $fouten;
}

/** Fouten bij datum, starttijd en aantal uren. $nu is een parameter zodat de test een vaste tijd kan geven. */
function valideerTijdslot(string $datum, int $startUur, int $uren, ?int $nu = null): array
{
    $nu = $nu ?? time();
    $fouten = [];
    $d = DateTime::createFromFormat('Y-m-d', $datum);
    if ($d === false || $d->format('Y-m-d') !== $datum) {
        return ['datum' => 'Kies een geldige datum.'];
    }
    if ($datum < date('Y-m-d', $nu)) {
        $fouten['datum'] = 'De datum ligt in het verleden.';
    } elseif ($datum > date('Y-m-d', strtotime('+' . MAANDEN_VOORUIT . ' months', $nu))) {
        $fouten['datum'] = 'Reserveren kan maximaal ' . MAANDEN_VOORUIT . ' maanden vooruit.';
    }
    if ($uren < MIN_UREN || $uren > MAX_UREN) {
        $fouten['uren'] = 'Kies ' . MIN_UREN . ' tot ' . MAX_UREN . ' uur.';
    }
    if ($startUur < OPEN_UUR) {
        $fouten['starttijd'] = 'We zijn open vanaf ' . OPEN_UUR . ':00 uur.';
    } elseif ($startUur + $uren > sluitUur($datum)) {
        $fouten['starttijd'] = 'We sluiten op ' . dagNaam($datum) . ' om ' . sluitUur($datum) . ':00 uur.';
    } elseif ($datum === date('Y-m-d', $nu) && $startUur <= (int) date('G', $nu)) {
        $fouten['starttijd'] = 'Deze starttijd is al geweest of bezig.';
    }
    return $fouten;
}

/** Overlappen twee tijdsloppen op dezelfde dag? (eindtijd is exclusief: 14-16 en 16-18 botsen niet) */
function tijdenOverlappen(int $start1, int $uren1, int $start2, int $uren2): bool
{
    return $start1 < $start2 + $uren2 && $start2 < $start1 + $uren1;
}

/** Mag de klant zelf tot één uur voor aanvang nog wijzigen? Medewerkers hebben deze grens niet. */
function klantMagWijzigen(string $datum, int $startUur, ?int $nu = null): bool
{
    $nu = $nu ?? time();
    $start = strtotime($datum . ' ' . sprintf('%02d:00:00', $startUur));
    return $start - $nu >= MIN_UREN_VOORAF_KLANT * 3600;
}

/** Mag de klant zelf nog annuleren? */
function klantMagAnnuleren(string $datum, int $startUur, ?int $nu = null): bool
{
    $nu = $nu ?? time();
    $start = strtotime($datum . ' ' . sprintf('%02d:00:00', $startUur));
    return $start - $nu >= MIN_UREN_VOORAF_KLANT_ANNULEREN * 3600;
}

function valideerScore(string $invoer): ?int
{
    if (!preg_match('/^\d{1,3}$/', $invoer)) {
        return null;
    }
    $n = (int) $invoer;
    return $n <= MAX_SCORE ? $n : null;
}

function dagNaam(string $datum): string
{
    $namen = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'];
    return $namen[(int) date('w', strtotime($datum))];
}

// --- Accounts en beveiliging (pure functies, getest in tests/auth_test.php) ---

/** Fouten bij een nieuw wachtwoord. Leeg = sterk genoeg. */
function valideerWachtwoord(string $wachtwoord): array
{
    $fouten = [];
    if (strlen($wachtwoord) < MIN_WACHTWOORD_LENGTE) {
        $fouten[] = 'minimaal ' . MIN_WACHTWOORD_LENGTE . ' tekens';
    }
    if (strlen($wachtwoord) > 72) { // bcrypt negeert alles na 72 bytes
        $fouten[] = 'maximaal 72 tekens';
    }
    if (!preg_match('/[a-z]/', $wachtwoord)) {
        $fouten[] = 'een kleine letter';
    }
    if (!preg_match('/[A-Z]/', $wachtwoord)) {
        $fouten[] = 'een hoofdletter';
    }
    if (!preg_match('/\d/', $wachtwoord)) {
        $fouten[] = 'een cijfer';
    }
    return $fouten;
}

/** Is het account (nog) geblokkeerd? $geblokkeerdTot is een DATETIME-tekst of null. */
function isGeblokkeerd(?string $geblokkeerdTot, ?int $nu = null): bool
{
    $nu = $nu ?? time();
    return $geblokkeerdTot !== null && strtotime($geblokkeerdTot) > $nu;
}

/** Hele minuten (naar boven) tot de blokkade eindigt. */
function blokkadeMinutenOver(?string $geblokkeerdTot, ?int $nu = null): int
{
    $nu = $nu ?? time();
    return $geblokkeerdTot === null ? 0 : max(0, (int) ceil((strtotime($geblokkeerdTot) - $nu) / 60));
}

/**
 * Nieuwe stand na een mislukte poging: [aantal pogingen, geblokkeerd_tot of null].
 * Bij MAX_POGINGEN begint de blokkade en start de teller opnieuw.
 */
function standNaMisluktePoging(int $pogingen, ?int $nu = null): array
{
    $nu = $nu ?? time();
    $pogingen++;
    if ($pogingen >= MAX_POGINGEN) {
        return [0, date('Y-m-d H:i:s', $nu + BLOKKADE_MINUTEN * 60)];
    }
    return [$pogingen, null];
}

/** Mag een gebruiker met $rol een pagina voor $toegestaan zien? De beheerder mag ook medewerkerspagina's. */
function rolToegestaan(string $rol, array $toegestaan): bool
{
    if (in_array($rol, $toegestaan, true)) {
        return true;
    }
    return $rol === 'beheerder' && in_array('medewerker', $toegestaan, true);
}

/** Alleen een interne pagina als doel na inloggen (geen open redirect). Anders index.php. */
function veiligeTerugUrl(string $url): string
{
    return preg_match('/^[a-z0-9_]+\.php(\?[A-Za-z0-9_=&%.-]*)?$/', $url) ? $url : 'index.php';
}
