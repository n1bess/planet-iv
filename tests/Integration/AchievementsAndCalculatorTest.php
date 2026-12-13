<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

final class AchievementsAndCalculatorTest extends TestCase
{
    public function testStateAchievementsAreAwardedOnceWithAMessage(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Sammler');
        $this->app->db->execute("UPDATE users SET language = 'en' WHERE id = ?", [$user]);
        $this->setUnits($sector, 'kolonialmiliz', 120);
        $this->setBuilding($sector, 'schmelze', 5, 3);

        $new = $this->app->achievements()->check($user);
        self::assertContains('armee', $new);
        self::assertContains('baumeister', $new);
        self::assertNotContains('heerfuehrer', $new);
        self::assertSame([], $this->app->achievements()->check($user), 'Jeder Erfolg zählt nur einmal.');

        $subjects = $this->app->db->fetchAll("SELECT subject FROM messages WHERE recipient_id = ? AND kind = 'system'", [$user]);
        self::assertContains('New achievement: Army', array_column($subjects, 'subject'), 'Die Mitteilung kommt in der Sprache des Spielers.');
        self::assertSame(['current' => 120, 'target' => 1000], $this->app->achievements()->progress($user)['heerfuehrer']);
    }

    public function testQuestChainAndAllianceAchievements(): void
    {
        ['user' => $user] = $this->player('Siedlerin');
        $quests = count($this->app->catalog()->quests());
        $this->app->db->execute('UPDATE users SET quest_step = ? WHERE id = ?', [$quests, $user]);
        $this->app->alliances()->found($user, 'AB', 'Alpha Base', 'geheim');

        $new = $this->app->achievements()->check($user);
        foreach (['pionier', 'kolonist', 'diplomat'] as $key) {
            self::assertContains($key, $new);
        }
    }

    public function testCombatAwardsVictoryConquestAndDefence(): void
    {
        ['user' => $attacker, 'sector' => $attackerSector] = $this->player('Angreiferin');
        ['user' => $defender, 'sector' => $defenderSector] = $this->player('Burgherr');
        ['user' => $third, 'sector' => $thirdSector] = $this->player('Festung');
        $this->app->db->execute('UPDATE users SET protected_until = NULL');
        $this->setUnits($defenderSector, 'kolonialmiliz', 1);
        $this->setUnits($thirdSector, 'laserturm', 500);

        $send = function (int $targetSector, array $units) use ($attacker, $attackerSector): void {
            foreach ($units as $type => $quantity) {
                $this->setUnits($attackerSector, $type, $quantity);
            }
            $target = $this->app->db->fetch('SELECT x, y FROM sectors WHERE id = ?', [$targetSector]);
            self::assertNotNull($target);
            $this->app->movements()->dispatch($attacker, $attackerSector, (int) $target['x'], (int) $target['y'], 'attack', $units, ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);
            $this->travel(86400);
        };
        $send($defenderSector, ['staublaeufer' => 20, 'enterkommando' => 2]);
        $send($thirdSector, ['staublaeufer' => 5]);

        self::assertArrayHasKey('erster_sieg', $this->app->achievements()->earned($attacker));
        self::assertArrayHasKey('eroberer', $this->app->achievements()->earned($attacker));
        self::assertSame([], $this->app->achievements()->earned($third), 'Für eine abgewehrte Verteidigung gibt es kein Abzeichen.');
        self::assertSame([], $this->app->achievements()->earned($defender));
    }

    public function testAchievementsPageAndProfileShowBadges(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Zeigefreudig');
        $this->setUnits($sector, 'kolonialmiliz', 150);
        $this->loginAs($user);

        $page = $this->get('/game/achievements')->body;
        self::assertStringContainsString('/image/achievements/army.svg', $page);
        self::assertStringContainsString('is-earned', $page);
        self::assertStringContainsString('is-locked', $page);

        $profile = $this->get('/player/Zeigefreudig')->body;
        self::assertStringContainsString('/image/achievements/army.svg', $profile);
        self::assertStringNotContainsString('/image/achievements/tycoon.svg', $profile);
        foreach ($this->app->catalog()->achievements() as $key => $achievement) {
            self::assertFileExists(dirname(__DIR__, 2) . '/public' . $achievement['image'], 'Abzeichen fehlt: ' . $key);
        }
    }

    public function testCalculatorUsesTheRealCombatRules(): void
    {
        $result = $this->app->combat()->simulate(['staublaeufer' => 10, 'enterkommando' => 1], ['kolonialmiliz' => 5, 'regolithmine' => 3], 2, 0);

        self::assertEqualsWithDelta((10 * 10 + 10) * 1.10, $result['attack'], 0.001, 'Angriff +5 % je Stufe Waffentechnik');
        self::assertEqualsWithDelta(5 * 4 + 3 * 3, $result['defense'], 0.001);
        self::assertSame('angreifer', $result['winner']);
        self::assertTrue($result['captured']);
        self::assertSame(0, $result['defender_survivors']['regolithmine'], 'Minen werden immer verbraucht.');

        $lost = $this->app->combat()->simulate(['staublaeufer' => 1], ['laserturm' => 10], 0, 3);
        self::assertSame('verteidiger', $lost['winner']);
        self::assertSame(0, $lost['attacker_survivors']['staublaeufer']);
        self::assertFalse($lost['captured']);
        self::assertSame(0, $lost['loot_capacity'], 'Wer verliert, nimmt nichts mit.');

        // Laderaum der Überlebenden: 10 Staubläufer × 1.500 + 2 Regolith-Crawler × 10.000, keine Verluste.
        $raid = $this->app->combat()->simulate(['staublaeufer' => 10, 'regolithcrawler' => 2], [], 0, 0);
        self::assertSame(35_000, $raid['loot_capacity']);
    }

    public function testCalculatorPagePrefillsOwnAndHackedUnits(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Rechnerin');
        $this->setUnits($sector, 'staublaeufer', 7);
        $this->setUnits($sector, 'laserturm', 4);
        $this->loginAs($user);

        $default = $this->get('/game/calculator')->body;
        self::assertStringContainsString('name="a_staublaeufer" min="0" max="1000000" value="7"', $default);

        $defence = $this->get('/game/calculator?eigene=verteidigung')->body;
        self::assertStringContainsString('name="d_laserturm" min="0" max="1000000" value="4"', $defence);

        $calc = $this->get('/game/calculator?rechnen=1&a_staublaeufer=3&d_kolonialmiliz=50&waffen=0&panzer=0');
        self::assertSame(200, $calc->status);
        self::assertStringContainsString('Der Verteidiger hält stand.', $calc->body);
    }
}
