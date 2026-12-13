<?php

declare(strict_types=1);

/*
 * Spielbalance von Planet IV.
 *
 * Die Werte stammen aus den Tabellen der Originaldatenbank (Beta 0.2:
 * tbl_rohstoffkosten, tbl_rohstoffwerte, tbl_einheitenwerte) bzw. für Forschung
 * und Waffenwerk (früher Raketenfabrik) aus der Version "oldstable". Sie liegen jetzt versioniert im
 * Code statt in der Datenbank, damit Änderungen nachvollziehbar und testbar sind. Ausreißer der
 * Originaltabellen (Uranschacht, Waffenwerk, Forschungskuppel, Raumhafen, einzelne Stufensprünge) sind
 * an das Einkommen angepasst, damit alle Gebäude in den ersten Spieltagen erreichbar sind.
 *
 * Kosten-Arrays je Stufe: [geld, stahl, energieaufwand, bauzeit in Sekunden]
 */

return [
    'world' => [
        'size' => 50,                 // Karte von 1..50 × 1..50
        'fields_per_sector' => 13,
        'inner_fields' => [1, 2, 3, 4, 5],
        'session_idle_timeout' => 1800, // 30 Minuten Inaktivität
        'online_threshold' => 600,      // "online" = in den letzten 10 Minuten aktiv
        'start_resources' => ['geld' => 50000, 'stahl' => 2000, 'wasser' => 0, 'uran' => 0],
        'start_building' => 'zentrale',
        'expansion_points_per_sector_per_day' => 1.0,
        'expansion_cost_factor' => 20, // Kosten neuer Sektor = Faktor × (Anzahl Sektoren)²
        'habitat_expansion_per_level' => 0.2, // zusätzliche EP pro Tag je Stufe eines Habitatrings
        'points_divisor' => 100,       // Punkte = Kosten (Credits + Stahl + Wasser + Uran) / 100 des aktuellen Besitzes
    ],

    // Vorkommen je Sektor: Grundmenge [min, max] je Rohstoff, multipliziert mit dem Faktor des
    // Geländes am Standort (siehe Karte). Regolith (Stahl) gibt es überall reichlich, Wassereis
    // vor allem an den Polen, Uran ist selten und konzentriert sich in Tharsis.
    // Ist ein Vorkommen erschöpft, fördern die Anlagen mit "residual_percent" weiter (minderwertiges Erz).
    'deposits' => [
        'base' => [
            'stahl' => [3000000, 6000000],
            'wasser' => [500000, 1500000],
            'uran' => [100000, 300000],
        ],
        'terrain' => [
            'ebene' => ['stahl' => 1.0, 'wasser' => 1.0, 'uran' => 1.0],
            'duenen' => ['stahl' => 1.0, 'wasser' => .8, 'uran' => .8],
            'krater' => ['stahl' => 1.4, 'wasser' => 1.3, 'uran' => 1.0],
            'gebirge' => ['stahl' => 1.6, 'wasser' => .8, 'uran' => 1.2],
            'vulkan' => ['stahl' => 1.2, 'wasser' => .5, 'uran' => 3.0],
            'canyon' => ['stahl' => 1.3, 'wasser' => 1.6, 'uran' => 1.3],
            'polar' => ['stahl' => .6, 'wasser' => 3.0, 'uran' => .5],
        ],
        'residual_percent' => 20,
    ],

    'resources' => [
        'geld' => ['label' => 'Credits', 'unit' => '₡'],
        'stahl' => ['label' => 'Stahl', 'unit' => 'kg'],
        'wasser' => ['label' => 'Wasser', 'unit' => 'l'],
        'uran' => ['label' => 'Uran', 'unit' => 'kg'],
        'energie' => ['label' => 'Energie', 'unit' => '%'],
    ],

    // Produktion pro Sekunde je Gebäudestufe, Energieerzeugung des Kernreaktors
    // (Stahl auf Stufe 1/2 gegenüber dem Original erhöht, damit alle Gebäude in den ersten Tagen erreichbar sind)
    // und Lagerkapazität der Lagerkaverne (tbl_rohstoffwerte). Die Lagerkapazität ist gegenüber dem Original erhöht:
    // Bei gleicher Stufe von Förderanlage und Kaverne reicht das Stahllager etwa einen Tag, das Wasserlager etwa einen halben.
    'production' => [
        // Grundkapazität ohne Lagerkaverne (früher Silo): im Original 1001 – das Original hat die Lagergrenze nie
        // durchgesetzt. Mit Durchsetzung wäre das Lager (1.500 kg Stahl) nie baubar, daher 2000.
        0 => ['geld' => 0.0, 'stahl' => 0.0, 'wasser' => 0.0, 'uran' => 0.0, 'energie' => 1, 'lagerkapa' => 2000],
        1 => ['geld' => 3.1, 'stahl' => 0.15, 'wasser' => 0.3, 'uran' => 0.1, 'energie' => 500, 'lagerkapa' => 10000],
        2 => ['geld' => 4.0, 'stahl' => 0.3, 'wasser' => 0.5, 'uran' => 0.1, 'energie' => 1200, 'lagerkapa' => 20000],
        3 => ['geld' => 6.3, 'stahl' => 0.5, 'wasser' => 1.0, 'uran' => 0.2, 'energie' => 2170, 'lagerkapa' => 40000],
        4 => ['geld' => 7.2, 'stahl' => 0.8, 'wasser' => 2.0, 'uran' => 0.2, 'energie' => 4670, 'lagerkapa' => 75000],
        5 => ['geld' => 8.5, 'stahl' => 1.3, 'wasser' => 3.0, 'uran' => 0.3, 'energie' => 7400, 'lagerkapa' => 120000],
        6 => ['geld' => 12.0, 'stahl' => 2.2, 'wasser' => 4.0, 'uran' => 0.0, 'energie' => 12000, 'lagerkapa' => 200000],
        7 => ['geld' => 15.4, 'stahl' => 3.3, 'wasser' => 5.0, 'uran' => 0.0, 'energie' => 15000, 'lagerkapa' => 300000],
        8 => ['geld' => 19.8, 'stahl' => 3.5, 'wasser' => 5.5, 'uran' => 0.0, 'energie' => 17000, 'lagerkapa' => 400000],
        9 => ['geld' => 24.5, 'stahl' => 3.8, 'wasser' => 6.0, 'uran' => 0.0, 'energie' => 20000, 'lagerkapa' => 500000],
        10 => ['geld' => 25.0, 'stahl' => 4.0, 'wasser' => 8.0, 'uran' => 0.0, 'energie' => 30000, 'lagerkapa' => 750000],
    ],

    // Gebäudekategorien: Bezeichnung und Akzentfarbe (Rand der Bauplatte im Icon).
    'building_categories' => [
        'verwaltung' => ['label' => 'Verwaltung', 'color' => '#ffd166'],
        'versorgung' => ['label' => 'Versorgung', 'color' => '#ffb84d'],
        'militaer' => ['label' => 'Militär', 'color' => '#ff7a3d'],
        'aufklaerung' => ['label' => 'Aufklärung', 'color' => '#4fd1c5'],
        'wissenschaft' => ['label' => 'Wissenschaft', 'color' => '#67d391'],
        'netz' => ['label' => 'Handel & Netz', 'color' => '#b18cff'],
    ],

    // Gebäude im Mars-Thema. Bilder liegen als SVG unter public/image/buildings/<typ>.svg.
    'buildings' => [
        'zentrale' => [
            'label' => 'Kolonie-Zentrale',
            'category' => 'verwaltung',
            'produces' => 'geld',
            'description' => 'Druckkuppel mit Kommandozentrale – das Herz jeder Kolonie. Erwirtschaftet Credits und Expansionspunkte, mit denen neue Sektoren gegründet werden.',
            'levels' => [
                1 => [0, 0, 0, 0], 2 => [30000, 1100, 0, 60], 3 => [80000, 1900, 0, 120], 4 => [180800, 5700, 0, 300],
                5 => [499000, 12000, 0, 480], 6 => [679000, 80000, 0, 600], 7 => [1200000, 100000, 0, 780],
                8 => [1600000, 133000, 0, 960], 9 => [2500000, 180000, 0, 1020], 10 => [8000000, 200000, 0, 1500],
            ],
        ],
        'schmelze' => [
            'label' => 'Regolith-Schmelze',
            'category' => 'versorgung',
            'produces' => 'stahl',
            'description' => 'Der Mars ist rot, weil sein Staub voller Eisenoxid steckt. Die Schmelze gewinnt daraus Stahl, bis die Vorkommen des Sektors erschöpft sind.',
            'levels' => [
                1 => [20000, 0, 20, 240], 2 => [21500, 500, 37, 300], 3 => [70000, 6000, 45, 300],
                4 => [120000, 14750, 100, 600], 5 => [500000, 20080, 290, 900], 6 => [680000, 36600, 540, 1800],
                7 => [1000000, 48000, 950, 2400], 8 => [1450000, 50000, 1300, 3000], 9 => [2000000, 98000, 2300, 3900],
                10 => [5000000, 180000, 2800, 4800],
            ],
        ],
        'eisbohrer' => [
            'label' => 'Eisbohrer',
            'category' => 'versorgung',
            'produces' => 'wasser',
            'description' => 'Bohrt zu den Eisschichten unter der Oberfläche und schmilzt sie zu Wasser. Wasser dient auch als Treibstoff für Operationen.',
            'levels' => [
                1 => [50000, 3000, 130, 480], 2 => [120000, 15000, 167, 540], 3 => [495000, 22000, 270, 600],
                4 => [721000, 38000, 324, 720], 5 => [879000, 67000, 400, 900], 6 => [934000, 70000, 500, 900],
                7 => [2334000, 70000, 630, 1200], 8 => [3000000, 100000, 1000, 1800], 9 => [4010000, 170000, 2800, 3000],
                10 => [5500000, 200000, 4100, 4080],
            ],
        ],
        'reaktor' => [
            'label' => 'Kernreaktor',
            'category' => 'versorgung',
            'produces' => 'energie',
            'description' => 'Kompakter Spaltreaktor – Solarstrom reicht bei Staubstürmen nicht aus. Versorgt die Gebäude des Sektors mit Energie; bei Energiemangel sinkt die Förderung von Stahl, Wasser und Uran anteilig (Credits fließen immer).',
            'levels' => [
                1 => [25000, 0, 0, 600], 2 => [26000, 1900, 0, 720], 3 => [28500, 4000, 0, 720], 4 => [80300, 5500, 0, 1020],
                5 => [270000, 7999, 0, 1200], 6 => [900000, 10000, 0, 1500], 7 => [1500000, 17000, 0, 1800],
                8 => [2300000, 43000, 0, 1800], 9 => [3500000, 50000, 0, 3000], 10 => [5500000, 61000, 0, 3300],
            ],
        ],
        // Solarpark: liefert auf gleicher Stufe so viel Energie wie der Kernreaktor (Spalte "energie" der Produktion),
        // kostet nur einen Bruchteil – aber das Wetter senkt die Leistung (siehe "solar" beim Wetter).
        'solarpark' => [
            'label' => 'Solarpark',
            'category' => 'versorgung',
            'produces' => 'energie',
            'description' => 'Reihen von Solarpaneelen im Regolith: sehr günstig und auf gleicher Stufe so stark wie der Kernreaktor – aber nur bei klarem Himmel. Staub und Stürme senken die Leistung drastisch, und mit dem Strom sinkt die Förderung von Stahl, Wasser und Uran.',
            'levels' => [
                1 => [8000, 0, 0, 300], 2 => [10000, 500, 0, 360], 3 => [15000, 1000, 0, 360], 4 => [30000, 1800, 0, 510],
                5 => [90000, 2500, 0, 600], 6 => [300000, 3500, 0, 750], 7 => [500000, 6000, 0, 900],
                8 => [800000, 14000, 0, 900], 9 => [1200000, 17000, 0, 1500], 10 => [1900000, 20000, 0, 1650],
            ],
        ],
        'uranschacht' => [
            'label' => 'Uranschacht',
            'category' => 'versorgung',
            'produces' => 'uran',
            'description' => 'Tiefer Schacht zu den Uranadern der Marskruste. Baut die Uranvorkommen des Sektors ab.',
            'levels' => [
                1 => [150000, 8000, 1500, 3600], 2 => [600000, 40000, 2200, 5400], 3 => [1200000, 80000, 3000, 7200],
                4 => [2400000, 140000, 4000, 9000], 5 => [4800000, 250000, 5200, 10800],
            ],
        ],
        'kaverne' => [
            'label' => 'Lagerkaverne',
            'category' => 'verwaltung',
            'description' => 'Lager in einem ausgebauten Lavatunnel, geschützt vor Strahlung und Staub. Die Stufe bestimmt, wie viel Stahl, Wasser und Uran der Sektor lagern kann.',
            'levels' => [
                1 => [40000, 1500, 9, 600], 2 => [60000, 1900, 11, 1200], 3 => [100000, 3000, 12, 1800],
                4 => [270000, 4500, 12, 1860], 5 => [300000, 10000, 18, 1920], 6 => [900000, 10750, 26, 2400],
                7 => [1000000, 44000, 31, 3000], 8 => [1540000, 48000, 32, 3600], 9 => [2100000, 90000, 35, 4800],
                10 => [2500000, 160000, 37, 6000],
            ],
        ],
        'habitatring' => [
            'label' => 'Habitatring',
            'category' => 'verwaltung',
            'description' => 'Wohnring für neue Siedler, halb im Regolith eingegraben, mit Gartenkuppel in der Mitte. Bringt je Stufe 0,2 Expansionspunkte pro Tag zusätzlich – so gründest du schneller neue Sektoren.',
            'levels' => [
                1 => [60000, 3000, 12, 1800], 2 => [120000, 6000, 16, 3600], 3 => [220000, 11000, 20, 5400],
                4 => [380000, 18000, 24, 7200], 5 => [600000, 28000, 28, 10800], 6 => [950000, 42000, 32, 14400],
                7 => [1500000, 62000, 36, 18000], 8 => [2300000, 90000, 40, 21600], 9 => [3500000, 130000, 44, 28800],
                10 => [5000000, 180000, 48, 36000],
            ],
        ],
        'garnison' => [
            'label' => 'Garnison',
            'category' => 'militaer',
            'description' => 'Druckkuppel für Ausbildung und Unterkunft der Truppen. Jede Stufe bildet eine Einheit mehr gleichzeitig aus, weitere Bestellungen warten in der Warteschlange.',
            'levels' => [
                1 => [50000, 3000, 15, 300], 2 => [140000, 28000, 43, 480], 3 => [611000, 88000, 173, 900],
                4 => [2424000, 223000, 650, 1020], 5 => [3500000, 350000, 1000, 1800],
            ],
        ],
        'roverwerk' => [
            'label' => 'Rover-Werk',
            'category' => 'militaer',
            'description' => 'Montagehalle für Crawler, Rover und Läufer. Jede Stufe baut ein Fahrzeug mehr gleichzeitig, weitere Bestellungen warten in der Warteschlange.',
            'levels' => [
                1 => [80000, 4000, 300, 720], 2 => [140000, 43000, 560, 900], 3 => [490000, 100000, 1020, 1020],
                4 => [2317000, 200000, 1600, 1080], 5 => [5000000, 400000, 3050, 1500],
            ],
        ],
        'raumhafen' => [
            'label' => 'Raumhafen',
            'category' => 'militaer',
            'description' => 'Landeplatz mit Hangar: baut Flugeinheiten und verbindet den Sektor mit dem Handelsnetz der Raumhäfen.',
            'levels' => [1 => [150000, 10000, 900, 2400]],
        ],
        'waffenwerk' => [
            'label' => 'Waffenwerk',
            'category' => 'militaer',
            'description' => 'Fertigt Minen, Lasertürme, Abfangbatterien und Raketen bis hin zur orbitalen Deimos-Lanze. Jede Stufe fertigt eine Anlage mehr gleichzeitig, weitere Bestellungen warten in der Warteschlange.',
            'levels' => [
                1 => [180000, 10000, 1200, 2400], 2 => [900000, 60000, 1600, 3600], 3 => [1800000, 100000, 2000, 4800],
                4 => [3200000, 160000, 2500, 6000], 5 => [5000000, 240000, 3000, 7200],
            ],
        ],
        'relais' => [
            'label' => 'Orbital-Relais',
            'category' => 'aufklaerung',
            'description' => 'Funkverbindung zu einem Aufklärungssatelliten im Orbit. Meldet anrückende feindliche Angriffe auf diesen Sektor und erfasst fremde Aufklärungsdrohnen. Höhere Stufen schätzen Angriffe ein, zeigen die Truppenaufstellung, orten Tunnelspäher und arbeiten auch im Staubsturm.',
            'levels' => [
                1 => [31000, 3800, 110, 600], 2 => [70000, 1000, 200, 1800], 3 => [110000, 520, 660, 1860],
                4 => [200000, 100, 1300, 2100], 5 => [270000, 200, 1450, 2400], 6 => [360000, 3900, 1900, 3000],
                7 => [730000, 18000, 2500, 3600], 8 => [1580000, 29000, 2551, 4800], 9 => [2600000, 30100, 3905, 4800],
                10 => [3000000, 32000, 4150, 4800],
            ],
        ],
        'wetterstation' => [
            'label' => 'Wetterstation',
            'category' => 'aufklaerung',
            'description' => 'Messmast mit Windmesser und Wetterradar. Sagt das Mars-Wetter voraus – Stufe 1 für morgen, Stufe 2 für zwei Tage, Stufe 3 für drei Tage. Die Vorhersage gilt für alle deine Sektoren.',
            'levels' => [1 => [12000, 500, 10, 300], 2 => [35000, 1500, 20, 900], 3 => [80000, 4000, 40, 1800]],
        ],
        'forschungskuppel' => [
            'label' => 'Forschungskuppel',
            'category' => 'wissenschaft',
            'description' => 'Labor unter einer Glaskuppel. Ermöglicht die Erforschung neuer Technologien.',
            'levels' => [1 => [150000, 6000, 1500, 3000]],
        ],
        'datenkern' => [
            'label' => 'Datenkern',
            'category' => 'netz',
            'description' => 'Gekühlte Serverfarm für Credit-Anlagen, Überweisungen an andere Spieler und Hackangriffe auf fremde Sektoren.',
            'levels' => [
                1 => [60000, 4000, 4, 1020], 2 => [100000, 8000, 6, 1800], 3 => [180000, 14000, 7, 2460],
                4 => [500000, 21000, 10, 3000], 5 => [650000, 28000, 16, 3000], 6 => [3000000, 40000, 17, 3600],
                7 => [4000000, 57000, 18, 4800], 8 => [5133500, 68000, 18, 8400], 9 => [8004000, 111000, 18, 7200],
                // Im Original stand hier 233067000 kg Stahl – offensichtlich ein Tippfehler.
                10 => [11940000, 233067, 20, 9000],
            ],
        ],
    ],

    // Einheiten im Mars-Thema: Kosten [geld, stahl, bauzeit in s, uran].
    // "building" produziert die Einheit, "min_level" schaltet sie frei, "speed" = Sekunden pro Feld,
    // "fuel" = Liter Wasser je Einheit und Feld. Etwa 2.400–3.000 ₡ je Kampfpunkt bei Infanterie,
    // 4.500–6.700 ₡ bei Fahrzeugen, deutlich weniger bei Einweg-Waffen.
    // "single_use": Minen detonieren bei jedem Angriff, Angriffsraketen werden verbraucht.
    // "traits": capture = übernimmt Sektoren, stealth = unsichtbar für das Orbital-Relais, hack_bonus = verbessert
    // Hackangriffe, scout = kann aufklären, air = Flugeinheit (startet nicht bei Sturm/Eruption).
    // Bilder liegen als SVG unter public/image/units/<typ>.svg.
    'units' => [
        // Garnison – Kolonisten in Druckanzügen
        'kolonialmiliz' => ['label' => 'Kolonialmiliz', 'category' => 'infanterie', 'building' => 'garnison', 'min_level' => 1, 'cost' => [4000, 0, 240, 0], 'mp' => 0, 'wp' => 0, 'fuel' => 0, 'cargo' => 0, 'attack' => 1, 'defense' => 4, 'speed' => 60,
            'description' => 'Günstige Verteidiger in Druckanzügen – das Rückgrat jeder Kolonie.'],
        'exomarine' => ['label' => 'Exo-Marine', 'category' => 'infanterie', 'building' => 'garnison', 'min_level' => 1, 'cost' => [9000, 600, 900, 0], 'mp' => 1, 'wp' => 0, 'fuel' => 0, 'cargo' => 200, 'attack' => 4, 'defense' => 3, 'speed' => 50,
            'description' => 'Infanterie im Exoskelett, die die geringe Marsgravitation für weite Sprünge nutzt.'],
        'tunnelspaeher' => ['label' => 'Tunnelspäher', 'category' => 'infanterie', 'building' => 'garnison', 'min_level' => 3, 'cost' => [30000, 0, 4200, 0], 'mp' => 1, 'wp' => 0, 'fuel' => 0, 'cargo' => 300, 'attack' => 2, 'defense' => 2, 'speed' => 40,
            'traits' => ['stealth', 'hack_bonus'],
            'description' => 'Bewegt sich durch Lavatunnel: Angriffe nur mit Tunnelspähern bleiben für das Orbital-Relais unsichtbar (erst ab Relais-Stufe 9 nicht mehr). Jeder Späher im Sektor verbessert Hackangriffe.'],
        'enterkommando' => ['label' => 'Enterkommando', 'category' => 'infanterie', 'building' => 'garnison', 'min_level' => 5, 'cost' => [29000, 500, 1800, 0], 'mp' => 2, 'wp' => 0, 'fuel' => 0, 'cargo' => 100, 'attack' => 10, 'defense' => 3, 'speed' => 60,
            'traits' => ['capture'],
            'description' => 'Stürmt feindliche Habitate. Nur wenn ein Enterkommando den Kampf überlebt, wird der Sektor übernommen.'],

        // Rover-Werk – Fahrzeuge für Regolith und Geröll
        'regolithcrawler' => ['label' => 'Regolith-Crawler', 'category' => 'fahrzeug', 'building' => 'roverwerk', 'min_level' => 1, 'cost' => [20000, 7000, 1800, 0], 'mp' => 0, 'wp' => 1, 'fuel' => 3, 'cargo' => 10000, 'attack' => 0, 'defense' => 2, 'speed' => 60,
            'description' => 'Schwerer Transporter auf Ketten für große Rohstoffmengen.'],
        'solarrover' => ['label' => 'Solar-Rover', 'category' => 'fahrzeug', 'building' => 'roverwerk', 'min_level' => 1, 'cost' => [10000, 2000, 1200, 0], 'mp' => 0, 'wp' => 1, 'fuel' => 0, 'cargo' => 6000, 'attack' => 0, 'defense' => 1, 'speed' => 120,
            'description' => 'Langsamer Transporter mit Solarpaneelen – verbraucht kein Wasser.'],
        'staublaeufer' => ['label' => 'Staubläufer', 'category' => 'fahrzeug', 'building' => 'roverwerk', 'min_level' => 2, 'cost' => [40000, 5000, 2700, 0], 'mp' => 3, 'wp' => 0, 'fuel' => 2, 'cargo' => 1500, 'attack' => 10, 'defense' => 5, 'speed' => 30,
            'description' => 'Schneller Buggy mit Ballonreifen für Überfälle über die Staubebenen.'],
        'olympuslaeufer' => ['label' => 'Olympus-Läufer', 'category' => 'fahrzeug', 'building' => 'roverwerk', 'min_level' => 3, 'cost' => [450000, 20000, 7200, 1000], 'mp' => 8, 'wp' => 0, 'fuel' => 10, 'cargo' => 1000, 'attack' => 70, 'defense' => 65, 'speed' => 80,
            'description' => 'Laufpanzer auf vier Beinen – kommt über Kraterränder und Hänge, wo Ketten scheitern.'],
        'railguncrawler' => ['label' => 'Railgun-Crawler', 'category' => 'fahrzeug', 'building' => 'roverwerk', 'min_level' => 4, 'cost' => [750000, 25000, 7200, 3000], 'mp' => 15, 'wp' => 0, 'fuel' => 8, 'cargo' => 0, 'attack' => 120, 'defense' => 60, 'speed' => 100,
            'description' => 'Reaktorbetriebenes Schienengeschütz: verheerender Angriff, aber verwundbar.'],

        // Raumhafen – Flugeinheiten für die dünne Atmosphäre (starten nicht bei Sturm oder Eruption)
        'rotordrohne' => ['label' => 'Rotordrohne', 'category' => 'flugzeug', 'building' => 'raumhafen', 'min_level' => 1, 'cost' => [15000, 1000, 900, 0], 'mp' => 0, 'wp' => 0, 'fuel' => 0, 'cargo' => 0, 'attack' => 2, 'defense' => 1, 'speed' => 15,
            'traits' => ['air', 'scout'],
            'description' => 'Kleiner Solar-Helikopter. Eine Aufklärung nur mit Drohnen meldet die Einheiten im Zielsektor.'],
        'duennluftgleiter' => ['label' => 'Dünnluft-Gleiter', 'category' => 'flugzeug', 'building' => 'raumhafen', 'min_level' => 1, 'cost' => [120000, 12000, 3600, 0], 'mp' => 5, 'wp' => 0, 'fuel' => 6, 'cargo' => 0, 'attack' => 35, 'defense' => 15, 'speed' => 25,
            'traits' => ['air'],
            'description' => 'Kampfflieger mit riesiger Spannweite, um in der dünnen Luft Auftrieb zu finden.'],
        'skyhopper' => ['label' => 'Sky-Hopper', 'category' => 'flugzeug', 'building' => 'raumhafen', 'min_level' => 1, 'cost' => [200000, 30000, 7800, 0], 'mp' => 0, 'wp' => 6, 'fuel' => 25, 'cargo' => 40000, 'attack' => 0, 'defense' => 3, 'speed' => 20,
            'traits' => ['air'],
            'description' => 'Raketen-Hüpfer für schnelle Transporte. Treibstoff wird per Sabatier-Prozess aus Wasser gewonnen.'],

        // Waffenwerk – Abwehr und Raketen
        'regolithmine' => ['label' => 'Regolith-Mine', 'category' => 'anlage', 'building' => 'waffenwerk', 'min_level' => 1, 'cost' => [600, 0, 180, 0], 'mp' => 0, 'wp' => 0, 'fuel' => 0, 'cargo' => 0, 'attack' => 0, 'defense' => 3, 'speed' => 0, 'single_use' => true,
            'description' => 'Im Staub vergrabene Sprengladung – detoniert beim ersten Angriff.'],
        'empmine' => ['label' => 'EMP-Mine', 'category' => 'anlage', 'building' => 'waffenwerk', 'min_level' => 2, 'cost' => [1200, 300, 600, 0], 'mp' => 0, 'wp' => 0, 'fuel' => 0, 'cargo' => 0, 'attack' => 0, 'defense' => 6, 'speed' => 0, 'single_use' => true,
            'description' => 'Legt mit einem elektromagnetischen Puls angreifende Fahrzeuge lahm. Einmalig.'],
        'laserturm' => ['label' => 'Laserturm', 'category' => 'anlage', 'building' => 'waffenwerk', 'min_level' => 2, 'cost' => [6000, 1500, 360, 0], 'mp' => 0, 'wp' => 0, 'fuel' => 0, 'cargo' => 0, 'attack' => 0, 'defense' => 9, 'speed' => 0,
            'description' => 'Ortsfester Hochenergielaser – in der dünnen Atmosphäre kaum gestreut.'],
        'abfangbatterie' => ['label' => 'Abfangbatterie', 'category' => 'anlage', 'building' => 'waffenwerk', 'min_level' => 3, 'cost' => [12000, 3000, 1800, 0], 'mp' => 0, 'wp' => 0, 'fuel' => 0, 'cargo' => 0, 'attack' => 0, 'defense' => 14, 'speed' => 0,
            'description' => 'Ortsfeste Startrampe, die Flieger und Raketen abfängt.'],
        'phobosrakete' => ['label' => 'Phobos-Rakete', 'category' => 'rakete', 'building' => 'waffenwerk', 'min_level' => 4, 'cost' => [22000, 6000, 3600, 0], 'mp' => 0, 'wp' => 0, 'fuel' => 0, 'cargo' => 0, 'attack' => 70, 'defense' => 0, 'speed' => 20, 'single_use' => true,
            'description' => 'Kurzstreckenrakete für Angriffe. Wird beim Einsatz verbraucht.'],
        'deimoslanze' => ['label' => 'Deimos-Lanze', 'category' => 'rakete', 'building' => 'waffenwerk', 'min_level' => 5, 'cost' => [150000, 20000, 14400, 2000], 'mp' => 0, 'wp' => 0, 'fuel' => 0, 'cargo' => 0, 'attack' => 400, 'defense' => 0, 'speed' => 5, 'single_use' => true,
            'description' => 'Wolframgeschoss aus dem Orbit – der stärkste Einzelschlag im Spiel. Wird beim Einsatz verbraucht.'],
    ],

    // Forschung: Basiskosten [credits, wasser, zeit]; tatsächliche Kosten je Stufe = Basis × 1,3^Stufe.
    // "requires" = nötige Stufe der Grundlagenforschung. "effects" wirken je Stufe und für den ganzen Account:
    //   production[ressource] = % Produktion, energy = % Energieerzeugung, attack/defense = % Kampfstärke,
    //   travel = % Reisezeit, air_travel = % Reisezeit reiner Flugoperationen, fuel = % Treibstoff,
    //   hack = Punkte auf die Hack-Erfolgschance. "storm_flight_level": ab dieser Stufe starten
    //   Flugeinheiten auch im Staubsturm.
    'research' => [
        'max_level' => 10,
        'growth' => 1.3,
        'technologies' => [
            'grundlagenforschung' => ['label' => 'Grundlagenforschung', 'cost' => [20000, 0, 3600], 'requires' => 0,
                'description' => 'Grundlage aller Technologien. Bessere Verwaltung der Kolonie: +2 % Credits je Stufe.',
                'effects' => ['production' => ['geld' => 2]]],
            'areologie' => ['label' => 'Areologie', 'cost' => [5000, 0, 3600], 'requires' => 0,
                'description' => 'Kartierung der Marskruste: +3 % Förderung von Stahl, Wasser und Uran je Stufe.',
                'effects' => ['production' => ['stahl' => 3, 'wasser' => 3, 'uran' => 3]]],
            'navigation' => ['label' => 'Satellitennavigation', 'cost' => [80000, 0, 3600], 'requires' => 1,
                'description' => 'Ein Navigationsnetz im Orbit verkürzt die Reisezeit aller Operationen um 4 % je Stufe.',
                'effects' => ['travel' => -4]],
            'cyberkrieg' => ['label' => 'Cyberkriegsführung', 'cost' => [20000, 300, 3600], 'requires' => 1,
                'description' => 'Angriffe auf fremde Datenkerne: +2 auf die Erfolgschance von Hackangriffen je Stufe.',
                'effects' => ['hack' => 2]],
            'repulsorantrieb' => ['label' => 'Repulsorantrieb', 'cost' => [15000, 1000, 3600], 'requires' => 1,
                'description' => 'Reine Flugoperationen sind 5 % schneller je Stufe. Ab Stufe 5 starten Flugeinheiten auch im Staubsturm.',
                'effects' => ['air_travel' => -5], 'storm_flight_level' => 5],
            'fusionstechnik' => ['label' => 'Fusionstechnik', 'cost' => [12000, 380, 3600], 'requires' => 1,
                'description' => 'Effizientere Reaktoren: +5 % Energieerzeugung je Stufe.',
                'effects' => ['energy' => 5]],
            'sabatier' => ['label' => 'Sabatier-Prozess', 'cost' => [56000, 790, 7200], 'requires' => 5,
                'description' => 'Treibstoff aus dem CO₂ der Atmosphäre: −4 % Wasserverbrauch für Operationen je Stufe.',
                'effects' => ['fuel' => -4]],
            'waffentechnik' => ['label' => 'Waffentechnik', 'cost' => [20000, 280, 3600], 'requires' => 5,
                'description' => 'Schienengeschosse und Hohlladungen: +5 % Angriffsstärke je Stufe.',
                'effects' => ['attack' => 5]],
            'verbundpanzerung' => ['label' => 'Verbundpanzerung', 'cost' => [24000, 340, 3600], 'requires' => 5,
                'description' => 'Panzerung aus Regolith-Keramik: +5 % Verteidigungsstärke je Stufe.',
                'effects' => ['defense' => 5]],
        ],
    ],

    'combat' => [
        // Verluste des Siegers = (Stärke Verlierer / Stärke Sieger) ^ Exponent.
        'loss_exponent' => 1.5,
        // Anfängerschutz nach Freischaltung bzw. nach Verlust aller Sektoren (Stunden).
        'newbie_protection_hours' => 72,
        // Plünderung: Ein siegreicher Angreifer ohne Eroberung nimmt bis zu diesem Anteil von Stahl, Wasser und Uran
        // mit – begrenzt durch den Laderaum der Überlebenden. Credits sind nicht plünderbar. Danach ist der Sektor
        // einige Stunden vor weiterer Plünderung geschützt.
        'plunder_percent' => 50,
        'plunder_protection_hours' => 12,
    ],

    // Orbital-Relais: ab welcher Stufe welche Fähigkeit wirkt (Stufe 1 = Frühwarnung vor Angriffen auf den Sektor).
    // "assessment_margin": Abweichung in %, bis zu der ein Angriff als „etwa gleich stark“ gilt.
    'relay' => [
        'drone_origin' => 2,   // Meldung „Drohnen gesichtet“ nennt Spieler und Herkunft
        'assessment' => 3,     // Lageeinschätzung: Angriff im Vergleich zur eigenen Verteidigung
        'units' => 5,          // genaue Liste der anrückenden Einheiten
        'tunnel' => 9,         // erkennt auch Angriffe nur aus Tunnelspähern
        'storm' => 10,         // funktioniert auch im Staubsturm
        'assessment_margin' => 25,
    ],

    'finance' => [
        // Credit-Anlagen: Laufzeit in Tagen und Zinssatz pro Tag in Prozent.
        'investments' => [
            1 => ['days' => 1, 'rate' => 1],
            2 => ['days' => 5, 'rate' => 5],
            3 => ['days' => 10, 'rate' => 8],
            4 => ['days' => 20, 'rate' => 15],
        ],
        'hack_cost' => 20000,
        'hack_success_threshold' => 75, // Wurf 1–100 + Finanzkomplex-Stufe
        'hack_trace_threshold' => 40,   // darunter wird der Angreifer enttarnt
    ],

    // Mars-Wetter: wechselt täglich (UTC) und gilt für alle. "weight" = Wahrscheinlichkeit in %,
    // "travel_modifier" = % Reisezeit, "production_modifier" = % Förderung von Stahl, Wasser und Uran,
    // "grounds_air" = Flugeinheiten können nicht starten, "blinds_relay" = Orbital-Relais melden keine Angriffe,
    // "solar" = Leistung des Solarparks in %.
    'weather' => [
        'klar' => ['label' => 'Klar', 'icon' => 'clear.svg', 'weight' => 40, 'travel_modifier' => 0, 'production_modifier' => 0,
            'grounds_air' => false, 'blinds_relay' => false, 'solar' => 100, 'description' => 'Klare Sicht, keine Einschränkungen.'],
        'staubschleier' => ['label' => 'Staubschleier', 'icon' => 'dust-haze.svg', 'weight' => 30, 'travel_modifier' => 10, 'production_modifier' => -5,
            'grounds_air' => false, 'blinds_relay' => false, 'solar' => 60, 'description' => 'Feiner Staub hängt in der Luft und setzt die Filter der Förderanlagen zu.'],
        'staubteufel' => ['label' => 'Staubteufel', 'icon' => 'dust-devils.svg', 'weight' => 20, 'travel_modifier' => 20, 'production_modifier' => -10,
            'grounds_air' => false, 'blinds_relay' => false, 'solar' => 35, 'description' => 'Wirbelwinde ziehen über die Ebenen und legen Förderanlagen zeitweise lahm.'],
        'staubsturm' => ['label' => 'Staubsturm', 'icon' => 'dust-storm.svg', 'weight' => 10, 'travel_modifier' => 50, 'production_modifier' => -25,
            'grounds_air' => true, 'blinds_relay' => true, 'solar' => 5, 'description' => 'Flugeinheiten bleiben am Boden und die Orbital-Relais sind gestört: Anrückende Angriffe werden nicht gemeldet (außer von Relais auf Stufe 10).'],
    ],

    // Aufgabenkette für den Einstieg. Reihenfolge = Ablauf; jede Aufgabe ist mit Startkapital,
    // Einkommen und den Belohnungen der vorigen Aufgaben erreichbar (siehe QuestTest).
    // condition: [art, typ, wert] mit art = building (Stufe in einem Sektor), units (Anzahl gesamt)
    // oder research (Stufe). reward: Rohstoffe, die dem aktiven Sektor gutgeschrieben werden.
    'quests' => [
        ['title' => 'Stahl aus dem Staub', 'text' => 'Baue eine Regolith-Schmelze. Sie gewinnt Stahl aus dem eisenhaltigen Marsstaub.',
            'condition' => ['building', 'schmelze', 1], 'reward' => ['geld' => 10000]],
        ['title' => 'Strom für die Kolonie', 'text' => 'Baue einen Kernreaktor, damit deine Förderanlagen mit voller Leistung laufen.',
            'condition' => ['building', 'reaktor', 1], 'reward' => ['geld' => 5000, 'stahl' => 500]],
        ['title' => 'Vorräte sichern', 'text' => 'Baue eine Lagerkaverne. Ohne Lager geht überschüssige Förderung verloren.',
            'condition' => ['building', 'kaverne', 1], 'reward' => ['geld' => 15000]],
        ['title' => 'Die Kolonie wächst', 'text' => 'Baue die Kolonie-Zentrale auf Stufe 2 aus – das steigert dein Credit-Einkommen.',
            'condition' => ['building', 'zentrale', 2], 'reward' => ['stahl' => 1000]],
        ['title' => 'Mehr Lagerraum', 'text' => 'Baue die Lagerkaverne auf Stufe 3 aus (40.000 Einheiten Lager).',
            'condition' => ['building', 'kaverne', 3], 'reward' => ['geld' => 20000]],
        ['title' => 'Eine eigene Garnison', 'text' => 'Errichte eine Garnison, um Truppen auszubilden.',
            'condition' => ['building', 'garnison', 1], 'reward' => ['stahl' => 2000]],
        ['title' => 'Die erste Miliz', 'text' => 'Bilde 5 Kolonialmilizen aus. Sie schützen deinen Sektor vor Überfällen.',
            'condition' => ['units', 'kolonialmiliz', 5], 'reward' => ['geld' => 25000]],
        ['title' => 'Wasser aus dem Eis', 'text' => 'Baue einen Eisbohrer. Wasser brauchst du für Forschung und als Treibstoff.',
            'condition' => ['building', 'eisbohrer', 1], 'reward' => ['geld' => 30000]],
        ['title' => 'Aufbruch in die Wissenschaft', 'text' => 'Baue die Forschungskuppel (dafür brauchst du die Lagerkaverne auf Stufe 4) und erforsche Grundlagenforschung.',
            'condition' => ['research', 'grundlagenforschung', 1], 'reward' => ['geld' => 100000, 'stahl' => 3000]],
    ],

    // Erfolge: Abzeichen im Profil. "tier" = bronze/silber/gold, "icon" = Motiv aus public/image (wird von
    // tools/icons/achievements.php in die Medaille eingesetzt). condition: [art, ziel]
    //   quests (erledigte Aufgaben, 0 = alle), sectors, building_level (eine Gebäudestufe), all_buildings (alle Gebäude
    //   in einem Sektor), research (Summe aller Forschungsstufen), units (Einheiten gesamt), points, alliance,
    //   event (wird beim Ereignis vergeben: Kampf, Handel).
    'achievements' => [
        'pionier' => ['label' => 'Pionier', 'description' => 'Die erste Aufgabe der Aufgabenkette erledigt.',
            'tier' => 'bronze', 'icon' => 'ui/flag-green', 'condition' => ['quests', 1]],
        'kolonist' => ['label' => 'Kolonist', 'description' => 'Die komplette Aufgabenkette abgeschlossen.',
            'tier' => 'silber', 'icon' => 'buildings/colony-hub', 'condition' => ['quests', 0]],
        'expansion' => ['label' => 'Expansion', 'description' => 'Einen zweiten Sektor gegründet oder erobert.',
            'tier' => 'bronze', 'icon' => 'ui/sector', 'condition' => ['sectors', 2]],
        'imperium' => ['label' => 'Imperium', 'description' => 'Fünf Sektoren gleichzeitig verwaltet.',
            'tier' => 'silber', 'icon' => 'ui/map', 'condition' => ['sectors', 5]],
        'grossmacht' => ['label' => 'Großmacht', 'description' => 'Zehn Sektoren gleichzeitig verwaltet.',
            'tier' => 'gold', 'icon' => 'ui/flag-red', 'condition' => ['sectors', 10]],
        'baumeister' => ['label' => 'Baumeister', 'description' => 'Ein Gebäude auf Stufe 5 ausgebaut.',
            'tier' => 'bronze', 'icon' => 'buildings/regolith-smelter', 'condition' => ['building_level', 5]],
        'architekt' => ['label' => 'Architekt', 'description' => 'Alle 13 Bauplätze eines Sektors bebaut.',
            'tier' => 'gold', 'icon' => 'buildings/storage-cavern', 'condition' => ['all_buildings', 1]],
        'forscher' => ['label' => 'Forscher', 'description' => 'Die erste Technologie erforscht.',
            'tier' => 'bronze', 'icon' => 'research/basic-research', 'condition' => ['research', 1]],
        'wissenschaftler' => ['label' => 'Wissenschaftler', 'description' => 'Insgesamt 25 Forschungsstufen erreicht.',
            'tier' => 'silber', 'icon' => 'research/fusion-technology', 'condition' => ['research', 25]],
        'armee' => ['label' => 'Armee', 'description' => '100 Einheiten und Anlagen unter deinem Kommando.',
            'tier' => 'bronze', 'icon' => 'units/exo-marine', 'condition' => ['units', 100]],
        'heerfuehrer' => ['label' => 'Heerführer', 'description' => '1.000 Einheiten und Anlagen unter deinem Kommando.',
            'tier' => 'silber', 'icon' => 'units/olympus-walker', 'condition' => ['units', 1000]],
        'erster_sieg' => ['label' => 'Erster Sieg', 'description' => 'Einen Angriff gewonnen.',
            'tier' => 'bronze', 'icon' => 'units/dust-runner', 'condition' => ['event', 0]],
        'eroberer' => ['label' => 'Eroberer', 'description' => 'Einen fremden Sektor erobert.',
            'tier' => 'silber', 'icon' => 'units/boarding-commando', 'condition' => ['event', 0]],
        'pluenderer' => ['label' => 'Plünderer', 'description' => 'Einen fremden Sektor geplündert.',
            'tier' => 'bronze', 'icon' => 'units/regolith-crawler', 'condition' => ['event', 0]],
        // Verstecktes Abzeichen ("hidden"): erscheint erst nach dem Fund und zählt nicht zur Gesamtzahl.
        'teekenner' => ['label' => 'Teekenner', 'description' => 'Herausgefunden, dass auf dem Mars Wasser schon bei etwa 10 °C kocht.',
            'tier' => 'bronze', 'icon' => 'resources/water', 'condition' => ['event', 0], 'hidden' => true],
        'haendler' => ['label' => 'Händler', 'description' => 'Zum ersten Mal Ware am Raumhafen verkauft.',
            'tier' => 'bronze', 'icon' => 'buildings/spaceport', 'condition' => ['event', 0]],
        'diplomat' => ['label' => 'Diplomat', 'description' => 'Einer Allianz beigetreten oder eine gegründet.',
            'tier' => 'bronze', 'icon' => 'ui/flag-blue', 'condition' => ['alliance', 1]],
        'magnat' => ['label' => 'Magnat', 'description' => '100.000 Punkte erreicht.',
            'tier' => 'gold', 'icon' => 'resources/credits', 'condition' => ['points', 100000]],
    ],

    'contracts' => [
        'types' => [
            'friedensvertrag' => 'Friedensvertrag',
            'handelsvertrag' => 'Handelsvertrag',
            'kooperationsvertrag' => 'Kooperationsvertrag',
        ],
        'validity_days' => 14,
    ],

    'alliance' => [
        'log_categories' => [
            'beitritt' => 'Beitritt',
            'austritt' => 'Austritt',
            'kick' => 'Rauswurf',
            'profil' => 'Profil',
        ],
        'board_limit' => 30,
    ],
];
