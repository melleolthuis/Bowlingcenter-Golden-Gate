<?php
// Alleen voor php -S:  php -S 127.0.0.1:8092 -t . router.php
// Geeft een nette 404 en blokkeert mappen en bestanden die niet publiek horen te zijn (Apache doet dit via .htaccess).
$pad = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
if (preg_match('#^/(includes|tests|docs|migraties|\.beads|\.git)(/|$)|^/melle/.*\.php$|\.(sql|md|json|jsonl)$|router\.php$#', $pad)) {
    require __DIR__ . '/403.php';
    return true;
}
if ($pad !== '/' && !is_file(__DIR__ . $pad)) {
    require __DIR__ . '/404.php';
    return true;
}
return false;
