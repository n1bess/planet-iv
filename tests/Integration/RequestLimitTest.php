<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/** Anfragenbremse: höchstens REQUESTS_PER_MINUTE Seitenaufrufe je Spieler und Minute. */
final class RequestLimitTest extends TestCase
{
    protected function requestsPerMinute(): int
    {
        return 5;
    }

    public function testTooManyPageViewsInOneMinuteAreAnsweredWith429(): void
    {
        ['user' => $user] = $this->player('Dauerklicker');
        $this->loginAs($user);
        $this->clock->freeze((intdiv(self::START, 60) + 1) * 60 + 10);

        for ($i = 1; $i <= 5; ++$i) {
            self::assertSame(200, $this->get('/game/calculator')->status, 'Aufruf ' . $i . ' ist erlaubt.');
        }
        $blocked = $this->get('/game/ranking');
        self::assertSame(429, $blocked->status);
        self::assertStringContainsString('Zu viele Anfragen', $blocked->body);
        self::assertSame('50', $blocked->headers['Retry-After'] ?? null, 'Bis zur nächsten Minute sind es 50 Sekunden.');

        // In der nächsten Minute geht es wieder.
        $this->clock->advance(50);
        self::assertSame(200, $this->get('/game/ranking')->status);
    }

    public function testTheLimitIsPerPlayer(): void
    {
        ['user' => $first] = $this->player('Erster');
        ['user' => $second] = $this->player('Zweiter');
        $this->clock->freeze((intdiv(self::START, 60) + 1) * 60);

        $this->loginAs($first);
        for ($i = 0; $i < 6; ++$i) {
            $this->get('/game');
        }
        self::assertSame(429, $this->get('/game')->status);

        $this->loginAs($second);
        self::assertSame(200, $this->get('/game')->status, 'Andere Spieler sind nicht betroffen.');
    }
}
