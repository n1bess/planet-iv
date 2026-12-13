-- Forenstruktur aus der Originalversion und die Raumhäfen für den Handel.

INSERT INTO forum_categories (id, name, position) VALUES
(1, 'Wichtiges', 1),
(2, 'Labor', 2),
(3, 'Ingame', 3),
(4, 'Offtopic', 4);

INSERT INTO forum_boards (id, category_id, name, description, write_role, position) VALUES
(1, 1, 'Neuigkeiten', 'Offizielle Ankündigungen zum Projekt.', 3, 1),
(2, 1, 'Regeln', 'Lest euch hier erneut die Regeln durch.', 2, 2),
(3, 2, 'Fragen', 'Stellt hier eure Fragen rund um das Spiel.', 1, 1),
(4, 2, 'Anregungen', 'Schreibt Verbesserungen und Ideen.', 1, 2),
(5, 2, 'Lob und Kritik', 'Was gefällt euch besonders gut bzw. schlecht?', 1, 3),
(6, 2, 'Bug- und Meckerecke', 'Welche Ärgernisse habt ihr zu melden?', 1, 4),
(10, 2, 'Balancing', 'Ein Angriff ist zu stark / zu schwach? Ein Gebäude zu teuer?', 1, 5),
(7, 3, 'Diplomatie', 'Krieg oder Frieden. Was ist los in Mars Battle?', 1, 1),
(8, 3, 'Allianzen', 'Vorstellungen, Bewerbungen und Suche.', 1, 2),
(9, 4, 'Kneipe', 'Allgemeine Unterhaltungen (kein Spam).', 1, 1);

INSERT INTO spaceports (id, name, x, y) VALUES
(1, 'Olympus Station', 10, 10),
(2, 'Valles Port', 40, 12),
(3, 'Hellas Dock', 25, 38);
