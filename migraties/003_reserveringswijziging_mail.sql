ALTER TABLE uitgaande_mail
    MODIFY COLUMN mail_type ENUM('bevestiging','wijziging','annulering') NOT NULL DEFAULT 'bevestiging',
    ADD COLUMN mail_sleutel CHAR(32) NOT NULL DEFAULT '' AFTER mail_type,
    DROP INDEX uq_uitgaande_mail_reservering_type,
    ADD UNIQUE KEY uq_uitgaande_mail_reservering_type_sleutel (reservering_id, mail_type, mail_sleutel);
