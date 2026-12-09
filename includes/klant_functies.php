<?php
// Eigen functies en SQL van het deel "klant". Laad in je eigen pagina met: require_once __DIR__ . '/includes/klant_functies.php';
// Gebruik Nederlandse camelCase-namen met een voorvoegsel dat past bij jouw deel.

function klantReserveringen(PDO $pdo, int $klantId): array
{
    $stmt = $pdo->prepare(
        'SELECT r.*, b.nummer AS baan_nummer
         FROM reserveringen r
         JOIN banen b ON b.id = r.baan_id
         WHERE r.klant_id = ?
         ORDER BY r.datum DESC, r.start_uur DESC'
    );
    $stmt->execute([$klantId]);
    return $stmt->fetchAll();
}

function klantToonReservering(array $reservering): void
{
    $opties = [SNACKPAKKETTEN[$reservering['snackpakket']] ?? 'Geen snackpakket'];
    if ($reservering['kinderpartij']) {
        $opties[] = 'Kinderpartij';
    }
    if ($reservering['vrijgezellenfeest']) {
        $opties[] = 'Vrijgezellenfeest';
    }
    $status = $reservering['status'] === 'actief' ? 'Actief' : 'Geannuleerd';
    $badge = $reservering['status'] === 'actief' ? 'badge-groen' : 'badge-grijs';
    ?>
    <article class="kaart klant-reservering">
        <div class="klant-reservering-kop">
            <h3>Reservering #<?= e($reservering['id']) ?></h3>
            <span class="badge <?= e($badge) ?>"><?= e($status) ?></span>
        </div>
        <dl class="klant-reservering-details">
            <dt>Datum</dt><dd><?= e(formatDatum($reservering['datum'])) ?></dd>
            <dt>Tijd</dt><dd><?= e(formatTijd((int) $reservering['start_uur'])) ?>–<?= e(formatTijd((int) $reservering['start_uur'] + (int) $reservering['uren'])) ?></dd>
            <dt>Baan</dt><dd><?= e($reservering['baan_nummer']) ?></dd>
            <dt>Personen</dt><dd><?= e($reservering['volwassenen']) ?> volwassenen, <?= e($reservering['kinderen']) ?> kinderen</dd>
            <dt>Opties</dt><dd><?= e(implode(', ', $opties)) ?></dd>
            <dt>Totaalprijs</dt><dd><?= e(formatEuro((float) $reservering['prijs'])) ?></dd>
        </dl>
        <?php if (!empty($reservering['opmerking'])): ?>
            <p><strong>Opmerking:</strong> <?= e($reservering['opmerking']) ?></p>
        <?php endif; ?>
        <?php if ($reservering['status'] === 'geannuleerd' && !empty($reservering['geannuleerd_op'])): ?>
            <p class="hulp">Geannuleerd op <?= e(date('d-m-Y H:i', strtotime($reservering['geannuleerd_op']))) ?>.</p>
        <?php endif; ?>
        <?php if (klantMagReserveringBeheren($reservering)): ?>
            <div class="knoppenrij">
                <a class="knop knop-secundair" href="mijn_reserveringen.php?wijzigen=<?= e($reservering['id']) ?>">Wijzigen</a>
                <a class="knop knop-gevaar" href="mijn_reserveringen.php?annuleer=<?= e($reservering['id']) ?>">Annuleren</a>
            </div>
        <?php endif; ?>
    </article>
    <?php
}

function klantReserveringOphalen(PDO $pdo, int $reserveringId, int $klantId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT r.*, b.nummer AS baan_nummer
         FROM reserveringen r
         JOIN banen b ON b.id = r.baan_id
         WHERE r.id = ? AND r.klant_id = ?'
    );
    $stmt->execute([$reserveringId, $klantId]);
    return $stmt->fetch() ?: null;
}

function klantMagReserveringBeheren(array $reservering, ?int $nu = null): bool
{
    return $reservering['status'] === 'actief'
        && klantMagWijzigen($reservering['datum'], (int) $reservering['start_uur'], $nu);
}

function klantWijzigReservering(
    PDO $pdo,
    int $reserveringId,
    int $klantId,
    array $invoer,
    ?int $nu = null
): bool|array {
    $fouten = medewerkerValideerReservering($invoer, $nu);
    $baanNummer = medewerkerGetal((string) ($invoer['baan'] ?? ''));
    if ($baanNummer === null || $baanNummer < 1) {
        $fouten['baan'] = 'Kies een geldige bowlingbaan.';
    }
    if ($fouten) {
        return $fouten;
    }

    $huidig = klantReserveringOphalen($pdo, $reserveringId, $klantId);
    if ($huidig === null) {
        return ['reservering' => 'Deze reservering is niet gevonden.'];
    }

    return medewerkerWijzigReservering($pdo, $reserveringId, [
        'datum' => $invoer['datum'],
        'start_uur' => medewerkerGetal($invoer['start_uur']),
        'uren' => medewerkerGetal($invoer['uren']),
        'baan_nummer' => $baanNummer,
        'volwassenen' => medewerkerGetal($invoer['volwassenen']),
        'kinderen' => medewerkerGetal($invoer['kinderen']),
        'snackpakket' => $invoer['snackpakket'],
        'kinderpartij' => ($invoer['kinderpartij'] ?? '') === '1',
        'vrijgezellenfeest' => ($invoer['vrijgezellenfeest'] ?? '') === '1',
        'opmerking' => $invoer['opmerking'] ?? '',
        'gast_naam' => $huidig['gast_naam'],
        'gast_email' => $huidig['gast_email'],
        'gast_telefoon' => $huidig['gast_telefoon'],
    ], $klantId, $nu);
}

function klantAnnuleerReservering(PDO $pdo, int $reserveringId, int $klantId, ?int $nu = null): bool|array
{
    $eigenTransactie = !$pdo->inTransaction();
    if ($eigenTransactie) {
        $pdo->beginTransaction();
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT status, datum, start_uur
             FROM reserveringen
             WHERE id = ? AND klant_id = ?
             FOR UPDATE'
        );
        $stmt->execute([$reserveringId, $klantId]);
        $reservering = $stmt->fetch();

        if ($reservering === false) {
            $fouten = ['reservering' => 'Deze reservering is niet gevonden.'];
        } elseif (!klantMagReserveringBeheren($reservering, $nu)) {
            $fouten = ['reservering' => 'Je kunt deze reservering alleen tot 24 uur voor aanvang wijzigen of annuleren.'];
        } else {
            $stmt = $pdo->prepare(
                "UPDATE reserveringen
                 SET status = 'geannuleerd', geannuleerd_op = NOW(), geannuleerd_door = ?
                 WHERE id = ? AND klant_id = ? AND status = 'actief'"
            );
            $stmt->execute([$klantId, $reserveringId, $klantId]);
            $fouten = $stmt->rowCount() === 1
                ? []
                : ['reservering' => 'Deze reservering kan niet meer worden geannuleerd.'];
        }

        if ($fouten) {
            if ($eigenTransactie) {
                $pdo->rollBack();
            }
            return $fouten;
        }

        if ($eigenTransactie) {
            $pdo->commit();
        }
        return true;
    } catch (Throwable $fout) {
        if ($eigenTransactie && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $fout;
    }
}
