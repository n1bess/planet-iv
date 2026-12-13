<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/** /.well-known/security.txt nach RFC 9116. */
final class SecurityTxtTest extends TestCase
{
    public function testIsServedAsPlainTextWithRequiredFields(): void
    {
        $response = $this->get('/.well-known/security.txt');

        self::assertSame(200, $response->status);
        self::assertSame('text/plain; charset=utf-8', $response->headers['Content-Type']);
        self::assertStringContainsString("Contact: https://mars.test/contact\n", $response->body);
        self::assertStringContainsString("Canonical: https://mars.test/.well-known/security.txt\n", $response->body);
        self::assertStringContainsString("Preferred-Languages: de, en\n", $response->body);
        self::assertStringNotContainsString('@', $response->body, 'Ohne SECURITY_CONTACT keine Mailadresse zum Abgreifen');
    }

    public function testExpiresLiesInTheFutureButLessThanAYearAhead(): void
    {
        $body = $this->get('/.well-known/security.txt')->body;

        self::assertSame(1, preg_match('/^Expires: (\d{4}-\d{2}-\d{2}T00:00:00Z)$/m', $body, $match));
        $expires = (int) strtotime($match[1] ?? '');
        self::assertGreaterThan($this->clock->now(), $expires);
        self::assertLessThan($this->clock->now() + 365 * 86400, $expires);
    }

    public function testDotsInThePathAreLiteral(): void
    {
        self::assertSame(404, $this->get('/.well-known/securityXtxt')->status);
    }
}
