<?php
// DEEL: Games. Eigenaar van dit bestand: de student van dat deel (zie docs/werkafspraken.md).
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, ['klant', 'medewerker']);
// require_once __DIR__ . '/includes/games_functies.php';   // eigen functies en SQL van dit deel
$paginaTitel = 'Games en scores';
// $extraCss = ['css/games.css'];
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
    <h1>Games en scores</h1>
    <div class="stub-vak">
        <p><strong>Nog te bouwen (eisen 6-10).</strong></p>
        <p>Hier komen spelers, games en scores per reservering en de grafiek (eisen 6 t/m 10). Aangenomen: klanten zien hun eigen reserveringen, medewerkers (en de beheerder) alle; pas de rollen aan als de opdracht anders vraagt.</p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
