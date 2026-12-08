<?php
require __DIR__ . '/includes/start.php';
beveiligPagina($pdo, 'beheerder');

if (isPost()) {
    controleerCsrf();
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    if ($id !== false && postWaarde('actie') === 'verwijderen') {
        $stmt = $pdo->prepare('DELETE FROM contactberichten WHERE id = ?');
        $stmt->execute([$id]);
        zetMelding('succes', 'Het bericht is verwijderd.');
    }
    stuurDoor('contactberichten.php');
}

$berichten = $pdo->query('SELECT id, naam, email, onderwerp, bericht, aangemaakt FROM contactberichten ORDER BY aangemaakt DESC, id DESC')->fetchAll();
$paginaTitel = 'Contactberichten';
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina">
    <h1>Contactberichten</h1>
    <p><?= count($berichten) ?> bericht<?= count($berichten) === 1 ? '' : 'en' ?>. Berichten worden na <?= BEWAAR_CONTACT_MAANDEN ?> maanden verwijderd (zie het privacystatement).</p>
<?php if ($berichten === []): ?>
    <p class="melding melding-info">Er zijn nog geen berichten.</p>
<?php endif; ?>
    <div class="raster">
<?php foreach ($berichten as $b): ?>
        <article class="kaart-formulier">
            <h2><?= e($b['onderwerp']) ?></h2>
            <p class="hulp">Van <?= e($b['naam']) ?> (<a href="mailto:<?= e($b['email']) ?>"><?= e($b['email']) ?></a>) op <?= e(date('d-m-Y H:i', strtotime($b['aangemaakt']))) ?></p>
            <p><?= nl2br(e($b['bericht'])) ?></p>
            <form method="post" action="contactberichten.php">
                <?= csrfVeld() ?>
                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <input type="hidden" name="actie" value="verwijderen">
                <button class="knop knop-gevaar knop-klein" type="submit">Verwijderen</button>
            </form>
        </article>
<?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
