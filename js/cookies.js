// Cookiemelding en -instellingen. De keuze staat in het cookie 'cookie_keuze' (365 dagen),
// bijvoorbeeld: noodzakelijk=1&voorkeuren=0&statistiek=1
// Er wordt hier geen tracking geladen. Wie statistiek wil laden doet dat in laadOptioneleScripts().
(function () {
    var banner = document.getElementById('cookiebanner');
    var NAAM = banner ? banner.getAttribute('data-naam') : 'cookie_keuze';
    var DAGEN = banner ? parseInt(banner.getAttribute('data-dagen'), 10) : 365;
    var OPTIES = ['voorkeuren', 'statistiek'];

    function leesKeuze() {
        var delen = document.cookie.split('; ');
        for (var i = 0; i < delen.length; i++) {
            if (delen[i].indexOf(NAAM + '=') === 0) {
                var waarde = decodeURIComponent(delen[i].substring(NAAM.length + 1));
                var keuze = { noodzakelijk: true };
                waarde.split('&').forEach(function (paar) {
                    var kv = paar.split('=');
                    if (OPTIES.indexOf(kv[0]) !== -1) { keuze[kv[0]] = kv[1] === '1'; }
                });
                return keuze;
            }
        }
        return null;
    }

    function bewaarKeuze(keuze) {
        var tekst = 'noodzakelijk=1';
        OPTIES.forEach(function (o) { tekst += '&' + o + '=' + (keuze[o] ? '1' : '0'); });
        var secure = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = NAAM + '=' + encodeURIComponent(tekst) + '; Max-Age=' + (DAGEN * 86400) +
            '; Path=/; SameSite=Lax' + secure;
        laadOptioneleScripts(keuze);
    }

    // Hier komt, alleen bij toestemming, het laden van optionele scripts (nu bewust leeg).
    function laadOptioneleScripts(keuze) {
        if (keuze.statistiek) { /* bijv. statistiekscript laden */ }
    }

    // Beschikbaar voor andere scripts: window.cookieKeuze() -> {noodzakelijk, voorkeuren, statistiek} of null
    window.cookieKeuze = leesKeuze;

    function leesFormulier(container) {
        var keuze = {};
        OPTIES.forEach(function (o) {
            var veld = container.querySelector('[data-cookie-optie="' + o + '"]');
            keuze[o] = !!(veld && veld.checked);
        });
        return keuze;
    }

    function vulFormulier(container, keuze) {
        OPTIES.forEach(function (o) {
            var veld = container.querySelector('[data-cookie-optie="' + o + '"]');
            if (veld) { veld.checked = !!(keuze && keuze[o]); }
        });
    }

    var bestaand = leesKeuze();
    if (bestaand) { laadOptioneleScripts(bestaand); }

    // Banner
    if (banner) {
        if (!bestaand) { banner.hidden = false; }
        var opties = document.getElementById('cookie-opties');
        banner.addEventListener('click', function (ev) {
            var actie = ev.target.getAttribute && ev.target.getAttribute('data-cookie-actie');
            if (actie === 'accepteren') {
                bewaarKeuze({ voorkeuren: true, statistiek: true });
                banner.hidden = true;
            } else if (actie === 'instellen') {
                opties.hidden = !opties.hidden;
                ev.target.setAttribute('aria-expanded', opties.hidden ? 'false' : 'true');
            } else if (actie === 'opslaan') {
                bewaarKeuze(leesFormulier(opties));
                banner.hidden = true;
            }
        });
    }

    // Instellingenpagina (cookies.php)
    var pagina = document.querySelector('[data-cookie-pagina]');
    if (pagina) {
        vulFormulier(pagina, bestaand);
        var uitkomst = document.getElementById('cookie-bevestiging');
        pagina.addEventListener('click', function (ev) {
            var actie = ev.target.getAttribute && ev.target.getAttribute('data-cookie-actie');
            if (actie === 'opslaan') {
                bewaarKeuze(leesFormulier(pagina));
                if (uitkomst) { uitkomst.hidden = false; }
            } else if (actie === 'alles') {
                vulFormulier(pagina, { voorkeuren: true, statistiek: true });
                bewaarKeuze({ voorkeuren: true, statistiek: true });
                if (uitkomst) { uitkomst.hidden = false; }
            }
        });
    }
})();
