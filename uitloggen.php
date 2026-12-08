<?php
require __DIR__ . '/includes/start.php';
if (!isPost()) {
    stuurDoor('index.php');
}
controleerCsrf();
logUit();
session_start();                       // nieuwe, lege sessie voor de afmelding
zetMelding('succes', 'Je bent uitgelogd.');
stuurDoor('index.php');
