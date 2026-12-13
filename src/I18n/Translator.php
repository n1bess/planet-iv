<?php

declare(strict_types=1);

namespace MarsBattle\I18n;

/**
 * Übersetzt Texte nach dem Muster bewährter Übersetzungssysteme: Der deutsche
 * Text ist der Schlüssel, lang/en.php ordnet ihm die englische Fassung zu.
 * Platzhalter stehen in geschweiften Klammern ({name}); Zahlen werden dabei in
 * der jeweiligen Sprache formatiert.
 *
 * Die aktuelle Sprache gilt für die laufende Anfrage (current()). Für Texte an
 * andere Spieler – Systemnachrichten, E-Mails – lässt sich mit inLocale()
 * vorübergehend in deren Sprache wechseln.
 */
final class Translator
{
    /** Unterstützte Sprachen; die erste ist die Ausgangssprache der Texte. */
    public const array LOCALES = ['de' => 'Deutsch', 'en' => 'English'];

    private static ?self $current = null;

    /** @var array<string, array<string, string>> */
    private static array $catalogs = [];

    public function __construct(
        private readonly string $directory,
        private readonly string $locale = 'de',
    ) {}

    public static function current(): self
    {
        return self::$current ??= new self(self::defaultDirectory());
    }

    public static function setCurrent(self $translator): void
    {
        self::$current = $translator;
    }

    public static function defaultDirectory(): string
    {
        return dirname(__DIR__, 2) . '/lang';
    }

    public static function isSupported(string $locale): bool
    {
        return array_key_exists($locale, self::LOCALES);
    }

    /**
     * Führt $callback in einer anderen Sprache aus (z. B. für die Nachricht an
     * einen englischsprachigen Spieler) und stellt danach die alte Sprache wieder her.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public static function inLocale(string $locale, callable $callback): mixed
    {
        $previous = self::current();
        self::$current = new self($previous->directory, self::isSupported($locale) ? $locale : 'de');
        try {
            return $callback();
        } finally {
            self::$current = $previous;
        }
    }

    /** Wählt anhand des Accept-Language-Headers die passende Sprache. */
    public static function negotiate(string $acceptLanguage): string
    {
        $best = 'de';
        $bestQuality = -1.0;
        foreach (explode(',', $acceptLanguage) as $part) {
            $pieces = explode(';', trim($part));
            $language = strtolower(substr(trim($pieces[0]), 0, 2));
            $quality = 1.0;
            foreach (array_slice($pieces, 1) as $param) {
                if (str_starts_with(trim($param), 'q=')) {
                    $quality = (float) substr(trim($param), 2);
                }
            }
            if (self::isSupported($language) && $quality > $bestQuality) {
                $best = $language;
                $bestQuality = $quality;
            }
        }

        return $best;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function withLocale(string $locale): self
    {
        return new self($this->directory, self::isSupported($locale) ? $locale : 'de');
    }

    /** @param array<string, string|int|float> $params */
    public function translate(string $text, array $params = []): string
    {
        $translated = $this->locale === 'de' ? $text : ($this->catalog($this->locale)[$text] ?? $text);
        if ($params === []) {
            return $translated;
        }
        $replace = [];
        foreach ($params as $key => $value) {
            $replace['{' . $key . '}'] = is_int($value) || is_float($value) ? $this->number($value) : (string) $value;
        }

        return strtr($translated, $replace);
    }

    /** Ob für den deutschen Text eine Übersetzung in $locale existiert. */
    public function has(string $text, string $locale): bool
    {
        return $locale === 'de' || array_key_exists($text, $this->catalog($locale));
    }

    /** @return array<string, string> */
    public function entries(string $locale): array
    {
        return $this->catalog($locale);
    }

    public function number(int|float $value, int $decimals = 0): string
    {
        return $this->locale === 'en'
            ? number_format($value, $decimals, '.', ',')
            : number_format($value, $decimals, ',', '.');
    }

    public function dateTime(int $timestamp): string
    {
        return $this->locale === 'en' ? date('M j, Y, g:i A', $timestamp) : date('d.m.Y H:i', $timestamp);
    }

    public function date(int $timestamp): string
    {
        return $this->locale === 'en' ? date('M j, Y', $timestamp) : date('d.m.Y', $timestamp);
    }

    /** @return array<string, string> */
    private function catalog(string $locale): array
    {
        $key = $this->directory . '|' . $locale;
        if (!array_key_exists($key, self::$catalogs)) {
            $file = $this->directory . '/' . $locale . '.php';
            $entries = is_file($file) ? require $file : [];
            self::$catalogs[$key] = is_array($entries) ? $entries : [];
        }

        return self::$catalogs[$key];
    }
}
