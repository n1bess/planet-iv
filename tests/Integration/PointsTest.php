<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/** Punkte nach aktuellem Besitz: Gebäude und Forschung = Wirtschaft, Einheiten = Militär. */
final class PointsTest extends TestCase
{
    // Lagerkaverne Stufe 1–10, je (Credits + Stahl) ÷ 100: 415 + 619 + 1.030 + 2.745 + 3.100 + 9.107 + 10.440 + 15.880 + 21.900 + 26.600.
    private const int CAVERN_10 = 91_836;

    /** @return array{user: int, sector: int, x: int, y: int} */
    private function combatant(string $name): array
    {
        $player = $this->player($name);
        $this->app->db->execute('UPDATE users SET protected_until = NULL WHERE id = ?', [$player['user']]);
        $sector = $this->app->sectors()->find($player['sector']);
        self::assertNotNull($sector);

        return [...$player, 'x' => (int) $sector['x'], 'y' => (int) $sector['y']];
    }

    /** @return array{points: int, economy: int, military: int} */
    private function points(int $userId): array
    {
        $row = $this->app->db->fetch('SELECT points, economy_points, military_points FROM users WHERE id = ?', [$userId]);
        self::assertNotNull($row);

        return ['points' => (int) $row['points'], 'economy' => (int) $row['economy_points'], 'military' => (int) $row['military_points']];
    }

    public function testPointsReflectBuildingsResearchAndUnitsIncludingThoseOnTheMove(): void
    {
        $attacker = $this->combatant('Zaehler');
        $target = $this->combatant('Fernziel');
        // Staubläufer 450, Kolonialmiliz 40, Laserturm 75 Punkte.
        $this->setUnits($attacker['sector'], 'staublaeufer', 10);
        $this->setUnits($attacker['sector'], 'kolonialmiliz', 5);
        $this->setUnits($attacker['sector'], 'laserturm', 2);
        $this->app->db->insert('research', ['user_id' => $attacker['user'], 'type' => 'areologie', 'level' => 2]);
        $this->app->points()->recalculate($attacker['user']);

        // Areologie: 5.000 × 1,3 = 6.500 → 65 und 5.000 × 1,69 = 8.450 → 84.
        self::assertSame(['points' => self::CAVERN_10 + 149 + 4_850, 'economy' => self::CAVERN_10 + 149, 'military' => 4_850], $this->points($attacker['user']));

        // Unterwegs zählen die Einheiten weiter.
        $this->app->movements()->dispatch($attacker['user'], $attacker['sector'], $target['x'], $target['y'], 'attack', ['staublaeufer' => 10], ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);
        $this->app->points()->recalculate($attacker['user']);
        self::assertSame(4_850, $this->points($attacker['user'])['military']);
    }

    public function testBattleLossesLowerMilitaryPoints(): void
    {
        $attacker = $this->combatant('Stuermer');
        $defender = $this->combatant('Wache');
        $this->setUnits($attacker['sector'], 'staublaeufer', 10);
        $this->setUnits($defender['sector'], 'kolonialmiliz', 5);

        $this->app->movements()->dispatch($attacker['user'], $attacker['sector'], $defender['x'], $defender['y'], 'attack', ['staublaeufer' => 10], ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);
        $this->travel(86_400);

        // 100 gegen 20: 1 von 10 Staubläufern fällt, die Miliz ist ganz verloren.
        self::assertSame(9 * 450, $this->points($attacker['user'])['military']);
        self::assertSame(0, $this->points($defender['user'])['military']);
        self::assertSame(self::CAVERN_10, $this->points($defender['user'])['economy']);
    }

    public function testCapturedSectorTakesItsBuildingPointsAlong(): void
    {
        $attacker = $this->combatant('Landnehmer');
        $defender = $this->combatant('Vertriebener');
        $this->setUnits($attacker['sector'], 'staublaeufer', 10);
        $this->setUnits($attacker['sector'], 'enterkommando', 2);

        $this->app->movements()->dispatch($attacker['user'], $attacker['sector'], $defender['x'], $defender['y'], 'attack', ['staublaeufer' => 10, 'enterkommando' => 2], ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);
        $this->travel(86_400);

        self::assertSame($attacker['user'], (int) $this->app->db->fetchValue('SELECT user_id FROM sectors WHERE id = ?', [$defender['sector']]));
        self::assertSame(2 * self::CAVERN_10, $this->points($attacker['user'])['economy']);
        // Der Verteidiger beginnt mit einem neuen Startsektor (Kolonie-Zentrale Stufe 1 kostet nichts).
        self::assertSame(['points' => 0, 'economy' => 0, 'military' => 0], $this->points($defender['user']));
    }

    public function testDemolishingLowersEconomyPoints(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Abreisser');
        $this->app->points()->recalculate($user);
        self::assertSame(self::CAVERN_10, $this->points($user)['economy']);

        $this->app->sectors()->demolish($user, $sector, 'kaverne');

        self::assertSame(0, $this->points($user)['economy']);
    }

    public function testRankingCanBeSortedByMilitaryAndEconomy(): void
    {
        ['user' => $builder] = $this->player('Bauherrin');
        ['user' => $general, 'sector' => $generalSector] = $this->player('Generalin', rich: false);
        $this->setUnits($generalSector, 'railguncrawler', 2);
        $this->app->points()->recalculateAll();
        $this->loginAs($builder);

        // Nur die Tabelle betrachten – der eigene Name steht auch in der Kopfzeile.
        $table = static fn(string $body): string => substr($body, (int) strpos($body, '<table class="row">'));
        $byPoints = $table($this->get('/game/ranking')->body);
        self::assertLessThan(strpos($byPoints, 'Generalin'), strpos($byPoints, 'Bauherrin'));

        $byMilitary = $table($this->get('/game/ranking?sortierung=militaer')->body);
        self::assertLessThan(strpos($byMilitary, 'Bauherrin'), strpos($byMilitary, 'Generalin'));
        self::assertStringContainsString('?sortierung=wirtschaft', $byMilitary);

        // Unbekannte Sortierung fällt auf die Gesamtpunkte zurück.
        self::assertSame(200, $this->get('/game/ranking?sortierung=1;DROP')->status);
        self::assertGreaterThan(0, $general);
    }
}
