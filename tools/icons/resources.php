<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

// Erzeugt die 2,5D-Rohstoffsymbole in public/image/resources/.
// Aufruf: php tools/icons/resources.php [zielordner]
// Die Symbole füllen das Bild fast vollständig aus, damit sie auch mit 16 px lesbar bleiben.

require __DIR__ . '/iso_lib.php';

const R_GOLD = ['#ffe08a', '#e8b23a', '#a8731a'];
const R_STEEL = ['#f1f3f6', '#aeb6bf', '#6b7480'];
const R_YELLOW = ['#ffe07a', '#e8b23a', '#a87a14'];

$icons = [];

$icons['geld'] = static function (Scene $s): void {
    // Zwei Münzstapel (Mars-Credits)
    $coin = static function (Scene $s, float $x, float $y, float $z): void {
        $s->cyl($x, $y, $z, 2.6, .75, R_GOLD);
        [$cx, $cy, $rx, $ry] = $s->ell($x, $y, $z + .75, 2.6);
        $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="#b8821f" stroke-width="1.1"/>', n($cx), n($cy), n($rx * .72), n($ry * .72)));
    };
    $s->ellipse(1.4, -.6, 0, 4.6, '#000', ' opacity=".35" filter="url(#bl)"');
    foreach ([0, .78, 1.56, 2.34, 3.12, 3.9] as $z) {
        $coin($s, -1.6, -2.4, $z);
    }
    foreach ([0, .78, 1.56] as $z) {
        $coin($s, 2.2, 1.4, $z);
    }
    [$cx, $cy] = P(-1.6, -2.4, 4.68);
    $s->add(sprintf('<text x="%s" y="%s" text-anchor="middle" font-family="Arial, sans-serif" font-weight="700" font-size="13" fill="#a8731a" transform="translate(%s %s) scale(1 .5) translate(%s %s)">M</text>', n($cx), n($cy + 4.5), n($cx), n($cy), n(-$cx), n(-$cy)));
    // Stehende Münze vorne
    $face = $s->rad([[0, '#fff4c2'], [.5, '#ffd166'], [1, '#c48a1e']], .35, .3, .8);
    [$fx, $fy] = P(-.4, 3.6, 2.6);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="11" ry="14" fill="#a8731a" transform="translate(2.2 .6)"/>', n($fx), n($fy)));
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="11" ry="14" fill="%s" stroke="#8a5e14" stroke-width=".8"/>', n($fx), n($fy), $face));
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="7.6" ry="10" fill="none" stroke="#c48a1e" stroke-width="1.2"/>', n($fx), n($fy)));
    $s->add(sprintf('<text x="%s" y="%s" text-anchor="middle" font-family="Arial, sans-serif" font-weight="700" font-size="14" fill="#a8731a">M</text>', n($fx), n($fy + 5)));
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="2.4" ry="5" fill="#fff" opacity=".55" transform="rotate(20 %s %s)"/>', n($fx - 5), n($fy - 4), n($fx - 5), n($fy - 4)));
};

$icons['stahl'] = static function (Scene $s): void {
    // Barren-Pyramide
    $ingot = static function (Scene $s, float $x, float $y, float $z): void {
        $w = 8.8;
        $d = 3.0;
        $h = 2.3;
        $in = .6;
        $s->face([[$x + $w, $y, $z], [$x + $w, $y + $d, $z], [$x + $w - $in, $y + $d - $in, $z + $h], [$x + $w - $in, $y + $in, $z + $h]], R_STEEL[2]);
        $s->face([[$x, $y + $d, $z], [$x + $w, $y + $d, $z], [$x + $w - $in, $y + $d - $in, $z + $h], [$x + $in, $y + $d - $in, $z + $h]], R_STEEL[1]);
        $s->face([[$x + $in, $y + $in, $z + $h], [$x + $w - $in, $y + $in, $z + $h], [$x + $w - $in, $y + $d - $in, $z + $h], [$x + $in, $y + $d - $in, $z + $h]], R_STEEL[0], false);
        $s->line([$x + $in, $y + $d - $in, $z + $h], [$x + $w - $in, $y + $d - $in, $z + $h], '#ffffff', .8, ' stroke-opacity=".7"');
    };
    $s->shadowBox(-4.6, -4.6, 9.2, 9.2, 1.2);
    $ingot($s, -4.4, -4.5, 0);
    $ingot($s, -4.4, -1.5, 0);
    $ingot($s, -4.4, 1.5, 0);
    $ingot($s, -4.4, -3.0, 2.3);
    $ingot($s, -4.4, 0, 2.3);
    $ingot($s, -4.4, -1.5, 4.6);
    [$hx, $hy] = P(-1.4, 0, 6.9);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="9" ry="3" fill="#fff" opacity=".5" filter="url(#gl)"/>', n($hx), n($hy)));
};

$icons['wasser'] = static function (Scene $s): void {
    $s->add('<ellipse cx="66" cy="117" rx="30" ry="7" fill="#000" opacity=".35" filter="url(#bl)"/>');
    $s->add('<ellipse cx="64" cy="116" rx="40" ry="9" fill="none" stroke="#7fd3f5" stroke-width="1.6" opacity=".55"/>');
    $s->add('<ellipse cx="64" cy="116" rx="54" ry="12" fill="none" stroke="#7fd3f5" stroke-width="1" opacity=".3"/>');
    $body = $s->rad([[0, '#e6faff'], [.35, '#7fd3f5'], [.75, '#2b8bc9'], [1, '#174f80']], .38, .6, .7);
    $s->add('<path d="M64,6 C64,6 28,50 28,80 A36,36 0 0 0 100,80 C100,50 64,6 64,6 Z" fill="' . $body . '" stroke="#0f3a5e" stroke-width="1.4"/>');
    $s->add('<path d="M42,88 Q39,64 55,42" fill="none" stroke="#ffffff" stroke-width="6" stroke-linecap="round" opacity=".75"/>');
    $s->add('<circle cx="45" cy="100" r="3.6" fill="#ffffff" opacity=".8"/>');
    $s->add('<path d="M92,88 A30,30 0 0 1 66,112" fill="none" stroke="#0f3a5e" stroke-width="3.4" stroke-linecap="round" opacity=".35"/>');
};

$icons['uran'] = static function (Scene $s): void {
    $s->ellipse(.8, -.2, 0, 4.4, '#a8ff60', ' opacity=".35" filter="url(#bl)"');
    $s->cyl(0, 0, 0, 3.9, 8.2, R_YELLOW, '#2a221e');
    foreach ([1.2, 6.4] as $z) {
        $s->cyl(0, 0, $z, 3.95, .55, ['#5d534e', '#3f3733', '#2a2420']);
    }
    // Leuchtende Füllung
    [$cx, $cy, $rx, $ry] = $s->ell(0, 0, 8.2, 3.9);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="#a8ff60" opacity=".8" filter="url(#gl)"/><ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="#d6ff9a"/>', n($cx), n($cy), n($rx * .8), n($ry * .8), n($cx), n($cy), n($rx * .7), n($ry * .7)));
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="#e8b23a" stroke-width="2.4"/>', n($cx), n($cy), n($rx * .88), n($ry * .88)));
    [$tx, $ty] = P(2.0, 2.0, 3.9);
    $s->trefoil($tx - 3, $ty, 12);
    $s->add(sprintf('<rect x="%s" y="%s" width="5" height="34" rx="2.5" fill="#ffffff" opacity=".4"/>', n($cx - $rx * .62), n($cy + 4)));
};

$icons['energie'] = static function (Scene $s): void {
    $bolt = [[74, 4], [30, 70], [58, 70], [44, 124], [98, 50], [68, 50], [86, 4]];
    $s->polyS(array_map(static fn (array $p): array => [$p[0] + 6, $p[1] + 3], $bolt), '#8a5a00', ' opacity=".9"');
    $s->polyS($bolt, '#ffd166', ' opacity=".6" filter="url(#gl)"');
    $g = $s->lin([[0, '#fff8d6'], [.45, '#ffd166'], [1, '#e8941a']], true);
    $s->polyS($bolt, $g, ' stroke="#8a5a00" stroke-width="1.6" stroke-linejoin="round"');
    $s->polyS([[72, 10], [40, 62], [50, 62], [78, 14]], '#ffffff', ' opacity=".55"');
};

$icons['zeit'] = static function (Scene $s): void {
    // Stoppuhr
    $s->add('<rect x="56" y="6" width="16" height="10" rx="3" fill="#a9a09b" stroke="#3b322d" stroke-width="1.2"/>');
    $s->add('<rect x="60" y="14" width="8" height="8" fill="#6f6661"/>');
    $s->add('<rect x="92" y="18" width="12" height="8" rx="2" fill="#a9a09b" stroke="#3b322d" stroke-width="1.2" transform="rotate(40 98 22)"/>');
    $s->add('<circle cx="68" cy="72" r="50" fill="#3b322d"/>');
    $rim = $s->lin([[0, '#f2ece8'], [.5, '#a9a09b'], [1, '#5d534e']], true);
    $s->add('<circle cx="64" cy="70" r="50" fill="' . $rim . '" stroke="#2a221e" stroke-width="1.2"/>');
    $face = $s->rad([[0, '#ffffff'], [.7, '#f4ebe5'], [1, '#c9bdb5']], .4, .35, .7);
    $s->add('<circle cx="64" cy="70" r="40" fill="' . $face . '" stroke="#6f6661" stroke-width="1"/>');
    for ($i = 0; $i < 12; ++$i) {
        $a = deg2rad($i * 30);
        $r1 = $i % 3 === 0 ? 30 : 34;
        $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#3b322d" stroke-width="%s" stroke-linecap="round"/>', n(64 + sin($a) * $r1), n(70 - cos($a) * $r1), n(64 + sin($a) * 37), n(70 - cos($a) * 37), $i % 3 === 0 ? '3' : '1.6'));
    }
    $s->add('<path d="M64,70 L64,42 A28,28 0 0 1 88,56 Z" fill="#ff7a3d" opacity=".35"/>');
    $s->add('<line x1="64" y1="70" x2="64" y2="40" stroke="#2a221e" stroke-width="4" stroke-linecap="round"/>');
    $s->add('<line x1="64" y1="70" x2="86" y2="57" stroke="#ff5d5d" stroke-width="3" stroke-linecap="round"/>');
    $s->add('<circle cx="64" cy="70" r="5" fill="#2a221e"/><circle cx="64" cy="70" r="2" fill="#ff5d5d"/>');
    $s->add('<path d="M30,52 A40,40 0 0 1 56,32" fill="none" stroke="#ffffff" stroke-width="5" stroke-linecap="round" opacity=".7"/>');
};

$target = $argv[1] ?? dirname(__DIR__, 2) . '/public/image/resources';
foreach ($icons as $name => $draw) {
    $s = new Scene();
    $draw($s);
    $svg = $s->svg();
    if (simplexml_load_string($svg) === false) {
        fwrite(STDERR, "Ungültiges SVG: {$name}\n");
        exit(1);
    }
    file_put_contents($target . '/' . \MarsBattle\Game\Catalog::imageName('resources', $name) . '.svg', $svg);
}
echo count($icons), " Icons geschrieben.\n";
