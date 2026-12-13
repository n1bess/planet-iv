<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Game\GameException;
use MarsBattle\Tests\TestCase;

final class EconomyTest extends TestCase
{
    public function testProductionAccruesOverTime(): void
    {
        ['sector' => $sector] = $this->player('Bauer', rich: false);
        $this->setResources($sector);

        $this->clock->advance(3600);
        $stock = $this->stock($sector);

        // Kolonie-Zentrale Stufe 1: 3,1 $/s, kein Energiebedarf
        self::assertEqualsWithDelta(3.1 * 3600, $stock['geld'], 0.01);
    }

    public function testEnergyShortageReducesMiningButNotCredits(): void
    {
        ['sector' => $sector] = $this->player('Stromlos', rich: false);
        $this->setResources($sector);
        $this->setBuilding($sector, 'schmelze', 1, 2); // braucht 20 Energie, Kernreaktor Stufe 0 liefert 1

        $rates = $this->app->economy()->rates($this->app->economy()->buildingLevels($sector));

        self::assertEqualsWithDelta(5.0, $rates['energy_percent'], 0.001);
        self::assertEqualsWithDelta(0.15 * 0.05, $rates['stahl'], 0.0001);
        // Credits fließen trotz Energiemangel weiter – kein Festfahren durch falsche Bau-Reihenfolge.
        self::assertEqualsWithDelta(3.1, $rates['geld'], 0.0001);

        $this->setBuilding($sector, 'reaktor', 1, 3);
        $rates = $this->app->economy()->rates($this->app->economy()->buildingLevels($sector));
        self::assertSame(100.0, $rates['energy_percent']);
    }

    public function testWeatherChangesMiningPerDay(): void
    {
        ['sector' => $sector] = $this->player('Wetterfest', rich: false);
        $this->setBuilding($sector, 'schmelze', 1, 2);
        $this->setBuilding($sector, 'reaktor', 1, 3);

        foreach (['klar' => 1.0, 'staubschleier' => .95, 'staubteufel' => .9, 'staubsturm' => .75] as $weather => $factor) {
            $this->clock->freeze($this->dayWithWeather($weather));
            $this->setResources($sector);
            $this->clock->advance(3600);
            self::assertEqualsWithDelta(0.15 * 3600 * $factor, $this->stock($sector)['stahl'], 0.01, $weather);
            self::assertEqualsWithDelta(3.1 * 3600, $this->stock($sector)['geld'], 0.01, 'Credits sind wetterunabhängig');
        }
    }

    public function testAccrualSplitsAtMidnightByWeather(): void
    {
        ['sector' => $sector] = $this->player('Nachtschicht', rich: false);
        $this->setBuilding($sector, 'schmelze', 1, 2);
        $this->setBuilding($sector, 'reaktor', 1, 3);
        $storm = $this->dayWithWeather('staubsturm');
        $before = $this->app->catalog()->weatherAt($storm - 1)['production_modifier'];

        // Eine Stunde vor Mitternacht bis eine Stunde nach Mitternacht abrechnen.
        $this->clock->freeze($storm - 3600);
        $this->setResources($sector);
        $this->clock->advance(7200);

        self::assertEqualsWithDelta(540 * (1 + $before / 100) + 540 * .75, $this->stock($sector)['stahl'], 0.01);
    }

    public function testResearchBoostsProductionAndEnergy(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Forscherin', rich: false);
        $this->setBuilding($sector, 'schmelze', 1, 2);
        $this->setBuilding($sector, 'reaktor', 1, 3);
        foreach (['areologie' => 5, 'grundlagenforschung' => 5, 'fusionstechnik' => 4] as $type => $level) {
            $this->app->db->insert('research', ['user_id' => $user, 'type' => $type, 'level' => $level]);
        }
        $economy = $this->app->economy();
        $rates = $economy->rates($economy->buildingLevels($sector), false, $economy->researchLevels($user));

        self::assertEqualsWithDelta(0.15 * 1.15, $rates['stahl'], 0.0001);
        self::assertEqualsWithDelta(3.1 * 1.10, $rates['geld'], 0.0001);
        self::assertSame(600, $rates['energy_production']);
    }

    public function testExhaustedDepositsKeepResidualMining(): void
    {
        ['sector' => $sector] = $this->player('Restabbau', rich: false);
        $this->setBuilding($sector, 'schmelze', 1, 2);
        $this->setBuilding($sector, 'reaktor', 1, 3);
        $this->setBuilding($sector, 'kaverne', 5, 4);
        $this->app->db->execute('UPDATE sectors SET deposit_stahl = 0 WHERE id = ?', [$sector]);
        $this->clock->freeze($this->dayWithWeather('klar'));
        $this->setResources($sector);

        $this->clock->advance(3600);

        // Stufe 1: 540 kg/h, davon 20 % = 108 kg/h trotz leerem Vorkommen.
        self::assertEqualsWithDelta(108.0, $this->stock($sector)['stahl'], 0.01);
    }

    public function testDepositsDependOnTerrain(): void
    {
        $sectors = $this->app->sectors();
        $catalog = $this->app->catalog();
        [$waterMin] = $catalog->depositRange('wasser');
        [, $uranMax] = $catalog->depositRange('uran');
        [$steelMin, $steelMax] = $catalog->depositRange('stahl');

        $polar = $sectors->rollDeposits(25, 50);
        self::assertGreaterThanOrEqual($waterMin * 3.0, $polar['deposit_wasser'], 'Polkappen haben viel Wassereis.');
        self::assertLessThanOrEqual($uranMax * .5, $polar['deposit_uran']);

        $volcano = $sectors->rollDeposits(12, 31);
        self::assertGreaterThanOrEqual($catalog->depositRange('uran')[0] * 3.0, $volcano['deposit_uran'], 'Vulkane in Tharsis haben viel Uran.');

        foreach ([[30, 30], [5, 15], [40, 10]] as [$x, $y]) {
            $factor = $catalog->terrainDepositFactor(\MarsBattle\Game\WorldService::terrain($x, $y), 'stahl');
            $roll = $sectors->rollDeposits($x, $y)['deposit_stahl'];
            self::assertGreaterThanOrEqual($steelMin * $factor - 1, $roll);
            self::assertLessThanOrEqual($steelMax * $factor + 1, $roll);
        }
    }

    public function testDepositMigrationRaisesOldDepositsButNeverLowersThem(): void
    {
        ['sector' => $small] = $this->player('Altsektor', rich: false);
        ['sector' => $large] = $this->player('Reichsektor', rich: false);
        $this->app->db->execute('UPDATE sectors SET deposit_stahl = 80000, deposit_wasser = 0, deposit_uran = 1000 WHERE id = ?', [$small]);
        $this->app->db->execute('UPDATE sectors SET deposit_stahl = 99000000 WHERE id = ?', [$large]);

        $this->app->db->execute("DELETE FROM schema_migrations WHERE version = '008_mars_deposits'");
        (new \MarsBattle\Core\Migrator($this->app->db, dirname(__DIR__, 2) . '/database/migrations'))->migrate();

        $row = $this->app->db->fetch('SELECT deposit_stahl, deposit_wasser, deposit_uran FROM sectors WHERE id = ?', [$small]);
        self::assertNotNull($row);
        self::assertGreaterThan(1_000_000, (float) $row['deposit_stahl']);
        self::assertGreaterThan(100_000, (float) $row['deposit_wasser']);
        self::assertGreaterThan(1000, (float) $row['deposit_uran']);
        self::assertSame(99000000.0, (float) $this->app->db->fetchValue('SELECT deposit_stahl FROM sectors WHERE id = ?', [$large]));
    }

    public function testResourceCardsWarnAboutScarceAndExhaustedDeposits(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Warnung', rich: false);
        $this->setBuilding($sector, 'schmelze', 1, 2);
        $this->setBuilding($sector, 'eisbohrer', 1, 3);
        $this->setBuilding($sector, 'reaktor', 5, 4);
        // Stahl: 3.600 kg bei 360 kg/h reichen 10 Stunden, Wasser ist erschöpft.
        $this->app->db->execute('UPDATE sectors SET deposit_stahl = 3600, deposit_wasser = 0 WHERE id = ?', [$sector]);
        $this->loginAs($user);

        $page = $this->get('/game')->body;
        self::assertStringContainsString('Vorkommen reicht noch', $page);
        self::assertStringContainsString('Vorkommen erschöpft · Restförderung 20 %', $page);
    }

    public function testStorageCapacityAndDepositsLimitMining(): void
    {
        ['sector' => $sector] = $this->player('Lager', rich: false);
        $this->setResources($sector, stahl: 1000);
        $this->setBuilding($sector, 'schmelze', 10, 2);
        $this->setBuilding($sector, 'reaktor', 10, 3);
        $this->app->db->execute('UPDATE sectors SET deposit_stahl = 500 WHERE id = ?', [$sector]);

        // Eine Stunde: 500 kg aus dem Vorkommen, danach Restförderung mit 20 %.
        $this->clock->freeze($this->dayWithWeather('klar'));
        $this->setResources($sector, stahl: 0);
        $this->clock->advance(3600);
        $stock = $this->stock($sector);

        // Stufe 10 fördert 4 kg/s = 14.400 kg/h. 500 kg kommen aus dem Vorkommen, der Rest
        // der Stunde läuft mit 20 %: (14.400 − 500) × 0,2 = 2.780 kg – begrenzt auf 2.000 kg Lager.
        self::assertEqualsWithDelta(2000.0, $stock['stahl'], 0.001);
        $deposit = (float) $this->app->db->fetchValue('SELECT deposit_stahl FROM sectors WHERE id = ?', [$sector]);
        self::assertEqualsWithDelta(0.0, $deposit, 0.001);

        // Mit vollen Vorkommen begrenzt die Lagerkapazität.
        $this->app->db->execute('UPDATE sectors SET deposit_stahl = 100000 WHERE id = ?', [$sector]);
        $this->clock->advance(86400);
        self::assertEqualsWithDelta(2000.0, $this->stock($sector)['stahl'], 0.001);
    }

    public function testVacationPausesProduction(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Urlauber', rich: false);
        $this->setResources($sector);
        $this->app->account()->enableVacation($user);

        $this->clock->advance(7200);
        $this->app->account()->disableVacation($user);

        self::assertSame(0.0, $this->stock($sector)['geld']);
    }

    public function testPaymentIsAtomicAndNeverNegative(): void
    {
        ['sector' => $sector] = $this->player('Pleite', rich: false);
        $this->setResources($sector, geld: 100);

        try {
            $this->app->economy()->pay($sector, $this->cost(geld: 101));
            self::fail('Zahlung ohne Deckung darf nicht gelingen.');
        } catch (GameException $exception) {
            self::assertSame('Zu wenig Credits!', $exception->getMessage());
        }
        self::assertSame(100.0, $this->stock($sector)['geld']);
    }

    public function testExpansionPointsAccruePerSectorAndDay(): void
    {
        ['user' => $user] = $this->player('Expander');

        $this->clock->advance(2 * 86400);
        $this->app->economy()->accrueExpansionPoints($user, $this->clock->now());

        $points = (float) $this->app->db->fetchValue('SELECT expansion_points FROM users WHERE id = ?', [$user]);
        self::assertEqualsWithDelta(2.0, $points, 0.0001);
    }
}
