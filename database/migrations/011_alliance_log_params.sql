-- Allianz-Logbuch: Einträge speichern die deutsche Textvorlage und ihre Platzhalter (JSON),
-- damit jedes Mitglied sie in seiner Sprache liest. Ältere Einträge behalten ihren Text.

ALTER TABLE alliance_log ADD COLUMN params TEXT NULL;
