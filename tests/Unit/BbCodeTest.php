<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\View\BbCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BbCodeTest extends TestCase
{
    public function testEscapesHtmlAndScripts(): void
    {
        $html = BbCode::render('<script>alert(1)</script><img src=x onerror=alert(1)>');

        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('<img src=x', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRendersFormatting(): void
    {
        self::assertSame('<strong>fett</strong> <em>kursiv</em> <span class="underline">u</span>', BbCode::render('[b]fett[/b] [i]kursiv[/i] [u]u[/u]'));
    }

    public function testBbCodeCannotInjectAttributes(): void
    {
        $html = BbCode::render('[b]" onmouseover="alert(1)[/b]');

        self::assertStringNotContainsString('" onmouseover', $html);
        self::assertStringContainsString('&quot;', $html);
    }

    public function testSmiliesDoNotBreakHtmlEntities(): void
    {
        // ";)" darf nicht im Entity "&quot;" + ")" erkannt werden.
        $html = BbCode::render('Zitat")');

        self::assertStringContainsString('&quot;)', $html);
        self::assertStringNotContainsString('wink', $html);
    }

    #[DataProvider('smilies')]
    public function testRendersSmilies(string $code, string $file): void
    {
        self::assertStringContainsString('/image/smilies/' . $file . '.svg', BbCode::render('Hallo ' . $code));
    }

    /** @return iterable<array{string, string}> */
    public static function smilies(): iterable
    {
        yield [':)', 'smile'];
        yield [';)', 'wink'];
        yield [':thumbsup', 'thumbsup'];
        yield [':D', 'biggrin'];
    }

    public function testUserLinksAreEncoded(): void
    {
        self::assertStringContainsString('href="/player/nikbes"', BbCode::render('[user=nikbes]'));
        self::assertStringNotContainsString('href', BbCode::render('[user=<b>x</b>]'));
    }

    public function testNewlinesBecomeBreaks(): void
    {
        self::assertSame("a<br>\nb", BbCode::render("a\nb"));
    }
}
