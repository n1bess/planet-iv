<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\Game\Catalog;
use PHPUnit\Framework\TestCase;

/** Grafiken heißen englisch (config/images.php) und jeder Verweis zeigt auf eine vorhandene Datei. */
final class ImageNamesTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    public function testEveryGameObjectHasAnEnglishImageThatExists(): void
    {
        $game = require self::ROOT . '/config/game.php';
        $sets = [
            'buildings' => array_keys($game['buildings']),
            'units' => array_keys($game['units']),
            'research' => array_keys($game['research']['technologies']),
            'resources' => array_keys($game['resources']),
            'achievements' => array_keys($game['achievements']),
        ];
        $dirs = ['buildings' => 'buildings', 'units' => 'units', 'research' => 'research', 'resources' => 'resources',
            'achievements' => 'achievements'];
        foreach ($sets as $group => $keys) {
            foreach ($keys as $key) {
                $name = Catalog::imageName($group, (string) $key);
                self::assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $name, "$group/$key");
                self::assertFileExists(self::ROOT . '/public/image/' . $dirs[$group] . '/' . $name . '.svg', "$group/$key");
            }
        }
    }

    public function testWeatherIconsAreEnglishAndExist(): void
    {
        $game = require self::ROOT . '/config/game.php';
        foreach ($game['weather'] as $key => $weather) {
            self::assertMatchesRegularExpression('/^[a-z]+(-[a-z]+)*\.svg$/', $weather['icon'], (string) $key);
            self::assertFileExists(self::ROOT . '/public/image/weather/' . $weather['icon'], (string) $key);
        }
    }

    public function testAllReferencedImagesExist(): void
    {
        $files = [];
        foreach (['src', 'templates', 'config', 'public/css'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/' . $dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file instanceof \SplFileInfo && in_array($file->getExtension(), ['php', 'css'], true)) {
                    $files[] = $file->getPathname();
                }
            }
        }
        $paths = [];
        foreach ($files as $file) {
            preg_match_all('#/image/[a-z0-9/_-]+\.(?:svg|jpg|png)#', (string) file_get_contents($file), $m);
            foreach ($m[0] as $path) {
                $paths[$path] = true;
            }
        }
        self::assertGreaterThan(50, count($paths));
        foreach (array_keys($paths) as $path) {
            self::assertFileExists(self::ROOT . '/public' . $path);
        }
    }

    public function testImageFileNamesAreEnglishKebabCase(): void
    {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/public/image', \FilesystemIterator::SKIP_DOTS));
        $count = 0;
        foreach ($it as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() !== 'html') {
                self::assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*\.(svg|jpg)$/', $file->getFilename(), $file->getPathname());
                ++$count;
            }
        }
        self::assertGreaterThan(100, $count);
    }
}
