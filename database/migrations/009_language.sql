-- Bevorzugte Sprache je Spieler (für Oberfläche, Systemnachrichten und E-Mails).

ALTER TABLE users ADD COLUMN language VARCHAR(2) NOT NULL DEFAULT 'de';
