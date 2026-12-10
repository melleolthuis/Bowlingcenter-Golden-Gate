-- Database Bowlingcenter Golden Gate. Importeren vervangt de bestaande database.
-- Migraties verwerkt in dit bestand (nieuwste onderaan; zie docs/werkafspraken.md):
--   migraties/001_uitgaande_mail.sql
--   migraties/002_uitgaande_mail_type.sql
DROP DATABASE IF EXISTS bowling;
CREATE DATABASE bowling CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bowling;

CREATE TABLE gebruikers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voornaam VARCHAR(50) NOT NULL,
    achternaam VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    telefoon VARCHAR(20) NULL,
    wachtwoord VARCHAR(255) NOT NULL,           -- password_hash (bcrypt), nooit leesbaar
    rol ENUM('klant','medewerker','beheerder') NOT NULL DEFAULT 'klant',
    mislukte_pogingen TINYINT NOT NULL DEFAULT 0,
    geblokkeerd_tot DATETIME NULL,
    aangemaakt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE banen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nummer TINYINT NOT NULL UNIQUE,
    hekjes TINYINT(1) NOT NULL DEFAULT 0        -- automatische hekjes (baan 7 en 8)
) ENGINE=InnoDB;

CREATE TABLE reserveringen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    klant_id INT NULL,                          -- NULL = klant zonder account (telefonisch, balie)
    gast_naam VARCHAR(130) NULL,
    gast_email VARCHAR(120) NULL,
    gast_telefoon VARCHAR(20) NULL,
    baan_id INT NOT NULL,
    datum DATE NOT NULL,
    start_uur TINYINT NOT NULL,                 -- 14..23
    uren TINYINT NOT NULL,                      -- 1..4, eindtijd = start_uur + uren
    volwassenen TINYINT NOT NULL,
    kinderen TINYINT NOT NULL DEFAULT 0,
    snackpakket ENUM('geen','basis','luxe') NOT NULL DEFAULT 'geen',
    kinderpartij TINYINT(1) NOT NULL DEFAULT 0,
    vrijgezellenfeest TINYINT(1) NOT NULL DEFAULT 0,
    opmerking VARCHAR(500) NULL,
    prijs DECIMAL(7,2) NOT NULL,
    status ENUM('actief','geannuleerd') NOT NULL DEFAULT 'actief',
    geannuleerd_op DATETIME NULL,
    geannuleerd_door INT NULL,
    gemaakt_door INT NULL,                      -- gebruiker die de reservering invoerde
    aangemaakt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    gewijzigd TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (klant_id) REFERENCES gebruikers(id) ON DELETE SET NULL,
    FOREIGN KEY (baan_id) REFERENCES banen(id),
    FOREIGN KEY (geannuleerd_door) REFERENCES gebruikers(id) ON DELETE SET NULL,
    FOREIGN KEY (gemaakt_door) REFERENCES gebruikers(id) ON DELETE SET NULL,
    INDEX idx_dag_baan (datum, baan_id, status),
    INDEX idx_klant (klant_id)
) ENGINE=InnoDB;

CREATE TABLE spelers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservering_id INT NOT NULL,
    naam VARCHAR(60) NOT NULL,
    FOREIGN KEY (reservering_id) REFERENCES reserveringen(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservering_id INT NOT NULL,
    volgnummer TINYINT NOT NULL,
    FOREIGN KEY (reservering_id) REFERENCES reserveringen(id) ON DELETE CASCADE,
    UNIQUE KEY uq_game (reservering_id, volgnummer)
) ENGINE=InnoDB;

CREATE TABLE scores (
    game_id INT NOT NULL,
    speler_id INT NOT NULL,
    punten SMALLINT NOT NULL,
    PRIMARY KEY (game_id, speler_id),
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    FOREIGN KEY (speler_id) REFERENCES spelers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE contactberichten (
    id INT AUTO_INCREMENT PRIMARY KEY,
    naam VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    onderwerp VARCHAR(120) NOT NULL,
    bericht TEXT NOT NULL,
    aangemaakt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Uitgaande e-mail en verzendstatus.
CREATE TABLE uitgaande_mail (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservering_id INT NULL,
    mail_type ENUM('bevestiging','wijziging','annulering') NOT NULL DEFAULT 'bevestiging',
    mail_sleutel CHAR(32) NOT NULL DEFAULT '',
    aan VARCHAR(120) NOT NULL,
    onderwerp VARCHAR(150) NOT NULL,
    tekst TEXT NOT NULL,
    status ENUM('opgeslagen','verzenden','verzonden','mislukt') NOT NULL DEFAULT 'opgeslagen',
    foutmelding VARCHAR(255) NULL,
    verzonden_op DATETIME NULL,
    aangemaakt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_uitgaande_mail_reservering_type_sleutel (reservering_id, mail_type, mail_sleutel),
    FOREIGN KEY (reservering_id) REFERENCES reserveringen(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Testdata ------------------------------------------------------------------
INSERT INTO banen (nummer, hekjes) VALUES (1,0),(2,0),(3,0),(4,0),(5,0),(6,0),(7,1),(8,1);

-- Wachtwoorden: medewerkers Medewerker1!, beheerder Beheerder1!, klanten Klant1234!
INSERT INTO gebruikers (voornaam, achternaam, email, telefoon, wachtwoord, rol) VALUES
('Walter', 'de Vries', 'walter@goldengate.example', NULL, '$2y$12$INdjtmFhSXLKnHSFB24d9.lW0QAqXTpASiEPAn6qrR/oD7fjHmciy', 'beheerder'),
('Femke', 'Bakker', 'femke@goldengate.example', NULL, '$2y$12$PcayzwXwx/AUiUaxvA47AunHZ8pvYYStjL/xrMHAuP.0JZ.CkeHKu', 'medewerker'),
('Ruben', 'Smit', 'ruben@goldengate.example', NULL, '$2y$12$PcayzwXwx/AUiUaxvA47AunHZ8pvYYStjL/xrMHAuP.0JZ.CkeHKu', 'medewerker'),
('Anouk', 'Jansen', 'anouk@example.com', '0612345678', '$2y$12$XWX5rvsWKBsjQsKao.JZOOOo9D1jv4zAdI2AUnZDituwfZrrZRzxO', 'klant'),
('Kees', 'de Boer', 'kees@example.com', '0687654321', '$2y$12$XWX5rvsWKBsjQsKao.JZOOOo9D1jv4zAdI2AUnZDituwfZrrZRzxO', 'klant'),
('Sanne', 'Visser', 'sanne@example.com', NULL, '$2y$12$XWX5rvsWKBsjQsKao.JZOOOo9D1jv4zAdI2AUnZDituwfZrrZRzxO', 'klant');

-- Reserveringen rond vandaag. Weekdag-afhankelijke tijden zijn zo gekozen dat ze op elke dag geldig zijn (14-21 uur).
INSERT INTO reserveringen (klant_id, gast_naam, gast_email, gast_telefoon, baan_id, datum, start_uur, uren, volwassenen, kinderen, snackpakket, kinderpartij, vrijgezellenfeest, opmerking, prijs, status, gemaakt_door) VALUES
(4, NULL, NULL, NULL, 1, CURDATE() + INTERVAL 3 DAY, 15, 2, 4, 0, 'basis', 0, 0, NULL, 56.00, 'actief', 4),
(4, NULL, NULL, NULL, 7, CURDATE() + INTERVAL 10 DAY, 16, 2, 4, 4, 'luxe', 1, 0, 'Verjaardag van Lisa', 56.00, 'actief', 4),
(5, NULL, NULL, NULL, 2, CURDATE() + INTERVAL 3 DAY, 15, 1, 8, 0, 'geen', 0, 0, NULL, 28.00, 'actief', 5),
(5, NULL, NULL, NULL, 3, CURDATE() + INTERVAL 5 DAY, 18, 2, 6, 0, 'basis', 0, 1, 'Vrijgezellenfeest Mark', 67.00, 'actief', 5),
(NULL, 'Jeroen Mulder', 'jeroen@example.com', '0611223344', 4, CURDATE() + INTERVAL 3 DAY, 16, 3, 5, 0, 'geen', 0, 0, 'Telefonisch gereserveerd', 84.00, 'actief', 2),
(6, NULL, NULL, NULL, 5, CURDATE() + INTERVAL 7 DAY, 14, 2, 3, 2, 'basis', 0, 0, NULL, 56.00, 'geannuleerd', 6),
(4, NULL, NULL, NULL, 1, CURDATE() - INTERVAL 14 DAY, 15, 2, 4, 0, 'basis', 0, 0, NULL, 56.00, 'actief', 4);
-- Prijs per reservering volgens de tarieven uit de casus (zelfde regels als berekenPrijs() in PHP)
UPDATE reserveringen r SET prijs = (
    SELECT SUM(CASE WHEN WEEKDAY(r.datum) <= 3 THEN 24.00 WHEN r.start_uur + n.i < 18 THEN 28.00 ELSE 33.50 END)
    FROM (SELECT 0 AS i UNION SELECT 1 UNION SELECT 2 UNION SELECT 3) n WHERE n.i < r.uren);

UPDATE reserveringen SET geannuleerd_op = NOW(), geannuleerd_door = 6 WHERE status = 'geannuleerd';

-- Games en scores bij de reservering van twee weken geleden (id 7)
INSERT INTO spelers (reservering_id, naam) VALUES (7,'Anouk'),(7,'Tim'),(7,'Lisa'),(7,'Bram');
INSERT INTO games (reservering_id, volgnummer) VALUES (7,1),(7,2);
INSERT INTO scores (game_id, speler_id, punten) VALUES (1,1,142),(1,2,118),(1,3,97),(1,4,160),(2,1,155),(2,2,121),(2,3,110),(2,4,148);
