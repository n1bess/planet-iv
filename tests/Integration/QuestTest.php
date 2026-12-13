<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Game\GameException;
use MarsBattle\Tests\TestCase;

final class QuestTest extends TestCase
{
    public function testQuestProgressAndRewardClaim(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Neuling', rich: false);
        $quests = $this->app->quests();

        $quest = $quests->current($user);
        self::assertNotNull($quest);
        self::assertSame(1, $quest['step']);
        self::assertSame('Stahl aus dem Staub', $quest['title']);
        self::assertFalse($quest['done']);

        $this->setBuilding($sector, 'schmelze', 1, 3);
        $quest = $quests->current($user);
        self::assertNotNull($quest);
        self::assertTrue($quest['done']);

        $this->setResources($sector);
        $quests->claim($user, $sector);
        self::assertEqualsWithDelta(10000.0, $this->stock($sector)['geld'], 0.01);

        $next = $quests->current($user);
        self::assertNotNull($next);
        self::assertSame(2, $next['step']);
        self::assertSame('Strom für die Kolonie', $next['title']);
    }

    public function testUnfinishedQuestCannotBeClaimed(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Ungeduldig', rich: false);

        $this->expectException(GameException::class);
        $this->expectExceptionMessage('noch nicht erfüllt');
        $this->app->quests()->claim($user, $sector);
    }

    public function testRewardCanOnlyBeClaimedOnce(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Doppelklick', rich: false);
        $this->setBuilding($sector, 'schmelze', 1, 3);
        $this->setResources($sector);
        $this->app->quests()->claim($user, $sector);

        // Zweiter Versuch betrifft bereits die nächste (noch offene) Aufgabe.
        try {
            $this->app->quests()->claim($user, $sector);
            self::fail('Die Belohnung darf nicht zweimal ausgezahlt werden.');
        } catch (GameException) {
        }
        self::assertEqualsWithDelta(10000.0, $this->stock($sector)['geld'], 0.01);
    }

    public function testUnitAndResearchQuestsCountAcrossSectors(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Veteranin');
        $this->app->db->execute('UPDATE users SET quest_step = 6 WHERE id = ?', [$user]);
        $quest = $this->app->quests()->current($user);
        self::assertNotNull($quest);
        self::assertSame('Die erste Miliz', $quest['title']);
        self::assertFalse($quest['done']);

        $this->setUnits($sector, 'kolonialmiliz', 5);
        $quest = $this->app->quests()->current($user);
        self::assertNotNull($quest);
        self::assertTrue($quest['done']);

        $this->app->db->execute('UPDATE users SET quest_step = 8 WHERE id = ?', [$user]);
        $this->app->db->insert('research', ['user_id' => $user, 'type' => 'grundlagenforschung', 'level' => 1]);
        $quest = $this->app->quests()->current($user);
        self::assertNotNull($quest);
        self::assertTrue($quest['done']);

        $this->app->quests()->claim($user, $sector);
        self::assertNull($this->app->quests()->current($user), 'Nach der letzten Aufgabe ist die Kette beendet.');
    }

    /**
     * Jede Aufgabe muss mit dem Lager erreichbar sein, das die vorigen Aufgaben
     * verlangen: Der Stahlbedarf des geforderten Gebäudes passt in die
     * Lagerkaverne der bis dahin erreichten Stufe.
     */
    public function testEveryQuestIsReachableInOrder(): void
    {
        $catalog = $this->app->catalog();
        $storageLevel = 0;
        foreach ($catalog->quests() as $quest) {
            [$kind, $type, $target] = $quest['condition'];
            if ($kind === 'building') {
                for ($level = 1; $level <= $target; ++$level) {
                    $cost = $catalog->buildingCost($type, $level);
                    self::assertNotNull($cost);
                    $capacity = $catalog->productionRow($type === 'kaverne' ? $level - 1 : $storageLevel)['lagerkapa'];
                    self::assertLessThanOrEqual($capacity, $cost->stahl, "{$quest['title']}: {$type} Stufe {$level}");
                }
                if ($type === 'kaverne') {
                    $storageLevel = max($storageLevel, $target);
                }
            }
            if ($kind === 'research') {
                // Die Forschungskuppel braucht laut Aufgabentext Lagerkaverne Stufe 4.
                self::assertStringContainsString('Stufe 4', $quest['text']);
                $cost = $catalog->buildingCost('forschungskuppel', 1);
                self::assertNotNull($cost);
                self::assertLessThanOrEqual($catalog->productionRow(4)['lagerkapa'], $cost->stahl);
            }
        }
    }

    public function testDashboardShowsQuestAndClaimViaForm(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Klickerin', rich: false);
        $this->loginAs($user);
        $page = $this->get('/game');
        self::assertStringContainsString('Stahl aus dem Staub', $page->body);
        self::assertStringNotContainsString('Belohnung abholen', $page->body);

        $this->setBuilding($sector, 'schmelze', 1, 3);
        self::assertStringContainsString('Belohnung abholen', $this->get('/game')->body);
        $this->post('/game/quest');
        self::assertSame(['Aufgabe „Stahl aus dem Staub“ erledigt – die Belohnung liegt im aktiven Sektor.'], $this->flashes('success'));
    }
}
