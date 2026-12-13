-- Aufgabenkette für den Einstieg: Fortschritt je Spieler.

ALTER TABLE users ADD COLUMN quest_step INTEGER NOT NULL DEFAULT 0;
