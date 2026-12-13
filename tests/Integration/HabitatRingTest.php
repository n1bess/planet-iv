<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/** Habitatring: zusätzliche Expansionspunkte pro Tag je Stufe, in jedem Sektor, in dem er steht. */
final class HabitatRingTest extends TestCase
{
    public function testEachLevelAddsExpansionPointsPerDay(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Siedlerin');
        $economy = $this->app->economy();
        self::assertEqualsWithDelta(1.0, $economy->expansionPerDay($user), 0.0001);

        $this->setBuilding($sector, 'habitatring', 5, 6);
        self::assertEqualsWithDelta(2.0, $economy->expansionPerDay($user), 0.0001, '1 EP Grundwert + 5 × 0,2 EP');
    }

    public function testExpansionPointsAccrueWithTheBonus(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Pionierin');
        $this->setBuilding($sector, 'habitatring', 10, 6);
        $now = $this->clock->now();
        $this->app->db->execute('UPDATE users SET expansion_points = 0, expansion_updated_at = ? WHERE id = ?', [$now, $user]);

        $this->app->economy()->accrueExpansionPoints($user, $now + 86_400);

        self::assertEqualsWithDelta(3.0, (float) $this->app->db->fetchValue('SELECT expansion_points FROM users WHERE id = ?', [$user]), 0.001);
    }

    public function testBuildingPageWikiAndHomeShowTheHabitatRing(): void
    {
        self::assertSame(16, count($this->app->catalog()->buildingTypes()));
        self::assertStringContainsString('<strong>16</strong>', $this->get('/')->body, 'Gebäudeanzahl auf der Startseite');

        ['user' => $user, 'sector' => $sector] = $this->player('Ringbauer');
        $this->loginAs($user);

        $this->setBuilding($sector, 'habitatring', 3, 6);
        $page = $this->get('/game/buildings/habitatring')->body;
        self::assertStringContainsString('+0,6', $page);
        self::assertStringContainsString('1,6', $page, 'Alle Sektoren zusammen: 1 + 0,6 EP');
        self::assertStringContainsString('Mit Stufe 4 bringt dieser Habitatring 0,8 EP pro Tag.', $page);
        self::assertStringContainsString('1,6 EP pro Tag', $this->get('/game/buildings/zentrale')->body);

        $wiki = $this->get('/game/wiki/habitatring')->body;
        self::assertStringContainsString('Zusätzliche EP pro Tag', $wiki);
        self::assertStringContainsString('+2,0', $wiki, 'Stufe 10');
    }
}
