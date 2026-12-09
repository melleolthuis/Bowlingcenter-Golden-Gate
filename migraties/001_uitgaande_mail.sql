ALTER TABLE uitgaande_mail
    ADD COLUMN reservering_id INT NULL AFTER id,
    ADD COLUMN status ENUM('opgeslagen','verzenden','verzonden','mislukt') NOT NULL DEFAULT 'opgeslagen' AFTER tekst,
    ADD COLUMN foutmelding VARCHAR(255) NULL AFTER status,
    ADD COLUMN verzonden_op DATETIME NULL AFTER foutmelding,
    ADD UNIQUE KEY uq_uitgaande_mail_reservering (reservering_id),
    ADD CONSTRAINT fk_uitgaande_mail_reservering
        FOREIGN KEY (reservering_id) REFERENCES reserveringen(id) ON DELETE SET NULL;
