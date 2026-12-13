<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Game\GameException;
use MarsBattle\Tests\TestCase;

final class MilitaryTest extends TestCase
{
    public function testUnitProductionRespectsBuildingLevelAndCapacity(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('General');
        $this->setBuilding($sector, 'garnison', 2, 3);

        // Tunnelspäher erst ab Garnison Stufe 3 (Exo-Marines schon ab Stufe 1)
        try {
            $this->app->units()->order($user, $sector, 'tunnelspaeher', 1);
            self::fail();
        } catch (GameException $exception) {
            self::assertStringContainsString('Stufe 3', $exception->getMessage());
        }
        self::assertSame(['kolonialmiliz', 'exomarine'], $this->app->units()->available('garnison', 1));

        // Garnison Stufe 2 = zwei Einheiten gleichzeitig, der Rest wartet in der Warteschlange.
        self::assertSame(5, $this->app->units()->order($user, $sector, 'kolonialmiliz', 5));
        $this->travel(300);

        self::assertSame(2, $this->app->units()->inSector($sector)['kolonialmiliz']);
    }

    public function testTransportDeliversResourcesAndReturns(): void
    {
        ['user' => $sender, 'sector' => $origin] = $this->player('Spediteur');
        ['user' => $receiver, 'sector' => $target] = $this->player('Empfaenger', rich: false);
        $this->setResources($target);
        $this->setUnits($origin, 'regolithcrawler', 2);
        $targetSector = $this->app->sectors()->find($target);
        self::assertNotNull($targetSector);

        $plan = $this->app->movements()->plan($sender, $origin, (int) $targetSector['x'], (int) $targetSector['y'], 'transport', ['regolithcrawler' => 2]);
        $before = $this->stock($origin)['wasser'];
        $this->app->movements()->dispatch($sender, $origin, (int) $targetSector['x'], (int) $targetSector['y'], 'transport', ['regolithcrawler' => 2], ['stahl' => 500, 'wasser' => 0, 'uran' => 0]);

        self::assertSame(0, $this->app->units()->inSector($origin)['regolithcrawler']);
        self::assertEqualsWithDelta($before - $plan['fuel'], $this->stock($origin)['wasser'], 0.01);

        $this->travel($plan['duration']);
        self::assertEqualsWithDelta(500.0, $this->stock($target)['stahl'], 0.01);
        self::assertSame(1, $this->app->messenger()->unreadCount($receiver), 'Empfänger erhält einen Bericht');

        $this->travel($plan['duration']);
        self::assertSame(2, $this->app->units()->inSector($origin)['regolithcrawler']);
    }

    public function testCargoThatDoesNotFitIntoStorageReturnsHome(): void
    {
        ['user' => $user, 'sector' => $origin] = $this->player('Versorger');
        ['sector' => $target] = $this->player('Kleinlager', rich: false);
        $this->setResources($target, stahl: 1500); // Lager ohne Kaverne: 2.000
        $this->setUnits($origin, 'regolithcrawler', 1);
        $t = $this->app->sectors()->find($target);
        self::assertNotNull($t);
        $stockBefore = $this->stock($origin)['stahl'];

        $id = $this->app->movements()->dispatch($user, $origin, (int) $t['x'], (int) $t['y'], 'transport', ['regolithcrawler' => 1], ['stahl' => 3000, 'wasser' => 0, 'uran' => 0]);
        $travel = (int) $this->app->db->fetchValue('SELECT arrives_at FROM movements WHERE id = ?', [$id]) - $this->clock->now();
        $this->travel($travel);

        self::assertEqualsWithDelta(2000.0, $this->stock($target)['stahl'], 0.01, 'Nur 500 kg passen ins Lager.');
        $return = $this->app->db->fetch("SELECT * FROM movements WHERE kind = 'return'");
        self::assertNotNull($return);
        self::assertEqualsWithDelta(2500.0, (float) $return['stahl'], 0.01);
        self::assertStringStartsWith('Lager voll', (string) $this->app->messenger()->box($user, 'berichte', 1)['messages'][0]['subject']);

        $this->travel($travel);
        self::assertEqualsWithDelta($stockBefore - 500, $this->stock($origin)['stahl'], 1.0, 'Der Rest ist wieder zu Hause.');
    }

    public function testCargoIsLimitedByCapacity(): void
    {
        ['user' => $user, 'sector' => $origin] = $this->player('Ueberlader');
        ['sector' => $target] = $this->player('Ziel');
        $this->setUnits($origin, 'solarrover', 1);
        $t = $this->app->sectors()->find($target);
        self::assertNotNull($t);

        $this->expectExceptionMessage('Ladekapazität');
        $this->app->movements()->dispatch($user, $origin, (int) $t['x'], (int) $t['y'], 'transport', ['solarrover' => 1], ['stahl' => 6001, 'wasser' => 0, 'uran' => 0]);
    }

    public function testRecallTurnsUnitsAround(): void
    {
        ['user' => $user, 'sector' => $origin] = $this->player('Rueckrufer');
        ['sector' => $target] = $this->player('Fern');
        $this->setUnits($origin, 'regolithcrawler', 1);
        $t = $this->app->sectors()->find($target);
        self::assertNotNull($t);

        $id = $this->app->movements()->dispatch($user, $origin, (int) $t['x'], (int) $t['y'], 'transport', ['regolithcrawler' => 1], ['stahl' => 100, 'wasser' => 0, 'uran' => 0]);
        $this->clock->advance(1);
        $this->app->movements()->recall($user, $id);
        $this->travel(5);

        self::assertSame(1, $this->app->units()->inSector($origin)['regolithcrawler']);
    }

    public function testStationingMovesUnitsToOwnSector(): void
    {
        ['user' => $user, 'sector' => $home] = $this->player('Stratege');
        $this->setUnits($home, 'staublaeufer', 3);
        $this->app->db->execute('UPDATE users SET expansion_points = 100, expansion_updated_at = ? WHERE id = ?', [$this->clock->now(), $user]);
        $x = 1;
        while (!$this->app->sectors()->isFree($x, 50)) {
            ++$x;
        }
        $second = $this->app->sectors()->found($user, $x, 50, 'Vorposten');

        $id = $this->app->movements()->dispatch($user, $home, $x, 50, 'station', ['staublaeufer' => 3], ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);
        $movement = $this->app->db->fetch('SELECT arrives_at FROM movements WHERE id = ?', [$id]);
        self::assertNotNull($movement);
        $this->travel((int) $movement['arrives_at'] - $this->clock->now());

        self::assertSame(3, $this->app->units()->inSector($second)['staublaeufer']);
        self::assertSame(0, $this->app->units()->inSector($home)['staublaeufer']);
    }
}
