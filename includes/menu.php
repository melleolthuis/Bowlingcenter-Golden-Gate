<?php
// DE ENIGE PLEK voor menu-items. Elk teamlid voegt alleen een regel toe in het eigen blok.
// Per item: 'tekst', 'url' en 'rollen' (wie het ziet):
//   'gast'       = niet ingelogd
//   'klant', 'medewerker', 'beheerder'
//   null         = iedereen
// De beheerder ziet ook alle items voor 'medewerker'.
// Houd teksten kort: er is weinig ruimte in de balk.
// De publieke sitelinks zijn alleen voor gasten; ingelogde gebruikers zien hun eigen menu.

$menuItems = [
    // --- Gemeenschappelijk (basis) -------------------------------------------
    ['tekst' => 'Bowlen',          'url' => 'index.php#bowlen',          'rollen' => ['gast']],
    ['tekst' => 'Kinderfeestjes',  'url' => 'index.php#kinderfeestjes',  'rollen' => ['gast']],
    ['tekst' => 'Vrijgezellenfeest', 'url' => 'index.php#vrijgezellenfeest', 'rollen' => ['gast']],
    ['tekst' => 'Tarieven',        'url' => 'index.php#tarieven',        'rollen' => ['gast']],
    ['tekst' => 'Contact',         'url' => 'contact.php',               'rollen' => ['gast', 'klant']],

    // --- Klant (eisen 1-5) ---------------------------------------------------
    ['tekst' => 'Mijn reserveringen', 'url' => 'mijn_reserveringen.php', 'rollen' => ['klant']],

    // --- Games (eisen 6-10) --------------------------------------------------
    ['tekst' => 'Games',           'url' => 'games.php',                 'rollen' => ['klant', 'medewerker']],

    // --- Medewerker (eisen 11-15) --------------------------------------------
    ['tekst' => 'Bezetting',       'url' => 'bezetting.php',             'rollen' => ['medewerker']],
    ['tekst' => 'Reserveringen',   'url' => 'reserveringen.php',         'rollen' => ['medewerker']],
    ['tekst' => 'Nieuwe reservering', 'url' => 'reservering_nieuw.php',  'rollen' => ['medewerker']],

    // --- Beheerder -----------------------------------------------------------
    ['tekst' => 'Contactberichten', 'url' => 'contactberichten.php',     'rollen' => ['beheerder']],
];

/** Items die bij $rol horen ($rol null = niet ingelogd). */
function menuVoorRol(array $items, ?string $rol): array
{
    $mijnRollen = $rol === null ? ['gast'] : [$rol];
    if ($rol === 'beheerder') {
        $mijnRollen[] = 'medewerker';
    }
    return array_values(array_filter($items, function (array $item) use ($mijnRollen): bool {
        return $item['rollen'] === null || array_intersect($item['rollen'], $mijnRollen) !== [];
    }));
}
