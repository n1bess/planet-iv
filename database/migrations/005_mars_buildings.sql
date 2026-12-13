-- Gebäude im Mars-Thema: neue Schlüssel für alle 13 Gebäude. Stufen und
-- Bauplätze bleiben erhalten, es werden nur die Typnamen umgeschlüsselt –
-- in gebauten Gebäuden, laufenden Bau-/Upgrade-Aufträgen und gespeicherten
-- Hackberichten. In alten Hackberichten werden außerdem die Einheitennamen
-- aus Migration 004 nachgezogen.

UPDATE buildings SET type = 'zentrale' WHERE type = 'produktionsanlage';

UPDATE orders SET subject = 'zentrale' WHERE kind IN ('build', 'upgrade') AND subject = 'produktionsanlage';

UPDATE hack_reports SET data = REPLACE(data, '"type":"produktionsanlage"', '"type":"zentrale"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'schmelze' WHERE type = 'stahlwerk';

UPDATE orders SET subject = 'schmelze' WHERE kind IN ('build', 'upgrade') AND subject = 'stahlwerk';

UPDATE hack_reports SET data = REPLACE(data, '"type":"stahlwerk"', '"type":"schmelze"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'eisbohrer' WHERE type = 'bohrer';

UPDATE orders SET subject = 'eisbohrer' WHERE kind IN ('build', 'upgrade') AND subject = 'bohrer';

UPDATE hack_reports SET data = REPLACE(data, '"type":"bohrer"', '"type":"eisbohrer"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'reaktor' WHERE type = 'generator';

UPDATE orders SET subject = 'reaktor' WHERE kind IN ('build', 'upgrade') AND subject = 'generator';

UPDATE hack_reports SET data = REPLACE(data, '"type":"generator"', '"type":"reaktor"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'uranschacht' WHERE type = 'uranmine';

UPDATE orders SET subject = 'uranschacht' WHERE kind IN ('build', 'upgrade') AND subject = 'uranmine';

UPDATE hack_reports SET data = REPLACE(data, '"type":"uranmine"', '"type":"uranschacht"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'kaverne' WHERE type = 'silo';

UPDATE orders SET subject = 'kaverne' WHERE kind IN ('build', 'upgrade') AND subject = 'silo';

UPDATE hack_reports SET data = REPLACE(data, '"type":"silo"', '"type":"kaverne"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'raumhafen' WHERE type = 'hangar';

UPDATE orders SET subject = 'raumhafen' WHERE kind IN ('build', 'upgrade') AND subject = 'hangar';

UPDATE hack_reports SET data = REPLACE(data, '"type":"hangar"', '"type":"raumhafen"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'garnison' WHERE type = 'kaserne';

UPDATE orders SET subject = 'garnison' WHERE kind IN ('build', 'upgrade') AND subject = 'kaserne';

UPDATE hack_reports SET data = REPLACE(data, '"type":"kaserne"', '"type":"garnison"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'roverwerk' WHERE type = 'fabrik';

UPDATE orders SET subject = 'roverwerk' WHERE kind IN ('build', 'upgrade') AND subject = 'fabrik';

UPDATE hack_reports SET data = REPLACE(data, '"type":"fabrik"', '"type":"roverwerk"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'waffenwerk' WHERE type = 'raketenfabrik';

UPDATE orders SET subject = 'waffenwerk' WHERE kind IN ('build', 'upgrade') AND subject = 'raketenfabrik';

UPDATE hack_reports SET data = REPLACE(data, '"type":"raketenfabrik"', '"type":"waffenwerk"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'relais' WHERE type = 'radar';

UPDATE orders SET subject = 'relais' WHERE kind IN ('build', 'upgrade') AND subject = 'radar';

UPDATE hack_reports SET data = REPLACE(data, '"type":"radar"', '"type":"relais"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'forschungskuppel' WHERE type = 'forschungszentrum';

UPDATE orders SET subject = 'forschungskuppel' WHERE kind IN ('build', 'upgrade') AND subject = 'forschungszentrum';

UPDATE hack_reports SET data = REPLACE(data, '"type":"forschungszentrum"', '"type":"forschungskuppel"') WHERE kind = 'gebaeude';

UPDATE buildings SET type = 'datenkern' WHERE type = 'finanzkomplex';

UPDATE orders SET subject = 'datenkern' WHERE kind IN ('build', 'upgrade') AND subject = 'finanzkomplex';

UPDATE hack_reports SET data = REPLACE(data, '"type":"finanzkomplex"', '"type":"datenkern"') WHERE kind = 'gebaeude';

UPDATE hack_reports SET data = REPLACE(data, '"type":"wache"', '"type":"kolonialmiliz"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"soldat"', '"type":"exomarine"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"infiltrator"', '"type":"tunnelspaeher"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"invasor"', '"type":"enterkommando"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"truck"', '"type":"regolithcrawler"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"sammler"', '"type":"solarrover"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"kampfquad"', '"type":"staublaeufer"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"panzerhaubitze"', '"type":"olympuslaeufer"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"raketenpanzer"', '"type":"railguncrawler"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"transportflugzeug"', '"type":"skyhopper"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"splittermine"', '"type":"regolithmine"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"panzermine"', '"type":"empmine"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"schmetterlingsmine"', '"type":"empmine"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"raketenwerfer"', '"type":"laserturm"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"laser"', '"type":"laserturm"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"abfangrakete"', '"type":"abfangbatterie"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"kurzstreckenrakete"', '"type":"phobosrakete"') WHERE kind = 'einheiten';

UPDATE hack_reports SET data = REPLACE(data, '"type":"antiradarrakete"', '"type":"phobosrakete"') WHERE kind = 'einheiten';
