-- Kontaktformular: Nachrichten je Absender-IP in der letzten Stunde (Schutz vor Spam).
-- Gespeichert wird nur ein HMAC der IP, keine Adresse im Klartext; Einträge verfallen nach einer Stunde.

CREATE TABLE contact_attempts (
    id {id},
    ip_hash CHAR(64) NOT NULL,
    created_at BIGINT NOT NULL
){table};
CREATE INDEX contact_attempts_lookup_idx ON contact_attempts (ip_hash, created_at);
