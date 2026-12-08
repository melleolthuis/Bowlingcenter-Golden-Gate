// Hamburger-menu op smalle schermen.
(function () {
    var knop = document.querySelector('.menu-knop');
    var menu = document.getElementById('hoofdmenu');
    if (!knop || !menu) { return; }
    function zet(open) {
        knop.setAttribute('aria-expanded', open ? 'true' : 'false');
        menu.classList.toggle('open', open);
    }
    knop.addEventListener('click', function () {
        zet(knop.getAttribute('aria-expanded') !== 'true');
    });
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') { zet(false); }
    });
})();
