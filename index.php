<?php
require __DIR__ . '/includes/start.php';
$paginaTitel = 'Welkom';
require __DIR__ . '/includes/header.php';
$tarieven = [
    ['Maandag t/m donderdag', TARIEF_DOORWEEKS],
    ['Vrijdag t/m zondag, ' . OPEN_UUR . ':00-' . AVOND_TARIEF_VANAF . ':00', TARIEF_WEEKEND_MIDDAG],
    ['Vrijdag t/m zondag, ' . AVOND_TARIEF_VANAF . ':00-' . SLUIT_WEEKEND . ':00', TARIEF_WEEKEND_AVOND],
];
?>
<section class="hero" id="bowlen">
    <div class="container hero-binnen">
        <div>
            <p class="eyebrow">Welkom bij Golden Gate</p>
            <h1>Bowlen is leuk voor iedereen!</h1>
            <p>Ongeacht je leeftijd of niveau. Kom met het hele gezin, je vrienden of je collega's een balletje gooien.</p>
            <div class="knoppenrij">
                <a class="knop knop-primair" href="reserveren.php">Reserveer een baan</a>
                <a class="knop knop-secundair" href="#tarieven">Bekijk tarieven</a>
            </div>
        </div>
        <div class="foto-plaats hero-foto" role="img" aria-label="Plaatshouder voor een foto van een gezin aan het bowlen">[FOTO: gezin aan het bowlen]</div>
    </div>
</section>

<section class="sectie">
    <div class="container">
        <div class="feiten">
            <div class="feit"><p class="kaart-kop"><?= AANTAL_BANEN ?> banen</p><p class="kaart-klein">waarvan 2 met hekjes voor kinderen</p></div>
            <div class="feit"><p class="kaart-kop">Elke dag vanaf <?= formatTijd(OPEN_UUR) ?></p><p class="kaart-klein">ma-do tot <?= SLUIT_DOORWEEKS ?>:00, vr-zo tot <?= SLUIT_WEEKEND ?>:00</p></div>
            <div class="feit feit-zwart"><p class="kaart-kop">Magic bowlen</p><p class="kaart-klein">weekend <?= MAGIC_VANAF ?>:00-<?= SLUIT_WEEKEND ?>:00</p></div>
        </div>
    </div>
</section>

<section class="sectie">
    <div class="container">
        <h2>Voor elke gelegenheid</h2>
        <div class="raster raster-3">
            <article class="kaart" id="gezin">
                <div class="kaart-vlak vlak-geel">[FOTO: familie op de baan]</div>
                <div class="kaart-inhoud">
                    <h3>Met het gezin</h3>
                    <p>Banen met hekjes, lichte ballen en een snackpakket erbij.</p>
                    <a href="reserveren.php">Meer over gezinsbowlen</a>
                </div>
            </article>
            <article class="kaart" id="kinderfeestjes">
                <div class="kaart-vlak vlak-rood">[FOTO: kinderfeestje]</div>
                <div class="kaart-inhoud">
                    <h3>Kinderfeestje</h3>
                    <p>Bowlen, snacks en een feestelijke baan voor de jarige.</p>
                    <a href="reserveren.php?feest=kinderpartij">Kinderpartij plannen</a>
                </div>
            </article>
            <article class="kaart" id="vrijgezellenfeest">
                <div class="kaart-vlak vlak-grijs">[FOTO: vrijgezellenfeest]</div>
                <div class="kaart-inhoud">
                    <h3>Vrijgezellenfeest</h3>
                    <p>Een avond strike na strike met het beste vermaak.</p>
                    <a href="reserveren.php?feest=vrijgezellen">Vrijgezellenfeest boeken</a>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="sectie" id="tarieven">
    <div class="container raster raster-2">
        <div class="kaart-grijs kaart">
            <h2>Tarieven per baan per uur</h2>
            <table class="tabel tabel-prijzen">
                <caption class="sr-only">Tarieven per baan per uur</caption>
                <tbody>
<?php foreach ($tarieven as [$omschrijving, $bedrag]): ?>
                    <tr><td><?= e($omschrijving) ?></td><td><?= e(formatEuro($bedrag)) ?></td></tr>
<?php endforeach; ?>
                </tbody>
            </table>
            <p class="kaart-klein">Extra: snackpakket basis of luxe.</p>
            <h3>Openingstijden</h3>
            <p>Ma t/m do: <?= formatTijd(OPEN_UUR) ?> - <?= formatTijd(SLUIT_DOORWEEKS) ?><br>
               Vr t/m zo: <?= formatTijd(OPEN_UUR) ?> - <?= SLUIT_WEEKEND ?>:00</p>
            <div class="kaart-zwart kaart">
                <p class="kaart-kop">Magic bowlen</p>
                <p class="kaart-klein">In het weekend van <?= MAGIC_VANAF ?>:00 tot <?= SLUIT_WEEKEND ?>:00 bowlen we bij licht en muziek.</p>
            </div>
        </div>
        <div class="kaart-stippel kaart">
            <h2>Vragen of een groep?</h2>
            <p>Stuur ons een bericht via het contactformulier, we reageren snel.</p>
            <a class="knop knop-geel" href="contact.php">Naar het contactformulier</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
