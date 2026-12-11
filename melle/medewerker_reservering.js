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
