-- Anfängerschutz für das Kampfsystem: bis zu diesem Zeitpunkt kann der Spieler
-- nicht angegriffen werden (NULL = kein Schutz).

ALTER TABLE users ADD COLUMN protected_until BIGINT NULL;
