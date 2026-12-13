<?php

declare(strict_types=1);

// Erzeugt die Hintergründe als SVG: Marslandschaft (Startseite) und Sandfläche der Sektoransicht.
// Aufruf: php tools/icons/backgrounds.php
// Textur über SVG-Rauschen (feTurbulence), daher klein und beliebig skalierbar.

$dir = dirname(__DIR__, 2) . '/public/image/layout/background';

function r1(float $v): string
{
    return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
}

/** Hügelkontur als Pfad von links nach rechts, unten geschlossen. */
function ridge(int $seed, float $base, float $amp, int $points, float $width, float $bottom): string
{
    mt_srand($seed);
    $d = 'M0 ' . r1($bottom) . ' L0 ' . r1($base);
    $prev = $base;
    for ($i = 1; $i <= $points; ++$i) {
        $x = $width * $i / $points;
        $y = $base + (mt_rand(-100, 100) / 100) * $amp;
        $cx = $x - $width / $points / 2;
        $d .= ' Q' . r1($cx) . ' ' . r1(($prev + $y) / 2 - mt_rand(0, 100) / 100 * $amp * .6) . ' ' . r1($x) . ' ' . r1($y);
        $prev = $y;
    }

    return $d . ' L' . r1($width) . ' ' . r1($bottom) . ' Z';
}

// ------------------------------------------------------------- Marslandschaft
$w = 1600;
$h = 1000;
mt_srand(42);
$stars = '';
for ($i = 0; $i < 160; ++$i) {
    $stars .= sprintf('<circle cx="%s" cy="%s" r="%s" fill="#fff" opacity="%s"/>', mt_rand(0, $w), mt_rand(0, 420), r1(mt_rand(4, 16) / 10), r1(mt_rand(15, 80) / 100));
}
$rocks = '';
foreach ([[180, 930, 70], [420, 965, 40], [1260, 945, 85], [1480, 900, 50], [760, 985, 30], [990, 950, 45]] as [$x, $y, $s]) {
    $rocks .= sprintf(
        '<path d="M%1$s %2$s L%3$s %4$s L%5$s %6$s L%7$s %8$s L%9$s %10$s Z" fill="#3e170a"/><path d="M%1$s %2$s L%3$s %4$s L%5$s %6$s L%11$s %12$s Z" fill="#7a3216"/>',
        r1($x - $s), r1($y), r1($x - $s * .5), r1($y - $s * .7), r1($x + $s * .25), r1($y - $s * .85), r1($x + $s), r1($y - $s * .2), r1($x + $s * .7), r1($y + $s * .25), r1($x), r1($y - $s * .2),
    );
}
$landscape = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$w} {$h}" width="{$w}" height="{$h}" preserveAspectRatio="xMidYMid slice">
<defs>
<linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0d0504"/><stop offset=".3" stop-color="#2c0f07"/><stop offset=".5" stop-color="#8a3816"/><stop offset=".62" stop-color="#d2703a"/><stop offset=".7" stop-color="#f0a06a"/></linearGradient>
<radialGradient id="sun"><stop offset="0" stop-color="#ffffff"/><stop offset=".12" stop-color="#e6f4ff"/><stop offset=".3" stop-color="#9fd0ff" stop-opacity=".55"/><stop offset="1" stop-color="#6cb8ff" stop-opacity="0"/></radialGradient>
<linearGradient id="far" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#9c4a24"/><stop offset="1" stop-color="#6e2c13"/></linearGradient>
<linearGradient id="mid" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8f3d18"/><stop offset="1" stop-color="#4a1a09"/></linearGradient>
<linearGradient id="near" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#c4683a"/><stop offset=".5" stop-color="#8f4020"/><stop offset="1" stop-color="#3e170a"/></linearGradient>
<linearGradient id="haze" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e5925c" stop-opacity="0"/><stop offset=".5" stop-color="#e5925c" stop-opacity=".45"/><stop offset="1" stop-color="#e5925c" stop-opacity="0"/></linearGradient>
<filter id="grain" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".9" numOctaves="2" seed="4"/><feColorMatrix values="0 0 0 0 .2  0 0 0 0 .08  0 0 0 0 .03  0 0 0 .55 0"/><feComposite in2="SourceGraphic" operator="in"/></filter>
<filter id="soft"><feGaussianBlur stdDeviation="6"/></filter>
</defs>
<rect width="{$w}" height="{$h}" fill="url(#sky)"/>
{$stars}
<circle cx="760" cy="585" r="190" fill="url(#sun)"/>
<circle cx="760" cy="585" r="14" fill="#ffffff"/>
<ellipse cx="320" cy="170" rx="26" ry="18" fill="#9c877b" transform="rotate(-20 320 170)"/><circle cx="312" cy="166" r="5" fill="#6b5a50"/><circle cx="330" cy="176" r="3.5" fill="#6b5a50"/>
<circle cx="1380" cy="110" r="7" fill="#b5a094"/>
<path d="M0 640 Q250 600 520 560 Q700 540 860 600 Q1000 640 1200 620 Q1420 600 1600 640 L1600 1000 L0 1000Z" fill="url(#far)" opacity=".8"/>
<rect y="520" width="{$w}" height="200" fill="url(#haze)"/>
SVG;
$landscape .= '<path d="' . ridge(7, 720, 28, 9, $w, $h) . '" fill="url(#mid)"/>';
$landscape .= '<ellipse cx="420" cy="735" rx="120" ry="16" fill="#3e170a" opacity=".55"/><path d="M300 735 A120 16 0 0 0 540 735" fill="none" stroke="#c4683a" stroke-width="3" opacity=".6"/>';
$landscape .= '<ellipse cx="1320" cy="760" rx="80" ry="11" fill="#3e170a" opacity=".5"/><path d="M1240 760 A80 11 0 0 0 1400 760" fill="none" stroke="#c4683a" stroke-width="2.5" opacity=".55"/>';
$landscape .= '<path d="' . ridge(19, 840, 40, 6, $w, $h) . '" fill="url(#near)"/>';
mt_srand(9);
for ($i = 0; $i < 14; ++$i) {
    $y = 860 + $i * 10;
    $landscape .= sprintf('<path d="M%s %s q120 -14 240 0 t240 0 t240 0" fill="none" stroke="#e0905c" stroke-width="2" opacity=".18"/>', mt_rand(-200, 1200), $y);
}
$landscape .= $rocks;
$landscape .= '<rect width="' . $w . '" height="' . $h . '" filter="url(#grain)" opacity=".5"/>';
$landscape .= "\n</svg>\n";
file_put_contents("{$dir}/mars.svg", $landscape);

// --------------------------------------------- Sektor-Plateau (isometrisch)
// Raster 5 × 5 (Spalte/Zeile 0–4) mit Abstand A; Bildschirm: X = 300 + (s − z)·A, Y = 90 + (s + z)·A/2.
// Muss zu den Feldpositionen in public/css/app.css (.field-1 … .field-13) passen.
$A = 60;
$P = static fn (float $col, float $row): array => [300 + ($col - $row) * $A, 90 + ($col + $row) * $A / 2];
$pt = static fn (array $p): string => r1($p[0]) . ',' . r1($p[1]);
[$top, $right, $bottom, $left] = [$P(-.5, -.5), $P(4.5, -.5), $P(4.5, 4.5), $P(-.5, 4.5)];
$diamond = $pt($top) . ' ' . $pt($right) . ' ' . $pt($bottom) . ' ' . $pt($left);
$depth = 22;
$sideLeft = $pt($left) . ' ' . $pt($bottom) . ' ' . r1($bottom[0]) . ',' . r1($bottom[1] + $depth) . ' ' . r1($left[0]) . ',' . r1($left[1] + $depth);
$sideRight = $pt($bottom) . ' ' . $pt($right) . ' ' . r1($right[0]) . ',' . r1($right[1] + $depth) . ' ' . r1($bottom[0]) . ',' . r1($bottom[1] + $depth);

// Wege: äußerer Ring, Mittelkreuz und Diagonalen zu den inneren Feldern
$roads = '';
foreach ([[[0, 0], [4, 0]], [[4, 0], [4, 4]], [[4, 4], [0, 4]], [[0, 4], [0, 0]], [[2, 0], [2, 4]], [[0, 2], [4, 2]], [[1, 1], [3, 3]], [[3, 1], [1, 3]]] as [$p1, $p2]) {
    [$x1, $y1] = $P(...$p1);
    [$x2, $y2] = $P(...$p2);
    $roads .= sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s"/>', r1($x1), r1($y1), r1($x2), r1($y2));
}
mt_srand(77);
$ripples = '';
for ($i = 0; $i < 34; ++$i) {
    $y = 40 + $i * 10 + mt_rand(-3, 3);
    $ripples .= sprintf('<path d="M-40 %s q40 -6 80 0 t80 0 t80 0 t80 0 t80 0 t80 0 t80 0 t80 0" fill="none" stroke="%s" stroke-width="%s" opacity="%s"/>', $y, $i % 2 ? '#c49b6c' : '#fff3df', $i % 2 ? '1.8' : '1.2', $i % 2 ? '.35' : '.4');
}
$pebbles = '';
for ($i = 0; $i < 70; ++$i) {
    $c = mt_rand(-40, 440) / 100;
    $r = mt_rand(-40, 440) / 100;
    [$px, $py] = $P($c, $r);
    $pebbles .= sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s" opacity=".55"/>', r1($px), r1($py), r1(mt_rand(10, 30) / 10), r1(mt_rand(5, 15) / 10), mt_rand(0, 2) ? '#9a5a32' : '#6e3418');
}
$rocks = '';
foreach ([[-.3, 1.0, 9], [4.3, 1.4, 7], [1.5, 4.35, 8], [3.4, -.25, 6], [-.25, 3.4, 6]] as [$c, $r, $sz]) {
    [$rx, $ry] = $P($c, $r);
    $rocks .= sprintf('<path d="M%1$s %2$s l%3$s %4$s l%5$s %6$s l%7$s %8$s l%9$s %10$sZ" fill="#5e2410"/><path d="M%1$s %2$s l%3$s %4$s l%5$s %6$s Z" fill="#a8502a"/>', r1($rx - $sz), r1($ry), r1($sz * .6), r1(-$sz * .8), r1($sz * .9), r1($sz * .2), r1($sz * .5), r1($sz * .6), r1(-$sz * .9), r1($sz * .4));
}
[$crX, $crY] = $P(3.5, 1.9);
$area = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 420" width="600" height="420">
<defs>
<radialGradient id="sand" cx=".5" cy=".5" r=".6"><stop offset="0" stop-color="#f0dcb8"/><stop offset=".7" stop-color="#e2c398"/><stop offset="1" stop-color="#cfa676"/></radialGradient>
<linearGradient id="sideL" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#a8502a"/><stop offset="1" stop-color="#5e2410"/></linearGradient>
<linearGradient id="sideR" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7a3216"/><stop offset="1" stop-color="#3e170a"/></linearGradient>
<clipPath id="top"><polygon points="{$diamond}"/></clipPath>
<filter id="noise" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".8" numOctaves="3" seed="11"/><feColorMatrix values="0 0 0 0 .55  0 0 0 0 .36  0 0 0 0 .2  0 0 0 .7 -.05"/><feComposite in2="SourceGraphic" operator="in"/></filter>
<filter id="glow" x="-10%" y="-10%" width="120%" height="120%"><feGaussianBlur stdDeviation="6"/></filter>
</defs>
<polygon points="{$diamond}" fill="#000" opacity=".45" filter="url(#glow)" transform="translate(0 18)"/>
<polygon points="{$sideLeft}" fill="url(#sideL)"/>
<polygon points="{$sideRight}" fill="url(#sideR)"/>
<path d="M{$pt($left)} L{$pt($bottom)} L{$pt($right)}" fill="none" stroke="#c4703f" stroke-width="1.2" transform="translate(0 9)" opacity=".7"/>
<g clip-path="url(#top)">
<polygon points="{$diamond}" fill="url(#sand)"/>
<g transform="rotate(-27 300 210)">{$ripples}</g>
<g stroke="#b88a5a" stroke-width="9" stroke-linecap="round" opacity=".35">{$roads}</g>
<g stroke="#fff3df" stroke-width="1.2" stroke-dasharray="6 7" opacity=".45">{$roads}</g>
{$pebbles}
<ellipse cx="{$crX}" cy="{$crY}" rx="30" ry="13" fill="#c9a06e" opacity=".55"/><path d="M{$crX} {$crY} m-30 0 a30 13 0 0 0 60 0" fill="none" stroke="#fff3df" stroke-width="2" opacity=".6"/>
<polygon points="{$diamond}" filter="url(#noise)" opacity=".4"/>
</g>
<polygon points="{$diamond}" fill="none" stroke="#fff3df" stroke-width="1.5" opacity=".5"/>
{$rocks}
</svg>

SVG;
file_put_contents("{$dir}/area.svg", $area);

foreach (['mars.svg', 'area.svg'] as $f) {
    if (simplexml_load_string((string) file_get_contents("{$dir}/{$f}")) === false) {
        fwrite(STDERR, "Ungültiges SVG: {$f}\n");
        exit(1);
    }
}
echo "2 Hintergründe geschrieben.\n";
