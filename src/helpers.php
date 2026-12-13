<?php

declare(strict_types=1);

/**
 * Kleine, global verfügbare Helfer für Templates.
 * Bewusst minimal gehalten – Logik gehört in Klassen.
 */

if (!function_exists('e')) {
    /** HTML-escaped einen Wert für die Ausgabe. */
    function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('t')) {
    /**
     * Übersetzt einen deutschen Text in die aktuelle Sprache.
     *
     * @param array<string, string|int|float> $params Platzhalter {name}; Zahlen werden sprachgerecht formatiert
     */
    function t(string $text, array $params = []): string
    {
        return \MarsBattle\I18n\Translator::current()->translate($text, $params);
    }
}

if (!function_exists('fmt')) {
    /** Formatiert eine Zahl mit den Trennzeichen der aktuellen Sprache (1.234,5 bzw. 1,234.5). */
    function fmt(int|float $value, int $decimals = 0): string
    {
        return \MarsBattle\I18n\Translator::current()->number($value, $decimals);
    }
}

if (!function_exists('fmt_short')) {
    /** Kurzform für enge Anzeigen: 9.876 · 20,5k · 2,8M. */
    function fmt_short(int|float $value): string
    {
        $abs = abs($value);
        [$scaled, $suffix] = match (true) {
            $abs >= 999_950 => [$value / 1_000_000, 'M'],
            $abs >= 10_000 => [$value / 1_000, 'k'],
            default => [$value, ''],
        };
        if ($suffix === '') {
            return fmt($value);
        }
        // Eine Nachkommastelle nur, wenn sie etwas aussagt (20,5k, aber 20k und 150k).
        $rounded = round(abs($scaled), 1);
        $decimals = $rounded >= 100 || $rounded === floor($rounded) ? 0 : 1;

        return fmt($scaled, $decimals) . $suffix;
    }
}

if (!function_exists('duration')) {
    /** Formatiert Sekunden als "1 h 5 min" bzw. "45 s". */
    function duration(int|float $seconds): string
    {
        $seconds = max(0, (int) ceil($seconds));
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = $days . ' d';
        }
        if ($hours > 0) {
            $parts[] = $hours . ' h';
        }
        if ($minutes > 0) {
            $parts[] = $minutes . ' min';
        }
        if ($parts === [] || ($days === 0 && $hours === 0 && $secs > 0 && $minutes < 5)) {
            $parts[] = $secs . ' s';
        }

        return implode(' ', $parts);
    }
}

if (!function_exists('datetime')) {
    /** Formatiert einen Unix-Zeitstempel als Datum mit Uhrzeit in der aktuellen Sprache. */
    function datetime(int $timestamp): string
    {
        return \MarsBattle\I18n\Translator::current()->dateTime($timestamp);
    }
}

if (!function_exists('date_only')) {
    /** Formatiert einen Unix-Zeitstempel als Datum ohne Uhrzeit in der aktuellen Sprache. */
    function date_only(int $timestamp): string
    {
        return \MarsBattle\I18n\Translator::current()->date($timestamp);
    }
}
