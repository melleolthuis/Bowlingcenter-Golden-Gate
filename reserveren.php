<?php
// DEEL: Klant. Eigenaar van dit bestand: de student van dat deel (zie docs/werkafspraken.md).
require __DIR__ . '/includes/start.php';
$gebruiker = beveiligPagina($pdo, 'klant');
// require_once __DIR__ . '/includes/klant_functies.php';   // eigen functies en SQL van dit deel
$paginaTitel = 'Baan reserveren';
// $extraCss = ['css/klant.css'];
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
    <h1>Baan reserveren</h1>
    <div class="stub-vak">
        <p><strong>Nog te bouwen (klanteisen 1-5).</strong></p>
        <p>Hier komt het reserveerscherm voor de klant: dag en tijd kiezen, aantal uren en personen, extra opties en een bevestiging per e-mail (eisen 1 t/m 5). Gebruik de componentklassen .dagkiezer, .chip, .keuzekaart en .samenvatting uit css/style.css.</p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
