<?php
// Sessie, inloggen en toegangscontrole. Registreren staat in registreren.php, accountbeheer in mijn_account.php.

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Stuurt de bezoeker door en stopt het script (Post/Redirect/Get). */
function stuurDoor(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** De ingelogde gebruiker uit de database, of null. Met $ververs na een wijziging van het account. */
function huidigeGebruiker(PDO $pdo, bool $ververs = false): ?array
{
    static $cache = [];
    $id = $_SESSION['gebruiker_id'] ?? null;
    if (!is_int($id)) {
        return null;
    }
    if ($ververs || !array_key_exists($id, $cache)) {
        $stmt = $pdo->prepare('SELECT id, voornaam, achternaam, email, telefoon, rol FROM gebruikers WHERE id = ?');
        $stmt->execute([$id]);
        $cache[$id] = $stmt->fetch() ?: null;
        if ($cache[$id] === null) {   // account bestaat niet meer
            unset($_SESSION['gebruiker_id']);
        }
    }
    return $cache[$id];
}

/** Zet de sessie op een gebruiker (nieuwe sessie-id tegen session fixation). */
function startSessie(int $gebruikerId): void
{
    session_regenerate_id(true);
    $_SESSION['gebruiker_id'] = $gebruikerId;
}

/**
 * Bovenaan een beveiligde pagina, voor er output is.
 * $rollen: 'klant', 'medewerker', 'beheerder' of een array daarvan. De beheerder mag ook medewerkerspagina's.
 * Niet ingelogd: naar inloggen.php (met terugverwijzing). Verkeerde rol: 403.
 */
function beveiligPagina(PDO $pdo, array|string $rollen): array
{
    $gebruiker = huidigeGebruiker($pdo);
    if ($gebruiker === null) {
        $_SESSION['terug'] = veiligeTerugUrl(basename($_SERVER['SCRIPT_NAME']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
        zetMelding('info', 'Log eerst in om deze pagina te bekijken.');
        stuurDoor('inloggen.php');
    }
    if (!rolToegestaan($gebruiker['rol'], (array) $rollen)) {
        toonFoutpagina(403);
    }
    return $gebruiker;
}

/** Uitloggen: sessie leegmaken en cookie verwijderen. */
function logUit(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'],
            'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
}

/**
 * Inlogpoging met uitsluiting. Geeft ['status' => 'ok'|'fout'|'geblokkeerd', 'rol' => ?, 'minuten' => ?].
 * Onbekend e-mailadres en fout wachtwoord geven dezelfde status 'fout'.
 */
function logIn(PDO $pdo, string $email, string $wachtwoord): array
{
    $stmt = $pdo->prepare('SELECT id, wachtwoord, rol, mislukte_pogingen, geblokkeerd_tot FROM gebruikers WHERE email = ?');
    $stmt->execute([strtolower(trim($email))]);
    $rij = $stmt->fetch();

    if ($rij === false) {
        password_verify($wachtwoord, '$2y$12$d1Jxkn1wrYUrL9dugYvJVexyCX/3JM5IlW3GNrRuhPTYfGibZLn3S'); // zelfde rekentijd
        return ['status' => 'fout'];
    }
    if (isGeblokkeerd($rij['geblokkeerd_tot'])) {
        return ['status' => 'geblokkeerd', 'minuten' => blokkadeMinutenOver($rij['geblokkeerd_tot'])];
    }
    if (!password_verify($wachtwoord, $rij['wachtwoord'])) {
        [$pogingen, $tot] = standNaMisluktePoging((int) $rij['mislukte_pogingen']);
        $upd = $pdo->prepare('UPDATE gebruikers SET mislukte_pogingen = ?, geblokkeerd_tot = ? WHERE id = ?');
        $upd->execute([$pogingen, $tot, $rij['id']]);
        return $tot !== null
            ? ['status' => 'geblokkeerd', 'minuten' => BLOKKADE_MINUTEN]
            : ['status' => 'fout'];
    }
    $upd = $pdo->prepare('UPDATE gebruikers SET mislukte_pogingen = 0, geblokkeerd_tot = NULL WHERE id = ?');
    $upd->execute([$rij['id']]);
    startSessie((int) $rij['id']);
    return ['status' => 'ok', 'rol' => $rij['rol']];
}
