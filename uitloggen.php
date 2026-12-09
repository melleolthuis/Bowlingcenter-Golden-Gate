<?php
require __DIR__ . '/includes/start.php';
if (!isPost()) {
    stuurDoor('index.php');
}
controleerCsrf();
logUit();
session_start();                       // nieuwe, lege sessie voor de afmelding
stuurDoor('index.php');
