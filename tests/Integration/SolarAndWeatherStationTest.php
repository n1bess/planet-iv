<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/** Solarpark (wetterabhängige Energie) und Wetterstation (Vorhersage für 1–3 Tage). */
final class SolarAndWeatherStationTest extends TestCase
{
    /** @return array<string, int> */
    private function levels(int $sector): array
    {
        return $this->app->economy()->buildingLevels($sector);
    }

    public function testSolarParkDeliversReactorPowerOnlyUnderAClearSky(): void
    {
        ['sector' => $sector] = $this->player('Sonnenanbeterin', rich: false);
        $this->setBuilding($sector, 'solarpark', 5, 2);
        $economy = $this->app->economy();

        // Stufe 5 wie der Kernreaktor Stufe 5: 7.400 E – plus 1 E Grundversorgung ohne Reaktor.
        $clear = $economy->rates($this->levels($sector), false, [], 0, 100);
        self::assertSame(7_400, $clear['energy_solar']);
        self::assertSame(7_401, $clear['energy_production']);

        $storm = $this->app->catalog()->weatherTypes()['staubsturm'];
        $stormRates = $economy->rates($this->levels($sector), false, [], $storm['production_modifier'], $storm['solar']);
        self::assertSame(370, $stormRates['energy_solar'], '5 % im Staubsturm');

        // Fusionstechnik stärkt nur den Reaktor, nicht den Solarpark.
        $boosted = $economy->rates($this->levels($sector), false, ['fusionstechnik' => 5], 0, 100);
        self::assertSame(7_400, $boosted['energy_solar']);
    }

    public function testBadWeatherWithOnlySolarPowerCutsMining(): void
    {
        ['sector' => $sector] = $this->player('Nursolar', rich: false);
        $this->setBuilding($sector, 'schmelze', 5, 2);   // Bedarf 290 E (+ 18 E für die Lagerkaverne)
        $this->setBuilding($sector, 'solarpark', 1, 3);   // 500 E bei klarem Himmel
        $this->setBuilding($sector, 'kaverne', 5, 4);
        $economy = $this->app->economy();
        $catalog = $this->app->catalog();

        $clear = $catalog->weatherTypes()['klar'];
        $storm = $catalog->weatherTypes()['staubsturm'];
        $clearRates = $economy->rates($this->levels($sector), false, [], $clear['production_modifier'], $clear['solar']);
        $stormRates = $economy->rates($this->levels($sector), false, [], $storm['production_modifier'], $storm['solar']);

        self::assertSame(100.0, $clearRates['energy_percent']);
        // Sturm: 25 E (+1 Grundversorgung) für 308 E Bedarf (Schmelze 290 + Lagerkaverne 18) → gut 8 % Energie,
        // dazu −25 % durch das Wetter.
        self::assertEqualsWithDelta(26 / 308 * 100, $stormRates['energy_percent'], 0.01);
        self::assertEqualsWithDelta($clearRates['stahl'] * 26 / 308 * .75, $stormRates['stahl'], 0.0001);
        self::assertSame($clearRates['geld'], $stormRates['geld'], 'Credits fließen trotzdem.');

        // Über einen ganzen Sturmtag abgerechnet.
        $this->clock->freeze($this->dayWithWeather('staubsturm'));
        $this->setResources($sector);
        $this->clock->advance(3600);
        self::assertEqualsWithDelta($stormRates['stahl'] * 3600, $this->stock($sector)['stahl'], 0.5);
    }

    public function testWeatherStationForecastsOneToThreeDays(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Meteorologin');
        $world = $this->app->world();
        self::assertSame(0, $world->forecastDays($user));
        $this->loginAs($user);
        self::assertStringNotContainsString('Wettervorhersage', $this->get('/game')->body);

        $this->setBuilding($sector, 'wetterstation', 2, 9);
        self::assertSame(2, $world->forecastDays($user));
        $forecast = $world->forecast(2);
        self::assertCount(2, $forecast);
        $tomorrow = intdiv($this->clock->now(), 86400) * 86400 + 86400;
        self::assertSame($tomorrow, $forecast[0]['day']);
        self::assertSame($this->app->catalog()->weatherAt($tomorrow)['key'], $forecast[0]['weather']['key'], 'Die Vorhersage stimmt mit dem echten Wetter überein.');

        $dashboard = $this->get('/game')->body;
        self::assertStringContainsString('Wettervorhersage', $dashboard);
        self::assertStringContainsString('Morgen: ' . $forecast[0]['weather']['label'], $dashboard);
        self::assertSame(2, substr_count($dashboard, 'class="forecast-day'));

        $station = $this->get('/game/buildings/wetterstation')->body;
        self::assertStringContainsString('Mit Stufe 3 siehst du 3 Tage voraus.', $station);
    }

    public function testSolarParkPageShowsOutputPerWeather(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Paneelbauer');
        $this->setBuilding($sector, 'solarpark', 3, 9);
        $this->loginAs($user);

        $page = $this->get('/game/buildings/solarpark')->body;
        self::assertStringContainsString('Leistung je Wetter', $page);
        self::assertStringContainsString('2.170 E', $page, 'Stufe 3 bei klarem Himmel');
        self::assertStringContainsString('109 E', $page, '5 % von 2.170 im Staubsturm');
    }

    public function testArchitectNeedsAllThirteenPlotsBuilt(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Vollbebauer');
        $this->app->db->execute('DELETE FROM buildings WHERE sector_id = ?', [$sector]);
        $types = $this->app->catalog()->buildingTypes();
        self::assertGreaterThan(13, count($types), 'Es gibt mehr Gebäude als Bauplätze.');
        foreach (array_slice($types, 0, 12) as $i => $type) {
            $this->setBuilding($sector, $type, 1, $i + 1);
        }
        self::assertArrayNotHasKey('architekt', $this->app->achievements()->earned($user) + array_flip($this->app->achievements()->check($user)));

        $this->setBuilding($sector, $types[12], 1, 13);
        self::assertContains('architekt', $this->app->achievements()->check($user));
    }
}
