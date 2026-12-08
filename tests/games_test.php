<?php
// Unittests voor de functies zonder database in includes/games_functies.php. Starten: php tests/games_test.php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/games_functies.php';

$gelukt = 0; $mislukt = 0;
function controleer(string $id, string $omschrijving, $verwacht, $werkelijk): void
{
    global $gelukt, $mislukt;
    $ok = $verwacht === $werkelijk;
    $ok ? $gelukt++ : $mislukt++;
    printf("%s %-7s %s%s\n", $ok ? 'OK  ' : 'FOUT', $id, $omschrijving,
        $ok ? '' : ' (verwacht ' . var_export($verwacht, true) . ', kreeg ' . var_export($werkelijk, true) . ')');
}

// Eis 7: naam van een medespeler
$lijst = ['Anouk', 'Tim'];
controleer('GT-01', 'nieuwe naam mag', null, gamesValideerSpelerNaam('Lisa', $lijst));
controleer('GT-02', 'lege naam mag niet', 'Vul de naam van de speler in.', gamesValideerSpelerNaam('', $lijst));
controleer('GT-03', 'naam van 60 tekens mag', null, gamesValideerSpelerNaam(str_repeat('a', 60), $lijst));
controleer('GT-04', 'naam van 61 tekens mag niet', true, gamesValideerSpelerNaam(str_repeat('a', 61), $lijst) !== null);
controleer('GT-05', 'dubbele naam mag niet (hoofdletters tellen niet)', true, gamesValideerSpelerNaam('anouk', $lijst) !== null);
$vol = array_map(fn($i) => 'Speler ' . $i, range(1, MAX_SPELERS_PER_RESERVERING));
controleer('GT-06', 'volle lijst: geen speler erbij', true, gamesValideerSpelerNaam('Nieuw', $vol) !== null);
controleer('GT-07', 'een plek vrij: speler mag erbij', null, gamesValideerSpelerNaam('Nieuw', array_slice($vol, 1)));
controleer('GT-08', 'naam met accent telt als 1 teken per letter', null, gamesValideerSpelerNaam(str_repeat('é', 60), []));

echo "\n$gelukt geslaagd, $mislukt mislukt\n";
exit($mislukt === 0 ? 0 : 1);
