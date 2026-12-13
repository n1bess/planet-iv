-- Forschung im Mars-Thema: Technologien mit neuen Schlüsseln und echten Effekten.
-- Erreichte Stufen und laufende Forschungsaufträge werden auf den Nachfolger übertragen.

UPDATE research SET type = 'navigation' WHERE type = 'leitsystem';

UPDATE research SET type = 'cyberkrieg' WHERE type = 'infiltration';

UPDATE research SET type = 'repulsorantrieb' WHERE type = 'repulsortriebwerk';

UPDATE research SET type = 'fusionstechnik' WHERE type = 'biochemie';

UPDATE research SET type = 'sabatier' WHERE type = 'katalyse';

UPDATE research SET type = 'waffentechnik' WHERE type = 'munition';

UPDATE research SET type = 'verbundpanzerung' WHERE type = 'panzerung';

UPDATE orders SET subject = 'navigation' WHERE kind = 'research' AND subject = 'leitsystem';

UPDATE orders SET subject = 'cyberkrieg' WHERE kind = 'research' AND subject = 'infiltration';

UPDATE orders SET subject = 'repulsorantrieb' WHERE kind = 'research' AND subject = 'repulsortriebwerk';

UPDATE orders SET subject = 'fusionstechnik' WHERE kind = 'research' AND subject = 'biochemie';

UPDATE orders SET subject = 'sabatier' WHERE kind = 'research' AND subject = 'katalyse';

UPDATE orders SET subject = 'waffentechnik' WHERE kind = 'research' AND subject = 'munition';

UPDATE orders SET subject = 'verbundpanzerung' WHERE kind = 'research' AND subject = 'panzerung';
