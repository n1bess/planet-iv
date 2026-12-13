<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Http\Request;
use MarsBattle\Tests\TestCase;

final class LanguageTest extends TestCase
{
    public function testSwitchingLanguageStoresItInSessionAndAccount(): void
    {
        ['user' => $user] = $this->player('Weltenbummler');
        $this->loginAs($user);

        $response = $this->get('/language/en?zurueck=/game/map');
        self::assertSame('/game/map', $response->headers['Location']);
        self::assertSame('en', $this->session->get('locale'));
        self::assertSame('en', $this->app->db->fetchValue('SELECT language FROM users WHERE id = ?', [$user]));

        self::assertStringContainsString('<html lang="en">', $this->get('/game')->body);
    }

    public function testExternalReturnTargetsAreIgnored(): void
    {
        $response = $this->get('/language/en?zurueck=//evil.example');
        self::assertSame('/', $response->headers['Location']);
    }

    public function testBrowserLanguageIsUsedWithoutChoice(): void
    {
        $kernel = \MarsBattle\Bootstrap::kernel($this->app);
        $english = $kernel->handle(new Request('GET', '/rules', [], [], ['HTTP_ACCEPT_LANGUAGE' => 'en-GB,en;q=0.9']));
        self::assertStringContainsString('<html lang="en">', $english->body);

        $this->session->remove('locale');
        $german = $kernel->handle(new Request('GET', '/rules', [], [], ['HTTP_ACCEPT_LANGUAGE' => 'de-DE']));
        self::assertStringContainsString('<html lang="de">', $german->body);
    }

    public function testLoginAppliesTheAccountLanguage(): void
    {
        ['user' => $user] = $this->player('Englaender');
        $this->app->db->execute("UPDATE users SET language = 'en' WHERE id = ?", [$user]);

        $this->post('/login', ['name' => 'Englaender', 'password' => 'geheim123']);
        self::assertSame('en', $this->session->get('locale'));
    }

    public function testLanguageChosenBeforeLoginWinsAndIsStored(): void
    {
        ['user' => $user] = $this->player('Waehler');

        $this->get('/language/en?zurueck=/');
        $this->post('/login', ['name' => 'Waehler', 'password' => 'geheim123']);

        self::assertSame('en', $this->session->get('locale'));
        self::assertSame('en', $this->app->db->fetchValue('SELECT language FROM users WHERE id = ?', [$user]));
    }

    public function testRegistrationRemembersTheCurrentLanguage(): void
    {
        $this->get('/language/en?zurueck=/register');
        $this->post('/register', ['name' => 'Newcomer', 'email' => 'new@mars.test', 'password' => 'geheim123', 'password_repeat' => 'geheim123', 'rules' => '1']);

        self::assertSame('en', $this->app->db->fetchValue("SELECT language FROM users WHERE name = 'Newcomer'"));
    }
}
