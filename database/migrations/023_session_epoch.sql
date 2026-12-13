-- Sitzungs-Generation: Ändert sich das Passwort (selbst oder per Link), steigt der Wert und alle anderen
-- angemeldeten Sitzungen des Kontos enden beim nächsten Seitenaufruf.

ALTER TABLE users ADD COLUMN session_epoch INTEGER NOT NULL DEFAULT 0;
