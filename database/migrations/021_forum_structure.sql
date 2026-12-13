-- Schlankeres Forum: 3 Rubriken mit 6 Foren statt 4 Rubriken mit 11 Foren.
-- Themen aus zusammengelegten Foren wandern in das verbleibende Forum, danach werden die leeren Foren gelöscht.
-- „Regeln“ entfällt (die Regeln stehen unter /rules), „International“ ebenso – jedes Thema trägt seine Sprache.

UPDATE forum_categories SET name = 'Ankündigungen', name_en = 'Announcements', position = 1 WHERE id = 1;
UPDATE forum_categories SET name = 'Hilfe & Feedback', name_en = 'Help & feedback', position = 2 WHERE id = 2;
UPDATE forum_categories SET name = 'Gemeinschaft', name_en = 'Community', position = 3 WHERE id = 3;

UPDATE forum_threads SET board_id = 1 WHERE board_id = 2;
UPDATE forum_threads SET board_id = 4 WHERE board_id IN (5, 10);
UPDATE forum_threads SET board_id = 8 WHERE board_id = 7;
UPDATE forum_threads SET board_id = 9 WHERE board_id = 11;

UPDATE forum_boards SET category_id = 1, position = 1,
    name = 'Neuigkeiten', description = 'Offizielle Ankündigungen zum Projekt.',
    name_en = 'News', description_en = 'Official project announcements.' WHERE id = 1;
UPDATE forum_boards SET category_id = 2, position = 1,
    name = 'Fragen & Hilfe', description = 'Fragen rund um das Spiel – erfahrene Spieler helfen gern weiter.',
    name_en = 'Questions & help', description_en = 'Questions about the game – experienced players are happy to help.' WHERE id = 3;
UPDATE forum_boards SET category_id = 2, position = 2,
    name = 'Ideen & Balancing', description = 'Vorschläge, Lob und Kritik – und ob etwas zu stark, zu schwach oder zu teuer ist.',
    name_en = 'Ideas & balancing', description_en = 'Suggestions, praise and criticism – and whether something is too strong, too weak or too expensive.' WHERE id = 4;
UPDATE forum_boards SET category_id = 2, position = 3,
    name = 'Fehler melden', description = 'Etwas funktioniert nicht wie erwartet? Probleme mit deinem Account bitte über den Support melden.',
    name_en = 'Bug reports', description_en = 'Something does not work as expected? Please report problems with your account via support.' WHERE id = 6;
UPDATE forum_boards SET category_id = 3, position = 1,
    name = 'Allianzen & Diplomatie', description = 'Krieg oder Frieden, Vorstellungen, Bewerbungen und Mitgliedersuche.',
    name_en = 'Alliances & diplomacy', description_en = 'War or peace, introductions, applications and recruiting.' WHERE id = 8;
UPDATE forum_boards SET category_id = 3, position = 2,
    name = 'Kneipe', description = 'Unterhaltungen über alles andere (kein Spam).',
    name_en = 'Tavern', description_en = 'Conversation about everything else (no spam).' WHERE id = 9;

DELETE FROM forum_boards WHERE id IN (2, 5, 7, 10, 11);
DELETE FROM forum_categories WHERE id = 4;
