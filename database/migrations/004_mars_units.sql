-- Neues Einheiten-Set im Mars-Thema: vorhandene Einheiten werden auf ihre
-- Nachfolger umgeschlüsselt. Wo zwei alte Typen auf denselben neuen Typ
-- abgebildet werden (z. B. Panzer- und Schmetterlingsmine → EMP-Mine),
-- werden die Anzahlen addiert. Normale (keine TEMPORARY-)Hilfstabellen, weil
-- MySQL eine temporäre Tabelle nicht zweimal in einer Abfrage öffnen kann.

CREATE TABLE unit_type_map (old_type VARCHAR(30) NOT NULL, new_type VARCHAR(30) NOT NULL);

INSERT INTO unit_type_map (old_type, new_type) VALUES
('wache', 'kolonialmiliz'),
('soldat', 'exomarine'),
('infiltrator', 'tunnelspaeher'),
('invasor', 'enterkommando'),
('truck', 'regolithcrawler'),
('sammler', 'solarrover'),
('kampfquad', 'staublaeufer'),
('panzerhaubitze', 'olympuslaeufer'),
('raketenpanzer', 'railguncrawler'),
('transportflugzeug', 'skyhopper'),
('splittermine', 'regolithmine'),
('panzermine', 'empmine'),
('schmetterlingsmine', 'empmine'),
('raketenwerfer', 'laserturm'),
('laser', 'laserturm'),
('abfangrakete', 'abfangbatterie'),
('kurzstreckenrakete', 'phobosrakete'),
('antiradarrakete', 'phobosrakete');

-- Einheiten in Sektoren
CREATE TABLE units_merged AS
    SELECT u.sector_id AS sector_id, COALESCE(m.new_type, u.type) AS type, SUM(u.quantity) AS quantity
    FROM units u LEFT JOIN unit_type_map m ON m.old_type = u.type
    GROUP BY u.sector_id, COALESCE(m.new_type, u.type);

DELETE FROM units;

INSERT INTO units (sector_id, type, quantity) SELECT sector_id, type, quantity FROM units_merged;

-- Einheiten unterwegs
CREATE TABLE movement_units_merged AS
    SELECT mu.movement_id AS movement_id, COALESCE(m.new_type, mu.type) AS type, SUM(mu.quantity) AS quantity
    FROM movement_units mu LEFT JOIN unit_type_map m ON m.old_type = mu.type
    GROUP BY mu.movement_id, COALESCE(m.new_type, mu.type);

DELETE FROM movement_units;

INSERT INTO movement_units (movement_id, type, quantity) SELECT movement_id, type, quantity FROM movement_units_merged;

-- Laufende Ausbildungsaufträge
UPDATE orders SET subject = (SELECT m.new_type FROM unit_type_map m WHERE m.old_type = orders.subject)
    WHERE kind = 'unit' AND subject IN (SELECT old_type FROM unit_type_map);

DROP TABLE units_merged;

DROP TABLE movement_units_merged;

DROP TABLE unit_type_map;
