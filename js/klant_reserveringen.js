// Dialogs voor wijzigen en annuleren van een klantreservering.
(function () {
    var beheer = document.getElementById('klantBeheerModal');
    var annuleren = document.getElementById('klantAnnuleerModal');
    var wijzigLink = document.getElementById('klantBeheerWijzigen');
    var annuleerLink = document.getElementById('klantBeheerAnnuleren');
    var annuleerId = document.getElementById('klantAnnuleerId');
    var nummer = document.getElementById('klantBeheerNummer');
    var annuleerNummer = document.getElementById('klantAnnuleerNummer');
    var actieveTrigger = null;
    var dialoogOvergang = false;
    var details = {
        beheer: {
            status: document.getElementById('klantBeheerStatus'),
            datum: document.getElementById('klantBeheerDatum'),
            tijd: document.getElementById('klantBeheerTijd'),
            baan: document.getElementById('klantBeheerBaan'),
            personen: document.getElementById('klantBeheerPersonen'),
            opties: document.getElementById('klantBeheerOpties'),
            prijs: document.getElementById('klantBeheerPrijs'),
            uiterlijk: document.getElementById('klantBeheerUiterlijk')
        },
        annuleren: {
            status: document.getElementById('klantAnnuleerStatus'),
            datum: document.getElementById('klantAnnuleerDatum'),
            tijd: document.getElementById('klantAnnuleerTijd'),
            baan: document.getElementById('klantAnnuleerBaan'),
            personen: document.getElementById('klantAnnuleerPersonen'),
            opties: document.getElementById('klantAnnuleerOpties'),
            prijs: document.getElementById('klantAnnuleerPrijs'),
            uiterlijk: document.getElementById('klantAnnuleerUiterlijk')
        }
    };

    if (!beheer || !annuleren || typeof beheer.showModal !== 'function') { return; }

    function vindTrigger(id) {
        var triggers = document.querySelectorAll('[data-klant-beheer]');
        var i;
        for (i = 0; i < triggers.length; i++) {
            if (triggers[i].getAttribute('data-reservering-id') === id) {
                return triggers[i];
            }
        }
        return null;
    }

    function leesGegevens(element, kaart) {
        var personen = element.getAttribute('data-reservering-personen') || '';
        return {
            status: element.getAttribute('data-reservering-status') || '',
            datum: element.getAttribute('data-reservering-datum') || '',
            tijd: element.getAttribute('data-reservering-tijd') || '',
            baan: (kaart ? 'Baan ' : '') + (element.getAttribute('data-reservering-baan') || ''),
            personen: kaart ? personen + (personen === '1' ? ' persoon' : ' personen') : personen,
            opties: element.getAttribute('data-reservering-opties') || '',
            prijs: element.getAttribute('data-reservering-prijs') || '',
            uiterlijk: element.getAttribute('data-reservering-uiterlijk') || ''
        };
    }

    function vulDetails(dialoog, gegevens) {
        var velden = details[dialoog];
        var namen = ['status', 'datum', 'tijd', 'baan', 'personen', 'opties', 'prijs', 'uiterlijk'];
        var i;
        if (!velden || !gegevens) { return; }
        for (i = 0; i < namen.length; i++) {
            velden[namen[i]].textContent = gegevens[namen[i]] || '';
        }
    }

    function stelReserveringIn(id, wijzigenToegestaan, gegevens) {
        if (!id) { return; }
        nummer.textContent = '#' + id;
        annuleerNummer.textContent = '#' + id;
        wijzigLink.hidden = wijzigenToegestaan !== '1';
        wijzigLink.href = 'mijn_reserveringen.php?wijzigen=' + encodeURIComponent(id);
        annuleerLink.href = 'mijn_reserveringen.php?bevestig_annuleren=' + encodeURIComponent(id);
        annuleerLink.setAttribute('data-reservering-id', id);
        beheer.setAttribute('data-reservering-id', id);
        beheer.setAttribute('data-wijzigen-toegestaan', wijzigenToegestaan);
        annuleren.setAttribute('data-reservering-id', id);
        annuleerId.value = id;
        if (gegevens) {
            beheer.setAttribute('data-reservering-datum', gegevens.datum || '');
            beheer.setAttribute('data-reservering-tijd', gegevens.tijd || '');
            beheer.setAttribute('data-reservering-baan', gegevens.baan || '');
            beheer.setAttribute('data-reservering-personen', gegevens.personen || '');
            beheer.setAttribute('data-reservering-status', gegevens.status || '');
            beheer.setAttribute('data-reservering-opties', gegevens.opties || '');
            beheer.setAttribute('data-reservering-prijs', gegevens.prijs || '');
            beheer.setAttribute('data-reservering-uiterlijk', gegevens.uiterlijk || '');
            annuleren.setAttribute('data-reservering-datum', gegevens.datum || '');
            annuleren.setAttribute('data-reservering-tijd', gegevens.tijd || '');
            annuleren.setAttribute('data-reservering-baan', gegevens.baan || '');
            annuleren.setAttribute('data-reservering-personen', gegevens.personen || '');
            annuleren.setAttribute('data-reservering-status', gegevens.status || '');
            annuleren.setAttribute('data-reservering-opties', gegevens.opties || '');
            annuleren.setAttribute('data-reservering-prijs', gegevens.prijs || '');
            annuleren.setAttribute('data-reservering-uiterlijk', gegevens.uiterlijk || '');
        }
        vulDetails('beheer', gegevens);
        vulDetails('annuleren', gegevens);
    }

    function openDialoog(dialoog) {
        if (dialoog.open) { return; }
        document.documentElement.classList.add('klant-modal-open');
        dialoog.showModal();
    }

    function sluitDialoog(dialoog, naSluiten) {
        if (dialoog.classList.contains('is-closing')) { return; }
        if (!dialoog.open) {
            if (naSluiten) { naSluiten(); }
            return;
        }
        dialoog.classList.add('is-closing');
        window.setTimeout(function () {
            dialoog.classList.remove('is-closing');
            dialoog.close();
            if (naSluiten) { naSluiten(); }
            if (!beheer.open && !annuleren.open) {
                document.documentElement.classList.remove('klant-modal-open');
            }
        }, 170);
    }

    var beheerKnoppen = document.querySelectorAll('[data-klant-beheer]');
    var i;
    for (i = 0; i < beheerKnoppen.length; i++) {
        beheerKnoppen[i].addEventListener('click', function (event) {
            var id = this.getAttribute('data-reservering-id');
            var gegevens = leesGegevens(this, true);
            event.preventDefault();
            actieveTrigger = this;
            stelReserveringIn(id, this.getAttribute('data-wijzigen-toegestaan'), gegevens);
            openDialoog(beheer);
        });
    }

    annuleerLink.addEventListener('click', function (event) {
        event.preventDefault();
        stelReserveringIn(
            this.getAttribute('data-reservering-id'),
            beheer.getAttribute('data-wijzigen-toegestaan'),
            leesGegevens(beheer, false)
        );
        dialoogOvergang = true;
        sluitDialoog(beheer, function () {
            dialoogOvergang = false;
            openDialoog(annuleren);
        });
    });

    function herstelFocus() {
        if (!dialoogOvergang && !beheer.open && !annuleren.open && actieveTrigger && document.contains(actieveTrigger)) {
            actieveTrigger.focus();
            actieveTrigger = null;
        }
    }

    beheer.addEventListener('close', herstelFocus);
    annuleren.addEventListener('close', herstelFocus);

    var sluitFormulieren = document.querySelectorAll('[data-klant-sluit-dialog]');
    for (i = 0; i < sluitFormulieren.length; i++) {
        sluitFormulieren[i].addEventListener('submit', function (event) {
            var dialoog = this.closest('dialog');
            event.preventDefault();
            if (dialoog) { sluitDialoog(dialoog); }
        });
    }

    var dialogen = [beheer, annuleren];
    for (i = 0; i < dialogen.length; i++) {
        dialogen[i].addEventListener('cancel', function (event) {
            event.preventDefault();
            sluitDialoog(this);
        });
    }

    if (beheer.open) {
        var beheerId = beheer.getAttribute('data-reservering-id');
        var beheerGegevens = leesGegevens(beheer, false);
        stelReserveringIn(beheerId, beheer.getAttribute('data-wijzigen-toegestaan'), beheerGegevens);
        actieveTrigger = vindTrigger(beheerId);
        beheer.removeAttribute('open');
        openDialoog(beheer);
    }

    if (annuleren.open) {
        var annuleringId = annuleren.getAttribute('data-reservering-id');
        var annulerenGegevens = leesGegevens(annuleren, false);
        stelReserveringIn(
            annuleringId,
            beheer.getAttribute('data-wijzigen-toegestaan'),
            annulerenGegevens
        );
        actieveTrigger = vindTrigger(annuleringId);
        annuleren.removeAttribute('open');
        openDialoog(annuleren);
    }
})();
