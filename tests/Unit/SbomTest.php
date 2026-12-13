<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use CycloneDX\Core\Spec\Version;
use CycloneDX\Core\Validation\Validators\JsonStrictValidator;
use PHPUnit\Framework\TestCase;

/**
 * Das eingecheckte SBOM muss zu composer.lock passen – sonst "composer sbom" ausführen.
 * Ersetzt die Prüfung, die sonst ein CI-Lauf übernähme.
 */
final class SbomTest extends TestCase
{
    private const string FILE = __DIR__ . '/../../sbom/planet-iv.cdx.json';
    private const string LOCK = __DIR__ . '/../../composer.lock';

    public function testIsValidCycloneDx(): void
    {
        $json = (string) file_get_contents(self::FILE);
        $error = (new JsonStrictValidator(Version::v1dot6))->validateString($json);

        self::assertNull($error, $error?->getMessage() ?? '');
    }

    public function testListsExactlyTheLockedPackagesWithTheirScope(): void
    {
        $lock = $this->json(self::LOCK);
        $expected = [];
        foreach (['packages' => 'required', 'packages-dev' => 'excluded'] as $section => $scope) {
            foreach ($lock[$section] ?? [] as $package) {
                $expected[$package['name'] . '@' . $package['version']] = $scope;
            }
        }

        $actual = [];
        foreach ($this->json(self::FILE)['components'] ?? [] as $component) {
            $name = isset($component['group']) ? $component['group'] . '/' . $component['name'] : $component['name'];
            $actual[$name . '@' . $component['version']] = $component['scope'] ?? '';
        }
        ksort($expected);
        ksort($actual);

        self::assertSame($expected, $actual, 'SBOM veraltet – "composer sbom" ausführen.');
    }

    public function testDescribesTheGameWithoutVolatileGitReferences(): void
    {
        $main = $this->json(self::FILE)['metadata']['component'] ?? [];

        self::assertSame('planet-iv', $main['name'] ?? null);
        self::assertSame('Planet IV', $main['supplier']['name'] ?? null);
        self::assertStringNotContainsString('Reference', (string) json_encode($main['properties'] ?? []));
    }

    /** @return array<string, mixed> */
    private function json(string $file): array
    {
        $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
