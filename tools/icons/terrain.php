<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

// Erzeugt die Geländekacheln der Karte (Draufsicht, 64 × 64) in public/image/map/.
// Aufruf: php tools/icons/terrain.php

$dir = dirname(__DIR__, 2) . '/public/image/map';
if (!is_dir($dir)) {
    mkdir($dir, 0o775, true);
}

/** @param array{float, float, float} $rgb Farbe des Rauschens */
function tile(string $base, string $body, int $seed, array $rgb = [.55, .36, .2]): string
{
    [$r, $g, $b] = $rgb;

    return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="64" height="64" preserveAspectRatio="none">
<defs>
<filter id="n" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".9" numOctaves="3" seed="{$seed}"/><feColorMatrix values="0 0 0 0 {$r}  0 0 0 0 {$g}  0 0 0 0 {$b}  0 0 0 .7 -.05"/><feComposite in2="SourceGraphic" operator="in"/></filter>
<filter id="b"><feGaussianBlur stdDeviation="1.4"/></filter>
</defs>
<rect width="64" height="64" fill="{$base}"/>
{$body}
<rect width="64" height="64" filter="url(#n)" opacity=".45"/>
</svg>

SVG;
}

function pebbles(int $seed, int $count, string $a = '#7a3216', string $b = '#e8a070'): string
{
    mt_srand($seed);
    $o = '';
    for ($i = 0; $i < $count; ++$i) {
        $o .= sprintf('<ellipse cx="%d" cy="%d" rx="%s" ry="%s" fill="%s" opacity=".6"/>', mt_rand(2, 62), mt_rand(2, 62), mt_rand(5, 18) / 10, mt_rand(4, 12) / 10, mt_rand(0, 1) ? $a : $b);
    }

    return $o;
}

$tiles = [];
$tiles['ebene'] = tile('#b8602f', pebbles(1, 26), 3);
$tiles['duenen'] = tile('#c9733c', '<g fill="none" stroke-linecap="round">'
    . '<path d="M-4 14 Q16 6 34 14 T70 12" stroke="#f0b07a" stroke-width="3"/><path d="M-4 17 Q16 9 34 17 T70 15" stroke="#8a3d1c" stroke-width="2" opacity=".6"/>'
    . '<path d="M-4 34 Q18 26 36 34 T70 32" stroke="#f0b07a" stroke-width="3"/><path d="M-4 37 Q18 29 36 37 T70 35" stroke="#8a3d1c" stroke-width="2" opacity=".6"/>'
    . '<path d="M-4 54 Q16 46 34 54 T70 52" stroke="#f0b07a" stroke-width="3"/><path d="M-4 57 Q16 49 34 57 T70 55" stroke="#8a3d1c" stroke-width="2" opacity=".6"/></g>', 5);
$tiles['krater'] = tile('#b05a2c', pebbles(2, 12)
    . '<circle cx="32" cy="32" r="21" fill="#e0905a"/><circle cx="33" cy="33" r="17" fill="#5e2410"/>'
    . '<circle cx="35" cy="35" r="15" fill="#8a3d1c"/><circle cx="36" cy="37" r="5" fill="#c4703f"/>'
    . '<path d="M14 26 A20 20 0 0 1 40 12" stroke="#ffd0a8" stroke-width="2.4" fill="none" opacity=".8"/>'
    . '<circle cx="12" cy="52" r="5" fill="#e0905a"/><circle cx="12.5" cy="52.5" r="3.6" fill="#6e2c13"/>', 7);
$tiles['gebirge'] = tile('#9a4a24', pebbles(3, 10)
    . '<path d="M2 50 L16 22 L24 34 L36 10 L50 36 L56 28 L64 44 V64 H2Z" fill="#6e2c13"/>'
    . '<path d="M16 22 L24 34 L18 40 Z M36 10 L50 36 L40 34 Z M56 28 L64 44 L58 42Z" fill="#3e170a" opacity=".6"/>'
    . '<path d="M16 22 L12 32 M36 10 L30 24 M56 28 L52 36" stroke="#e8a070" stroke-width="2" opacity=".7"/>'
    . '<path d="M0 60 L10 48 L20 58 L30 50 L42 60 L54 52 L64 60 V64 H0Z" fill="#5e2410"/>', 9);
$tiles['vulkan'] = tile('#a8502a', '<ellipse cx="32" cy="34" rx="30" ry="28" fill="#8a3d1c"/><ellipse cx="32" cy="33" rx="22" ry="20" fill="#b5602f"/>'
    . '<ellipse cx="32" cy="32" rx="13" ry="11" fill="#7a3216"/><ellipse cx="32" cy="31" rx="9" ry="7" fill="#4a1a09"/><ellipse cx="32" cy="31" rx="5" ry="3.6" fill="#ff7a3d" opacity=".55" filter="url(#b)"/>'
    . '<path d="M10 20 Q20 10 32 9" stroke="#ffd0a8" stroke-width="2.4" fill="none" opacity=".7"/>'
    . '<g stroke="#6e2c13" stroke-width="1.6" opacity=".7"><path d="M32 52 L32 62"/><path d="M14 46 L6 54"/><path d="M50 46 L58 54"/></g>', 11);
$tiles['canyon'] = tile('#b05a2c', '<path d="M0 18 Q20 22 32 18 T64 20 V46 Q44 42 32 46 T0 44Z" fill="#3e170a"/>'
    . '<path d="M0 18 Q20 22 32 18 T64 20 V25 Q44 28 32 24 T0 23Z" fill="#e0905a"/>'
    . '<path d="M0 38 Q18 34 32 38 T64 36 V46 Q44 42 32 46 T0 44Z" fill="#6e2c13"/>'
    . '<path d="M0 32 Q16 28 32 32 T64 30" stroke="#8a3d1c" stroke-width="2" fill="none"/>' . pebbles(4, 8), 13);
$tiles['polar'] = tile('#e9eef2', '<path d="M0 0 H64 V64 H0Z" fill="#dfe8ee"/>'
    . '<path d="M0 44 Q20 38 34 46 T64 42 V64 H0Z" fill="#c4703f" opacity=".55"/>'
    . '<g stroke="#9cc6e0" stroke-width="1.6" fill="none"><path d="M6 10 L20 18 L18 30"/><path d="M40 6 L34 20 L48 28 L60 22"/><path d="M26 34 L40 36"/></g>'
    . '<path d="M8 6 Q20 2 30 8" stroke="#ffffff" stroke-width="3" fill="none" opacity=".9"/>', 15, [.75, .8, .85]);

foreach ($tiles as $name => $svg) {
    if (simplexml_load_string($svg) === false) {
        fwrite(STDERR, "Ungültiges SVG: {$name}\n");
        exit(1);
    }
    file_put_contents($dir . '/' . \MarsBattle\Game\Catalog::imageName('terrain', $name) . '.svg', $svg);
}
echo count($tiles), " Geländekacheln geschrieben.\n";
