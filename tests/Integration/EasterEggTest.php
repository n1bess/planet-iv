<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/** Kleine Geheimnisse: Teekanne mit verstecktem Abzeichen, Marszeit an der Serveruhr. */
final class EasterEggTest extends TestCase
{
    public function testTeapotAnswers418AndHintsVisitors(): void
    {
        $response = $this->get('/tea');

        self::assertSame(418, $response->status);
        self::assertStringContainsString('Ich bin eine Teekanne', $response->body);
        self::assertStringContainsString('Angemeldete Kolonisten finden hier', $response->body);
    }

    public function testLoggedInPlayersFindTheHiddenBadgeOnce(): void
    {
        ['user' => $user] = $this->player('Teetrinkerin');
        $this->loginAs($user);

        $before = $this->get('/game/achievements')->body;
        self::assertStringContainsString('???', $before);
        self::assertStringNotContainsString('Teekenner', $before);
        $regular = count(array_filter($this->app->catalog()->achievements(), static fn(array $a): bool => !$a['hidden']));
        self::assertStringContainsString('von ' . $regular . ' Abzeichen', $before, 'Versteckte zählen nicht zur Gesamtzahl.');

        self::assertStringContainsString('Du hast ein verstecktes Abzeichen gefunden', $this->get('/tea')->body);
        self::assertArrayHasKey('teekenner', $this->app->achievements()->earned($user));
        self::assertStringNotContainsString('verstecktes Abzeichen gefunden', $this->get('/tea')->body, 'Nur beim ersten Fund.');
        self::assertSame(1, $this->app->db->fetchInt("SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND subject = 'Neuer Erfolg: Teekenner'", [$user]));

        $after = $this->get('/game/achievements')->body;
        self::assertStringContainsString('Teekenner', $after);
        self::assertStringContainsString('Dazu 1 verstecktes Abzeichen gefunden', $after);
        self::assertStringNotContainsString('Teekenner', $this->get('/game/wiki/achievements')->body, 'Das Wiki verrät nichts.');
    }

    public function testServerClockCanBeToggled(): void
    {
        ['user' => $user] = $this->player('Uhrmacher');
        $this->loginAs($user);

        self::assertStringContainsString('id="server-clock" class="server-clock" role="button" tabindex="0"', $this->get('/game')->body);
        $script = (string) file_get_contents(dirname(__DIR__, 2) . '/public/js/app.js');
        self::assertStringContainsString('2405522.0028779', $script, 'Marszeit nach Mars24 (Mars Sol Date).');
    }
}
