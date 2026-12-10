<?php
// Unittests voor includes/regels.php. Starten: php tests/regels_test.php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/functies.php';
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

// Vaste data: 2030-01-07 = maandag, 2030-01-11 = vrijdag, 2030-01-12 = zaterdag, 2030-01-13 = zondag
$ma = '2030-01-07'; $do = '2030-01-10'; $vr = '2030-01-11'; $za = '2030-01-12'; $zo = '2030-01-13';
$nu = strtotime('2029-12-20 12:00:00'); // vaste "huidige" tijd voor de tests

// Prijs
controleer('UT-01', 'maandag 1 uur = 24,00', 24.0, berekenPrijs($ma, 14, 1));
controleer('UT-02', 'donderdag 3 uur = 72,00', 72.0, berekenPrijs($do, 19, 3));
controleer('UT-03', 'vrijdag 14:00 1 uur = 28,00', 28.0, berekenPrijs($vr, 14, 1));
controleer('UT-04', 'zaterdag 17:00-19:00 = 28 + 33,50', 61.5, berekenPrijs($za, 17, 2));
controleer('UT-05', 'zondag 22:00-24:00 = 2 x 33,50', 67.0, berekenPrijs($zo, 22, 2));
controleer('UT-06', 'weekend of niet: donderdag', false, isWeekend($do));
controleer('UT-07', 'weekend of niet: vrijdag', true, isWeekend($vr));

// Gasten
controleer('UT-08', '8 volwassenen, 0 kinderen mag', [], valideerGasten(8, 0));
controleer('UT-09', '9 volwassenen mag niet', ['volwassenen'], array_keys(valideerGasten(9, 0)));
controleer('UT-10', '6 volwassenen + 4 kinderen mag', [], valideerGasten(6, 4));
controleer('UT-11', '7 volwassenen + 1 kind mag niet', ['volwassenen'], array_keys(valideerGasten(7, 1)));
controleer('UT-12', '6 volwassenen + 5 kinderen mag niet', ['kinderen'], array_keys(valideerGasten(6, 5)));
controleer('UT-13', '0 volwassenen mag niet', ['volwassenen'], array_keys(valideerGasten(0, 2)));

// Tijdslot
controleer('UT-14', 'maandag 20-22 mag (sluit 22:00)', [], valideerTijdslot($ma, 20, 2, $nu));
controleer('UT-15', 'maandag 21-23 mag niet', ['starttijd'], array_keys(valideerTijdslot($ma, 21, 2, $nu)));
controleer('UT-16', 'zaterdag 22-24 mag (sluit 24:00)', [], valideerTijdslot($za, 22, 2, $nu));
controleer('UT-17', 'starten om 13:00 mag niet', ['starttijd'], array_keys(valideerTijdslot($ma, 13, 1, $nu)));
controleer('UT-18', 'datum in het verleden', ['datum'], array_keys(valideerTijdslot('2029-12-01', 15, 1, $nu)));
controleer('UT-19', 'meer dan 6 maanden vooruit', ['datum'], array_keys(valideerTijdslot('2030-09-02', 15, 1, $nu)));
controleer('UT-20', 'ongeldige datum 2030-02-30', ['datum'], array_keys(valideerTijdslot('2030-02-30', 15, 1, $nu)));
controleer('UT-21', '5 uur is te lang', ['uren'], array_keys(valideerTijdslot($ma, 14, 5, $nu)));
controleer('UT-22', 'vandaag, starttijd al geweest', ['starttijd'], array_keys(valideerTijdslot('2029-12-20', 12, 1, $nu)));

// Overlap
controleer('UT-23', '14-16 en 16-18 botsen niet', false, tijdenOverlappen(14, 2, 16, 2));
controleer('UT-24', '14-16 en 15-17 botsen', true, tijdenOverlappen(14, 2, 15, 2));
controleer('UT-25', '14-18 en 15-16 (omsloten) botsen', true, tijdenOverlappen(14, 4, 15, 1));
controleer('UT-26', '18-19 en 14-18 botsen niet', false, tijdenOverlappen(18, 1, 14, 4));

// Magic bowlen en wijzigingstermijn
controleer('UT-27', 'zaterdag 21-23 heeft magic bowlen', true, heeftMagicBowlen($za, 21, 2));
controleer('UT-28', 'maandag 21-22 geen magic bowlen', false, heeftMagicBowlen($ma, 21, 1));
$startReservering = '2030-01-08 14:00:00';
controleer('UT-29', 'klant mag wijzigen meer dan 1 uur vooraf', true, klantMagWijzigen('2030-01-07', 14, $nu));
controleer('UT-30', 'klant mag precies 1 uur vooraf wijzigen', true, klantMagWijzigen('2030-01-08', 14, strtotime($startReservering) - 3600));
controleer('UT-37', 'klant mag niet binnen 1 uur wijzigen', false, klantMagWijzigen('2030-01-08', 14, strtotime($startReservering) - 3599));
// Score
controleer('UT-31', 'score 300 is geldig', 300, valideerScore('300'));
controleer('UT-32', 'score 301 is ongeldig', null, valideerScore('301'));
controleer('UT-33', 'score -5 / abc is ongeldig', null, valideerScore('-5') ?? valideerScore('abc'));
controleer('UT-34', 'klant mag precies 1 uur vooraf annuleren', true, klantMagAnnuleren('2030-01-08', 14, strtotime($startReservering) - 3600));
controleer('UT-35', 'klant mag meer dan 1 uur vooraf annuleren', true, klantMagAnnuleren('2030-01-08', 14, strtotime($startReservering) - 3601));
controleer('UT-36', 'klant mag niet minder dan 1 uur vooraf annuleren', false, klantMagAnnuleren('2030-01-08', 14, strtotime($startReservering) - 3599));

// Extra kosten (eten en drinken, partijen)
$extra = ['datum' => '2030-01-07', 'start_uur' => 14, 'uren' => 1, 'volwassenen' => 2, 'kinderen' => 3, 'snackpakket' => 'geen', 'kinderpartij' => '', 'vrijgezellenfeest' => ''];
controleer('UT-90', 'zonder extra opties alleen de baanhuur', 24.0, berekenTotaalPrijs($extra));
controleer('UT-91', 'snackpakket basis per persoon: 24 + 5 x 4,50', 46.5, berekenTotaalPrijs(['snackpakket' => 'basis'] + $extra));
controleer('UT-92', 'kinderpartij per kind: 24 + 3 x 6', 42.0, berekenTotaalPrijs(['kinderpartij' => '1'] + $extra));
controleer('UT-93', 'vrijgezellenfeest vast bedrag: 24 + 25', 49.0, berekenTotaalPrijs(['vrijgezellenfeest' => '1'] + $extra));

echo "\n$gelukt geslaagd, $mislukt mislukt\n";
exit($mislukt === 0 ? 0 : 1);
