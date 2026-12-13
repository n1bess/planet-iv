-- Zweisprachiges Forum: Rubriken und Foren erhalten englische Bezeichnungen, Themen eine Sprache (de/en).
-- Beiträge selbst werden nicht übersetzt.

ALTER TABLE forum_categories ADD COLUMN name_en VARCHAR(145) NOT NULL DEFAULT '';
ALTER TABLE forum_boards ADD COLUMN name_en VARCHAR(145) NOT NULL DEFAULT '';
ALTER TABLE forum_boards ADD COLUMN description_en VARCHAR(450) NOT NULL DEFAULT '';
ALTER TABLE forum_threads ADD COLUMN language VARCHAR(2) NOT NULL DEFAULT 'de';

UPDATE forum_categories SET name_en = 'Important' WHERE id = 1;
UPDATE forum_categories SET name_en = 'Lab' WHERE id = 2;
UPDATE forum_categories SET name_en = 'In-game' WHERE id = 3;
UPDATE forum_categories SET name_en = 'Off-topic' WHERE id = 4;

UPDATE forum_boards SET name_en = 'News', description_en = 'Official project announcements.' WHERE id = 1;
UPDATE forum_boards SET name_en = 'Rules', description_en = 'Read the rules again here.' WHERE id = 2;
UPDATE forum_boards SET name_en = 'Questions', description_en = 'Ask your questions about the game here.' WHERE id = 3;
UPDATE forum_boards SET name_en = 'Suggestions', description_en = 'Share improvements and ideas.' WHERE id = 4;
UPDATE forum_boards SET name_en = 'Praise and criticism', description_en = 'What do you particularly like or dislike?' WHERE id = 5;
UPDATE forum_boards SET name_en = 'Bugs and complaints', description_en = 'Which annoyances do you want to report?' WHERE id = 6;
UPDATE forum_boards SET name_en = 'Diplomacy', description_en = 'War or peace. What is going on in Mars Battle?' WHERE id = 7;
UPDATE forum_boards SET name_en = 'Alliances', description_en = 'Introductions, applications and recruiting.' WHERE id = 8;
UPDATE forum_boards SET name_en = 'Tavern', description_en = 'General conversation (no spam).' WHERE id = 9;
UPDATE forum_boards SET name_en = 'Balancing', description_en = 'Is an attack too strong or too weak? A building too expensive?' WHERE id = 10;

INSERT INTO forum_boards (id, category_id, name, description, write_role, position, name_en, description_en) VALUES
(11, 4, 'International', 'Unterhaltungen auf Englisch – für Spieler aus aller Welt.', 1, 2, 'International', 'Conversations in English – for players from all over the world.');
