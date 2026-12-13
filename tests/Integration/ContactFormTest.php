<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Controller\PublicController;
use MarsBattle\Service\SupportService;
use MarsBattle\Tests\TestCase;

/** Spamschutz des öffentlichen Kontaktformulars – ohne CAPTCHA. */
final class ContactFormTest extends TestCase
{
    private const string PUBLIC_IP = '198.51.100.7';

    public function testHumanMessageArrives(): void
    {
        $this->send($this->message());

        self::assertSame(['Danke für deine Nachricht!'], $this->flashes('success'));
        self::assertCount(1, $this->mailer->sent());
    }

    public function testFilledHoneypotLooksSuccessfulButSendsNothing(): void
    {
        $this->send(['website' => 'https://spam.example', ...$this->message()]);

        self::assertSame(['Danke für deine Nachricht!'], $this->flashes('success'));
        self::assertSame([], $this->mailer->sent());
    }

    public function testSubmittingRightAfterOpeningIsRejectedUntilAFewSecondsPassed(): void
    {
        $this->get('/contact');
        $this->post('/contact', $this->message(), ip: self::PUBLIC_IP);

        self::assertSame(['Das ging sehr schnell – bitte prüfe deine Angaben und sende sie noch einmal ab.'], $this->flashes('error'));
        self::assertSame([], $this->mailer->sent());

        $this->clock->advance(PublicController::CONTACT_MIN_SECONDS);
        $this->post('/contact', $this->message(), ip: self::PUBLIC_IP);
        self::assertCount(1, $this->mailer->sent());
    }

    public function testPostWithoutOpeningTheFormIsRejected(): void
    {
        $this->post('/contact', $this->message(), ip: self::PUBLIC_IP);

        self::assertNotEmpty($this->flashes('error'));
        self::assertSame([], $this->mailer->sent());
    }

    public function testConnectionIsLimitedPerHourAcrossSessions(): void
    {
        for ($i = 0; $i < SupportService::CONTACT_PER_HOUR; ++$i) {
            $this->freshSession();
            $this->send($this->message());
        }
        $this->freshSession();
        $this->send($this->message());

        self::assertSame(['Von deinem Anschluss kamen in der letzten Stunde schon mehrere Nachrichten. Bitte versuche es später noch einmal.'], $this->flashes('error'));
        self::assertCount(SupportService::CONTACT_PER_HOUR, $this->mailer->sent());

        $this->freshSession();
        $this->send($this->message(), '203.0.113.9');
        self::assertCount(SupportService::CONTACT_PER_HOUR + 1, $this->mailer->sent(), 'Andere Anschlüsse sind nicht betroffen');

        $this->clock->advance(3600);
        $this->freshSession();
        $this->send($this->message());
        self::assertCount(SupportService::CONTACT_PER_HOUR + 2, $this->mailer->sent(), 'Nach einer Stunde geht es wieder');
    }

    public function testOnlyAHashOfTheAddressIsStored(): void
    {
        $this->send($this->message());

        $stored = (string) $this->app->db->fetchValue('SELECT ip_hash FROM contact_attempts');
        self::assertSame(64, strlen($stored));
        self::assertStringNotContainsString(self::PUBLIC_IP, $stored);
    }

    public function testPrivateAddressesAreNotLimitedSoAProxyCannotLockEveryoneOut(): void
    {
        for ($i = 0; $i <= SupportService::CONTACT_PER_HOUR; ++$i) {
            $this->freshSession();
            $this->send($this->message(), '10.0.0.1');
        }

        self::assertCount(SupportService::CONTACT_PER_HOUR + 1, $this->mailer->sent());
        self::assertSame(0, $this->app->db->fetchInt('SELECT COUNT(*) FROM contact_attempts'));
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function spamContent(): iterable
    {
        yield 'Link im Namen' => [['name' => 'Cheap Pills https://pills.example'], 'Bitte gib deinen Namen ohne Webadresse an.'];
        yield 'zu viele Links' => [['message' => 'Schau mal: https://a.example https://b.example www.c.example'], 'Bitte schicke höchstens {max} Links mit.'];
        yield 'nur ein Link' => [['message' => 'https://spam.example/angebot'], 'Bitte beschreibe dein Anliegen in ein paar Worten.'];
    }

    /** @param array<string, string> $override */
    #[\PHPUnit\Framework\Attributes\DataProvider('spamContent')]
    public function testTypicalSpamContentIsRejected(array $override, string $error): void
    {
        $this->send([...$this->message(), ...$override]);

        self::assertSame([strtr($error, ['{max}' => (string) SupportService::CONTACT_MAX_LINKS])], $this->flashes('error'));
        self::assertSame([], $this->mailer->sent());
    }

    public function testTwoLinksInAnOrdinaryMessageAreFine(): void
    {
        $this->send([...$this->message(), 'message' => 'Fehler auf https://planetiv.de/game, siehe auch https://planetiv.de/rules – danke!']);

        self::assertCount(1, $this->mailer->sent());
    }

    /**
     * Wie ein Mensch: Formular öffnen, kurz ausfüllen, absenden.
     *
     * @param array<string, string> $data
     */
    private function send(array $data, string $ip = self::PUBLIC_IP): void
    {
        $this->get('/contact');
        $this->clock->advance(PublicController::CONTACT_MIN_SECONDS + 5);
        $this->post('/contact', $data, ip: $ip);
    }

    private function freshSession(): void
    {
        $this->session->remove('contact_sent_at');
        $this->session->remove('contact_form_at');
    }

    /** @return array<string, string> */
    private function message(): array
    {
        return [
            'name' => 'Erika Musterfrau',
            'email' => 'erika@mars.test',
            'subject' => 'Frage zum Spiel',
            'message' => 'Wie funktioniert der Habitatring genau?',
        ];
    }
}
