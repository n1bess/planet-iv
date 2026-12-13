<?php

declare(strict_types=1);

/**
 * Bereitet das vom CycloneDX-Plugin erzeugte SBOM für das Repository auf (Aufruf über "composer sbom").
 *
 * - Entwicklungswerkzeuge bekommen scope "excluded": Sie stecken nicht im ausgelieferten Spiel
 *   (Produktivinstallation mit "composer install --no-dev").
 * - Die Git-Referenzen der Hauptkomponente fallen weg: Sie wären im eingecheckten SBOM immer
 *   einen Commit alt. Welcher Stand beschrieben ist, sagt der Commit, der die Datei enthält.
 * - Der Anbieter der Hauptkomponente wird ergänzt (NTIA-Mindestangabe „Supplier“).
 *
 * Aufruf: php tools/sbom/finalize.php sbom/planet-iv.cdx.json
 */

$file = $argv[1] ?? '';
if ($file === '' || !is_file($file)) {
    fwrite(STDERR, "Aufruf: php tools/sbom/finalize.php <sbom.cdx.json>\n");
    exit(1);
}

$bom = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
if (!is_array($bom) || ($bom['bomFormat'] ?? '') !== 'CycloneDX') {
    fwrite(STDERR, "$file ist kein CycloneDX-SBOM im JSON-Format.\n");
    exit(1);
}

/** @param list<array{name: string, value: string}> $properties */
$isDev = static function (array $properties): bool {
    foreach ($properties as $property) {
        if ($property['name'] === 'cdx:composer:package:isDevRequirement' && $property['value'] === 'true') {
            return true;
        }
    }

    return false;
};

foreach ($bom['components'] ?? [] as $i => $component) {
    $bom['components'][$i]['scope'] = $isDev($component['properties'] ?? []) ? 'excluded' : 'required';
}

$main = &$bom['metadata']['component'];
$main['supplier'] = ['name' => 'Planet IV', 'url' => ['https://planetiv.de']];
$main['properties'] = array_values(array_filter(
    $main['properties'] ?? [],
    static fn(array $property): bool => !in_array($property['name'], [
        'cdx:composer:package:distReference',
        'cdx:composer:package:sourceReference',
    ], true),
));
unset($main);

file_put_contents($file, json_encode($bom, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n");
echo "SBOM aufbereitet: $file\n";
