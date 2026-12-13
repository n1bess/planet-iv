<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\Http\Response;
use MarsBattle\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testMatchesParametersWithConstraints(): void
    {
        $router = new Router();
        $router->get('/game/messages/{id:\d+}', static fn(): Response => new Response());

        $match = $router->match('GET', '/game/messages/42');
        self::assertNotNull($match);
        self::assertSame(['id' => '42'], $match[1]);
        self::assertNull($router->match('GET', '/game/messages/abc'));
    }

    public function testConstraintsMayContainQuantifierBraces(): void
    {
        $router = new Router();
        $router->get('/activate/{token:[a-f0-9]{64}}', static fn(): Response => new Response());
        $token = str_repeat('ab', 32);

        $match = $router->match('GET', '/activate/' . $token);
        self::assertNotNull($match, 'Quantoren wie {64} dürfen den Platzhalter nicht zerbrechen.');
        self::assertSame(['token' => $token], $match[1]);
        self::assertNull($router->match('GET', '/activate/' . str_repeat('ab', 31)), 'Zu kurze Tokens passen nicht.');
    }

    public function testReportsWrongMethod(): void
    {
        $router = new Router();
        $router->post('/login', static fn(): Response => new Response());

        $match = $router->match('GET', '/login');
        self::assertNotNull($match);
        self::assertSame('405', $match[0]->method);
    }

    public function testRedirectsOnlyToInternalPaths(): void
    {
        self::assertSame('/', Response::redirect('https://evil.example')->headers['Location']);
        self::assertSame('/', Response::redirect('//evil.example')->headers['Location']);
        self::assertSame('/game', Response::redirect('/game')->headers['Location']);
    }
}
