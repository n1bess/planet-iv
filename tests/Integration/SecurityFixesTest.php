<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Game\GameException;
use MarsBattle\Http\Response;
use MarsBattle\Tests\TestCase;

/** Funde aus dem Pentest vom 13.12.2026 – jeder Test hält eine behobene Lücke geschlossen. */
final class SecurityFixesTest extends TestCase
{
    public function testRedirectsNeverLeaveTheSite(): void
    {
        foreach (['/\evil.example', "/\t/evil.example", '/\\evil.example', '//evil.example', 'https://evil.example', "/\r\nX: y", '/ /x'] as $target) {
            self::assertFalse(Response::isLocalPath($target), $target);
            self::assertSame('/', Response::redirect($target)->headers['Location'], $target);
        }
        self::assertSame('/game/map?x=1&y=2', Response::redirect('/game/map?x=1&y=2')->headers['Location']);

        $response = $this->get('/language/en?zurueck=' . rawurlencode('/\evil.example/'));
        self::assertSame('/', $response->headers['Location']);
    }

    public function testChangingTheEmailAddressNeedsTheCurrentPassword(): void
    {
        $userId = $this->player('Postfach')['user'];
        $this->loginAs($userId);

        $this->post('/game/control-center/account', ['email' => 'fremd@mars.test', 'sector_view' => 'grafik']);
        self::assertSame('postfach@mars.test', $this->email($userId));

        $this->post('/game/control-center/account', ['email' => 'fremd@mars.test', 'current_password' => 'falsch', 'sector_view' => 'grafik']);
        $afterWrongPassword = $this->email($userId);
        self::assertSame('postfach@mars.test', $afterWrongPassword);

        $this->post('/game/control-center/account', ['email' => 'neu@mars.test', 'current_password' => 'geheim123', 'sector_view' => 'grafik']);
        self::assertSame('neu@mars.test', $this->email($userId));
    }

    public function testEmailAndPasswordCanBeChangedTogether(): void
    {
        $userId = $this->player('Beides')['user'];
        $this->loginAs($userId);

        $this->post('/game/control-center/account', ['email' => 'beides-neu@mars.test', 'current_password' => 'geheim123',
            'new_password' => 'neues-geheimnis', 'new_password_repeat' => 'neues-geheimnis', 'sector_view' => 'grafik']);

        self::assertSame('beides-neu@mars.test', $this->email($userId));
        self::assertTrue($this->app->auth()->checkPassword($userId, 'neues-geheimnis'));
        self::assertSame(200, $this->get('/game')->status, 'Die eigene Sitzung bleibt angemeldet');
    }

    public function testChangingThePasswordEndsOtherSessions(): void
    {
        $userId = $this->player('Zweisitzer')['user'];
        $this->loginAs($userId);
        $this->session->set('session_epoch', 0);
        // Eine andere Sitzung (z. B. ein gestohlenes Cookie) ändert das Passwort …
        $this->app->auth()->changePassword($userId, 'geheim123', 'neues-geheimnis', 'neues-geheimnis');

        // … und diese Sitzung hier ist danach abgemeldet.
        $response = $this->get('/game');
        self::assertSame(303, $response->status);
        self::assertSame('/', $response->headers['Location']);
        self::assertSame(0, $this->session->getInt('user_id'));
    }

    public function testPasswordResetEndsAllSessions(): void
    {
        $userId = $this->player('Vergesslich')['user'];
        $this->loginAs($userId);
        $this->session->set('session_epoch', 0);
        $this->app->auth()->requestPasswordReset('vergesslich@mars.test');
        $mails = $this->mailer->sent();
        $last = end($mails);
        preg_match('#/reset-password/([a-f0-9]{64})#', $last === false ? '' : $last['body'], $m);
        $this->app->auth()->resetPassword($m[1] ?? '', 'neues-geheimnis', 'neues-geheimnis');

        self::assertSame(303, $this->get('/game')->status);
        self::assertSame(0, $this->session->getInt('user_id'));
    }

    public function testResetLinksAreSentAtMostEveryTenMinutes(): void
    {
        $this->player('Flut');
        $before = count($this->mailer->sent());
        for ($i = 0; $i < 5; ++$i) {
            $this->app->auth()->requestPasswordReset('flut@mars.test');
        }
        self::assertCount($before + 1, $this->mailer->sent());

        $this->clock->freeze(self::START + 601);
        $this->app->auth()->requestPasswordReset('flut@mars.test');
        self::assertCount($before + 2, $this->mailer->sent());
    }

    public function testMarketPricesBelowOneCentAreRejected(): void
    {
        $this->expectException(GameException::class);
        $this->app->market()->createOffer(1, 1, 1, 'stahl', 10, 0.004);
    }

    private function email(int $userId): string
    {
        return (string) $this->app->db->fetchValue('SELECT email FROM users WHERE id = ?', [$userId]);
    }
}
