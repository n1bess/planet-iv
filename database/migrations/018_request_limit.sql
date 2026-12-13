-- Anfragenbremse: Seitenaufrufe je Spieler in der laufenden Minute (rate_window = Unix-Zeit ÷ 60).

ALTER TABLE users ADD COLUMN rate_window BIGINT NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN rate_count INTEGER NOT NULL DEFAULT 0;
