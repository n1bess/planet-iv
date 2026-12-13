<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Core\Migrator;
use MarsBattle\Game\GameException;
use MarsBattle\Tests\TestCase;

final class BuildingTest extends TestCase
{
    public function testMigrationRenamesLegacyBuildings(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Altkolonist');
        $this->app->db->execute('DELETE FROM buildings WHERE sector_id = ?', [$sector]);
        $this->app->db->insert('buildings', ['sector_id' => $sector, 'type' => 'produktionsanlage', 'level' => 4, 'field' => 1]);
        $this->app->db->insert('buildings', ['sector_id' => $sector, 'type' => 'raketenfabrik', 'level' => 2, 'field' => 7]);
        $this->app->db->insert('orders', [
            'user_id' => $user, 'sector_id' => $sector, 'kind' => 'upgrade', 'subject' => 'fabrik',
            'level' => 2, 'field' => 3, 'started_at' => self::START, 'finishes_at' => self::START + 99999,
        ]);
        $this->app->db->insert('hack_reports', [
            'hacker_id' => $user, 'victim_id' => $user, 'kind' => 'gebaeude', 'x' => 1, 'y' => 1, 'created_at' => self::START,
            'data' => json_encode([['type' => 'radar', 'level' => 3, 'field' => 9], ['type' => 'silo', 'level' => 1, 'field' => 2]]),
        ]);

        $this->app->db->execute("DELETE FROM schema_migrations WHERE version = '005_mars_buildings'");
        (new Migrator($this->app->db, dirname(__DIR__, 2) . '/database/migrations'))->migrate();

        self::assertSame(4, $this->app->sectors()->level($sector, 'zentrale'));
        self::assertSame(2, $this->app->sectors()->level($sector, 'waffenwerk'));
        self::assertSame(7, $this->app->db->fetchInt("SELECT field FROM buildings WHERE sector_id = ? AND type = 'waffenwerk'", [$sector]));
        self::assertSame('roverwerk', $this->app->db->fetchValue("SELECT subject FROM orders WHERE kind = 'upgrade'"));
        $data = json_decode((string) $this->app->db->fetchValue('SELECT data FROM hack_reports'), true);
        self::assertSame(['relais', 'kaverne'], array_column($data, 'type'));
    }

    public function testBuildingIsFinishedAfterBuildTimeAndAwardsPoints(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Baumeister');
        $before = $this->stock($sector);

        $this->app->sectors()->build($user, $sector, 'schmelze', 5);

        self::assertEqualsWithDelta($before['geld'] - 20000, $this->stock($sector)['geld'], 0.01);
        self::assertSame(0, $this->app->sectors()->level($sector, 'schmelze'));

        $this->travel(239);
        self::assertSame(0, $this->app->sectors()->level($sector, 'schmelze'));

        $this->travel(1);
        self::assertSame(1, $this->app->sectors()->level($sector, 'schmelze'));
        self::assertSame('schmelze', $this->app->sectors()->fields($sector)[5]['type']);
        // Punkte nach Besitz: Lagerkaverne Stufe 10 des Testspielers (91.836) + Schmelze Stufe 1 (20.000 ÷ 100).
        self::assertSame(91_836 + 200, $this->app->db->fetchInt('SELECT economy_points FROM users WHERE id = ?', [$user]));
        self::assertSame(91_836 + 200, $this->app->db->fetchInt('SELECT points FROM users WHERE id = ?', [$user]));
    }

    public function testColonyCenterCannotBeDemolished(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Abrissbirne');

        $this->expectExceptionMessage('kann nicht abgerissen werden');
        $this->app->sectors()->demolish($user, $sector, 'zentrale');
    }

    public function testDemolishedProductionCanAlwaysBeRebuilt(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Neustart', rich: false);
        $this->setBuilding($sector, 'schmelze', 3, 2);
        $this->app->sectors()->demolish($user, $sector, 'schmelze');
        // Kein Stahl mehr – die Schmelze lässt sich trotzdem wieder bauen (Stufe 1 kostet nur Credits).
        $this->setResources($sector, geld: 20000);
        $this->app->sectors()->build($user, $sector, 'schmelze', 2);
        $this->travel(240);
        self::assertSame(1, $this->app->sectors()->level($sector, 'schmelze'));
    }

    public function testOnlyOneBuildOrderPerSector(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Ungeduldig');
        $this->app->sectors()->build($user, $sector, 'schmelze', 5);

        $this->expectExceptionMessage('Du baust bereits!');
        $this->app->sectors()->build($user, $sector, 'reaktor', 6);
    }

    public function testCannotBuildOnOccupiedFieldOrTwice(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Doppelt');

        try {
            $this->app->sectors()->build($user, $sector, 'reaktor', 1); // Feld 1: Kolonie-Zentrale
            self::fail();
        } catch (GameException $exception) {
            self::assertStringContainsString('Feld', $exception->getMessage());
        }

        $this->expectException(GameException::class);
        $this->app->sectors()->build($user, $sector, 'zentrale', 7);
    }

    public function testCannotBuildInForeignSector(): void
    {
        ['sector' => $foreign] = $this->player('Besitzer');
        ['user' => $intruder] = $this->player('Eindringling');

        $this->expectExceptionMessage('gehört dir nicht');
        $this->app->sectors()->build($intruder, $foreign, 'reaktor', 5);
    }

    public function testUpgradeAndMaxLevel(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Aufsteiger');

        $this->app->sectors()->upgrade($user, $sector, 'zentrale');
        $this->travel(60);
        self::assertSame(2, $this->app->sectors()->level($sector, 'zentrale'));

        $this->setBuilding($sector, 'raumhafen', 1, 4);
        $this->expectExceptionMessage('vollständig ausgebaut');
        $this->app->sectors()->upgrade($user, $sector, 'raumhafen');
    }

    public function testDemolishFreesTheField(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Abreisser');
        $this->setBuilding($sector, 'relais', 3, 9);

        $this->app->sectors()->demolish($user, $sector, 'relais');

        self::assertSame(0, $this->app->sectors()->level($sector, 'relais'));
        self::assertArrayNotHasKey(9, $this->app->sectors()->fields($sector));
    }

    public function testFoundingANewSectorCostsExpansionPoints(): void
    {
        ['user' => $user] = $this->player('Siedler');
        $this->app->db->execute('UPDATE users SET expansion_points = 25, expansion_updated_at = ? WHERE id = ?', [$this->clock->now(), $user]);
        [$x, $y] = $this->freeCoordinates();

        $sectorId = $this->app->sectors()->found($user, $x, $y, 'Kolonie');

        self::assertSame(2, $this->app->db->fetchInt('SELECT COUNT(*) FROM sectors WHERE user_id = ?', [$user]));
        self::assertSame(1, $this->app->sectors()->level($sectorId, 'zentrale'));
        self::assertEqualsWithDelta(5.0, (float) $this->app->db->fetchValue('SELECT expansion_points FROM users WHERE id = ?', [$user]), 0.001);
    }

    public function testFoundingRequiresEnoughExpansionPoints(): void
    {
        ['user' => $user] = $this->player('Ungeduld');
        [$x, $y] = $this->freeCoordinates();

        $this->expectExceptionMessage('Expansionspunkte');
        $this->app->sectors()->found($user, $x, $y, 'Kolonie');
    }

    /** @return array{int, int} */
    private function freeCoordinates(): array
    {
        for ($x = 1; $x <= 50; ++$x) {
            if ($this->app->sectors()->isFree($x, 1)) {
                return [$x, 1];
            }
        }
        self::fail('Keine freien Koordinaten');
    }
}
