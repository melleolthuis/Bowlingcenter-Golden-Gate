<?php
// Gedeeld formulierdeel "Wanneer en waar" (datum, tijd, baan, gasten, opties, opmerking).
// Gebruikt door reservering_nieuw.php en door het wijzigformulier in reserveringen.php, zodat de velden maar op een plek staan.

/** Is dit de gekozen waarde? Geeft het attribuut voor een select of radio. */
function gekozen($waarde, $keuze, string $attribuut = ' selected'): string
{
    return (string) $waarde === (string) $keuze ? $attribuut : '';
}

/**
 * Toont de velden. $w = de ingevulde waarden, $fouten = foutmeldingen per veld, $banen = alle banen.
 * $nieuw = true bij een nieuwe reservering: dan kan de baan "automatisch" zijn en is er een hekjes-keuze.
 * $kiesBaan = false (klant): geen baankeuze, het systeem kiest een vrije baan.
 */
function toonReserveringVelden(array $w, array $fouten, array $banen, bool $nieuw, bool $kiesBaan = true): void
{
?>
<?php toonVeld('datum', 'Datum', 'date', $w['datum'], $fouten); ?>
            <div class="res-twee">
                <div class="veld<?= isset($fouten['starttijd']) ? ' veld-met-fout' : '' ?>">
                    <label for="start_uur">Starttijd</label>
                    <select id="start_uur" name="start_uur">
<?php for ($uur = OPEN_UUR; $uur < SLUIT_WEEKEND; $uur++): ?>
                        <option value="<?= e($uur) ?>"<?= gekozen($w['start_uur'], $uur) ?>><?= e(formatTijd($uur)) ?></option>
<?php endfor; ?>
                    </select>
                    <?= veldFout($fouten, 'starttijd') ?>
                </div>
                <div class="veld<?= isset($fouten['uren']) ? ' veld-met-fout' : '' ?>">
                    <label for="uren">Aantal uren</label>
                    <select id="uren" name="uren">
<?php for ($u = MIN_UREN; $u <= MAX_UREN; $u++): ?>
                        <option value="<?= e($u) ?>"<?= gekozen($w['uren'], $u) ?>><?= e($u) ?> uur</option>
<?php endfor; ?>
                    </select>
                    <?= veldFout($fouten, 'uren') ?>
                </div>
            </div>
<?php if ($kiesBaan): ?>
            <div class="veld<?= isset($fouten['baan']) ? ' veld-met-fout' : '' ?>">
                <label for="baan">Baan</label>
                <select id="baan" name="baan">
<?php if ($nieuw): ?>
                    <option value="0"<?= gekozen($w['baan'], '0') ?>>Automatisch een vrije baan</option>
<?php endif; ?>
<?php foreach ($banen as $b): ?>
                    <option value="<?= e($b['nummer']) ?>"<?= gekozen($w['baan'], $b['nummer']) ?>>Baan <?= e($b['nummer']) ?><?= $b['hekjes'] ? ' (met hekjes)' : '' ?></option>
<?php endforeach; ?>
                </select>
                <?= veldFout($fouten, 'baan') ?>
            </div>
<?php endif; ?>
<?php if ($nieuw): ?>
            <label class="vink"><input type="checkbox" name="alleen_hekjes" value="1"<?= gekozen($w['alleen_hekjes'], '1', ' checked') ?>> <span>Alleen een baan met hekjes (voor kinderen)</span></label>
<?php endif; ?>

            <div class="res-twee">
<?php
toonVeld('volwassenen', 'Volwassenen', 'number', $w['volwassenen'], $fouten, 'min="0" max="20" inputmode="numeric"');
toonVeld('kinderen', 'Kinderen', 'number', $w['kinderen'], $fouten, 'min="0" max="20" inputmode="numeric"');
?>
            </div>
            <p class="hulp">Maximaal 8 volwassenen per baan. Met kinderen: maximaal 6 volwassenen en 4 kinderen.</p>

            <!-- Snackpakket: drie keuzes naast elkaar (korte namen, de legenda legt uit waar het over gaat) -->
            <div class="veld<?= isset($fouten['snackpakket']) ? ' veld-met-fout' : '' ?>">
                <span class="label">Snackpakket</span>
                <div class="res-drie">
<?php foreach (['geen' => 'Geen', 'basis' => 'Basis', 'luxe' => 'Luxe'] as $sleutel => $naam): ?>
                    <label class="keuzekaart res-optie"><input type="radio" name="snackpakket" value="<?= e($sleutel) ?>"<?= gekozen($w['snackpakket'], $sleutel, ' checked') ?>>
                        <span class="keuzekaart-inhoud"><strong><?= e($naam) ?></strong></span></label>
<?php endforeach; ?>
                </div>
                <?= veldFout($fouten, 'snackpakket') ?>
            </div>

            <!-- Partijen: twee keuzekaarten naast elkaar, beide aan te vinken -->
            <div class="veld">
                <span class="label">Feest (niet verplicht)</span>
                <div class="res-twee">
                    <label class="keuzekaart res-optie res-partij"><input type="checkbox" name="kinderpartij" value="1"<?= gekozen($w['kinderpartij'], '1', ' checked') ?>>
                        <span class="keuzekaart-inhoud"><strong>Kinderpartij</strong><small>Chips, cola en een verrassing</small></span></label>
                    <label class="keuzekaart res-optie res-partij"><input type="checkbox" name="vrijgezellenfeest" value="1"<?= gekozen($w['vrijgezellenfeest'], '1', ' checked') ?>>
                        <span class="keuzekaart-inhoud"><strong>Vrijgezellenfeest</strong><small>Voor de groep van de bruid of bruidegom</small></span></label>
                </div>
                <p class="hulp">Je kunt één feest kiezen. Klik je op het andere feest, dan vervalt de eerste keuze.</p>
                <?= veldFout($fouten, 'feest') ?>
            </div>

            <div class="veld<?= isset($fouten['opmerking']) ? ' veld-met-fout' : '' ?>">
                <label for="opmerking">Opmerking (niet verplicht, maximaal 500 tekens)</label>
                <textarea id="opmerking" name="opmerking" maxlength="500" rows="3"><?= e($w['opmerking']) ?></textarea>
                <?= veldFout($fouten, 'opmerking') ?>
            </div>
<?php
}
