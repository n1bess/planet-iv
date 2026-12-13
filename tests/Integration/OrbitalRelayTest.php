<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/** Fähigkeiten des Orbital-Relais je Stufe. */
final class OrbitalRelayTest extends TestCase
{
    private const array NONE = ['stahl' => 0, 'wasser' => 0, 'uran' => 0];

    /** @return array{user: int, sector: int, x: int, y: int} */
    private function combatant(string $name): array
    {
        $player = $this->player($name);
        $this->app->db->execute('UPDATE users SET protected_until = NULL WHERE id = ?', [$player['user']]);
        $sector = $this->app->sectors()->find($player['sector']);
        self::assertNotNull($sector);

        return [...$player, 'x' => (int) $sector['x'], 'y' => (int) $sector['y']];
    }

    /**
     * @param array{user: int, sector: int, x: int, y: int} $from
     * @param array{user: int, sector: int, x: int, y: int} $to
     * @param array<string, int> $units
     */
    private function launch(array $from, array $to, array $units): void
    {
        foreach ($units as $type => $quantity) {
            $this->setUnits($from['sector'], $type, $quantity);
        }
        $this->app->movements()->dispatch($from['user'], $from['sector'], $to['x'], $to['y'], 'attack', $units, self::NONE);
    }

    /** @return array<string, mixed>|null der sichtbare feindliche Angriff */
    private function seen(int $userId): ?array
    {
        foreach ($this->app->movements()->forUser($userId) as $row) {
            if ((int) $row['user_id'] !== $userId && $row['kind'] === 'attack') {
                return $row;
            }
        }

        return null;
    }

    public function testLevelOneWarnsWithoutDetails(): void
    {
        $attacker = $this->combatant('Angreiferin');
        $target = $this->combatant('Wachposten');
        $this->setBuilding($target['sector'], 'relais', 1, 9);
        $this->launch($attacker, $target, ['exomarine' => 1]);

        $row = $this->seen($target['user']);
        self::assertNotNull($row);
        self::assertNull($row['assessment']);
        self::assertFalse($row['show_units']);
        $this->loginAs($target['user']);
        $troops = $this->get('/game/troops')->body;
        self::assertStringContainsString('Stärke unbekannt', $troops);
        self::assertStringNotContainsString('Einschätzung:', $troops);
    }

    public function testLevelThreeAssessesTheAttackAgainstTheDefense(): void
    {
        $attacker = $this->combatant('Testerin');
        $target = $this->combatant('Verteidigt');
        $this->setBuilding($target['sector'], 'relais', 3, 9);
        $this->setUnits($target['sector'], 'kolonialmiliz', 10); // Verteidigung 40

        $this->launch($attacker, $target, ['exomarine' => 1]); // Angriff 4
        self::assertSame('schwaecher', $this->seen($target['user'])['assessment'] ?? null);

        $this->app->db->execute('DELETE FROM movements');
        $this->launch($attacker, $target, ['exomarine' => 10]); // Angriff 40
        self::assertSame('ebenbuertig', $this->seen($target['user'])['assessment'] ?? null);

        $this->app->db->execute('DELETE FROM movements');
        $this->launch($attacker, $target, ['staublaeufer' => 10]); // Angriff 100
        $row = $this->seen($target['user']);
        self::assertSame('ueberlegen', $row['assessment'] ?? null);
        self::assertFalse($row['show_units'] ?? null, 'Die Aufstellung gibt es erst ab Stufe 5.');

        $this->loginAs($target['user']);
        $troops = $this->get('/game/troops')->body;
        self::assertStringContainsString('Einschätzung: deiner Verteidigung überlegen', $troops);
        self::assertStringContainsString('Truppenaufstellung ab Relais-Stufe 5', $troops);
    }

    public function testLevelFiveShowsTheIncomingUnits(): void
    {
        $attacker = $this->combatant('Offen');
        $target = $this->combatant('Informiert');
        $this->setBuilding($target['sector'], 'relais', 5, 9);
        $this->launch($attacker, $target, ['staublaeufer' => 7, 'exomarine' => 3]);

        self::assertTrue($this->seen($target['user'])['show_units'] ?? null);
        $this->loginAs($target['user']);
        $troops = $this->get('/game/troops')->body;
        self::assertStringContainsString('7 Staubläufer', $troops);
        self::assertStringContainsString('3 Exo-Marine', $troops);
    }

    public function testLevelNineDetectsTunnelScouts(): void
    {
        $attacker = $this->combatant('Maulwurf');
        $target = $this->combatant('Lauscher');
        $this->setBuilding($target['sector'], 'relais', 8, 9);
        $this->launch($attacker, $target, ['tunnelspaeher' => 3]);
        self::assertNull($this->seen($target['user']), 'Bis Stufe 8 bleiben Tunnelspäher unsichtbar.');

        $this->setBuilding($target['sector'], 'relais', 9, 9);
        self::assertNotNull($this->seen($target['user']));
    }

    public function testLevelTenWorksInADustStorm(): void
    {
        $attacker = $this->combatant('Sturmreiter');
        $target = $this->combatant('Sturmfest');
        $this->setBuilding($target['sector'], 'relais', 9, 9);
        $this->launch($attacker, $target, ['exomarine' => 1]);
        $this->app->db->execute('UPDATE movements SET arrives_at = arrives_at + ?', [10 * 86400 * 30]);
        $this->clock->freeze($this->dayWithWeather('staubsturm'));
        self::assertNull($this->seen($target['user']), 'Bis Stufe 9 ist das Relais im Staubsturm gestört.');

        $this->setBuilding($target['sector'], 'relais', 10, 9);
        self::assertNotNull($this->seen($target['user']));
    }

    public function testLevelTwoNamesTheDroneOwner(): void
    {
        $scout = $this->combatant('Neugier');
        $target = $this->combatant('Beobachtet');
        $this->setUnits($scout['sector'], 'rotordrohne', 2);
        $fly = function () use ($scout, $target): void {
            $id = $this->app->movements()->dispatch($scout['user'], $scout['sector'], $target['x'], $target['y'], 'scout', ['rotordrohne' => 1], self::NONE);
            $this->travel((int) $this->app->db->fetchValue('SELECT arrives_at FROM movements WHERE id = ?', [$id]) - $this->clock->now());
        };
        $lastWarning = fn(): string => (string) $this->app->db->fetchValue(
            "SELECT body FROM messages WHERE recipient_id = ? AND subject LIKE 'Drohnen gesichtet%' ORDER BY id DESC LIMIT 1",
            [$target['user']],
        );

        $this->setBuilding($target['sector'], 'relais', 1, 9);
        $fly();
        self::assertStringContainsString('Jemand späht', $lastWarning());
        self::assertStringNotContainsString('Neugier', $lastWarning());

        $this->setBuilding($target['sector'], 'relais', 2, 9);
        $fly();
        self::assertStringContainsString('Aufklärungsdrohnen von Neugier', $lastWarning());
        self::assertStringContainsString(sprintf('(%d|%d)', $scout['x'], $scout['y']), $lastWarning());
    }

    public function testBuildingPageListsTheAbilities(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Funkerin');
        $this->setBuilding($sector, 'relais', 3, 9);
        $this->loginAs($user);

        $page = $this->get('/game/buildings/relais')->body;
        self::assertStringContainsString('Fähigkeiten je Stufe', $page);
        self::assertStringContainsString('Lageeinschätzung', $page);
        self::assertStringContainsString('Sturmfest', $page);
        self::assertSame(3, substr_count($page, 'class="is-active"'), 'Stufe 3: Frühwarnung, Drohnen-Herkunft, Lageeinschätzung aktiv.');

        // Auch im Wiki: auf der Seite des Relais und im Kapitel Operationen.
        foreach (['/game/wiki/relais', '/game/wiki/operations'] as $wiki) {
            $body = $this->get($wiki)->body;
            self::assertStringContainsString('Tunnelortung', $body, $wiki);
            self::assertStringContainsString('Sturmfest', $body, $wiki);
        }
    }
}
