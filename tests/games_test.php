<?php
// Unittests voor de functies zonder database in includes/games_functies.php. Starten: php tests/games_test.php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/regels.php';   // valideerScore()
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
controleer('GT-06', 'volle lijst: melding maximaal aantal spelers', 'Het maximaal aantal spelers is 10. Verwijder eerst een speler om een nieuwe toe te voegen.', gamesValideerSpelerNaam('Nieuw', $vol));
controleer('GT-07', 'een plek vrij: speler mag erbij', null, gamesValideerSpelerNaam('Nieuw', array_slice($vol, 1)));
controleer('GT-08', 'naam met accent telt als 1 teken per letter', null, gamesValideerSpelerNaam(str_repeat('é', 60), []));

// Eis 8: scores verwerken (game 1 en 2, speler 10 en 11)
$u = gamesVerwerkScoreInvoer([1 => [10 => '142', 11 => ''], 2 => [10 => ' 300 ', 11 => '0']], [1, 2], [10, 11]);
controleer('GT-09', 'geldige scores worden getallen', [1 => [10 => 142, 11 => null], 2 => [10 => 300, 11 => 0]], $u['scores']);
controleer('GT-10', 'geldige invoer geeft geen fouten', [], $u['fouten']);
$u = gamesVerwerkScoreInvoer([1 => [10 => '301', 11 => 'abc']], [1], [10, 11]);
controleer('GT-11', 'score 301 en tekst zijn fout', [1 => [10 => true, 11 => true]], $u['fouten']);
controleer('GT-12', 'foute invoer blijft bewaard voor het formulier', '301', $u['invoer'][1][10]);
$u = gamesVerwerkScoreInvoer([1 => [10 => '-5']], [1], [10]);
controleer('GT-13', 'negatieve score is fout', [1 => [10 => true]], $u['fouten']);
$u = gamesVerwerkScoreInvoer([1 => [10 => '100', 77 => '250'], 99 => [10 => '200']], [1], [10]);
controleer('GT-14', 'game of speler van een andere reservering wordt genegeerd', [1 => [10 => 100]], $u['scores']);
$u = gamesVerwerkScoreInvoer('geen array', [1], [10]);
controleer('GT-15', 'kapotte invoer telt als leeg', [1 => [10 => null]], $u['scores']);
$u = gamesVerwerkScoreInvoer([1 => [10 => ['142']]], [1], [10]);
controleer('GT-16', 'array in plaats van tekst telt als leeg', [1 => [10 => null]], $u['scores']);

// Eis 8: totaal en beste score per speler
$st = gamesSpelerStatistiek([1 => [10 => 142, 11 => 97], 2 => [10 => 155]], [10, 11, 12]);
controleer('GT-17', 'totaal speler 10 = 297', 297, $st[10]['totaal']);
controleer('GT-18', 'beste score speler 10 = 155', 155, $st[10]['beste']);
controleer('GT-19', 'speler 11 heeft 1 game gespeeld', 1, $st[11]['aantal']);
controleer('GT-20', 'speler zonder scores: totaal 0, geen beste', [0, null], [$st[12]['totaal'], $st[12]['beste']]);

// Eis 9: games toevoegen en verwijderen
controleer('GT-21', 'eerste game krijgt nummer 1', 1, gamesVolgendeVolgnummer([]));
controleer('GT-22', 'na game 1 en 2 komt game 3', 3, gamesVolgendeVolgnummer([1, 2]));
controleer('GT-23', 'nummers als tekst (uit de database) werken ook', 3, gamesVolgendeVolgnummer(['1', '2']));
controleer('GT-24', 'bij het maximum kan er geen game bij', null, gamesVolgendeVolgnummer(range(1, MAX_GAMES_PER_RESERVERING)));
controleer('GT-25', 'een plek vrij: game mag erbij', MAX_GAMES_PER_RESERVERING, gamesVolgendeVolgnummer(range(1, MAX_GAMES_PER_RESERVERING - 1)));
controleer('GT-26', 'game 1 verwijderd: 2 wordt 1 en 3 wordt 2', [21 => 1, 22 => 2],
    gamesHernummer([['id' => 21, 'volgnummer' => 2], ['id' => 22, 'volgnummer' => 3]]));
controleer('GT-27', 'laatste game verwijderd: niets hernummeren', [],
    gamesHernummer([['id' => 20, 'volgnummer' => 1], ['id' => 21, 'volgnummer' => 2]]));
controleer('GT-28', 'geen games over: niets hernummeren', [], gamesHernummer([]));

// Eis 10: grafiek per baan
controleer('GT-29', 'gemiddelde 297 / 2 games = 149 (afgerond)', 149, gamesGemiddelde(297, 2));
controleer('GT-30', 'geen scores: geen gemiddelde', null, gamesGemiddelde(0, 0));
$rijen = gamesGrafiekBanen([['baan' => '1', 'totaal' => '297', 'aantal' => '2'], ['baan' => '2', 'totaal' => '0', 'aantal' => '0']]);
controleer('GT-31', 'per baan: label, gemiddelde en aantal', ['label' => 'Baan 1', 'waarde' => 149, 'extra' => '2 scores'], $rijen[0]);
controleer('GT-32', 'baan zonder scores staat er wel in, zonder gemiddelde', null, $rijen[1]['waarde']);
$rijen = gamesGrafiekSpelers([['id' => 10, 'naam' => 'Anouk'], ['id' => 12, 'naam' => 'Bram']],
    gamesSpelerStatistiek([1 => [10 => 142], 2 => [10 => 155]], [10, 12]));
controleer('GT-33', 'per speler: gemiddelde van Anouk = 149', 149, $rijen[0]['waarde']);
controleer('GT-34', 'speler zonder scores: geen gemiddelde', null, $rijen[1]['waarde']);
$svg = gamesGrafiekSvg([['label' => 'Baan 1', 'waarde' => MAX_SCORE, 'extra' => '1 score'], ['label' => 'Baan 2', 'waarde' => 150, 'extra' => '1 score']], 'test', 'Test');
controleer('GT-35', 'score 300 geeft een volle staaf (216 breed)', true, str_contains($svg, 'width="216"'));
controleer('GT-36', 'score 150 geeft een halve staaf (108 breed)', true, str_contains($svg, 'width="108"'));
$svg = gamesGrafiekSvg([['label' => '<script>x</script>', 'waarde' => 100, 'extra' => '1 game']], 'test', 'Test');
controleer('GT-37', 'naam met HTML wordt veilig getoond in de grafiek', false, str_contains($svg, '<script>'));
$svg = gamesGrafiekSvg([['label' => str_repeat('a', 30), 'waarde' => null, 'extra' => '0 games']], 'test', 'Test');
controleer('GT-38', 'lange naam wordt ingekort, zonder score geen staaf', [true, false], [str_contains($svg, str_repeat('a', 10) . '…'), str_contains($svg, '<rect')]);

echo "\n$gelukt geslaagd, $mislukt mislukt\n";
exit($mislukt === 0 ? 0 : 1);
