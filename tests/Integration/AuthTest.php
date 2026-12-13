<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Game\GameException;
use MarsBattle\Tests\TestCase;

final class AuthTest extends TestCase
{
    public function testRegistrationSendsActivationLinkAndCreatesStartSector(): void
    {
        $userId = $this->app->auth()->register('Rover', 'rover@mars.test', 'geheim123', 'geheim123', true);

        $mail = $this->mailer->sent()[0] ?? null;
        self::assertNotNull($mail);
        self::assertSame('rover@mars.test', $mail['to']);
        $token = $this->tokenFromMail($mail['body'], '/activate/');

        // Vor der Freischaltung ist kein Login möglich.
        try {
            $this->app->auth()->login('Rover', 'geheim123', '1.2.3.4', 'test');
            self::fail('Login vor Freischaltung darf nicht klappen.');
        } catch (GameException $exception) {
            self::assertStringContainsString('freigeschaltet', $exception->getMessage());
        }

        $this->app->auth()->activate($token);
        $user = $this->app->auth()->login('rover', 'geheim123', '1.2.3.4', 'test');

        self::assertSame($userId, (int) $user['id']);
        $sector = $this->app->db->fetch('SELECT * FROM sectors WHERE user_id = ?', [$userId]);
        self::assertNotNull($sector);
        self::assertSame(1, $this->app->sectors()->level((int) $sector['id'], 'zentrale'));
    }

    public function testPasswordsAreHashedSecurely(): void
    {
        $this->player('Hasher');
        $hash = (string) $this->app->db->fetchValue("SELECT password_hash FROM users WHERE name = 'Hasher'");

        self::assertStringNotContainsString('geheim123', $hash);
        self::assertTrue(password_verify('geheim123', $hash));
    }

    public function testRejectsDuplicateNamesCaseInsensitively(): void
    {
        $this->player('Duplikat');
        $this->expectException(GameException::class);
        $this->app->auth()->register('duplikat', 'anders@mars.test', 'geheim123', 'geheim123', true);
    }

    public function testRejectsShortPasswordsAndMismatches(): void
    {
        $this->expectException(GameException::class);
        $this->app->auth()->register('Kurz', 'kurz@mars.test', 'kurz', 'kurz', true);
    }

    public function testLegacyMd5HashesAreUpgradedOnLogin(): void
    {
        ['user' => $userId] = $this->player('Veteran');
        $this->app->db->execute('UPDATE users SET password_hash = ? WHERE id = ?', [md5('altes-passwort'), $userId]);

        $this->app->auth()->login('Veteran', 'altes-passwort', '1.2.3.4', 'test');

        $hash = (string) $this->app->db->fetchValue('SELECT password_hash FROM users WHERE id = ?', [$userId]);
        self::assertStringStartsWith('$', $hash);
        self::assertTrue(password_verify('altes-passwort', $hash));
    }

    public function testLoginIsRateLimited(): void
    {
        $this->player('Ziel');
        for ($i = 0; $i < 5; ++$i) {
            try {
                $this->app->auth()->login('Ziel', 'falsch', '9.9.9.9', 'test');
            } catch (GameException) {
            }
        }

        $this->expectExceptionMessage('Zu viele');
        $this->app->auth()->login('Ziel', 'geheim123', '9.9.9.9', 'test');
    }

    /** Kompletter Ablauf über die echten URLs – wie ein Spieler im Browser. */
    public function testRegistrationAndActivationViaHttp(): void
    {
        $this->post('/register', [
            'name' => 'Webspieler',
            'email' => 'web@mars.test',
            'password' => 'geheim123',
            'password_repeat' => 'geheim123',
            'rules' => '1',
        ]);
        self::assertSame(['Fast geschafft! Wir haben dir eine E-Mail mit einem Freischaltungslink geschickt.'], $this->flashes('success'));

        $sent = $this->mailer->sent();
        $mail = end($sent);
        self::assertNotFalse($mail);
        $token = $this->tokenFromMail($mail['body'], '/activate/');

        $response = $this->get('/activate/' . $token);
        self::assertSame(303, $response->status, 'Der Freischaltungslink muss erreichbar sein (Weiterleitung zur Startseite).');
        self::assertSame(['Dein Konto ist freigeschaltet. Du kannst dich jetzt anmelden.'], $this->flashes('success'));

        $this->post('/login', ['name' => 'Webspieler', 'password' => 'geheim123']);
        $game = $this->get('/game');
        self::assertSame(200, $game->status, 'Nach der Freischaltung ist der Login möglich.');
        self::assertStringContainsString('Webspieler', $game->body);

        // Ein zweites Mal gilt der Link nicht mehr.
        $this->get('/activate/' . $token);
        self::assertNotEmpty($this->flashes());
    }

    public function testPasswordResetViaHttp(): void
    {
        $this->player('Vergessen');
        $this->post('/forgot-password', ['email' => 'vergessen@mars.test']);
        $sent = $this->mailer->sent();
        $mail = end($sent);
        self::assertNotFalse($mail);
        $token = $this->tokenFromMail($mail['body'], '/reset-password/');

        $form = $this->get('/reset-password/' . $token);
        self::assertSame(200, $form->status, 'Der Link zum Zurücksetzen muss erreichbar sein.');

        $this->post('/reset-password/' . $token, ['password' => 'ganz-neu-456', 'password_repeat' => 'ganz-neu-456']);
        self::assertSame(['Dein Passwort wurde geändert. Du kannst dich jetzt anmelden.'], $this->flashes('success'));
        $this->app->auth()->login('Vergessen', 'ganz-neu-456', '1.1.1.1', 'test');
    }

    public function testPasswordResetFlow(): void
    {
        $this->player('Vergesslich');
        $this->app->auth()->requestPasswordReset('vergesslich@mars.test');
        $sent = $this->mailer->sent();
        $mail = end($sent);
        self::assertNotFalse($mail);
        $token = $this->tokenFromMail($mail['body'], '/reset-password/');

        $this->app->auth()->resetPassword($token, 'ganz-neu-123', 'ganz-neu-123');
        $this->app->auth()->login('Vergesslich', 'ganz-neu-123', '1.1.1.1', 'test');
        self::assertFalse($this->app->auth()->isValidResetToken($token), 'Token darf nur einmal gelten');
    }

    public function testResetForUnknownAddressRevealsNothing(): void
    {
        $this->app->auth()->requestPasswordReset('niemand@mars.test');
        self::assertSame([], $this->mailer->sent());
    }
}
