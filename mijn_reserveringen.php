<?php
// DEEL: Klant. Eigenaar van dit bestand: de student van dat deel (zie docs/werkafspraken.md).
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'klant');
// require_once __DIR__ . '/includes/klant_functies.php';   // eigen functies en SQL van dit deel
$paginaTitel = 'Mijn reserveringen';
// $extraCss = ['css/klant.css'];
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
    <h1>Mijn reserveringen</h1>
    <div class="stub-vak">
        <p><strong>Nog te bouwen (klanteisen 1-5).</strong></p>
        <p>Hier komt het overzicht waarin de klant zijn reserveringen bekijkt, wijzigt en annuleert, tot 24 uur van tevoren (eisen 1 t/m 5).</p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
