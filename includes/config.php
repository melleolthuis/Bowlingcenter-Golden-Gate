<?php
// Alle vaste waarden staan hier, nergens anders in de code.

const SITE_NAAM = 'Bowlingcenter Golden Gate';
const CONTACT_EMAIL = 'info@goldengate.com'; // het contactformulier gaat hierheen

// Tarieven per uur, per baan (casus)
const TARIEF_DOORWEEKS       = 24.00;  // maandag t/m donderdag
const TARIEF_WEEKEND_MIDDAG  = 28.00;  // vr/za/zo 14:00-18:00
const TARIEF_WEEKEND_AVOND   = 33.50;  // vr/za/zo 18:00-24:00

// Openingstijden (hele uren)
const OPEN_UUR            = 14;
const SLUIT_DOORWEEKS     = 22;
const SLUIT_WEEKEND       = 24;
const AVOND_TARIEF_VANAF  = 18;
const MAGIC_VANAF         = 22;   // alleen in het weekend

// Banen en gasten
const AANTAL_BANEN        = 8;
const MAX_VOLWASSENEN     = 8;    // alleen volwassenen
const MAX_VOLW_MET_KIND   = 6;    // als er kinderen meespelen
const MAX_KINDEREN        = 4;
const MIN_UREN            = 1;
const MAX_UREN            = 4;
const MAANDEN_VOORUIT     = 6;
const MIN_UREN_VOORAF_KLANT = 1; // klant mag tot 1 uur van tevoren wijzigen
const MIN_UREN_VOORAF_KLANT_ANNULEREN = 1; // klant mag tot 1 uur van tevoren annuleren

// Accounts en beveiliging
const MIN_NAAM_LENGTE       = 2;
const MIN_WACHTWOORD_LENGTE = 8;
const MAX_POGINGEN          = 5;  // daarna tijdelijk geblokkeerd
const BLOKKADE_MINUTEN      = 10;

// Games
const MAX_SCORE = 300;
const MAX_SPELERS_PER_RESERVERING = 10;
const MAX_GAMES_PER_RESERVERING   = 10;

const SNACKPAKKETTEN = ['geen' => 'Geen snackpakket', 'basis' => 'Snackpakket basis', 'luxe' => 'Snackpakket luxe'];

// Prijzen van de extra's. Dit zijn eigen aannames: de opdracht noemt alleen de baantarieven.
const SNACKPRIJZEN            = ['geen' => 0.0, 'basis' => 4.50, 'luxe' => 7.50];  // per persoon
const KINDERPARTIJ_PER_KIND   = 6.00;
const VRIJGEZELLENFEEST_PRIJS = 25.00;  // per reservering

// Contactgegevens en privacy (plaatshouders: vul in voor de definitieve versie)
const ADRES    = 'Kegelplein 8, 1234 AB Goudstad';
const TELEFOON = '010 - 123 45 67';
const BEWAAR_CONTACT_MAANDEN = 12;  // contactberichten
const BEWAAR_BOEKHOUD_JAREN  = 7;   // reserveringen (fiscale bewaarplicht), na verwijderen account geanonimiseerd

// Cookies
const COOKIE_KEUZE_NAAM = 'cookie_keuze';
const COOKIE_KEUZE_DAGEN = 365;

// Contactformulier
const MAX_BERICHT_LENGTE = 2000;
