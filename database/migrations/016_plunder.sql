-- Plünderung: Bis zu diesem Zeitpunkt ist der Sektor nach einer Plünderung vor weiterer Plünderung
-- geschützt (NULL = noch nie geplündert).

ALTER TABLE sectors ADD COLUMN plundered_until BIGINT NULL;
