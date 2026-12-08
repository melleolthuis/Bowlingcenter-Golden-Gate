<?php
// Eerste regel van elke pagina: require __DIR__ . '/includes/start.php';
// Laadt alles in de juiste volgorde en stuurt de beveiligingsheaders.
// Het eigen functiebestand van een deel (bijv. klant_functies.php) laad je in je eigen pagina.

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/regels.php';
require_once __DIR__ . '/functies.php';

date_default_timezone_set('Europe/Amsterdam');
ini_set('display_errors', '0');          // geen foutdetails aan de gebruiker
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $fout): void {
    error_log('Onverwachte fout: ' . $fout->getMessage() . ' in ' . $fout->getFile() . ':' . $fout->getLine());
    toonFoutpagina(500);
});

stuurBeveiligingsHeaders();
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
