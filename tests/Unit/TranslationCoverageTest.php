<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\I18n\Translator;
use PHPUnit\Framework\TestCase;

/**
 * Stellt sicher, dass jeder im Code verwendete Text eine englische Übersetzung
 * mit denselben Platzhaltern hat – sonst sähen englischsprachige Spieler Deutsch.
 */
final class TranslationCoverageTest extends TestCase
{
    /** @return array<string, string> deutscher Text => Fundstelle */
    public static function usedTexts(): array
    {
        $root = dirname(__DIR__, 2);
        $files = [];
        foreach (['src', 'templates', 'config'] as $dir) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir, \FilesystemIterator::SKIP_DOTS)) as $entry) {
                if ($entry->getExtension() === 'php') {
                    $files[] = $entry->getPathname();
                }
            }
        }
        // Übersetzbare Texte: t('…'), Spielfehler, Weiterleitungs- und Fehlermeldungen, Systemnachrichten.
        $patterns = [
            '/\bt\(\s*\'((?:[^\'\\\\]|\\\\.)*)\'/',
            '/new GameException\(\s*\'((?:[^\'\\\\]|\\\\.)*)\'/',
            '/->(?:redirect|error)\(\s*[^,()]+,\s*\'((?:[^\'\\\\]|\\\\.)*)\'/',
            // Seitentitel: game($context, 'vorlage', 'Titel') sowie section/box/info('x', 'Titel') in den Routen.
            '/->game\(\s*\$context,\s*\'[^\']*\',\s*\'((?:[^\'\\\\]|\\\\.)*)\'/',
            '/->(?:section|box|info)\(\s*\'[^\']*\',\s*\'((?:[^\'\\\\]|\\\\.)*)\'/',
            // Systemnachrichten: system($empfänger, 'Betreff', 'Text', [...]).
            // (?!\)) schließt Aufrufe ohne Argumente aus, z. B. $status->system().
            '/->system\(\s*(?!\))[^,]+,\s*\'((?:[^\'\\\\]|\\\\.)*)\'/',
            '/->system\(\s*(?!\))[^,]+,\s*\'(?:[^\'\\\\]|\\\\.)*\',\s*\'((?:[^\'\\\\]|\\\\.)*)\'/',
            // Allianz-Logbuch: log($allianz, 'kategorie', 'Text', [...]).
            '/->log\(\s*\$allianceId,\s*\'[^\']*\',\s*\'((?:[^\'\\\\]|\\\\.)*)\'/',
        ];
        $texts = [];
        foreach ($files as $file) {
            $code = (string) file_get_contents($file);
            foreach ($patterns as $pattern) {
                preg_match_all($pattern, $code, $matches);
                foreach ($matches[1] as $text) {
                    $texts[stripslashes($text)] = substr($file, strlen($root) + 1);
                }
            }
        }

        // Spieldaten: Bezeichnungen, Beschreibungen und Aufgaben aus der Spielkonfiguration.
        $config = require $root . '/config/game.php';
        $walk = static function (array $node, string $key = '') use (&$walk, &$texts): void {
            foreach ($node as $k => $value) {
                if (is_array($value)) {
                    $walk($value, (string) $k);
                } elseif (is_string($value) && (in_array($k, ['label', 'description', 'title', 'text'], true) || in_array($key, ['types', 'log_categories'], true))) {
                    $texts[$value] = 'config/game.php';
                }
            }
        };
        $walk($config);

        return $texts;
    }

    public function testEveryUsedTextHasAnEnglishTranslation(): void
    {
        $translator = new Translator(Translator::defaultDirectory(), 'en');
        $missing = [];
        foreach (self::usedTexts() as $text => $file) {
            if (!$translator->has($text, 'en')) {
                $missing[] = $file . ': ' . $text;
            }
        }
        self::assertSame([], $missing, 'Fehlende englische Übersetzungen');
    }

    public function testPlaceholdersMatch(): void
    {
        $translator = new Translator(Translator::defaultDirectory(), 'en');
        $placeholders = static function (string $text): array {
            preg_match_all('/\{[a-z_0-9]+\}/', $text, $m);
            $list = $m[0];
            sort($list);

            return $list;
        };
        foreach ($translator->entries('en') as $german => $english) {
            self::assertSame($placeholders($german), $placeholders($english), 'Platzhalter weichen ab: ' . $german);
        }
    }
}
