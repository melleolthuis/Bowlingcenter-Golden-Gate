// Nieuwe reservering: toon alleen de velden bij de gekozen soort klant
// (zonder account = naam/telefoon/e-mail, met account = klantkeuze).
// Zonder JavaScript werkt het formulier ook: de server toont dan het blok van de gekozen soort.
(function () {
    var keuzes = document.querySelectorAll('input[name="soort"]');
    var blokken = document.querySelectorAll('.res-blok[data-soort]');
    if (!keuzes.length || !blokken.length) { return; }

    function toon() {
        var gekozen = document.querySelector('input[name="soort"]:checked');
        var soort = gekozen ? gekozen.value : 'gast';
        blokken.forEach(function (blok) {
            blok.hidden = blok.getAttribute('data-soort') !== soort;
        });
    }

    keuzes.forEach(function (keuze) { keuze.addEventListener('change', toon); });
    toon();
})();

// Feest: kinderpartij en vrijgezellenfeest sluiten elkaar uit. Kies je de ene, dan gaat de andere uit.
// (De server controleert dit ook, voor als JavaScript uit staat.)
(function () {
    var feesten = document.querySelectorAll('.res-partij input[type="checkbox"]');
    feesten.forEach(function (gekozen) {
        gekozen.addEventListener('change', function () {
            if (!gekozen.checked) { return; }
            feesten.forEach(function (ander) {
                if (ander !== gekozen) { ander.checked = false; }
            });
        });
    });
})();

// Alleen hekjes: aangevinkt en een baan zonder hekjes gekozen? Dan springt de keuze naar "Automatisch".
// (De server doet hetzelfde, voor als JavaScript uit staat.)
(function () {
    var vink = document.querySelector('input[name="alleen_hekjes"]');
    var baan = document.getElementById('baan');
    if (!vink || !baan) { return; }
    function pasAan() {
        if (!vink.checked) { return; }
        var gekozen = baan.options[baan.selectedIndex];
        if (gekozen && gekozen.value !== '0' && gekozen.getAttribute('data-hekjes') !== '1') {
            baan.value = '0';
        }
    }
    vink.addEventListener('change', pasAan);
    baan.addEventListener('change', pasAan);
    pasAan();
})();
