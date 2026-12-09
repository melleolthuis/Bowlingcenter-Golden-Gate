<?php

return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    // Vul hier het gezamenlijke Gmail-adres in. Dit wordt ook het afzenderadres.
    'username' => '',
    // Gebruik een Google App Password, niet het gewone Gmail-wachtwoord.
    'password' => '',
    'encryption' => 'tls',
    // Leeg laten: mailInstellingen() gebruikt dan username als afzender.
    'from_email' => '',
    'from_name' => 'Bowlingcenter Golden Gate',
];
