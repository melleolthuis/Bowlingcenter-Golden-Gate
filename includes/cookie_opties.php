<?php // Keuzevelden voor cookies; gebruikt in de banner en op cookies.php. ?>
<fieldset class="cookie-velden">
    <legend class="sr-only">Cookie-keuze</legend>
    <label class="vink"><input type="checkbox" checked disabled> <span><strong>Noodzakelijk</strong><br><small>Nodig voor inloggen en beveiliging. Altijd aan.</small></span></label>
    <label class="vink"><input type="checkbox" name="voorkeuren" data-cookie-optie="voorkeuren"> <span><strong>Voorkeuren</strong><br><small>Onthouden van instellingen.</small></span></label>
    <label class="vink"><input type="checkbox" name="statistiek" data-cookie-optie="statistiek"> <span><strong>Statistiek</strong><br><small>Anoniem meten hoe de site wordt gebruikt.</small></span></label>
    <button type="button" class="knop knop-primair" data-cookie-actie="opslaan">Keuze opslaan</button>
</fieldset>
