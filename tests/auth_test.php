<?php
// Unittests voor de pure account-regels. Starten: php tests/auth_test.php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/regels.php';

$gelukt = 0; $mislukt = 0;
function controleer(string $id, string $omschrijving, $verwacht, $werkelijk): void
{
    global $gelukt, $mislukt;
    $ok = $verwacht === $werkelijk;
    $ok ? $gelukt++ : $mislukt++;
    printf("%s %-7s %s%s\n", $ok ? 'OK  ' : 'FOUT', $id, $omschrijving,
        $ok ? '' : ' (verwacht ' . var_export($verwacht, true) . ', kreeg ' . var_export($werkelijk, true) . ')');
}

$nu = strtotime('2030-01-07 12:00:00');

controleer('AU-01', 'sterk wachtwoord is goed', [], valideerWachtwoord('Klant1234!'));
controleer('AU-02', 'te kort, geen hoofdletter en geen cijfer', 3, count(valideerWachtwoord('abcdefg')));
controleer('AU-03', 'zonder cijfer wordt afgekeurd', ['een cijfer'], valideerWachtwoord('Wachtwoord'));

[$p, $tot] = standNaMisluktePoging(MAX_POGINGEN - 2, $nu);
controleer('AU-04', 'vierde poging: nog niet geblokkeerd', [MAX_POGINGEN - 1, null], [$p, $tot]);
[$p, $tot] = standNaMisluktePoging(MAX_POGINGEN - 1, $nu);
controleer('AU-05', 'vijfde poging: geblokkeerd, teller terug op 0', [0, '2030-01-07 12:10:00'], [$p, $tot]);
controleer('AU-06', 'blokkade loopt', true, isGeblokkeerd('2030-01-07 12:10:00', $nu));
controleer('AU-07', 'blokkade voorbij', false, isGeblokkeerd('2030-01-07 12:10:00', $nu + 601));
controleer('AU-08', 'minuten over (naar boven)', 10, blokkadeMinutenOver('2030-01-07 12:10:00', $nu));
controleer('AU-09', 'beheerder mag medewerkerspagina', true, rolToegestaan('beheerder', ['medewerker']));
controleer('AU-10', 'klant mag geen medewerkerspagina', false, rolToegestaan('klant', ['medewerker']));
controleer('AU-11', 'medewerker mag geen beheerderspagina', false, rolToegestaan('medewerker', ['beheerder']));
controleer('AU-12', 'terug-url: extern wordt index.php', 'index.php', veiligeTerugUrl('//evil.example/x'));
controleer('AU-13', 'terug-url: interne pagina blijft', 'reserveren.php?type=kinderpartij', veiligeTerugUrl('reserveren.php?type=kinderpartij'));

printf("\n%d geslaagd, %d mislukt\n", $gelukt, $mislukt);
exit($mislukt === 0 ? 0 : 1);
