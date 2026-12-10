ALTER TABLE uitgaande_mail
    ADD COLUMN mail_type ENUM('bevestiging','annulering') NOT NULL DEFAULT 'bevestiging' AFTER reservering_id,
    DROP INDEX uq_uitgaande_mail_reservering,
    ADD UNIQUE KEY uq_uitgaande_mail_reservering_type (reservering_id, mail_type);
