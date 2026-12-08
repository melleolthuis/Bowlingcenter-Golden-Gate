<?php
// DEEL: Medewerker. Eigenaar van dit bestand: de student van dat deel (zie docs/werkafspraken.md).
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'medewerker');
// require_once __DIR__ . '/includes/medewerker_functies.php';   // eigen functies en SQL van dit deel
$paginaTitel = 'Reserveringen';
// $extraCss = ['css/medewerker.css'];
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
    <h1>Reserveringen</h1>
    <div class="stub-vak">
        <p><strong>Nog te bouwen (eisen 11-15).</strong></p>
        <p>Hier komt de lijst van alle reserveringen met wijzigen en annuleren door de medewerker, zonder de 24-uursgrens van de klant (eisen 11 t/m 15).</p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
