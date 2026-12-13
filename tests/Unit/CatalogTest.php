<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\Game\Catalog;
use MarsBattle\Game\Cost;
use PHPUnit\Framework\TestCase;

final class CatalogTest extends TestCase
{
    private Catalog $catalog;

    protected function setUp(): void
    {
        $this->catalog = Catalog::load(dirname(__DIR__, 2) . '/config/game.php');
    }

    public function testBuildingCostsComeFromOriginalTables(): void
    {
        $cost = $this->catalog->buildingCost('schmelze', 1);

        self::assertNotNull($cost);
        self::assertSame(20000, $cost->geld);
        self::assertSame(0, $cost->stahl, 'Stufe 1 kostet nur Credits (kein Festfahren)');
        self::assertSame(240, $cost->seconds);
        self::assertNull($this->catalog->buildingCost('schmelze', 11));
    }

    public function testMaxLevels(): void
    {
        self::assertSame(10, $this->catalog->maxLevel('zentrale'));
        self::assertSame(5, $this->catalog->maxLevel('garnison'));
        self::assertSame(1, $this->catalog->maxLevel('raumhafen'));
    }

    public function testResearchCostGrowsBy30PercentPerLevel(): void
    {
        $level1 = $this->catalog->researchCost('grundlagenforschung', 1);
        $level2 = $this->catalog->researchCost('grundlagenforschung', 2);

        self::assertNotNull($level1);
        self::assertNotNull($level2);
        self::assertSame(26000, $level1->geld);
        self::assertSame(33800, $level2->geld);
        self::assertNull($this->catalog->researchCost('grundlagenforschung', 11));
    }

    /**
     * Kein Spieler darf sich durch eine ungünstige Bau-Reihenfolge festfahren:
     * Credits fließen immer (unabhängig von Energie), Regolith-Schmelze und Kernreaktor
     * kosten auf Stufe 1 nur Credits, und jede Stahl-, Wasser- oder Urankost passt ins
     * erreichbare Lager – die Lagerkaverne lässt sich Stufe für Stufe mit dem Lager der
     * Vorstufe bezahlen.
     */
    public function testNoProgressionDeadlock(): void
    {
        foreach (['schmelze', 'reaktor'] as $type) {
            $cost = $this->catalog->buildingCost($type, 1);
            self::assertNotNull($cost);
            self::assertSame([0, 0, 0], [$cost->stahl, $cost->wasser, $cost->uran], $type . ' Stufe 1 darf nur Credits kosten');
        }
        self::assertSame(0, $this->catalog->energyDemand('zentrale', $this->catalog->maxLevel('zentrale')));

        for ($level = 1; $level <= $this->catalog->maxLevel('kaverne'); ++$level) {
            $cost = $this->catalog->buildingCost('kaverne', $level);
            self::assertNotNull($cost);
            self::assertLessThanOrEqual($this->catalog->productionRow($level - 1)['lagerkapa'], $cost->stahl, 'Lagerkaverne Stufe ' . $level);
        }

        $maxStorage = $this->catalog->productionRow($this->catalog->maxLevel('kaverne'))['lagerkapa'];
        foreach ($this->catalog->buildingTypes() as $type) {
            for ($level = 1; $level <= $this->catalog->maxLevel($type); ++$level) {
                $cost = $this->catalog->buildingCost($type, $level);
                self::assertNotNull($cost);
                self::assertLessThanOrEqual($maxStorage, max($cost->stahl, $cost->wasser, $cost->uran), "{$type} Stufe {$level}");
            }
        }
        foreach ($this->catalog->researchTypes() as $type) {
            $cost = $this->catalog->researchCost($type, $this->catalog->researchMaxLevel());
            self::assertNotNull($cost);
            self::assertLessThanOrEqual($maxStorage, $cost->wasser, $type);
        }
        foreach ($this->catalog->unitTypes() as $type) {
            $cost = $this->catalog->unit($type)['cost'];
            self::assertLessThanOrEqual($maxStorage, max($cost->stahl, $cost->uran), $type);
        }
    }

    public function testResearchEffectsAddUpPerLevel(): void
    {
        $levels = ['areologie' => 4, 'navigation' => 3, 'repulsorantrieb' => 4];
        self::assertSame(12.0, $this->catalog->researchEffect($levels, 'production', 'stahl'));
        self::assertSame(0.0, $this->catalog->researchEffect($levels, 'production', 'geld'));
        self::assertSame(-12.0, $this->catalog->researchEffect($levels, 'travel'));
        self::assertFalse($this->catalog->canFlyInStorm($levels));
        self::assertTrue($this->catalog->canFlyInStorm(['repulsorantrieb' => 5]));
        foreach ($this->catalog->researchTypes() as $type) {
            self::assertFileExists(dirname(__DIR__, 2) . '/public' . $this->catalog->researchImage($type), $type);
            self::assertNotSame('', $this->catalog->research($type)['description'], $type);
        }
        foreach ($this->catalog->weatherTypes() as $key => $weather) {
            self::assertFileExists(dirname(__DIR__, 2) . '/public/image/weather/' . $weather['icon'], $key);
        }
        self::assertSame(100, array_sum(array_column($this->catalog->weatherTypes(), 'weight')));
    }

    public function testEveryBuildingHasACategoryAndAnIcon(): void
    {
        $categories = $this->catalog->buildingCategories();
        foreach ($this->catalog->buildingTypes() as $type) {
            $building = $this->catalog->building($type);
            self::assertArrayHasKey($building['category'], $categories, $type);
            self::assertFileExists(dirname(__DIR__, 2) . '/public' . $building['image'], $type);
            self::assertNotSame('', $building['description'], $type);
        }
        foreach (['bauplatz', 'upgrade', 'abriss', 'abriss_do'] as $icon) {
            self::assertFileExists(dirname(__DIR__, 2) . '/public/image/buildings/' . Catalog::imageName('buildings', $icon) . '.svg');
        }

        $groups = $this->catalog->buildingsByCategory();
        self::assertSame(['zentrale', 'kaverne', 'habitatring'], $groups['Verwaltung'], 'Die Lagerkaverne steht ganz oben.');
        self::assertSame(['garnison', 'roverwerk', 'raumhafen', 'waffenwerk'], $groups['Militär']);
        self::assertArrayNotHasKey('Infrastruktur', $groups);
        self::assertSame(count($this->catalog->buildingTypes()), array_sum(array_map('count', $groups)));
        self::assertSame(['Versorgung' => ['reaktor']], $this->catalog->buildingsByCategory(['reaktor']));
    }

    public function testEveryUnitHasAnIconAndValidTraits(): void
    {
        $known = ['capture', 'stealth', 'hack_bonus', 'scout', 'air'];
        foreach ($this->catalog->unitTypes() as $type) {
            $unit = $this->catalog->unit($type);
            self::assertFileExists(dirname(__DIR__, 2) . '/public' . $unit['image'], $type);
            self::assertNotSame('', $unit['description'], $type);
            self::assertSame([], array_diff($unit['traits'], $known), $type);
        }
        self::assertTrue($this->catalog->unitHasTrait('enterkommando', 'capture'));
        self::assertFalse($this->catalog->unitHasTrait('exomarine', 'capture'));
        self::assertSame(2000, $this->catalog->unit('deimoslanze')['cost']->uran);
    }

    public function testEveryUnitIsProducedByAnExistingBuilding(): void
    {
        foreach ($this->catalog->unitTypes() as $type) {
            $unit = $this->catalog->unit($type);
            self::assertTrue($this->catalog->isBuilding($unit['building']), $type);
            self::assertLessThanOrEqual($this->catalog->maxLevel($unit['building']), $unit['min_level'], $type);
        }
    }

    public function testPointsFormula(): void
    {
        self::assertSame(205, $this->catalog->pointsFor(new Cost(geld: 20000, stahl: 500)));
    }

    public function testProductionRowsAreClamped(): void
    {
        self::assertSame(2000, $this->catalog->productionRow(-5)['lagerkapa']);
        self::assertSame(750000, $this->catalog->productionRow(99)['lagerkapa']);
    }

    public function testAchievementsAreOrderedFromBronzeToGold(): void
    {
        $tiers = array_values(array_unique(array_column($this->catalog->achievements(), 'tier')));
        self::assertSame(['bronze', 'silber', 'gold'], $tiers, 'Erst alle Bronze-, dann Silber-, dann Gold-Abzeichen.');
        // Innerhalb einer Stufe bleibt die Reihenfolge der Konfiguration erhalten.
        self::assertSame('pionier', array_key_first($this->catalog->achievements()));
    }
}
