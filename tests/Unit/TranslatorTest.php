<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/mb-lang-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
        file_put_contents($this->dir . '/en.php', "<?php return ['Hallo {name}' => 'Hello {name}', '{n} Einheiten' => '{n} units'];");
        Translator::setCurrent(new Translator($this->dir, 'de'));
    }

    protected function tearDown(): void
    {
        @unlink($this->dir . '/en.php');
        @rmdir($this->dir);
        Translator::setCurrent(new Translator(Translator::defaultDirectory(), 'de'));
    }

    public function testGermanIsTheSourceAndEnglishIsLookedUp(): void
    {
        $de = new Translator($this->dir, 'de');
        $en = new Translator($this->dir, 'en');

        self::assertSame('Hallo Ares', $de->translate('Hallo {name}', ['name' => 'Ares']));
        self::assertSame('Hello Ares', $en->translate('Hallo {name}', ['name' => 'Ares']));
        self::assertSame('Ohne Übersetzung', $en->translate('Ohne Übersetzung'), 'Fehlende Einträge fallen auf Deutsch zurück.');
    }

    public function testNumbersAreFormattedPerLanguage(): void
    {
        self::assertSame('1.234 Einheiten', (new Translator($this->dir, 'de'))->translate('{n} Einheiten', ['n' => 1234]));
        self::assertSame('1,234 units', (new Translator($this->dir, 'en'))->translate('{n} Einheiten', ['n' => 1234]));
        self::assertSame('1.234,5', (new Translator($this->dir, 'de'))->number(1234.5, 1));
        self::assertSame('1,234.5', (new Translator($this->dir, 'en'))->number(1234.5, 1));
    }

    public function testInLocaleSwitchesTemporarily(): void
    {
        $result = Translator::inLocale('en', static fn(): string => t('Hallo {name}', ['name' => 'Mars']) . ' ' . fmt(1500));
        self::assertSame('Hello Mars 1,500', $result);
        self::assertSame('de', Translator::current()->locale(), 'Danach gilt wieder die vorherige Sprache.');
    }

    public function testNegotiatesBrowserLanguage(): void
    {
        self::assertSame('en', Translator::negotiate('en-US,en;q=0.9'));
        self::assertSame('de', Translator::negotiate('de-DE,de;q=0.9,en;q=0.8'));
        self::assertSame('en', Translator::negotiate('fr-FR,fr;q=0.9,en;q=0.5'));
        self::assertSame('de', Translator::negotiate(''));
        self::assertSame('de', Translator::negotiate('fr,es'));
    }
}
