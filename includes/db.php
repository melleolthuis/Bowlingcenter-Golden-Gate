<?php
// De databaseverbinding staat alleen hier. Foutdetails gaan naar het serverlog, nooit naar de bezoeker.
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=bowling;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $fout) {
    error_log('Databaseverbinding mislukt: ' . $fout->getMessage());
    toonFoutpagina(500);
}
