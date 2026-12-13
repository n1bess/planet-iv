<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Core\Migrator;
use MarsBattle\Game\GameException;
use MarsBattle\Tests\TestCase;

final class CombatTest extends TestCase
{
    /** @return array{user: int, sector: int, x: int, y: int} */
    private function combatant(string $name): array
    {
        $player = $this->player($name);
        // Anfängerschutz für die Tests aufheben
        $this->app->db->execute('UPDATE users SET protected_until = NULL WHERE id = ?', [$player['user']]);
        $sector = $this->app->sectors()->find($player['sector']);
        self::assertNotNull($sector);

        return [...$player, 'x' => (int) $sector['x'], 'y' => (int) $sector['y']];
    }

    /**
     * @param array{user: int, sector: int, x: int, y: int} $attacker
     * @param array{user: int, sector: int, x: int, y: int} $defender
     * @param array<string, int> $units
     */
    private function attack(array $attacker, array $defender, array $units): int
    {
        foreach ($units as $type => $quantity) {
            $this->setUnits($attacker['sector'], $type, $quantity);
        }
        $id = $this->app->movements()->dispatch(
            $attacker['user'],
            $attacker['sector'],
            $defender['x'],
            $defender['y'],
            'attack',
            $units,
            ['stahl' => 0, 'wasser' => 0, 'uran' => 0],
        );
        $arrival = (int) $this->app->db->fetchValue('SELECT arrives_at FROM movements WHERE id = ?', [$id]);
        $this->travel($arrival - $this->clock->now());

        return $arrival - self::START;
    }

    /** @return list<array<string, mixed>> */
    private function reports(int $userId): array
    {
        // Kampfberichte ohne die Mitteilungen über neue Erfolge.
        return array_values(array_filter(
            $this->app->messenger()->box($userId, 'berichte', 1)['messages'],
            static fn(array $message): bool => !str_starts_with((string) $message['subject'], 'Neuer Erfolg'),
        ));
    }

    public function testAttackerWinsTakesSectorAndSurvivorsReturnHome(): void
    {
        $attacker = $this->combatant('Eroberer');
        $defender = $this->combatant('Verteidiger');
        $this->setUnits($defender['sector'], 'kolonialmiliz', 10);
        // Laufender Bauauftrag des Verteidigers verfällt bei der Übernahme.
        $this->app->sectors()->build($defender['user'], $defender['sector'], 'reaktor', 6);

        $travel = $this->attack($attacker, $defender, ['staublaeufer' => 20, 'enterkommando' => 4]);

        // Sektor gehört jetzt dem Angreifer, samt Gebäuden.
        $sector = $this->app->sectors()->find($defender['sector']);
        self::assertNotNull($sector);
        self::assertSame($attacker['user'], (int) $sector['user_id']);
        self::assertSame(1, $this->app->sectors()->level($defender['sector'], 'zentrale'));
        self::assertSame(0, $this->app->units()->inSector($defender['sector'])['kolonialmiliz']);
        self::assertSame(0, $this->app->db->fetchInt('SELECT COUNT(*) FROM orders WHERE sector_id = ?', [$defender['sector']]));

        // 240 Angriff gegen 40 Verteidigung: Verlust (40/240)^1,5 ≈ 6,8 % → 1 von 20 Staubläufern, 0 von 4 Enterkommandos.
        self::assertSame(0, $this->app->units()->inSector($attacker['sector'])['staublaeufer']);
        $this->travel($travel);
        self::assertSame(19, $this->app->units()->inSector($attacker['sector'])['staublaeufer']);
        self::assertSame(4, $this->app->units()->inSector($attacker['sector'])['enterkommando']);

        self::assertStringStartsWith('Sieg', (string) $this->reports($attacker['user'])[0]['subject']);
        self::assertStringStartsWith('Sektor verloren', (string) $this->reports($defender['user'])[0]['subject']);
    }

    public function testPlayerWhoLosesLastSectorGetsANewStartSectorAndProtection(): void
    {
        $attacker = $this->combatant('Angreifer');
        $defender = $this->combatant('Opfer');

        $this->attack($attacker, $defender, ['enterkommando' => 1]);

        $sectors = $this->app->db->fetchAll('SELECT * FROM sectors WHERE user_id = ?', [$defender['user']]);
        self::assertCount(1, $sectors);
        self::assertNotSame($defender['sector'], (int) $sectors[0]['id']);
        self::assertSame(1, $this->app->sectors()->level((int) $sectors[0]['id'], 'zentrale'));

        $user = $this->app->db->fetch('SELECT home_sector_id, protected_until FROM users WHERE id = ?', [$defender['user']]);
        self::assertNotNull($user);
        self::assertSame((int) $sectors[0]['id'], (int) $user['home_sector_id']);
        self::assertGreaterThan($this->clock->now(), (int) $user['protected_until']);
        self::assertStringContainsString('neuen Startsektor', (string) $this->reports($defender['user'])[0]['body']);
    }

    public function testDefenderWithFurtherSectorsKeepsThemAndNoNewStart(): void
    {
        $attacker = $this->combatant('Stark');
        $defender = $this->combatant('Gross');
        $this->app->db->execute('UPDATE users SET expansion_points = 100, expansion_updated_at = ? WHERE id = ?', [$this->clock->now(), $defender['user']]);
        $x = 1;
        while (!$this->app->sectors()->isFree($x, 49)) {
            ++$x;
        }
        $second = $this->app->sectors()->found($defender['user'], $x, 49, 'Kolonie');

        $this->attack($attacker, $defender, ['enterkommando' => 1]);

        self::assertSame(1, $this->app->db->fetchInt('SELECT COUNT(*) FROM sectors WHERE user_id = ?', [$defender['user']]));
        self::assertSame($second, $this->app->db->fetchInt('SELECT home_sector_id FROM users WHERE id = ?', [$defender['user']]));
    }

    public function testDefenderRepelsWeakAttack(): void
    {
        $attacker = $this->combatant('Schwach');
        $defender = $this->combatant('Festung');
        $this->setUnits($defender['sector'], 'kolonialmiliz', 10);

        $this->attack($attacker, $defender, ['exomarine' => 2]);

        $sector = $this->app->sectors()->find($defender['sector']);
        self::assertNotNull($sector);
        self::assertSame($defender['user'], (int) $sector['user_id']);
        // 8 gegen 40: Verteidiger verliert (8/40)^1,5 ≈ 8,9 % → 1 von 10 Milizionären
        self::assertSame(9, $this->app->units()->inSector($defender['sector'])['kolonialmiliz']);
        self::assertSame(0, $this->app->db->fetchInt("SELECT COUNT(*) FROM movements WHERE kind = 'return'"), 'Keine Überlebenden');
        self::assertStringStartsWith('Niederlage', (string) $this->reports($attacker['user'])[0]['subject']);
        self::assertStringStartsWith('Angriff abgewehrt', (string) $this->reports($defender['user'])[0]['subject']);
    }

    public function testMinesAndRocketsAreSingleUse(): void
    {
        $attacker = $this->combatant('Raketenmann');
        $defender = $this->combatant('Minenleger');
        $this->setUnits($defender['sector'], 'laserturm', 10);   // 90 Verteidigung, bleibt
        $this->setUnits($defender['sector'], 'empmine', 5);      // 30 Verteidigung, detoniert

        // 1 Phobos-Rakete (70) gegen 120: Verteidiger gewinnt, Rakete ist trotzdem weg.
        $this->attack($attacker, $defender, ['phobosrakete' => 1]);

        $units = $this->app->units()->inSector($defender['sector']);
        self::assertSame(0, $units['empmine']);
        // Verteidiger verliert (70/120)^1,5 ≈ 44,6 % → round(10 × 0,446) = 4 Lasertürme
        self::assertSame(6, $units['laserturm']);
        self::assertSame(0, $this->app->units()->inSector($attacker['sector'])['phobosrakete']);
        self::assertSame(0, $this->app->db->fetchInt('SELECT COUNT(*) FROM movements'));
    }

    public function testResearchBoostsCombatStrength(): void
    {
        $attacker = $this->combatant('Forscher');
        $this->app->db->insert('research', ['user_id' => $attacker['user'], 'type' => 'waffentechnik', 'level' => 10]);

        self::assertEqualsWithDelta(15.0, $this->app->combat()->attackStrength($attacker['user'], ['staublaeufer' => 1]), 0.001);
    }

    public function testProtectionRules(): void
    {
        $attacker = $this->combatant('Aggressor');
        $target = $this->combatant('Ziel');
        $this->setUnits($attacker['sector'], 'exomarine', 5);
        $plan = fn(): array => $this->app->movements()->plan($attacker['user'], $attacker['sector'], $target['x'], $target['y'], 'attack', ['exomarine' => 1]);

        $this->app->db->execute('UPDATE users SET protected_until = ? WHERE id = ?', [$this->clock->now() + 3600, $target['user']]);
        $this->assertBlocked($plan, 'Anfängerschutz');
        $this->app->db->execute('UPDATE users SET protected_until = NULL, vacation_mode = 1 WHERE id = ?', [$target['user']]);
        $this->assertBlocked($plan, 'Urlaubsmodus');
        $this->app->db->execute('UPDATE users SET vacation_mode = 0 WHERE id = ?', [$target['user']]);

        $alliance = $this->app->alliances()->found($attacker['user'], 'ALL', 'Allianz', 'passwort');
        $this->app->alliances()->join($target['user'], $alliance, 'passwort');
        $this->assertBlocked($plan, 'Allianz');
        $this->app->alliances()->leave($target['user']);

        $this->app->contracts()->request($attacker['user'], 'Ziel', 'friedensvertrag');
        $contract = $this->app->contracts()->overview($target['user'])['incoming'][0];
        $this->app->contracts()->accept($target['user'], (int) $contract['id']);
        $this->assertBlocked($plan, 'Friedensvertrag');

        $this->assertBlocked(
            fn(): array => $this->app->movements()->plan($attacker['user'], $attacker['sector'], $attacker['x'], $attacker['y'], 'attack', ['exomarine' => 1]),
            'identisch',
        );
    }

    public function testCannotAttackWithoutCombatUnitsOrOwnSectors(): void
    {
        $attacker = $this->combatant('Haendler');
        $target = $this->combatant('Kunde');
        $this->setUnits($attacker['sector'], 'regolithcrawler', 2);

        $this->assertBlocked(
            fn(): array => $this->app->movements()->plan($attacker['user'], $attacker['sector'], $target['x'], $target['y'], 'attack', ['regolithcrawler' => 2]),
            'kampffähige',
        );
    }

    public function testAttackingRemovesOwnNewbieProtection(): void
    {
        $attacker = $this->combatant('Neuling');
        $target = $this->combatant('Altspieler');
        $this->app->db->execute('UPDATE users SET protected_until = ? WHERE id = ?', [$this->clock->now() + 3600, $attacker['user']]);

        $this->attack($attacker, $target, ['exomarine' => 1]);

        self::assertNull($this->app->db->fetchValue('SELECT protected_until FROM users WHERE id = ?', [$attacker['user']]));
    }

    public function testVacationDoesNotStopAnAttackAlreadyOnItsWay(): void
    {
        $attacker = $this->combatant('Spaet');
        $target = $this->combatant('Urlauber');
        $this->setUnits($target['sector'], 'kolonialmiliz', 1);
        $this->setUnits($attacker['sector'], 'exomarine', 3);
        $id = $this->app->movements()->dispatch($attacker['user'], $attacker['sector'], $target['x'], $target['y'], 'attack', ['exomarine' => 3], ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);

        // Der Verteidiger sieht den Angriff kommen und flüchtet in den Urlaub – zu spät.
        $this->clock->advance(60);
        $this->app->account()->enableVacation($target['user']);
        $arrival = (int) $this->app->db->fetchValue('SELECT arrives_at FROM movements WHERE id = ?', [$id]);
        $this->travel($arrival - $this->clock->now());

        self::assertStringStartsWith('Sieg', (string) $this->reports($attacker['user'])[0]['subject']);
        self::assertSame(0, $this->app->units()->inSector($target['sector'])['kolonialmiliz']);

        // Neue Angriffe gegen den Urlauber lassen sich dagegen nicht mehr starten.
        $this->assertBlocked(
            fn(): array => $this->app->movements()->plan($attacker['user'], $attacker['sector'], $target['x'], $target['y'], 'attack', ['exomarine' => 1]),
            'Urlaubsmodus',
        );
    }

    public function testAttackLaunchedDuringVacationIsCalledOff(): void
    {
        $attacker = $this->combatant('Ungeduldig');
        $target = $this->combatant('Abwesend');
        $this->setUnits($attacker['sector'], 'exomarine', 3);
        // Ein Angriff, der erst nach Urlaubsbeginn gestartet wurde (z. B. vor einer Regeländerung), wird abgebrochen.
        $id = $this->app->movements()->dispatch($attacker['user'], $attacker['sector'], $target['x'], $target['y'], 'attack', ['exomarine' => 3], ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);
        $this->app->db->execute('UPDATE users SET vacation_mode = 1, vacation_since = ? WHERE id = ?', [$this->clock->now() - 60, $target['user']]);

        $arrival = (int) $this->app->db->fetchValue('SELECT arrives_at FROM movements WHERE id = ?', [$id]);
        $this->travel(2 * ($arrival - $this->clock->now()));

        self::assertSame(3, $this->app->units()->inSector($attacker['sector'])['exomarine']);
        self::assertSame('Angriff abgebrochen', $this->reports($attacker['user'])[0]['subject']);
    }

    public function testOrbitalRelayRevealsIncomingAttacks(): void
    {
        $attacker = $this->combatant('Schleicher');
        $target = $this->combatant('Wachsam');
        $this->setUnits($attacker['sector'], 'exomarine', 1);
        $this->app->movements()->dispatch($attacker['user'], $attacker['sector'], $target['x'], $target['y'], 'attack', ['exomarine' => 1], ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);

        self::assertSame([], $this->app->movements()->forUser($target['user']));
        $this->setBuilding($target['sector'], 'relais', 1, 9);
        self::assertCount(1, $this->app->movements()->forUser($target['user']));
    }

    public function testVictoryWithoutBoardingTeamPlundersTheSector(): void
    {
        $attacker = $this->combatant('Pluenderer');
        $defender = $this->combatant('Siedler');
        $this->setUnits($defender['sector'], 'kolonialmiliz', 5);
        $this->setResources($defender['sector'], geld: 500_000, stahl: 10_000, wasser: 4_000, uran: 1_000);

        // 100 gegen 20: Sieg, aber ohne Enterkommando keine Übernahme – stattdessen Plünderung.
        $travel = $this->attack($attacker, $defender, ['staublaeufer' => 10]);
        $battleTime = $this->clock->now();

        self::assertSame($defender['user'], (int) $this->app->db->fetchValue('SELECT user_id FROM sectors WHERE id = ?', [$defender['sector']]));
        self::assertSame(0, $this->app->units()->inSector($defender['sector'])['kolonialmiliz']);

        // 9 Überlebende × 1.500 Laderaum reichen für die Hälfte des Lagers: 5.000 / 2.000 / 500.
        $stock = $this->stock($defender['sector']);
        self::assertEqualsWithDelta(5_000.0, $stock['stahl'], 0.001);
        self::assertEqualsWithDelta(2_000.0, $stock['wasser'], 0.001);
        self::assertEqualsWithDelta(500.0, $stock['uran'], 0.001);
        self::assertGreaterThanOrEqual(500_000.0, $stock['geld'], 'Credits werden nicht geplündert.');
        self::assertSame($battleTime + 12 * 3600, (int) $this->app->db->fetchValue('SELECT plundered_until FROM sectors WHERE id = ?', [$defender['sector']]));

        $return = $this->app->db->fetch("SELECT stahl, wasser, uran FROM movements WHERE kind = 'return'");
        self::assertNotNull($return);
        self::assertEqualsWithDelta(5_000.0, (float) $return['stahl'], 0.001);
        $before = $this->stock($attacker['sector']);
        $this->travel($travel);
        // Verlust (20/100)^1,5 ≈ 8,9 % → 1 von 10
        self::assertSame(9, $this->app->units()->inSector($attacker['sector'])['staublaeufer']);
        $after = $this->stock($attacker['sector']);
        self::assertEqualsWithDelta($before['stahl'] + 5_000, $after['stahl'], 0.001, 'Die Beute kommt zu Hause an.');
        self::assertEqualsWithDelta($before['uran'] + 500, $after['uran'], 0.001);

        $report = $this->reports($attacker['user'])[0];
        self::assertStringStartsWith('Sieg', (string) $report['subject']);
        self::assertStringContainsString('Beute:', (string) $report['body']);
        self::assertStringContainsString('5.000 kg Stahl', (string) $report['body']);
        self::assertStringStartsWith('Sektor geplündert', (string) $this->reports($defender['user'])[0]['subject']);
        self::assertSame(1, $this->app->db->fetchInt("SELECT COUNT(*) FROM achievements WHERE user_id = ? AND achievement = 'pluenderer'", [$attacker['user']]));
    }

    public function testLootIsLimitedByCargoSpaceAndSectorIsProtectedAfterwards(): void
    {
        $attacker = $this->combatant('Raeuber');
        $defender = $this->combatant('Vorratslager');
        $this->setResources($defender['sector'], stahl: 100_000, wasser: 50_000);

        // 2 Staubläufer = 3.000 Laderaum für 75.000 plünderbare Einheiten: anteilig 2.000 Stahl und 1.000 Wasser.
        $this->attack($attacker, $defender, ['staublaeufer' => 2]);
        $stock = $this->stock($defender['sector']);
        self::assertEqualsWithDelta(98_000.0, $stock['stahl'], 0.001);
        self::assertEqualsWithDelta(49_000.0, $stock['wasser'], 0.001);

        // Innerhalb von 12 Stunden: Sieg, aber keine Beute.
        $this->attack($attacker, $defender, ['staublaeufer' => 2]);
        self::assertEqualsWithDelta(98_000.0, $this->stock($defender['sector'])['stahl'], 0.001);
        self::assertStringContainsString('bereits geplündert', (string) $this->reports($attacker['user'])[0]['body']);
        self::assertStringStartsWith('Verteidigung zerstört', (string) $this->reports($defender['user'])[0]['subject']);

        // Nach Ablauf des Schutzes wird wieder geplündert.
        $this->travel(13 * 3600);
        $this->attack($attacker, $defender, ['staublaeufer' => 2]);
        self::assertLessThan(98_000.0, $this->stock($defender['sector'])['stahl']);
    }

    public function testStoredMissilesStayOutOfTheDefense(): void
    {
        $attacker = $this->combatant('Stichprobe');
        $defender = $this->combatant('Raketenlager');
        $this->setUnits($defender['sector'], 'laserturm', 10);
        $this->setUnits($defender['sector'], 'regolithmine', 3);
        $this->setUnits($defender['sector'], 'phobosrakete', 5);
        $this->setUnits($defender['sector'], 'deimoslanze', 2);

        // Ein einzelner Staubläufer scheitert – die gelagerten Raketen dürfen dabei nicht verloren gehen.
        $this->attack($attacker, $defender, ['staublaeufer' => 1]);
        $units = $this->app->units()->inSector($defender['sector']);
        self::assertSame(10, $units['laserturm']);
        self::assertSame(0, $units['regolithmine'], 'Minen detonieren weiterhin bei jedem Angriff.');
        self::assertSame(5, $units['phobosrakete']);
        self::assertSame(2, $units['deimoslanze']);
        self::assertStringNotContainsString('Phobos', (string) $this->reports($defender['user'])[0]['body'], 'Raketen erscheinen nicht im Kampfbericht.');

        // Auch ein Sieg ohne Eroberung lässt sie stehen.
        $this->attack($attacker, $defender, ['staublaeufer' => 20]);
        self::assertSame(5, $this->app->units()->inSector($defender['sector'])['phobosrakete']);

        // Bei einer Eroberung gehen sie verloren – der Eroberer bekommt sie nicht.
        $this->attack($attacker, $defender, ['staublaeufer' => 20, 'enterkommando' => 2]);
        self::assertSame($attacker['user'], (int) $this->app->db->fetchValue('SELECT user_id FROM sectors WHERE id = ?', [$defender['sector']]));
        $units = $this->app->units()->inSector($defender['sector']);
        self::assertSame(0, $units['phobosrakete']);
        self::assertSame(0, $units['deimoslanze']);
        $report = (string) $this->reports($defender['user'])[0]['body'];
        self::assertStringContainsString('Im Sektor gelagerte Raketen wurden bei der Eroberung zerstört', $report);
        self::assertStringContainsString('5 Phobos-Rakete', $report);
        self::assertStringContainsString('2 Deimos-Lanze', $report);
    }

    public function testUnitsWithoutCargoSpaceCannotPlunder(): void
    {
        $attacker = $this->combatant('Kanonier');
        $defender = $this->combatant('Glueckspilz');
        $this->setResources($defender['sector'], stahl: 10_000);

        $this->attack($attacker, $defender, ['railguncrawler' => 1]);

        self::assertEqualsWithDelta(10_000.0, $this->stock($defender['sector'])['stahl'], 0.001);
        self::assertNull($this->app->db->fetchValue('SELECT plundered_until FROM sectors WHERE id = ?', [$defender['sector']]));
        self::assertStringContainsString('keinen Laderaum', (string) $this->reports($attacker['user'])[0]['body']);
        self::assertStringStartsWith('Verteidigung zerstört', (string) $this->reports($defender['user'])[0]['subject']);
    }

    public function testBoardingTeamMustSurviveToCapture(): void
    {
        $attacker = $this->combatant('Pech');
        $defender = $this->combatant('Zaeh');
        $this->setUnits($defender['sector'], 'kolonialmiliz', 20); // 80 Verteidigung

        // 10 Staubläufer + 1 Enterkommando = 110 gegen 80: Verlust (80/110)^1,5 ≈ 62 % → das einzelne Kommando fällt.
        $this->attack($attacker, $defender, ['staublaeufer' => 10, 'enterkommando' => 1]);

        self::assertSame($defender['user'], (int) $this->app->db->fetchValue('SELECT user_id FROM sectors WHERE id = ?', [$defender['sector']]));
        self::assertStringStartsWith('Sektor geplündert', (string) $this->reports($defender['user'])[0]['subject']);
    }

    public function testTunnelScoutsAreInvisibleToOrbitalRelay(): void
    {
        $attacker = $this->combatant('Maulwurf');
        $target = $this->combatant('Funker');
        $this->setBuilding($target['sector'], 'relais', 1, 9);
        $this->setUnits($attacker['sector'], 'tunnelspaeher', 3);
        $this->setUnits($attacker['sector'], 'exomarine', 1);
        $none = ['stahl' => 0, 'wasser' => 0, 'uran' => 0];

        $this->app->movements()->dispatch($attacker['user'], $attacker['sector'], $target['x'], $target['y'], 'attack', ['tunnelspaeher' => 3], $none);
        self::assertSame([], $this->app->movements()->forUser($target['user']));

        // Gemischte Angriffe erfasst das Relais.
        $this->app->movements()->dispatch($attacker['user'], $attacker['sector'], $target['x'], $target['y'], 'attack', ['exomarine' => 1], $none);
        self::assertCount(1, $this->app->movements()->forUser($target['user']));
    }

    public function testDroneReconnaissanceReportsUnitsAndReturns(): void
    {
        $scout = $this->combatant('Spaeher');
        $target = $this->combatant('Beobachtet');
        $this->setUnits($target['sector'], 'kolonialmiliz', 7);
        $this->setUnits($target['sector'], 'laserturm', 2);
        $this->setBuilding($target['sector'], 'relais', 1, 9);
        $this->setUnits($scout['sector'], 'rotordrohne', 2);

        $id = $this->app->movements()->dispatch($scout['user'], $scout['sector'], $target['x'], $target['y'], 'scout', ['rotordrohne' => 2], ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);
        $travel = (int) $this->app->db->fetchValue('SELECT arrives_at FROM movements WHERE id = ?', [$id]) - $this->clock->now();
        $this->travel($travel);

        $report = $this->reports($scout['user'])[0];
        self::assertStringStartsWith('Aufklärung', (string) $report['subject']);
        self::assertStringContainsString('Kolonialmiliz: 7', (string) $report['body']);
        self::assertStringContainsString('Laserturm: 2', (string) $report['body']);
        // 7 × 4 + 2 × 9 = 46
        self::assertStringContainsString('Verteidigungsstärke: 46', (string) $report['body']);
        self::assertStringStartsWith('Drohnen gesichtet', (string) $this->reports($target['user'])[0]['subject']);
        // Kein Kampf: Die Einheiten des Ziels bleiben unverändert.
        self::assertSame(7, $this->app->units()->inSector($target['sector'])['kolonialmiliz']);

        $this->travel($travel);
        self::assertSame(2, $this->app->units()->inSector($scout['sector'])['rotordrohne']);
    }

    public function testOnlyDronesCanScoutForeignSectors(): void
    {
        $scout = $this->combatant('Neugierig');
        $target = $this->combatant('Geheim');
        $this->setUnits($scout['sector'], 'exomarine', 1);
        $this->setUnits($scout['sector'], 'rotordrohne', 1);

        $this->assertBlocked(
            fn(): array => $this->app->movements()->plan($scout['user'], $scout['sector'], $target['x'], $target['y'], 'scout', ['exomarine' => 1]),
            'Rotordrohnen',
        );
        $this->assertBlocked(
            fn(): array => $this->app->movements()->plan($scout['user'], $scout['sector'], $scout['x'], $scout['y'], 'scout', ['rotordrohne' => 1]),
            'identisch',
        );
    }

    public function testAirUnitsCannotStartInAStorm(): void
    {
        $pilot = $this->combatant('Pilot');
        $target = $this->combatant('Landeplatz');
        $this->setUnits($pilot['sector'], 'duennluftgleiter', 1);
        $this->setUnits($pilot['sector'], 'staublaeufer', 1);

        $this->clock->freeze($this->dayWithWeather('staubsturm'));

        $flight = fn(): array => $this->app->movements()->plan($pilot['user'], $pilot['sector'], $target['x'], $target['y'], 'attack', ['duennluftgleiter' => 1]);
        $this->assertBlocked($flight, 'Flugeinheiten');
        // Bodentruppen fahren auch im Sturm (nur langsamer).
        $plan = $this->app->movements()->plan($pilot['user'], $pilot['sector'], $target['x'], $target['y'], 'attack', ['staublaeufer' => 1]);
        self::assertGreaterThan(0, $plan['duration']);

        // Mit Repulsorantrieb Stufe 5 starten Flugeinheiten auch im Staubsturm.
        $this->app->db->insert('research', ['user_id' => $pilot['user'], 'type' => 'repulsorantrieb', 'level' => 5]);
        self::assertGreaterThan(0, $flight()['duration']);
    }

    public function testDustStormBlindsOrbitalRelay(): void
    {
        $attacker = $this->combatant('Sturmreiter');
        $target = $this->combatant('Blind');
        $this->setBuilding($target['sector'], 'relais', 1, 9);
        $this->setUnits($attacker['sector'], 'exomarine', 1);
        $this->app->movements()->dispatch($attacker['user'], $attacker['sector'], $target['x'], $target['y'], 'attack', ['exomarine' => 1], ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);
        self::assertCount(1, $this->app->movements()->forUser($target['user']));

        // Gleicher Angriff, aber der Tag ist ein Staubsturm-Tag.
        $this->app->db->execute('UPDATE movements SET arrives_at = arrives_at + ?', [10 * 86400 * 30]);
        $this->clock->freeze($this->dayWithWeather('staubsturm'));
        self::assertSame([], $this->app->movements()->forUser($target['user']));
    }

    public function testResearchShortensTravelAndSavesFuel(): void
    {
        $traveller = $this->combatant('Navigator');
        $target = $this->combatant('Fernziel');
        // Feste, weite Entfernung: Bei zufällig benachbarten Startsektoren rundet der Treibstoff sonst gleich.
        $this->app->db->execute('UPDATE sectors SET x = 1, y = 1 WHERE id = ?', [$traveller['sector']]);
        $this->app->db->execute('UPDATE sectors SET x = 30, y = 30 WHERE id = ?', [$target['sector']]);
        $target = [...$target, 'x' => 30, 'y' => 30];
        $this->setUnits($traveller['sector'], 'staublaeufer', 1);
        $plan = fn(): array => $this->app->movements()->plan($traveller['user'], $traveller['sector'], $target['x'], $target['y'], 'attack', ['staublaeufer' => 1]);
        $before = $plan();

        $this->app->db->insert('research', ['user_id' => $traveller['user'], 'type' => 'navigation', 'level' => 5]);
        $this->app->db->insert('research', ['user_id' => $traveller['user'], 'type' => 'sabatier', 'level' => 5]);
        $after = $plan();

        self::assertSame((int) ceil($before['distance'] * 30 * .8), $after['duration']);
        self::assertLessThan($before['fuel'], $after['fuel']);
        self::assertSame((int) ceil($before['distance'] * 2 * .8), $after['fuel']);
    }

    public function testMigrationMapsLegacyResearch(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Altforscher');
        $this->app->db->insert('research', ['user_id' => $user, 'type' => 'munition', 'level' => 4]);
        $this->app->db->insert('research', ['user_id' => $user, 'type' => 'leitsystem', 'level' => 2]);
        $this->app->db->insert('orders', [
            'user_id' => $user, 'sector_id' => $sector, 'kind' => 'research', 'subject' => 'katalyse',
            'level' => 1, 'field' => 0, 'started_at' => self::START, 'finishes_at' => self::START + 99999,
        ]);

        $this->app->db->execute("DELETE FROM schema_migrations WHERE version = '006_mars_research'");
        (new Migrator($this->app->db, dirname(__DIR__, 2) . '/database/migrations'))->migrate();

        self::assertSame(['navigation' => 2, 'waffentechnik' => 4], $this->app->economy()->researchLevels($user) + []);
        self::assertSame('sabatier', $this->app->db->fetchValue("SELECT subject FROM orders WHERE kind = 'research'"));
    }

    public function testMigrationMapsLegacyUnitTypes(): void
    {
        ['sector' => $sector] = $this->player('Veteran');
        ['user' => $user] = $this->player('Alt');
        $this->setUnits($sector, 'wache', 3);
        $this->setUnits($sector, 'panzermine', 2);
        $this->setUnits($sector, 'schmetterlingsmine', 5);
        $this->app->db->insert('orders', [
            'user_id' => $user, 'sector_id' => $sector, 'kind' => 'unit', 'subject' => 'truck',
            'level' => 0, 'field' => 0, 'started_at' => self::START, 'finishes_at' => self::START + 99999,
        ]);

        $this->app->db->execute("DELETE FROM schema_migrations WHERE version = '004_mars_units'");
        (new Migrator($this->app->db, dirname(__DIR__, 2) . '/database/migrations'))->migrate();

        $units = $this->app->units()->inSector($sector);
        self::assertSame(3, $units['kolonialmiliz']);
        self::assertSame(7, $units['empmine'], 'Panzer- und Schmetterlingsminen werden zusammengelegt');
        self::assertSame(0, $this->app->db->fetchInt("SELECT COUNT(*) FROM units WHERE type IN ('wache', 'panzermine', 'schmetterlingsmine')"));
        self::assertSame('regolithcrawler', $this->app->db->fetchValue("SELECT subject FROM orders WHERE kind = 'unit'"));
    }

    /** @param callable(): mixed $action */
    private function assertBlocked(callable $action, string $reason): void
    {
        try {
            $action();
            self::fail('Angriff hätte blockiert werden müssen: ' . $reason);
        } catch (GameException $exception) {
            self::assertStringContainsString($reason, $exception->getMessage());
        }
    }
}
