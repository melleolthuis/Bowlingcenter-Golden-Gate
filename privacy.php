<?php
require __DIR__ . '/includes/start.php';
$paginaTitel = 'Privacystatement';
require __DIR__ . '/includes/header.php';
?>
<div class="container pagina pagina-smal tekst-blok">
    <h1>Privacystatement</h1>
    <p>Bij <?= e(SITE_NAAM) ?> gaan we zorgvuldig om met je persoonsgegevens. Hieronder lees je welke gegevens we verwerken, waarom en welke rechten je hebt volgens de Algemene verordening gegevensbescherming (AVG). De contactgegevens en bewaartermijnen in deze oefenwebsite zijn placeholders; laat deze vóór echt gebruik door het bowlingcentrum bevestigen.</p>

    <h2>Wie is verantwoordelijk?</h2>
    <p><?= e(SITE_NAAM) ?>, <?= e(ADRES) ?>. Telefoon: <?= e(TELEFOON) ?>. E-mail: <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a>.</p>

    <h2>Welke gegevens, waarom en op welke grondslag?</h2>
    <div class="tabel-wrap">
        <table class="tabel tabel-gestreept">
            <caption class="sr-only">Overzicht van verwerkingen</caption>
            <thead><tr><th scope="col">Gegevens</th><th scope="col">Doel</th><th scope="col">Grondslag</th><th scope="col">Bewaartermijn</th></tr></thead>
            <tbody>
                <tr><td>Voornaam, achternaam, e-mailadres, telefoonnummer (optioneel), wachtwoord (alleen als niet-leesbare hash)</td><td>Account aanmaken en inloggen</td><td>Uitvoering van de overeenkomst</td><td>Tot je je account verwijdert</td></tr>
                <tr><td>Reserveringen: datum, tijd, baan, aantal gasten, extra's, opmerking, prijs</td><td>Reserveren, bevestigen en de planning uitvoeren</td><td>Uitvoering van de overeenkomst; wettelijke plicht (administratie)</td><td>Volgens het door het bowlingcentrum vast te stellen bewaarbeleid. Een account verwijderen maakt de klantkoppeling los, maar verwijdert de reservering niet.</td></tr>
                <tr><td>Bevestigingsmails: e-mailadres, onderwerp, inhoud, reserveringskoppeling en verzendstatus</td><td>Bevestigingen versturen en verzendproblemen controleren</td><td>Uitvoering van de overeenkomst</td><td>De oefenwebsite verwijdert deze gegevens niet automatisch; een bewaartermijn moet nog worden vastgesteld.</td></tr>
                <tr><td>Namen van spelers en scores</td><td>Bijhouden van games bij een reservering</td><td>Uitvoering van de overeenkomst</td><td>Zolang de reservering bewaard wordt</td></tr>
                <tr><td>Naam, e-mailadres, onderwerp en bericht uit het contactformulier</td><td>Je vraag beantwoorden</td><td>Gerechtvaardigd belang (vragen beantwoorden)</td><td>Volgens het door het bowlingcentrum vast te stellen bewaarbeleid; berichten worden niet automatisch verwijderd.</td></tr>
                <tr><td>Aantal mislukte inlogpogingen en tijdstip van een tijdelijke blokkade</td><td>Beveiliging van accounts</td><td>Gerechtvaardigd belang (beveiliging)</td><td>Tot de teller wordt teruggezet bij een geslaagde inlog</td></tr>
                <tr><td>Sessiecookie en cookie met je cookiekeuze</td><td>Ingelogd blijven en je keuze onthouden</td><td>Noodzakelijk voor de dienst; voor de rest toestemming</td><td>Sessie: tot je de browser sluit. Cookiekeuze: 365 dagen</td></tr>
            </tbody>
        </table>
    </div>

    <h2>Cookies</h2>
    <p>We gebruiken noodzakelijke cookies (sessie en beveiliging). Cookies voor voorkeuren en statistiek plaatsen we alleen met jouw toestemming. Je kunt je keuze altijd wijzigen via de <a href="cookies.php">cookie-instellingen</a>.</p>

    <h2>Delen met anderen</h2>
    <p>We verkopen je gegevens niet. Voor het versturen van e-mail worden de noodzakelijke gegevens aan de gekozen e-maildienstverlener verstrekt. Andere verstrekking vindt alleen plaats als de wet dat verplicht.</p>

    <h2>Beveiliging</h2>
    <p>Wachtwoorden bewaren we versleuteld (gehasht). Medewerkers zien alleen de gegevens die ze nodig hebben voor hun werk. Na meerdere mislukte inlogpogingen wordt een account tijdelijk geblokkeerd.</p>

    <h2>Jouw rechten</h2>
    <ul>
        <li>Inzage in de gegevens die we van je hebben.</li>
        <li>Correctie van onjuiste gegevens. Dat kan zelf op de pagina <a href="mijn_account.php">Mijn account</a>.</li>
        <li>Verwijdering ('recht om vergeten te worden'). Je kunt je account zelf verwijderen op Mijn account; je reserveringen blijven daarna zonder naam en e-mail bewaard voor de administratie.</li>
        <li>Beperking van of bezwaar tegen de verwerking, en overdracht van je gegevens.</li>
        <li>Toestemming intrekken, bijvoorbeeld voor cookies.</li>
    </ul>
    <p>Stuur je verzoek via het <a href="contact.php">contactformulier</a>; we reageren binnen een maand. Ben je niet tevreden over onze afhandeling? Dan kun je een klacht indienen bij de Autoriteit Persoonsgegevens (autoriteitpersoonsgegevens.nl).</p>

    <h2>Contact</h2>
    <p><?= e(SITE_NAAM) ?>, <?= e(ADRES) ?>, <?= e(TELEFOON) ?>, <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a>.</p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
