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
        <img class="hero-foto" src="img/hero-bowlingbanen.jpg" width="1200" height="801" alt="Bowlingbanen met gekleurd licht en een wandschildering van een skyline met kegels en een maan als bowlingbal">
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
                <img class="kaart-foto" src="img/gezin-op-de-baan.jpg" width="540" height="365" alt="Vrolijke groep op de bowlingbaan met kleurrijke ballen en kegels" loading="lazy">
                <div class="kaart-inhoud">
                    <h3>Met het gezin</h3>
                    <p>Banen met hekjes, lichte ballen en een snackpakket erbij.</p>
                    <a href="reserveren.php">Meer over gezinsbowlen</a>
                </div>
            </article>
            <article class="kaart" id="kinderfeestjes">
                <img class="kaart-foto" src="img/kinderfeestje.jpg" width="584" height="525" alt="Kind gooit een gele bowlingbal op een baan met roze verlichting" loading="lazy">
                <div class="kaart-inhoud">
                    <h3>Kinderfeestje</h3>
                    <p>Bowlen, snacks en een feestelijke baan voor de jarige.</p>
                    <a href="reserveren.php?feest=kinderpartij">Kinderpartij plannen</a>
                </div>
            </article>
            <article class="kaart" id="vrijgezellenfeest">
                <img class="kaart-foto" src="img/vrijgezellenfeest.jpg" width="678" height="452" alt="Groep vrienden bowlt samen, een vrouw rolt de bal over de baan" loading="lazy">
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
            <p class="kaart-klein">Extra: snackpakket basis <?= e(formatEuro(SNACKPRIJZEN['basis'])) ?> of luxe <?= e(formatEuro(SNACKPRIJZEN['luxe'])) ?> per persoon,
               kinderpartij <?= e(formatEuro(KINDERPARTIJ_PER_KIND)) ?> per kind, vrijgezellenfeest <?= e(formatEuro(VRIJGEZELLENFEEST_PRIJS)) ?>.</p>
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
