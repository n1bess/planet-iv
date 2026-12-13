<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Bootstrap;
use MarsBattle\Http\Request;
use MarsBattle\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class HttpTest extends TestCase
{
    public function testPublicPagesRender(): void
    {
        foreach (['/', '/register', '/rules', '/imprint', '/contact', '/screenshots', '/forgot-password'] as $path) {
            $response = $this->get($path);
            self::assertSame(200, $response->status, $path);
            self::assertStringContainsString('Planet IV', $response->body, $path);
        }
    }

    public function testSecurityHeadersAreSet(): void
    {
        $headers = $this->get('/')->headers;

        self::assertSame('DENY', $headers['X-Frame-Options']);
        self::assertSame('nosniff', $headers['X-Content-Type-Options']);
        self::assertStringContainsString("default-src 'self'", $headers['Content-Security-Policy']);
        self::assertSame('max-age=31536000', $headers['Strict-Transport-Security']);
    }

    public function testUnknownPagesReturn404(): void
    {
        self::assertSame(404, $this->get('/gibt-es-nicht')->status);
        self::assertSame(404, $this->get('/player/Unbekannt')->status);
    }

    public function testGamePagesRequireLogin(): void
    {
        $response = $this->get('/game');

        self::assertSame(303, $response->status);
        self::assertSame('/', $response->headers['Location']);
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Opfer');
        $this->loginAs($user);

        $this->post('/game/sector/rename', ['sector' => $sector, 'name' => 'Gehackt'], withToken: false);

        self::assertNotSame('Gehackt', $this->app->db->fetchValue('SELECT name FROM sectors WHERE id = ?', [$sector]));
        self::assertNotEmpty($this->flashes());
    }

    public function testLoginAndLogoutViaHttp(): void
    {
        $this->player('Pilot');

        $response = $this->post('/login', ['name' => 'Pilot', 'password' => 'geheim123']);
        self::assertSame('/game', $response->headers['Location']);
        self::assertSame(200, $this->get('/game')->status);

        $this->post('/logout');
        self::assertSame(303, $this->get('/game')->status);
    }

    public function testFailedLoginShowsMessage(): void
    {
        $this->player('Pilot');
        $response = $this->post('/login', ['name' => 'Pilot', 'password' => 'falsch']);

        self::assertSame('/', $response->headers['Location']);
        self::assertSame(['Benutzername oder Passwort ist falsch.'], $this->flashes());
    }

    public function testIdleSessionsExpire(): void
    {
        ['user' => $user] = $this->player('Schlaefer');
        $this->loginAs($user);
        $this->clock->advance(1801);

        // Direkt über den Kernel, damit "last_seen" nicht aufgefrischt wird.
        $response = Bootstrap::kernel($this->app)->handle(new Request('GET', '/game'));

        self::assertSame('/', $response->headers['Location']);
        self::assertSame(0, $this->session->getInt('user_id'));
    }

    /** @return iterable<array{string}> */
    public static function gamePages(): iterable
    {
        foreach ([
            '/game', '/game/sector-view', '/game/sector-view?ansicht=tabelle', '/game/buildings', '/game/build?feld=5',
            '/game/buildings/zentrale', '/game/buildings/schmelze', '/game/buildings/reaktor', '/game/buildings/kaverne',
            '/game/buildings/garnison', '/game/buildings/roverwerk', '/game/buildings/raumhafen', '/game/buildings/raumhafen?hafen=1',
            '/game/buildings/forschungskuppel', '/game/buildings/datenkern', '/game/buildings/datenkern?tab=hacken',
            '/game/buildings/datenkern?tab=ueberweisung', '/game/buildings/relais', '/game/buildings/waffenwerk',
            '/game/buildings/uranschacht', '/game/buildings/eisbohrer', '/game/buildings/relais/demolish', '/game/troops', '/game/orders',
            '/game/operations', '/game/map', '/game/ranking', '/game/ranking/alliances', '/game/search?begriff=Spi',
            '/game/wiki', '/game/wiki/resources', '/game/wiki/schmelze', '/game/wiki/exomarine', '/game/wiki/research',
            '/game/wiki/faq', '/game/syntax', '/game/messages/new', '/game/messages/inbox',
            '/game/messages/outbox', '/game/messages/reports', '/game/forum', '/game/forum/3', '/game/forum/3/new',
            '/game/alliance', '/game/contracts', '/game/control-center', '/game/control-center/account',
            '/game/control-center/profile', '/game/control-center/delete', '/game/support', '/game/admin',
        ] as $path) {
            yield $path => [$path];
        }
    }

    #[DataProvider('gamePages')]
    public function testGamePagesRenderForLoggedInPlayer(string $path): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Spieler');
        $this->app->db->execute('UPDATE users SET role = 3 WHERE id = ?', [$user]);
        // Feld 1: Kolonie-Zentrale, Feld 2: Lagerkaverne (aus player())
        foreach (['schmelze' => 3, 'reaktor' => 4, 'garnison' => 5, 'roverwerk' => 6, 'raumhafen' => 7, 'forschungskuppel' => 8,
            'datenkern' => 9, 'relais' => 10, 'waffenwerk' => 11, 'uranschacht' => 12, 'eisbohrer' => 13] as $type => $field) {
            $this->setBuilding($sector, $type, 1, $field);
        }
        $this->loginAs($user);

        $response = $this->get($path);

        self::assertSame(200, $response->status, $path . "\n" . substr(strip_tags($response->body), 0, 500));
        self::assertStringContainsString('Spieler', $response->body);
    }

    public function testFullGameFlowThroughHttp(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Kommandant');
        $this->loginAs($user);

        $this->post('/game/build', ['type' => 'reaktor', 'field' => 6]);
        self::assertSame(['Kernreaktor wird gebaut.'], $this->flashes('success'));

        $this->clock->advance(600);
        $page = $this->get('/game/sector-view');
        self::assertStringContainsString('/image/buildings/fission-reactor.svg', $page->body);

        $this->post('/game/buildings/reaktor/upgrade');
        $orders = $this->get('/game/orders');
        self::assertStringContainsString('Upgrade des Gebäudes', $orders->body);

        $this->post('/game/sector/rename', ['sector' => $sector, 'name' => '<script>x</script>']);
        $dashboard = $this->get('/game');
        self::assertStringNotContainsString('<script>x</script>', $dashboard->body);
        self::assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $dashboard->body);
    }

    public function testNonAdminsCannotSeeAdministration(): void
    {
        ['user' => $user] = $this->player('Normalo');
        $this->loginAs($user);

        self::assertSame(404, $this->get('/game/admin')->status);
    }
}
