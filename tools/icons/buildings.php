<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

// Erzeugt die 2,5D-Gebäudeicons (isometrisch) in public/image/buildings/.
// Aufruf: php tools/icons/buildings.php [zielordner] [nur-dieser-typ]

require __DIR__ . '/iso_lib.php';

const HAB = ['#f6efe9', '#d9cabf', '#a9958a'];
const STEEL = ['#bdb0a8', '#93857d', '#6b5e57'];
const DARK = ['#74675f', '#544943', '#3b322d'];
const CONC = ['#d3c5b9', '#a89a8f', '#827469'];
const DCONC = ['#968880', '#73665e', '#564a43'];
const RUST = ['#d27a46', '#a3562e', '#783a1c'];
const MIL = ['#d4c29e', '#ad9c7e', '#86765e'];
const ICE = ['#e6f8ff', '#8fd2ef', '#3c88b6'];
const ICEB = ['#f7fdff', '#c4e8f8', '#8ec5df'];
const YEL = ['#ffd166', '#e0a92f', '#ad7d16'];
const CRATE = ['#e0a85c', '#b5803c', '#8a5e27'];
const OLIVE = ['#9ba574', '#757f53', '#565f3c'];
const ORANGE = ['#ffa066', '#e5763b', '#b5541f'];
const WHITE = ['#ffffff', '#e6dfda', '#b3a69e'];
const SERVER = ['#4a4763', '#2f2d40', '#201e2d'];
const REDW = ['#ff7a6b', '#d94f43', '#a3362d'];
const INGOT = ['#efe6e0', '#c0b3ab', '#8f827a'];
const GRAVEL = ['#a88b79', '#836857', '#614b3f'];
const BLUE = ['#86c0ff', '#4f8bd9', '#2f5fa3'];

$scenes = [];

// ------------------------------------------------------------------ Verwaltung
$scenes['zentrale'] = static function (Scene $s): void {
    $s->cyl(0, 0, 0, 4.1, .35, CONC);
    [$cx, $cy, $rx, $ry] = $s->ell(0, 0, .35, 3.75);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="#ffd166" stroke-width=".7" stroke-dasharray="3 2.5" opacity=".75"/>', n($cx), n($cy), n($rx), n($ry)));
    $s->shadowEll(.3, .1, 3.2, 1.8);
    // Nebenmodul hinten rechts mit Verbindungsgang
    $s->cyl(2.6, -2.5, .35, 1.05, 1.7, HAB);
    $s->onX(3.34, -2.75, -2.25, 1.0, 1.5, '#7fd3f5');
    $m = $s->dome(2.6, -2.5, 2.05, 1.05, $s->rad([[0, '#ffffff'], [.6, '#e2d6cd'], [1, '#a9958a']], .35, .3, .85));
    $s->domeHighlight($m, .5);
    $s->line([2.6, -2.5, 3.2], [2.6, -2.5, 4.9], '#d9cabf', .8);
    $s->light(2.6, -2.5, 5.0, '#ffd166', .6);
    $s->box(1.3, -2.0, .35, 1.2, .9, 1.1, HAB);
    // Hauptkuppel
    $d = $s->dome(0, 0, .35, 3.15, $s->rad([[0, '#ffffff'], [.42, '#eee5de'], [.78, '#cbbcb1'], [1, '#9a877d']], .3, .2, .92));
    $s->domeFrame($d, '#8a7a71', .5, [.62, .84], [18, 42, 66, 90, 114, 138, 162]);
    $s->domeBand($d, .24, .42, $s->lin([[0, '#c8f1ff'], [.45, '#5ab9e5'], [1, '#1c5a85']], true));
    $s->domeFrame($d, '#2c4a63', .5, [], [30, 55, 80, 100, 125, 150]);
    $s->domeHighlight($d, .65);
    // Antenne
    $s->beam([0, 0, 3.8], [0, 0, 7.0], .8, '#d9cabf');
    $s->line([-.5, 0, 6.1], [.5, 0, 6.1], '#d9cabf', .7);
    $s->line([-.35, 0, 6.6], [.35, 0, 6.6], '#d9cabf', .6);
    $s->light(0, 0, 7.1, '#ff5d5d', .75);
    // Schleuse vorne links
    $s->box(-.85, 2.25, .35, 1.7, 2.05, 1.6, HAB);
    $s->onY(4.3, -.5, .5, .35, 1.45, '#2a1c15', ' stroke="#1b0f0a" stroke-width=".4"');
    $s->onY(4.3, -.45, .45, .35, .5, '#ffb84d', ' opacity=".35" filter="url(#gl)"');
    $s->onY(4.3, -.85, .85, 1.62, 1.78, '#ffb84d');
    $s->winX(.85, 2.7, 3.7, .95, 1.3, '#7fd3f5');
    // Leuchten am Rand
    foreach ([[3.5, 1.5], [-1.9, 3.5], [2.4, 3.1], [-3.4, -1.0]] as [$x, $y]) {
        $s->light($x, $y, .42, '#ffd166', .45);
    }
};

// ------------------------------------------------------------------ Versorgung
$scenes['schmelze'] = static function (Scene $s): void {
    $s->box(-4.1, -4.1, 0, 8.2, 8.2, .3, CONC);
    $s->shadowBox(.6, -.8, 3.2, 3.4, 2.0, .32);
    $s->shadowEll(-.9, -1.5, 1.9, 3.0);
    // Schornstein mit Warnringen
    $s->cyl(-3.0, -2.9, .3, .6, 9.2, STEEL);
    $s->cyl(-3.0, -2.9, 7.6, .62, .55, REDW);
    $s->cyl(-3.0, -2.9, 8.7, .62, .5, REDW);
    [$sx, $sy] = P(-3.0, -2.9, 9.6);
    foreach ([[0, -2, 3.2], [4, -6, 4.2], [9, -9, 5], [15, -11, 5.5]] as [$dx, $dy, $r]) {
        $s->puff($sx + $dx, $sy + $dy, $r, .8);
    }
    // Hochofen
    $s->tower(-.9, -1.5, .3, 1.9, 1.45, 1.05, 6.0, RUST, '#2a140b');
    foreach ([2.0, 3.6, 5.0] as $z) {
        [$cx, $cy, $rx, $ry] = $s->ell(-.9, -1.5, $z, $z < 3 ? 1.6 : ($z < 4.5 ? 1.42 : 1.2));
        $s->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="#4a2410" stroke-width=".8" opacity=".7"/>', n($cx - $rx), n($cy), n($rx), n($ry), n($cx + $rx), n($cy)));
    }
    $s->light(-.1, -.3, 1.2, '#ff8a3d', 1.0);
    $s->pipe([[-.9, -1.5, 6.3], [-.9, -1.5, 7.4], [1.8, -1.5, 7.4], [1.8, -1.5, 3.3]], 1.6, '#93857d');
    // Gießhalle
    $s->box(.6, -.8, .3, 3.3, 3.4, 2.8, STEEL);
    foreach ([[.9, 1.5], [1.8, 2.4], [2.7, 3.3]] as [$a, $b]) {
        $s->winY(2.6, $a, $b, 1.3, 2.2, '#ffa64d');
    }
    foreach ([[-.5, .3], [.6, 1.4], [1.7, 2.4]] as [$a, $b]) {
        $s->winX(3.9, $a, $b, 1.3, 2.2, '#ff8a3d');
    }
    $s->box(1.2, -.4, 3.1, .7, .7, .5, DARK);
    $s->box(2.6, -.4, 3.1, .7, .7, .5, DARK);
    // Erzhalde und Förderband
    $s->beam([-2.6, 2.0, 1.2], [-1.4, -.3, 5.4], 1.4, '#544943');
    [$hx, $hy] = P(-2.9, 2.6, 0);
    $h = 2.0 * S;
    $w = 1.6 * S * R2;
    $grad = $s->lin([[0, '#c9744a'], [.45, '#a5532d'], [1, '#5e2a12']]);
    $s->add(sprintf('<path d="M%s,%s L%s,%s Q%s,%s %s,%s L%s,%s A%s,%s 0 0 1 %s,%s Z" fill="%s" stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".45"/>', n($hx - $w), n($hy), n($hx - $w * .18), n($hy - $h), n($hx), n($hy - $h * 1.12), n($hx + $w * .18), n($hy - $h), n($hx + $w), n($hy), n($w), n($w / 2), n($hx - $w), n($hy), $grad));
    mt_srand(7);
    for ($i = 0; $i < 14; ++$i) {
        $s->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s" opacity=".8"/>', n($hx + mt_rand(-70, 70) / 10), n($hy - mt_rand(5, 85) / 10), n(mt_rand(4, 9) / 10), mt_rand(0, 1) ? '#5e2a12' : '#e08a55'));
    }
    // Glühende Rinne und Barren
    $s->glowLine([[-.1, .4, .32], [-.1, 3.6, .32], [1.2, 3.6, .32]], '#ff8a3d', 1.2);
    foreach ([[2.0, 3.1, .3], [2.6, 3.1, .3], [2.3, 3.1, .58]] as [$x, $y, $z]) {
        $s->box($x, $y, $z, .5, 1.0, .28, INGOT);
    }
};

$scenes['eisbohrer'] = static function (Scene $s): void {
    $s->shadowBox(-3.6, -3.6, 4.6, 4.6, 1.2);
    $s->box(-3.6, -3.6, 0, 4.6, 4.6, .75, STEEL);
    foreach ([-2.6, -1.6, -.6, .4] as $x) {
        $s->line([$x, 1.0, .1], [$x, 1.0, .65], '#544943', .5);
    }
    $base = [[-3.3, -3.3], [.7, -3.3], [.7, .7], [-3.3, .7]];
    $top = [[-1.65, -1.65], [-.95, -1.65], [-.95, -.95], [-1.65, -.95]];
    $z0 = .75;
    $z1 = 11.6;
    $at = static function (int $i, float $f) use ($base, $top, $z0, $z1): array {
        return [$base[$i][0] + ($top[$i][0] - $base[$i][0]) * $f, $base[$i][1] + ($top[$i][1] - $base[$i][1]) * $f, $z0 + ($z1 - $z0) * $f];
    };
    // Hinteres Bein, Seitenbeine, Verstrebungen
    $s->beam($at(0, 0), $at(0, 1), 1.1);
    foreach ([1, 3] as $i) {
        $s->beam($at($i, 0), $at($i, 1), 1.1);
    }
    foreach ([.18, .36, .54, .72, .88] as $k => $f) {
        $g = [.18, .36, .54, .72, .88][$k + 1] ?? 1.0;
        foreach ([[0, 1], [0, 3]] as [$a, $b]) {
            $s->line($at($a, $f), $at($b, $f), '#8a7b72', .6);
            $s->line($at($a, $f), $at($b, $g), '#8a7b72', .45);
        }
    }
    // Bohrantrieb und Gestänge
    $s->line([-1.3, -1.3, 11.4], [-1.3, -1.3, 1.9], '#d9cabf', 1.0);
    $s->box(-1.95, -1.95, .75, 1.3, 1.3, 1.3, HAB);
    $s->winY(-.65, -1.7, -1.0, 1.2, 1.6, '#7fd3f5');
    $s->box(-1.75, -1.75, 11.6, .9, .9, .6, DARK);
    $s->light(-1.3, -1.3, 12.5, '#ff5d5d', .7);
    // Vordere Verstrebungen und vorderes Bein
    foreach ([.18, .36, .54, .72, .88] as $k => $f) {
        $g = [.18, .36, .54, .72, .88][$k + 1] ?? 1.0;
        foreach ([[2, 1], [2, 3]] as [$a, $b]) {
            $s->line($at($a, $f), $at($b, $f), '#a89a90', .6);
            $s->line($at($a, $f), $at($b, $g), '#a89a90', .45);
        }
    }
    $s->beam($at(2, 0), $at(2, 1), 1.2, '#b0a39b');
    // Eistank
    $s->pipe([[.9, -1.0, 1.1], [2.0, -1.0, 1.1], [2.0, .1, 1.1]], 1.3, '#bdb0a8');
    $s->shadowEll(2.6, 1.0, 1.4, 1.4);
    $s->cyl(2.6, 1.0, 0, 1.4, 3.4, ICE);
    foreach ([.9, 2.3] as $z) {
        $s->cyl(2.6, 1.0, $z, 1.43, .28, STEEL);
    }
    $t = $s->dome(2.6, 1.0, 3.4, 1.4, $s->rad([[0, '#ffffff'], [.6, '#bfe8fa'], [1, '#5a9cc4']], .35, .3, .85));
    $s->domeHighlight($t, .6);
    [$cx, $cy, $rx] = $s->ell(2.6, 1.0, 0, 1.4);
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#fff" stroke-width="1.2" stroke-opacity=".6" stroke-linecap="round"/>', n($cx - $rx * .55), n($cy - 2), n($cx - $rx * .55), n($cy - 3.0 * S)));
    // Eisblöcke
    foreach ([[.3, 3.0, .8, .7], [1.3, 3.5, .7, .55], [-.6, 3.7, .6, .45]] as [$x, $y, $w, $h]) {
        $s->box($x, $y, 0, $w, $w, $h, ICEB);
    }
};

$scenes['reaktor'] = static function (Scene $s): void {
    $s->cyl(0, 0, 0, 4.2, .3, CONC);
    $s->shadowEll(-1.3, -1.4, 2.5, 3.5);
    // Kühlturm mit Dampf und Tscherenkow-Leuchten
    $glow = $s->rad([[0, '#d6fffb'], [.5, '#4fe3d6'], [1, '#0b3f44']], .5, .5, .6);
    $s->tower(-1.3, -1.4, .3, 2.6, 1.75, 1.95, 7.8, CONC, $glow);
    foreach ([1.3, 2.6] as $z) {
        [$cx, $cy, $rx, $ry] = $s->ell(-1.3, -1.4, $z, $z < 2 ? 2.38 : 2.15);
        $s->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="#6f625a" stroke-width=".6" opacity=".6"/>', n($cx - $rx), n($cy), n($rx), n($ry), n($cx + $rx), n($cy)));
    }
    [$tx, $ty] = P(-1.3, -1.4, 8.1);
    foreach ([[0, -3, 6], [-5, -8, 5.5], [4, -10, 6.5], [-1, -16, 6], [6, -18, 5]] as [$dx, $dy, $r]) {
        $s->puff($tx + $dx, $ty + $dy, $r, .9);
    }
    // Turbinenhalle
    $s->box(-3.5, 1.2, .3, 2.7, 2.3, 1.8, STEEL);
    foreach ([[-3.2, -2.6], [-2.4, -1.8], [-1.6, -1.0]] as [$a, $b]) {
        $s->winY(3.5, $a, $b, 1.0, 1.6, '#7fd3f5');
    }
    $s->onX(-.8, 1.8, 2.8, .3, 1.4, '#3b322d', ' stroke="#1b0f0a" stroke-width=".4"');
    // Leitungen zum Reaktor
    $s->pipe([[.6, 1.7, 1.0], [-.8, 1.7, 1.0]], 1.4, '#a9958a');
    $s->pipe([[.6, 2.4, .8], [-.8, 2.4, .8]], 1.1, '#d9cabf');
    // Sicherheitsbehälter
    $s->shadowEll(2.2, 1.1, 1.6, 1.6);
    $s->cyl(2.2, 1.1, .3, 1.6, 1.4, HAB);
    $d = $s->dome(2.2, 1.1, 1.7, 1.6, $s->rad([[0, '#ffffff'], [.55, '#e6dcd4'], [1, '#9f8c82']], .32, .25, .88));
    $s->domeFrame($d, '#8a7a71', .4, [.5], [40, 90, 140]);
    $s->domeHighlight($d, .6);
    [$fx, $fy] = P(2.2 + 1.6 * .7, 1.1 + 1.6 * .7, 1.0);
    $s->trefoil($fx, $fy, 2.6);
    $s->light(3.6, -.6, .4, '#ffd166', .45);
    $s->light(-3.6, .2, .4, '#ffd166', .45);
};

$scenes['uranschacht'] = static function (Scene $s): void {
    $s->box(-4.1, -4.1, 0, 8.2, 8.2, .3, GRAVEL);
    $s->shadowBox(-3.5, -3.5, 3.1, 3.1, 2.4, .32);
    // Fördermaschinenhaus hinten rechts und Seilschräge
    $s->box(.9, -4.3, .3, 1.8, 1.5, 1.5, STEEL);
    $s->winY(-2.8, 1.2, 2.3, .8, 1.3, '#ffd166');
    // Schachthalle
    $s->box(-3.5, -3.5, .3, 3.1, 3.1, 2.4, RUST);
    $s->onY(-.4, -2.7, -1.5, .3, 1.7, '#2a140b', ' stroke="#1b0f0a" stroke-width=".4"');
    $s->onY(-.4, -2.65, -1.55, .3, .7, '#a8ff60', ' opacity=".35" filter="url(#gl)"');
    $s->winX(-.4, -3.1, -2.4, 1.4, 2.0, '#ffd166');
    // Fördergerüst
    $legs = [[-2.6, -2.6], [-1.0, -2.6], [-1.0, -1.0], [-2.6, -1.0]];
    $tops = [[-2.2, -2.2], [-1.4, -2.2], [-1.4, -1.4], [-2.2, -1.4]];
    foreach ([0, 1, 3, 2] as $i) {
        $s->beam([$legs[$i][0], $legs[$i][1], 2.7], [$tops[$i][0], $tops[$i][1], 9.2], 1.0, '#6b5e57');
    }
    foreach ([4.5, 6.4, 8.1] as $z) {
        $f = ($z - 2.7) / 6.5;
        $q = array_map(static fn (array $l, array $t): array => [$l[0] + ($t[0] - $l[0]) * $f, $l[1] + ($t[1] - $l[1]) * $f, $z], $legs, $tops);
        $s->polyline([$q[0], $q[1], $q[2], $q[3], $q[0]], '#544943', .7);
    }
    $s->beam([2.0, -3.6, 1.2], [-1.6, -1.8, 9.0], 1.3, '#544943');
    // Seilscheiben
    foreach ([-2.2, -1.4] as $y) {
        $wheel = $s->circY(-1.8, $y, 9.9, 1.1);
        $s->poly($wheel, 'none', ' stroke="#3b322d" stroke-width="1.6"');
        $s->poly($wheel, 'none', ' stroke="#d9cabf" stroke-width=".7"');
        foreach ([0, 6, 12, 18] as $k) {
            $s->line([-1.8, $y, 9.9], $wheel[$k], '#d9cabf', .45);
        }
    }
    $s->line([-.7, -1.8, 9.9], [2.0, -3.4, 1.8], '#2a1c15', .5);
    // Gleise mit Erzlore
    foreach ([-.4, .8, 2.0, 3.2, 4.4] as $y) {
        $s->line([-2.8, $y, .32], [-1.2, $y, .32], '#5e4a3e', .9);
    }
    $s->line([-2.5, -.4, .38], [-2.5, 4.7, .38], '#d9cabf', .6);
    $s->line([-1.5, -.4, .38], [-1.5, 4.7, .38], '#d9cabf', .6);
    $s->ellipse(-2.0, 2.8, .4, 1.6, '#a8ff60', ' opacity=".3" filter="url(#bl)"');
    $s->box(-2.65, 2.2, .45, 1.3, 1.3, .9, DARK);
    mt_srand(11);
    for ($i = 0; $i < 9; ++$i) {
        [$ox, $oy] = P(-2.0 + mt_rand(-45, 45) / 100, 2.85 + mt_rand(-45, 45) / 100, 1.45);
        $s->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="#a8ff60" opacity=".7" filter="url(#gl)"/><circle cx="%s" cy="%s" r="%s" fill="%s"/>', n($ox), n($oy), n(2.2), n($ox), n($oy), n(mt_rand(10, 16) / 10), mt_rand(0, 1) ? '#c7ff7a' : '#7fd94a'));
    }
    // Fässer
    foreach ([[2.2, 2.6], [3.2, 1.8], [2.9, 3.0]] as [$x, $y]) {
        $s->cyl($x, $y, .3, .45, 1.05, YEL);
        $s->cyl($x, $y, .75, .46, .12, DARK);
        [$fx, $fy] = P($x + .32, $y + .32, .95);
        $s->trefoil($fx, $fy, 1.4);
    }
};

// --------------------------------------------------------------- Infrastruktur
$scenes['kaverne'] = static function (Scene $s): void {
    $layers = [[4.4, 0, 1.5, ['#c66d3e', '#a4542c', '#6f3318']], [3.6, 1.5, 2.9, ['#d17a49', '#b15e33', '#7a3a1b']], [2.6, 2.9, 4.0, ['#c66d3e', '#a4542c', '#6f3318']], [1.5, 4.0, 4.8, ['#da8656', '#b8653a', '#82401f']]];
    $s->shadowEll(-.2, -1.2, 4.2, 1.5);
    foreach ($layers as $i => [$r, $z0, $z1, $m]) {
        $rt = $layers[$i + 1][0] ?? $r * .6;
        [$ox, $oy] = [[-.2, -1.2], [.05, -1.45], [-.35, -1.6], [.1, -1.9]][$i];
        $s->tower($ox, $oy, $z0, $r, ($r + $rt) / 2 + .15, $rt + .25, $z1 - $z0, $m);
        [$cx, $cy, $rx, $ry] = $s->ell($ox, $oy, ($z0 + $z1) / 2, ($r + $rt) / 2 + .2);
        $s->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="#4a1e0c" stroke-width=".5" opacity=".5"/>', n($cx - $rx), n($cy), n($rx), n($ry), n($cx + $rx), n($cy)));
    }
    mt_srand(5);
    foreach ([[-2.8, -3.6], [1.2, -4.2], [-3.9, -.8], [2.6, -1.6]] as [$x, $y]) {
        [$px, $py] = P($x, $y, 1.0 + mt_rand(0, 15) / 10);
        $s->add(sprintf('<circle cx="%s" cy="%s" r="1.1" fill="#ffd8b0" opacity=".25"/>', n($px), n($py)));
    }
    // Portal aus Beton
    $s->box(-2.0, 2.2, 0, 3.2, 1.4, 3.0, CONC);
    $arch = [[-1.3, 3.6, 0], [-1.3, 3.6, 1.7]];
    for ($i = 1; $i < 12; ++$i) {
        $t = M_PI - $i * M_PI / 12;
        $arch[] = [-.4 + .9 * cos($t), 3.6, 1.7 + .9 * sin($t)];
    }
    $arch[] = [.5, 3.6, 1.7];
    $arch[] = [.5, 3.6, 0];
    $s->poly($arch, $s->lin([[0, '#120a07'], [.65, '#3a1d0e'], [1, '#8a4a1e']], true));
    $s->poly($arch, 'none', ' stroke="#ffb84d" stroke-width="2" stroke-opacity=".35" filter="url(#gl)"');
    $s->poly($arch, 'none', ' stroke="#93857d" stroke-width="1.1"');
    // Regale im Inneren
    $s->onY(3.6, -1.1, -.6, .1, .8, '#6b5e57');
    $s->onY(3.6, -.3, .2, .1, 1.1, '#4f8bd9', ' opacity=".8"');
    $s->onY(3.6, -1.2, .4, .05, .15, '#ffb84d', ' opacity=".7" filter="url(#gl)"');
    $s->onY(3.6, -1.9, 1.1, 2.6, 2.85, '#ffb84d');
    $s->light(-.4, 3.6, 3.15, '#ffd166', .6);
    // Vorplatz mit Fracht
    $s->box(-2.4, 3.6, 0, 3.8, 1.2, .15, CONC);
    $s->line([-2.2, 4.6, .16], [1.2, 4.6, .16], '#ffd166', .6, ' stroke-dasharray="2 1.5"');
    $s->box(1.7, 2.9, 0, .95, .95, .85, CRATE);
    $s->box(1.8, 3.0, .85, .75, .75, .6, CRATE);
    $s->line([1.7, 3.85, .45], [2.65, 3.85, .45], '#6b4a1e', .5);
    $s->cyl(-3.1, 3.9, 0, .4, .95, BLUE);
    $s->cyl(-3.0, 3.0, 0, .4, .95, BLUE);
    $s->rock(3.5, .2, .8);
    $s->rock(-4.2, 1.6, .6);
};

$scenes['raumhafen'] = static function (Scene $s): void {
    // Hangar mit Tonnendach
    $s->shadowBox(-4.4, -4.4, 3.5, 3.2, 1.5);
    $s->box(-4.4, -4.4, 0, 3.5, 3.2, .6, CONC);
    $s->vaultX(-4.4, -.9, -2.8, 1.55, .6, HAB);
    $door = [];
    for ($i = 0; $i <= 10; ++$i) {
        $t = M_PI * $i / 10;
        $door[] = [-.9, -2.8 + 1.05 * cos($t), .6 + 1.05 * sin($t)];
    }
    $s->poly($door, '#2a1c15', ' stroke="#1b0f0a" stroke-width=".4"');
    $s->poly($door, '#ffb84d', ' opacity=".18"');
    $s->light(-.9, -2.8, 2.35, '#ffd166', .5);
    // Tanks
    foreach ([[-3.4, 2.4], [-2.3, 3.4]] as [$x, $y]) {
        $s->cyl($x, $y, 0, .6, 2.0, WHITE);
        $s->cyl($x, $y, 1.2, .61, .25, BLUE);
        $t = $s->dome($x, $y, 2.0, .6, $s->rad([[0, '#ffffff'], [1, '#b3a69e']], .35, .3, .9));
    }
    // Landeplattform
    $s->shadowEll(1.4, 1.0, 3.0, .8);
    $s->cyl(1.3, 1.0, 0, 3.1, .55, CONC);
    [$cx, $cy, $rx, $ry] = $s->ell(1.3, 1.0, .55, 2.5);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="#ffd166" stroke-width="1" stroke-dasharray="4 3"/>', n($cx), n($cy), n($rx), n($ry)));
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="#ffd166" stroke-width=".6" opacity=".6"/>', n($cx), n($cy), n($rx * .55), n($ry * .55)));
    for ($i = 0; $i < 8; ++$i) {
        $a = $i * M_PI / 4;
        $s->light(1.3 + 2.85 * cos($a), 1.0 + 2.85 * sin($a), .6, '#6cb8ff', .45);
    }
    // Versorgungsturm
    $g = [[3.4, -2.6], [4.2, -2.6], [4.2, -1.8], [3.4, -1.8]];
    foreach ([0, 1, 3, 2] as $i) {
        $s->beam([$g[$i][0], $g[$i][1], 0], [$g[$i][0], $g[$i][1], 7.0], .8, '#a89a90');
    }
    foreach ([1.5, 3.0, 4.5, 6.0] as $z) {
        $s->polyline([[3.4, -2.6, $z], [4.2, -2.6, $z], [4.2, -1.8, $z], [3.4, -1.8, $z], [3.4, -2.6, $z]], '#6b5e57', .5);
    }
    $s->beam([3.4, -1.8, 5.2], [1.8, .6, 5.2], .9, '#bdb0a8');
    $s->light(3.8, -2.2, 7.2, '#ff5d5d', .6);
    // Skyhopper
    foreach ([[-.7, .1], [.7, .1], [0, .8]] as [$dx, $dy]) {
        $s->beam([1.3 + $dx * .6, 1.0 + $dy * .6, 2.2], [1.3 + $dx * 1.6, 1.0 + $dy * 1.6 + .3, .55], .7, '#d9cabf');
    }
    [$rx0, $ryb] = P(1.3, 1.0, 1.2);
    $rr = .6 * S * R2;
    $top = $ryb - 5.0 * S;
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="#3b322d"/>', n($rx0), n($ryb + 1), n($rr * .75), n($rr * .35)));
    $s->cyl(1.3, 1.0, 1.2, .6, 5.0, WHITE);
    $s->cyl(1.3, 1.0, 4.4, .61, .35, BLUE);
    $nose = $s->lin([[0, '#e6dfda'], [.3, '#ffffff'], [1, '#a89a90']]);
    $s->add(sprintf('<path d="M%s,%s Q%s,%s %s,%s Q%s,%s %s,%s A%s,%s 0 0 1 %s,%s Z" fill="%s" stroke="#1b0f0a" stroke-opacity=".35" stroke-width=".45"/>', n($rx0 - $rr), n($top), n($rx0 - $rr * .7), n($top - 7), n($rx0), n($top - 12), n($rx0 + $rr * .7), n($top - 7), n($rx0 + $rr), n($top), n($rr), n($rr / 2), n($rx0 - $rr), n($top), $nose));
    $s->add(sprintf('<circle cx="%s" cy="%s" r="2" fill="#5ab9e5" stroke="#1b0f0a" stroke-width=".5"/><circle cx="%s" cy="%s" r=".7" fill="#fff"/>', n($rx0 - 1), n($top + 5), n($rx0 - 1.6), n($top + 4.4)));
    foreach ([-1, 1] as $side) {
        $s->polyS([[$rx0 + $side * $rr, $ryb - 9], [$rx0 + $side * ($rr + 5.5), $ryb + 1], [$rx0 + $side * $rr, $ryb - 1]], $side < 0 ? '#d94f43' : '#a3362d', ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".4"');
    }
    $s->polyS([[$rx0 - .9, $ryb - 6], [$rx0 + .9, $ryb - 6], [$rx0 + .6, $ryb + 5], [$rx0 - .6, $ryb + 5]], '#ff7a6b');
};

// ---------------------------------------------------------------------- Militär
$scenes['garnison'] = static function (Scene $s): void {
    $s->cyl(0, 0, 0, 4.2, .3, CONC);
    // Wachturm hinten rechts
    $g = [[2.5, -3.6], [3.4, -3.6], [3.4, -2.7], [2.5, -2.7]];
    foreach ([0, 1, 3, 2] as $i) {
        $s->beam([$g[$i][0], $g[$i][1], .3], [$g[$i][0] + ($i === 0 || $i === 3 ? .15 : -.15), $g[$i][1] + ($i < 2 ? .15 : -.15), 5.0], .7, '#6b5e57');
    }
    $s->line([2.5, -3.6, 2.6], [3.4, -2.7, 4.2], '#544943', .45);
    $s->box(2.3, -3.8, 5.0, 1.3, 1.3, 1.0, DARK);
    $s->winY(-2.5, 2.5, 3.4, 5.5, 5.75, '#ffd166');
    $s->box(2.2, -3.9, 6.0, 1.5, 1.5, .18, MIL);
    [$lx, $ly] = P(3.0, -2.5, 5.6);
    $beam = $s->lin([[0, '#fff4c2', .55], [1, '#fff4c2', 0]]);
    $s->polyS([[$lx, $ly - 1], [$lx + 26, $ly + 4], [$lx + 20, $ly + 16]], $beam);
    $s->light(3.0, -2.5, 5.6, '#fff4c2', .6);
    // Bunker
    $s->shadowEll(-.5, -.6, 2.9, 2.2);
    $s->cyl(-.5, -.6, .3, 2.95, .85, ['#b9a888', '#94846a', '#6f6250']);
    $d = $s->dome(-.5, -.6, 1.15, 2.9, $s->rad([[0, '#efe2c6'], [.5, '#cdb994'], [1, '#7f6f55']], .3, .22, .9));
    $s->domeFrame($d, '#6f6250', .55, [.45, .75], [25, 55, 90, 125, 155]);
    $s->domeBand($d, .14, .22, '#2a2118');
    $s->domeHighlight($d, .45);
    // Flagge
    [$px, $py] = P(-.5, -.6, 4.35);
    $s->line([-.5, -.6, 4.35], [-.5, -.6, 7.6], '#e6dfda', .7);
    [$fx, $fy] = P(-.5, -.6, 7.5);
    $s->add(sprintf('<path d="M%s,%s Q%s,%s %s,%s Q%s,%s %s,%s L%s,%s Q%s,%s %s,%s Q%s,%s %s,%s Z" fill="#ff7a3d" stroke="#8a3a12" stroke-width=".4"/>', n($fx), n($fy), n($fx + 3), n($fy - 1.5), n($fx + 6), n($fy), n($fx + 9), n($fy + 1.5), n($fx + 12), n($fy), n($fx + 12), n($fy + 6), n($fx + 9), n($fy + 7.5), n($fx + 6), n($fy + 6), n($fx + 3), n($fy + 4.5), n($fx), n($fy + 6)));
    // Eingang
    $s->box(-1.3, 1.7, .3, 1.6, 2.2, 1.6, MIL);
    $s->onY(3.9, -.95, -.05, .3, 1.35, '#2a2118', ' stroke="#1b0f0a" stroke-width=".4"');
    $s->onY(3.9, -1.3, .3, 1.5, 1.68, '#ff7a3d');
    $s->light(-.5, 3.9, 1.75, '#ffd166', .45);
    // Sandsackwall
    foreach ([[1.2, 3.8], [1.9, 3.8], [2.6, 3.6], [3.2, 3.1], [3.6, 2.4], [3.8, 1.7]] as $k => [$x, $y]) {
        foreach ([.25, .6] as $z) {
            [$bx, $by] = P($x, $y, $z);
            $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="3.3" ry="1.6" fill="#c2ad86" stroke="#6f6250" stroke-width=".5"/>', n($bx + ($z > .5 ? 1.2 : 0)), n($by)));
        }
    }
};

$scenes['roverwerk'] = static function (Scene $s): void {
    $s->box(-4.2, -4.1, 0, 8.4, 8.2, .3, CONC);
    $s->shadowBox(-3.6, -3.4, 6.2, 4.6, 2.0, .32);
    // Halle
    $s->box(-3.6, -3.4, .3, 6.2, 4.6, 3.0, STEEL);
    for ($i = 0; $i < 4; ++$i) {
        $a = -3.6 + $i * 1.55;
        $b = $a + 1.55;
        $s->face([[$a, -3.4, 3.3], [$b, -3.4, 4.4], [$b, 1.2, 4.4], [$a, 1.2, 3.3]], '#c9bdb5', false);
        $s->poly([[$b, -3.4, 3.3], [$b, 1.2, 3.3], [$b, 1.2, 4.4], [$b, -3.4, 4.4]], $s->lin([[0, '#c8f1ff'], [1, '#2b6f9c']], true), ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".4"');
        $s->face([[$a, 1.2, 3.3], [$b, 1.2, 3.3], [$b, 1.2, 4.4]], STEEL[1]);
    }
    // Tor mit Lamellen und Warnrahmen
    $s->onY(1.2, -2.6, .2, .3, 2.5, '#5d524c', ' stroke="#1b0f0a" stroke-width=".4"');
    for ($z = .55; $z < 2.5; $z += .3) {
        $s->line([-2.6, 1.2, $z], [.2, 1.2, $z], '#3b322d', .45);
    }
    $s->polyline([[-2.75, 1.2, .3], [-2.75, 1.2, 2.65], [.35, 1.2, 2.65], [.35, 1.2, .3]], '#ffd166', 1.0, ' stroke-dasharray="1.6 1.2"');
    $s->onY(1.2, -3.6, 2.6, 2.8, 3.1, '#ff7a3d');
    foreach ([[-3.1, -2.2], [-1.9, -1.0], [-.7, .2]] as [$a, $b]) {
        $s->winX(2.6, $a, $b, 1.5, 2.3, '#7fd3f5');
    }
    $s->light(.8, 1.2, 2.2, '#ffd166', .5);
    // Rover vor der Halle
    $s->shadowBox(.9, 2.4, 2.2, 1.2, .8);
    $s->box(.9, 2.4, .75, 2.2, 1.2, .6, ORANGE);
    $s->box(2.2, 2.5, 1.35, .8, 1.0, .6, WHITE);
    $s->winX(3.0, 2.6, 3.4, 1.5, 1.85, '#5ab9e5');
    $s->line([1.2, 2.6, 1.35], [1.0, 2.4, 2.3], '#3b322d', .5);
    $s->light(1.0, 2.4, 2.35, '#ff5d5d', .35);
    foreach ([1.2, 2.0, 2.8] as $x) {
        $wheel = $s->circY($x, 3.62, .5, .45);
        $s->poly($wheel, '#2a221e', ' stroke="#1b0f0a" stroke-width=".4"');
        $s->poly($s->circY($x, 3.63, .5, .18), '#93857d');
    }
    // Teilepalette
    $s->box(-3.6, 2.4, .3, 1.1, 1.1, .5, CRATE);
    $s->box(-3.5, 2.5, .8, .9, .9, .4, STEEL);
};

$scenes['waffenwerk'] = static function (Scene $s): void {
    $s->box(-4.2, -4.2, 0, 8.4, 8.4, .3, DCONC);
    $s->polyline([[-4.0, 4.0, .31], [4.0, 4.0, .31], [4.0, -4.0, .31]], '#ffd166', 1.2, ' stroke-dasharray="2.5 2"');
    $s->shadowBox(-3.8, -3.8, 4.6, 4.7, 2.2, .32);
    // Bunkerhalle mit Panzerschräge
    $s->box(-3.8, -3.8, .3, 4.6, 3.6, 2.2, DARK);
    $s->onX(.8, -3.4, -1.0, .3, 1.9, '#2a221e', ' stroke="#ffd166" stroke-width=".6" stroke-dasharray="1.5 1"');
    $s->face([[.8, -.2, .3], [.8, .9, .3], [.8, -.2, 2.5]], DARK[2]);
    $s->face([[-3.8, -.2, 2.5], [.8, -.2, 2.5], [.8, .9, .3], [-3.8, .9, .3]], '#665a53');
    foreach ([-3.0, -1.8, -.6] as $x) {
        $s->line([$x, -.2, 2.45], [$x, .9, .35], '#3b322d', .5);
    }
    $s->box(-3.0, -3.2, 2.5, .8, .8, .4, STEEL);
    $s->cyl(-1.2, -2.2, 2.5, .3, .5, DARK);
    $s->light(-1.2, -2.2, 3.15, '#ff5d5d', .7);
    // Munitionskisten
    $s->box(-3.6, 1.6, .3, 1.2, .8, .6, OLIVE);
    $s->box(-3.6, 2.6, .3, 1.2, .8, .6, OLIVE);
    $s->box(-3.5, 2.0, .9, 1.0, .8, .5, OLIVE);
    $s->onY(2.4, -3.4, -2.6, .5, .7, '#ffd166');
    // Startrampe mit Rakete
    $s->shadowEll(2.4, 2.0, 1.4, 2.5);
    $s->cyl(2.3, 2.0, .3, 1.35, .55, DARK);
    $s->box(1.7, 1.4, .85, 1.2, 1.2, .7, STEEL);
    $a = [2.3, 2.0, 1.6];
    $b = [3.9, -1.6, 7.2];
    $s->beam([2.6, 2.1, 1.2], [3.2, .6, 3.6], .9, '#544943');
    $s->line($a, $b, '#2a221e', 3.0);
    [$ax, $ay] = P(...$a);
    [$bx, $by] = P(...$b);
    $dx = $bx - $ax;
    $dy = $by - $ay;
    $len = sqrt($dx * $dx + $dy * $dy);
    [$ux, $uy] = [$dx / $len, $dy / $len];
    [$nx, $ny] = [-$uy, $ux];
    $m0 = [$ax + $ux * 3 - $nx * 2.2, $ay + $uy * 3 - $ny * 2.2];
    $m1 = [$bx - $nx * 2.2, $by - $ny * 2.2];
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#1b0f0a" stroke-width="5.2" stroke-opacity=".5" stroke-linecap="round"/>', n($m0[0]), n($m0[1]), n($m1[0]), n($m1[1])));
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#e8e1dc" stroke-width="4.2" stroke-linecap="round"/>', n($m0[0]), n($m0[1]), n($m1[0]), n($m1[1])));
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#ffffff" stroke-width="1.3" stroke-linecap="round" transform="translate(-.8 -.6)"/>', n($m0[0]), n($m0[1]), n($m1[0]), n($m1[1])));
    $tip = [$m1[0] + $ux * 6, $m1[1] + $uy * 6];
    $s->polyS([[$m1[0] + $nx * 2.1, $m1[1] + $ny * 2.1], $tip, [$m1[0] - $nx * 2.1, $m1[1] - $ny * 2.1]], '#ff5d5d', ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".4"');
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#ff5d5d" stroke-width="4.3"/>', n($m0[0] + $ux * 10), n($m0[1] + $uy * 10), n($m0[0] + $ux * 12), n($m0[1] + $uy * 12)));
    foreach ([-1, 1] as $side) {
        $s->polyS([[$m0[0] + $ux * 2, $m0[1] + $uy * 2], [$m0[0] + $nx * 5 * $side - $ux * 1, $m0[1] + $ny * 5 * $side - $uy * 1], [$m0[0] + $ux * 6, $m0[1] + $uy * 6]], '#a3362d');
    }
};

// ------------------------------------------------------------------ Aufklärung
$scenes['relais'] = static function (Scene $s): void {
    $s->cyl(0, 0, 0, 4.1, .3, CONC);
    // Kontrollgebäude
    $s->shadowBox(-3.8, -3.5, 2.6, 2.3, 1.4, .32);
    $s->box(-3.8, -3.5, .3, 2.6, 2.3, 1.7, HAB);
    $s->winY(-1.2, -3.5, -2.5, 1.0, 1.55, '#4fd1c5');
    $s->winX(-1.2, -3.2, -2.2, 1.0, 1.55, '#4fd1c5');
    $s->cyl(-2.4, -2.6, 2.0, .35, .5, STEEL);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="4" ry="2.2" fill="#e6dfda" stroke="#6b5e57" stroke-width=".5" transform="rotate(-25 %s %s)"/>', ...array_map('n', [P(-2.4, -2.6, 3.1)[0], P(-2.4, -2.6, 3.1)[1], P(-2.4, -2.6, 3.1)[0], P(-2.4, -2.6, 3.1)[1]])));
    // Sockel und Mast
    $s->shadowEll(1.0, .9, 1.2, 3.5);
    $s->cyl(1.0, .9, .3, 1.15, 1.1, STEEL);
    $s->box(.6, .5, 1.4, .8, .8, 3.2, STEEL);
    // Parabolspiegel
    [$dx, $dy] = P(.4, .3, 7.4);
    $rot = 'rotate(-28 ' . n($dx) . ' ' . n($dy) . ')';
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="22.5" ry="12.5" fill="#6b5e57" transform="%s translate(1.8 2)"/>', n($dx), n($dy), $rot));
    $bowl = $s->rad([[0, '#a89a90'], [.55, '#d9d0ca'], [.9, '#f6f1ed'], [1, '#ffffff']], .55, .55, .6);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="22" ry="12" fill="%s" stroke="#6b5e57" stroke-width=".7" transform="%s"/>', n($dx), n($dy), $bowl, $rot));
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="14" ry="7.5" fill="none" stroke="#93857d" stroke-width=".4" opacity=".6" transform="%s"/>', n($dx), n($dy), $rot));
    $fx = $dx - 8;
    $fy = $dy - 12;
    foreach ([[-20, 8], [19, -10], [4, 11]] as [$ox, $oy]) {
        $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#544943" stroke-width=".7"/>', n($dx + $ox * .95), n($dy + $oy * .95), n($fx), n($fy)));
    }
    $s->add(sprintf('<circle cx="%s" cy="%s" r="1.8" fill="#3b322d"/>', n($fx), n($fy)));
    $s->add(sprintf('<circle cx="%s" cy="%s" r="3.5" fill="#4fd1c5" opacity=".55" filter="url(#gl)"/><circle cx="%s" cy="%s" r="1" fill="#d6fffb"/>', n($fx), n($fy), n($fx), n($fy)));
    // Satellit
    $sx = 101;
    $sy = 22;
    $s->add(sprintf('<g transform="rotate(-20 %s %s)"><rect x="%s" y="%s" width="12" height="5" fill="#2f5fa3" stroke="#d9cabf" stroke-width=".4"/><rect x="%s" y="%s" width="12" height="5" fill="#2f5fa3" stroke="#d9cabf" stroke-width=".4"/><path d="M%s,%s v5 M%s,%s v5 M%s,%s v5 M%s,%s v5" stroke="#86c0ff" stroke-width=".35"/><rect x="%s" y="%s" width="6" height="6" rx="1" fill="#e0a85c" stroke="#8a5e27" stroke-width=".4"/></g>', $sx, $sy, $sx - 17, $sy - 2.5, $sx + 5, $sy - 2.5, $sx - 13, $sy - 2.5, $sx - 9, $sy - 2.5, $sx + 9, $sy - 2.5, $sx + 13, $sy - 2.5, $sx - 3, $sy - 3));
    foreach ([[8, .9], [13, .6], [18, .35]] as [$r, $op]) {
        $s->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="#4fd1c5" stroke-width="1" stroke-linecap="round" opacity="%s"/>', n($sx - $r * .2 - 4), n($sy + $r * .9), $r, $r, n($sx - $r - 2), n($sy + $r * .1), $op));
    }
    // Kleine Zusatzantenne vorne rechts
    $s->shadowEll(3.2, -1.0, .5, 1.2);
    $s->beam([3.2, -1.0, .3], [3.2, -1.0, 2.4], .8, '#93857d');
    [$ex, $ey] = P(3.2, -1.0, 2.7);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="6.5" ry="3.6" fill="#e6dfda" stroke="#6b5e57" stroke-width=".5" transform="rotate(-28 %s %s)"/>', n($ex), n($ey), n($ex), n($ey)));
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#544943" stroke-width=".5"/>', n($ex), n($ey), n($ex - 2.5), n($ey - 4)));
    $s->light(-3.6, 1.6, .4, '#4fd1c5', .45);
    $s->light(2.4, 3.0, .4, '#4fd1c5', .45);
};

// Wetterstation: Messmast mit Windmesser und Windfahne, Radarkuppel und kleines Stationsgebäude.
$scenes['wetterstation'] = static function (Scene $s): void {
    $s->box(-4.0, -4.0, 0, 8.0, 8.0, .25, CONC);
    // Stationsgebäude vorne links
    $s->shadowBox(-3.4, .6, 3.2, 2.8, 1.6, .27);
    $s->box(-3.4, .6, .25, 3.2, 2.8, 1.9, HAB);
    $s->winY(3.4, -2.9, -2.0, .9, 1.6, '#7fd3f5');
    $s->winY(3.4, -1.5, -.6, .9, 1.6, '#7fd3f5');
    $s->winX(-.2, 1.1, 2.0, .9, 1.6, '#7fd3f5');
    $s->box(-3.0, 1.0, 2.15, 1.2, 1.0, .35, STEEL);
    // Radarkuppel hinten rechts
    $s->shadowEll(2.0, -1.8, 1.7, 1.4);
    $s->cyl(2.0, -1.8, .25, 1.35, 1.4, STEEL);
    $dome = $s->dome(2.0, -1.8, 1.65, 1.6, $s->rad([[0, '#ffffff'], [.55, '#e6dfda'], [1, '#a9958a']], .32, .28, .9));
    $s->domeFrame($dome, '#93857d', .45, [.45, .8], [30, 60, 90, 120, 150]);
    $s->domeHighlight($dome, .6);
    $s->light(2.0, -1.8, 4.6, '#4fd1c5', .5);
    // Gittermast
    [$mx, $my] = [1.6, 2.4];
    $legs = [[$mx - .6, $my - .6], [$mx + .6, $my - .6], [$mx + .6, $my + .6], [$mx - .6, $my + .6]];
    foreach ($legs as [$x, $y]) {
        $s->beam([$x, $y, .25], [$mx + ($x - $mx) * .25, $my + ($y - $my) * .25, 8.0], .45, '#bdb0a8');
    }
    for ($z = 1.2; $z < 7.6; $z += 1.3) {
        $f = 1 - ($z - .25) / 7.75 * .75;
        $ring = array_map(static fn (array $l): array => [$mx + ($l[0] - $mx) * $f, $my + ($l[1] - $my) * $f, $z], $legs);
        $s->polyline([...$ring, $ring[0]], '#93857d', .35);
    }
    // Windmesser (drei Schalen) und Windfahne an der Spitze
    $top = 8.4;
    $s->beam([$mx, $my, 8.0], [$mx, $my, $top + .6], .4, '#d9cabf');
    foreach ([0, 2 * M_PI / 3, 4 * M_PI / 3] as $t) {
        $cx = $mx + 1.0 * cos($t);
        $cy = $my + 1.0 * sin($t);
        $s->line([$mx, $my, $top], [$cx, $cy, $top], '#d9cabf', .35);
        $s->light($cx, $cy, $top, '#ffd166', .35);
    }
    $s->line([$mx, $my, $top + .6], [$mx - 1.4, $my, $top + .6], '#d9cabf', .4);
    [$ax, $ay] = P($mx - 1.4, $my, $top + .6);
    $s->polyS([[$ax, $ay], [$ax - 2.2, $ay - 2.4], [$ax - 2.6, $ay + 1.0]], '#ff7a3d');
    $s->light($mx, $my, $top + .7, '#ff5d5d', .45);
};

// ---------------------------------------------------------------- Wissenschaft
$scenes['forschungskuppel'] = static function (Scene $s): void {
    $s->cyl(0, 0, 0, 4.2, .3, CONC);
    // Labormodul
    $s->shadowBox(1.0, -3.9, 2.8, 2.0, 1.4, .32);
    $s->box(1.0, -3.9, .3, 2.8, 2.0, 1.7, HAB);
    foreach ([[1.3, 2.0], [2.4, 3.2]] as [$a, $b]) {
        $s->winY(-1.9, $a, $b, 1.0, 1.6, '#67d391');
    }
    $s->winX(3.8, -3.6, -2.3, 1.0, 1.6, '#67d391');
    $s->box(1.8, -3.4, 2.0, .7, .7, .4, STEEL);
    // Kuppel: Sockelring, Boden, Pflanzen, Glas
    $s->shadowEll(-.6, .4, 3.0, 1.2);
    $s->cyl(-.6, .4, .3, 3.15, .3, HAB);
    $s->ellipse(-.6, .4, .6, 3.0, '#4a2e1c');
    mt_srand(3);
    $plants = [[-2.0, -1.0, 2.0], [-.2, -1.6, 2.4], [1.0, -.4, 1.8], [-.6, .3, 3.0], [-2.4, 1.0, 1.6], [.4, 1.6, 2.0], [-1.2, 2.2, 1.4], [1.4, 1.0, 1.3]];
    usort($plants, static fn (array $a, array $b): int => ($a[0] + $a[1]) <=> ($b[0] + $b[1]));
    foreach ($plants as [$x, $y, $h]) {
        $s->line([$x, $y, .6], [$x, $y, $h - .3], '#6b4226', .9);
        [$px, $py] = P($x, $y, $h);
        $r = 3 + $h * 1.1;
        $leaf = $s->rad([[0, '#a6f0a0'], [.6, '#4caf6e'], [1, '#2c6e43']], .35, .3, .8);
        $s->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s"/>', n($px), n($py), n($r), $leaf));
        $s->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s"/>', n($px + $r * .5), n($py + $r * .35), n($r * .6), $leaf));
    }
    $glass = $s->rad([[0, '#ffffff', .55], [.45, '#a9e4f7', .22], [.85, '#5bb7df', .3], [1, '#2a7fa8', .55]], .3, .25, .85);
    $d = $s->dome(-.6, .4, .6, 3.0, $glass, .7);
    $s->domeFrame($d, '#ffffff', .55, [.3, .58, .82], [15, 38, 62, 90, 118, 142, 165]);
    $s->domeHighlight($d, .8);
    // Teleskop
    $s->shadowEll(3.1, 2.4, .7, 1.2);
    $s->cyl(3.1, 2.4, .3, .75, 1.5, HAB);
    $t = $s->dome(3.1, 2.4, 1.8, .75, $s->rad([[0, '#ffffff'], [1, '#a9958a']], .35, .3, .9));
    [$tx, $ty] = P(3.1, 2.4, 2.4);
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#3b322d" stroke-width="2.6" stroke-linecap="round"/><line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#93857d" stroke-width="1.4" stroke-linecap="round"/>', n($tx), n($ty), n($tx - 6), n($ty - 7), n($tx), n($ty), n($tx - 6), n($ty - 7)));
    $s->light(-3.6, -1.8, .4, '#67d391', .45);
    $s->light(2.0, 3.4, .4, '#67d391', .45);
};

// --------------------------------------------------------------- Handel & Netz
$scenes['datenkern'] = static function (Scene $s): void {
    $s->box(-4.2, -4.2, 0, 8.4, 8.4, .3, DCONC);
    $s->shadowBox(-3.4, -2.8, 4.4, 5.0, 2.8, .32);
    // Nebenblock
    $s->box(1.5, -3.9, .3, 2.4, 2.0, 2.7, SERVER);
    mt_srand(17);
    $leds = ['#b18cff', '#b18cff', '#b18cff', '#67d391', '#4fd1c5', '#3a3550'];
    foreach ([-3.6, -3.0, -2.4] as $y) {
        for ($z = .8; $z < 2.8; $z += .28) {
            $s->line([3.9, $y, $z], [3.9, $y + .45, $z], $leds[mt_rand(0, 5)], .8);
        }
    }
    // Hauptblock
    $s->box(-3.4, -2.8, .3, 4.4, 5.0, 4.4, SERVER);
    foreach ([-3.0, -2.2, -1.4, -.6, .2] as $x) {
        $s->onY(2.2, $x - .08, $x + .58, .6, 4.4, '#18161f');
        for ($z = .8; $z < 4.3; $z += .3) {
            $s->line([$x, 2.2, $z], [$x + .5, 2.2, $z], $leds[mt_rand(0, 5)], .8);
        }
    }
    foreach ([-2.4, -1.5, -.6, .3, 1.2] as $y) {
        $s->onX(1.0, $y - .08, $y + .58, .6, 4.4, '#141219');
        for ($z = .8; $z < 4.3; $z += .3) {
            $s->line([1.0, $y, $z], [1.0, $y + .5, $z], $leds[mt_rand(0, 5)], .8);
        }
    }
    $s->glowLine([[1.0, 2.2, .3], [1.0, 2.2, 4.7]], '#b18cff', .7);
    // Lüfter auf dem Dach
    foreach ([[-2.5, -1.9], [-.8, -1.9], [-2.5, .6], [-.8, .6]] as [$x, $y]) {
        $s->cyl($x, $y, 4.7, .62, .3, STEEL, '#2a2838');
        [$cx, $cy, $rx, $ry] = $s->ell($x, $y, 5.0, .5);
        $s->add(sprintf('<path d="M%s,%s L%s,%s M%s,%s L%s,%s" stroke="#6b5e57" stroke-width=".6"/>', n($cx - $rx), n($cy), n($cx + $rx), n($cy), n($cx), n($cy - $ry), n($cx), n($cy + $ry)));
    }
    $s->beam([.4, -2.4, 4.7], [.4, -2.4, 8.2], .7, '#93857d');
    $s->line([.0, -2.4, 7.6], [.8, -2.4, 7.6], '#93857d', .5);
    $s->light(.4, -2.4, 8.3, '#b18cff', .7);
    // Datenleitungen
    $s->glowLine([[1.2, 2.5, .31], [3.6, 2.5, .31], [3.6, 3.9, .31]], '#b18cff', .8);
    $s->glowLine([[-1.0, 2.5, .31], [-1.0, 3.9, .31], [-3.4, 3.9, .31]], '#67d391', .6);
    $s->light(3.6, 3.9, .35, '#b18cff', .5);
};

// ------------------------------------------------------- Entwürfe (noch nicht im Spiel)
// Tresor: gepanzerter Bunker mit runder Tresortür, schützt Teile des Lagers vor Plünderung.
$scenes['tresor'] = static function (Scene $s): void {
    $s->shadowBox(-3.6, -3.2, 7.0, 6.4, 2.6);
    // Rampe zur Tür
    $s->poly([[-2.2, 3.2, 0], [1.4, 3.2, 0], [1.4, 4.7, .02], [-2.2, 4.7, .02]], '#8c7d72', ' stroke="#1b0f0a" stroke-opacity=".3" stroke-width=".4"');
    foreach ([-1.6, -.6, .4] as $x) {
        $s->line([$x, 3.4, .03], [$x + .6, 4.5, .03], '#ffd166', .7, ' stroke-opacity=".75"');
    }
    // Bunkerkörper mit abgeschrägter Dachkante
    $s->box(-3.6, -3.2, 0, 7.0, 6.4, 4.4, DCONC);
    $s->box(-3.2, -2.8, 4.4, 6.2, 5.6, .55, CONC);
    // Warnstreifen oben an den Seiten
    for ($i = 0; $i < 7; ++$i) {
        $x = -3.4 + $i;
        $s->onY(3.2, $x, $x + .5, 3.75, 4.15, '#ffd166');
        $s->onY(3.2, $x + .5, $x + 1.0, 3.75, 4.15, '#2a221e');
    }
    for ($i = 0; $i < 6; ++$i) {
        $y = -3.0 + $i;
        $s->onX(3.4, $y, $y + .5, 3.75, 4.15, '#ffd166');
        $s->onX(3.4, $y + .5, $y + 1.0, 3.75, 4.15, '#2a221e');
    }
    // Runde Tresortür auf der linken Seite
    $door = $s->circY(-.4, 3.21, 1.85, 1.7, 32);
    $s->poly($door, '#3b322d', ' stroke="#1b0f0a" stroke-width=".6"');
    $s->poly($s->circY(-.4, 3.22, 1.85, 1.48, 32), $s->rad([[0, '#e6dfda'], [.6, '#a89a90'], [1, '#6b5e57']], .35, .3, .9), ' stroke="#1b0f0a" stroke-opacity=".5" stroke-width=".45"');
    $s->poly($s->circY(-.4, 3.23, 1.85, .95, 28), 'none', ' stroke="#6b5e57" stroke-width=".7"');
    for ($k = 0; $k < 8; ++$k) {
        $t = $k * M_PI / 4;
        $s->light(-.4 + 1.22 * cos($t), 3.24, 1.85 + 1.22 * sin($t), '#d9cabf', .25);
    }
    // Drehrad
    foreach ([0, M_PI / 3, 2 * M_PI / 3] as $t) {
        $s->line([-.4 - .7 * cos($t), 3.25, 1.85 - .7 * sin($t)], [-.4 + .7 * cos($t), 3.25, 1.85 + .7 * sin($t)], '#4f4540', .8);
    }
    $s->light(-.4, 3.26, 1.85, '#ffd166', .4);
    // Massive Riegel an der rechten Seite
    foreach ([1.0, 1.9, 2.8] as $z) {
        $s->onX(3.41, -2.2, 2.2, $z - .12, $z + .12, '#544943', ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".3"');
    }
    // Dach: Lüftung, Kamera, Statuslicht
    $s->box(-2.2, -1.8, 4.95, 1.6, 1.3, .7, STEEL);
    $s->box(.6, -1.6, 4.95, 1.1, 1.1, .45, DARK);
    $s->beam([2.2, 1.6, 4.95], [2.2, 1.6, 6.6], .55, '#93857d');
    $s->box(1.85, 1.3, 6.5, .7, .55, .4, DARK);
    $s->light(2.6, 1.55, 6.7, '#ff5d5d', .35);
    $s->light(-2.8, 3.21, 3.4, '#67d391', .45);
};

// Kolonie-Zentrale, Entwurf B: Kommandoturm mit Leitstand, umgeben von Wohnmodulen und Verbindungsgängen.
$scenes['zentrale_turm'] = static function (Scene $s): void {
    $s->cyl(0, 0, 0, 4.2, .3, CONC);
    $s->shadowEll(.4, .2, 2.4, 2.6);
    // Verbindungsgänge zu den Modulen
    $s->vaultX(-3.6, -1.2, 0, .55, .3, HAB, 8);
    $s->box(-.4, 1.0, .3, .9, 2.4, .9, HAB);
    $s->box(1.0, -.5, .3, 2.4, 1.0, .9, HAB);
    // Wohnmodule (kleine Kuppeln)
    foreach ([[-3.0, -2.4, 1.0], [2.9, -2.6, 1.05], [-.1, 3.2, 1.0], [3.2, 1.8, .8]] as [$x, $y, $r]) {
        $s->cyl($x, $y, .3, $r, .6, HAB);
        $d = $s->dome($x, $y, .9, $r, $s->rad([[0, '#ffffff'], [.6, '#e2d6cd'], [1, '#a9958a']], .35, .3, .85));
        $s->domeHighlight($d, .5);
    }
    // Turm: Sockel, Schaft mit Fensterbändern, Leitstand
    $s->cyl(0, 0, .3, 1.9, 1.2, DCONC);
    $s->tower(0, 0, 1.5, 1.35, 1.1, 1.2, 5.2, HAB);
    foreach ([2.4, 3.6, 4.8] as $z) {
        [$cx, $cy, $rx, $ry] = $s->ell(0, 0, $z, 1.12);
        $s->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="#7fd3f5" stroke-width="1.1" opacity=".85"/>', n($cx - $rx), n($cy), n($rx), n($ry), n($cx + $rx), n($cy)));
    }
    $s->cyl(0, 0, 6.7, 2.0, .9, ['#4a4763', '#2f2d40', '#201e2d'], '#cbbcb1');
    [$cx, $cy, $rx, $ry] = $s->ell(0, 0, 7.15, 2.0);
    $s->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="#ffd166" stroke-width="1.4" opacity=".9" filter="url(#gl)"/>', n($cx - $rx), n($cy), n($rx), n($ry), n($cx + $rx), n($cy)));
    $s->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="#ffe8a8" stroke-width=".7"/>', n($cx - $rx), n($cy), n($rx), n($ry), n($cx + $rx), n($cy)));
    $top = $s->dome(0, 0, 7.6, 1.6, $s->rad([[0, '#ffffff'], [.5, '#e6dfda'], [1, '#93857d']], .32, .25, .9));
    $s->domeHighlight($top, .55);
    // Antenne und Flagge
    $s->beam([0, 0, 9.3], [0, 0, 11.2], .6, '#d9cabf');
    $s->light(0, 0, 11.3, '#ff5d5d', .6);
    $s->beam([-3.9, 2.4, 0], [-3.9, 2.4, 3.6], .4, '#d9cabf');
    $s->poly([[-3.9, 2.4, 3.6], [-3.9, 1.0, 3.3], [-3.9, 2.4, 2.8]], '#ffd166');
    foreach ([[3.8, -.6], [-1.6, 3.9], [1.8, 3.6]] as [$x, $y]) {
        $s->light($x, $y, .35, '#ffd166', .4);
    }
};

// Kolonie-Zentrale, Entwurf C: Kuppelstadt – große Hauptkuppel mit Garten, Nebenkuppeln, Schüssel und Landeplatz.
$scenes['zentrale_kuppelstadt'] = static function (Scene $s): void {
    $s->box(-4.3, -4.3, 0, 8.6, 8.6, .25, CONC);
    // Landeplatz vorne
    [$lx, $ly] = [2.7, 2.7];
    $s->ellipse($lx, $ly, .27, 1.3, '#5b4d44', ' stroke="#ffd166" stroke-width=".7" stroke-dasharray="2 1.4"');
    $s->ellipse($lx, $ly, .28, .55, 'none', ' stroke="#ffd166" stroke-width=".6"');
    // Parabolschüssel hinten auf hohem Mast
    $s->beam([-3.9, -.6, .25], [-3.9, -.6, 4.4], .55, '#93857d');
    [$px, $py] = P(-3.9, -.6, 4.9);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="5" ry="2.8" fill="#e6dfda" stroke="#6b5e57" stroke-width=".5" transform="rotate(-25 %s %s)"/>', n($px), n($py), n($px), n($py)));
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="3.1" ry="1.5" fill="#c0b3ab" transform="rotate(-25 %s %s)"/>', n($px + .5), n($py + .3), n($px + .5), n($py + .3)));
    $s->light(-3.9, -.6, 5.4, '#ffd166', .45);
    // Nebenkuppeln rechts hinten (Labor, blau) und links vorne (Wohnen) mit Gängen
    $s->box(.7, -2.6, .25, .7, 1.2, .6, HAB);
    $s->cyl(1.7, -3.1, .25, 1.05, .5, HAB);
    $d2 = $s->dome(1.7, -3.1, .75, 1.05, $s->rad([[0, '#c8f1ff'], [.55, '#5ab9e5'], [1, '#1c5a85']], .35, .3, .85));
    $s->domeHighlight($d2, .55);
    $s->box(-2.6, .7, .25, 1.2, .7, .6, HAB);
    $s->cyl(-3.1, 1.7, .25, 1.1, .5, HAB);
    $d1 = $s->dome(-3.1, 1.7, .75, 1.1, $s->rad([[0, '#ffffff'], [.6, '#e2d6cd'], [1, '#a9958a']], .35, .3, .85));
    $s->domeHighlight($d1, .5);
    // Hauptkuppel: Glas über einem grünen Garten
    $s->shadowEll(.3, .2, 2.4, 1.6);
    $s->cyl(0, 0, .25, 2.4, .45, CONC);
    $s->dome(0, 0, .7, 2.05, $s->rad([[0, '#b6f5c6'], [.5, '#3fae6a'], [1, '#1d6639']], .4, .35, .8));
    $glass = $s->dome(0, 0, .7, 2.35, $s->rad([[0, '#ffffff', .55], [.6, '#c8f1ff', .25], [1, '#5ab9e5', .45]], .3, .25, .95), .6);
    $s->domeFrame($glass, '#e6f8ff', .55, [.35, .65, .88], [20, 45, 70, 90, 110, 135, 160]);
    $s->domeHighlight($glass, .7);
    $s->beam([0, 0, 3.2], [0, 0, 4.3], .5, '#d9cabf');
    $s->light(0, 0, 4.4, '#ff5d5d', .55);
    // Leuchten am Plattenrand
    foreach ([[4.0, -1.0], [-1.0, 4.0], [4.0, 4.0], [-4.0, -4.0]] as [$x, $y]) {
        $s->light($x, $y, .3, '#ffd166', .4);
    }
};

// Entwurf Habitatring: flacher Wohnring, halb im Regolith eingegraben, mit Fensterband und grüner Gartenkuppel in der Mitte.
$scenes['habitatring'] = static function (Scene $s): void {
    $ro = 3.75;
    $ri = 2.35;
    $zb = .65;
    $zt = 1.75;
    // Luftschleuse und Rover-Andockplatz außen rechts vorne (liegt hinter dem Ring nur teilweise)
    $s->shadowEll(0, 0, $ro + .9, 1.4);
    // Regolith-Wall, in dem der Ring halb versinkt
    $s->tower(0, 0, 0, $ro + 1.0, $ro + .55, $ro + .2, $zb, ['#c4693a', '#9c4d26', '#6e3216'], null, '#a9552b');
    // Ring: Außenwand und Deckfläche
    $s->cyl(0, 0, $zb, $ro, $zt - $zb, HAB, $s->rad([[0, '#ffffff'], [.6, '#efe6df'], [1, '#cdbdb1']], .4, .3, .9));
    // Innenhof: sichtbare hintere Innenwand, Hofboden darunter abgeschnitten
    [$hx, $hy, $hrx, $hry] = $s->ell(0, 0, $zt, $ri);
    $s->add(sprintf('<clipPath id="hof"><ellipse cx="%s" cy="%s" rx="%s" ry="%s"/></clipPath>', n($hx), n($hy), n($hrx), n($hry)));
    $s->ellipse(0, 0, $zt, $ri, $s->lin([[0, '#a9958a'], [1, '#6b5e57']], true), ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".5"');
    // Fenster der hinteren Innenwand
    for ($k = 0; $k < 12; ++$k) {
        $t = deg2rad($k * 30 + 15);
        if (cos($t) + sin($t) < -.35) {
            $a = [$ri * cos($t - .17), $ri * sin($t - .17), $zt - .42];
            $b = [$ri * cos($t + .17), $ri * sin($t + .17), $zt - .42];
            $s->glowLine([$a, $b], '#ffd98a', .9);
        }
    }
    $s->add('<g clip-path="url(#hof)">');
    $s->ellipse(0, 0, $zb, $ri, $s->rad([[0, '#6f9a52'], [.7, '#4d7a3c'], [1, '#33572a']], .45, .4, .8));
    mt_srand(11);
    for ($i = 0; $i < 14; ++$i) {
        $t = mt_rand(0, 628) / 100;
        $r = mt_rand(110, 210) / 100;
        [$px, $py] = P($r * cos($t), $r * sin($t), $zb);
        $s->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s"/>', n($px), n($py), n(mt_rand(10, 20) / 10), mt_rand(0, 1) === 1 ? '#8fcf6e' : '#3f7a3a'));
    }
    // Speichen zur Mittelkuppel
    foreach ([-90, 180, 0, 90] as $deg) {
        $t = deg2rad($deg);
        $s->beam([$ri * cos($t), $ri * sin($t), $zb + .45], [1.0 * cos($t), 1.0 * sin($t), $zb + .45], 2.6, '#e6dfda');
    }
    // Mittelkuppel: Garten unter Glas
    $s->cyl(0, 0, $zb, 1.3, .25, CONC);
    $s->dome(0, 0, $zb + .25, 1.12, $s->rad([[0, '#c9f7b8'], [.5, '#55b56a'], [1, '#1f6a3a']], .4, .35, .8));
    $glass = $s->dome(0, 0, $zb + .25, 1.28, $s->rad([[0, '#ffffff', .6], [.6, '#c8f1ff', .22], [1, '#5ab9e5', .45]], .3, .25, .95), .5);
    $s->domeFrame($glass, '#e6f8ff', .6, [.45, .8], [35, 90, 145]);
    $s->domeHighlight($glass, .75);
    $s->add('</g>');
    // Deckfläche gewölbt: Glanzband in der Mitte des Rings, Schatten am Außenrand
    [$mx, $my, $mrx, $mry] = $s->ell(0, 0, $zt, ($ro + $ri) / 2);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="#ffffff" stroke-opacity=".7" stroke-width="2.2" filter="url(#gl)"/>', n($mx), n($my - .4), n($mrx), n($mry)));
    [$ox, $oy, $orx, $ory] = $s->ell(0, 0, $zt, $ro - .12);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="#a9958a" stroke-opacity=".55" stroke-width="1.1"/>', n($ox), n($oy), n($orx), n($ory)));
    // Modulfugen auf der Decke und an der sichtbaren Außenwand, Fensterband vorne
    for ($k = 0; $k < 12; ++$k) {
        $t = deg2rad($k * 30);
        $s->line([$ri * cos($t), $ri * sin($t), $zt], [$ro * cos($t), $ro * sin($t), $zt], '#8f7f74', .55, ' stroke-opacity=".55"');
        if (cos($t) + sin($t) > .05) {
            $s->line([$ro * cos($t), $ro * sin($t), $zb], [$ro * cos($t), $ro * sin($t), $zt], '#6b5e57', .55, ' stroke-opacity=".6"');
        }
        $tm = $t + deg2rad(15);
        if (cos($tm) + sin($tm) > .3) {
            $arc = [];
            for ($j = -2; $j <= 2; ++$j) {
                $u = $tm + $j * .09;
                $arc[] = [$ro * cos($u), $ro * sin($u), $zb + .6];
            }
            $s->glowLine($arc, '#ffe08f', 1.7);
        }
    }
    // Luftschleuse mit Rover rechts vorne
    $s->box($ro - .3, -.55, $zb - .05, 1.15, 1.1, .7, HAB);
    $s->winX($ro + .85, -.3, .3, $zb + .05, $zb + .55, '#ffd166');
    $s->box($ro + 1.25, -.4, 0, .75, .8, .35, CRATE);
    $s->light($ro + .9, -.6, $zb + .8, '#ffd166', .4);
    // Antenne hinten links und Positionslichter
    $s->beam([-2.0, -2.9, $zt], [-2.0, -2.9, $zt + 2.0], .55, '#93857d');
    $s->light(-2.0, -2.9, $zt + 2.1, '#ff5d5d', .5);
    foreach ([[0, $ro], [-$ro, 0], [$ro * .7, $ro * .7]] as [$x, $y]) {
        $s->light($x, $y, $zt + .05, '#9be7ff', .35);
    }
};

// Solarpark: Reihen aufgeständerter Solarpaneele mit Wechselrichter – Strom ohne Reaktor, aber wetterabhängig.
$scenes['solarpark'] = static function (Scene $s): void {
    $panel = static function (Scene $s, float $x0, float $x1, float $y0): void {
        // Paneel steigt nach hinten (−y) an
        $lo = .7;
        $hi = 1.9;
        $y1 = $y0 - 1.5;
        $s->shadowBox($x0, $y1, $x1 - $x0, 1.5, .9, .02);
        foreach ([$x0 + .25, $x1 - .25] as $x) {
            $s->beam([$x, $y0 - .2, 0], [$x, $y0 - .2, $lo + .1], .45, '#93857d');
            $s->beam([$x, $y1 + .2, 0], [$x, $y1 + .2, $hi - .1], .45, '#93857d');
        }
        $s->poly([[$x0, $y0, $lo], [$x1, $y0, $lo], [$x1, $y1, $hi], [$x0, $y1, $hi]],
            $s->lin([[0, '#5b8fd6'], [.5, '#244a8a'], [1, '#13284f']], true), ' stroke="#0d1830" stroke-width=".5" stroke-linejoin="round"');
        // Zellraster
        $cols = (int) round(($x1 - $x0) / .6);
        for ($c = 1; $c < $cols; ++$c) {
            $x = $x0 + ($x1 - $x0) * $c / $cols;
            $s->line([$x, $y0, $lo], [$x, $y1, $hi], '#9fc4ff', .3, ' stroke-opacity=".55"');
        }
        foreach ([1 / 3, 2 / 3] as $f) {
            $s->line([$x0, $y0 - 1.5 * $f, $lo + 1.2 * $f], [$x1, $y0 - 1.5 * $f, $lo + 1.2 * $f], '#9fc4ff', .3, ' stroke-opacity=".55"');
        }
        // Spiegelung
        $s->poly([[$x0 + .4, $y0 - .15, $lo + .12], [$x0 + 1.4, $y0 - .15, $lo + .12], [$x0 + 1.0, $y1 + .2, $hi - .16], [$x0 + .1, $y1 + .2, $hi - .16]], '#ffffff', ' opacity=".18"');
        $s->line([$x0, $y0, $lo], [$x1, $y0, $lo], '#d9cabf', .5);
    };
    // Kabeltrasse am Boden (vor den Paneelen gezeichnet, damit sie darunter verläuft)
    $s->glowLine([[2.6, -3.9, .05], [-.1, -3.9, .05], [-.1, 4.3, .05]], '#ffd166', .5);
    // Drei Reihen von hinten nach vorne
    foreach ([-1.6, 1.0, 3.6] as $y) {
        $panel($s, -4.2, -.4, $y);
        $panel($s, .2, 4.0, $y);
    }
    // Wechselrichter/Speicher hinten rechts mit Kabeltrasse
    $s->box(2.6, -4.4, 0, 1.6, 1.1, 1.3, WHITE);
    $s->winX(4.2, -4.2, -3.6, .7, 1.0, '#67d391');
    $s->onY(-3.3, 2.8, 3.4, .3, 1.0, '#544943');
    // Mast mit Windfahne für Staubwarnung
    $s->beam([-4.4, -4.2, 0], [-4.4, -4.2, 4.6], .5, '#93857d');
    $s->poly([[-4.4, -4.2, 4.5], [-3.1, -4.2, 4.3], [-4.4, -4.2, 4.0]], '#ff7a3d');
    $s->light(-4.4, -4.2, 4.75, '#ffd166', .45);
};

// ------------------------------------------------------------- Bauplatz, Abriss
$special = [];
$special['bauplatz'] = static function (Scene $s): void {
    pad($s, '#f4ebe5', 'bauplatz', true);
    $s->poly([[-3, -3, .02], [3, -3, .02], [3, 3, .02], [-3, 3, .02]], '#ffffff', ' opacity=".06"');
    $s->poly([[-3, -3, .02], [3, -3, .02], [3, 3, .02], [-3, 3, .02]], 'none', ' stroke="#f4ebe5" stroke-width=".8" stroke-dasharray="3 2.5" stroke-opacity=".8"');
    $s->glowLine([[-1.4, 0, .03], [1.4, 0, .03]], '#6cb8ff', .9);
    $s->glowLine([[0, -1.4, .03], [0, 1.4, .03]], '#6cb8ff', .9);
    foreach ([[-3, -3], [3, -3], [3, 3], [-3, 3]] as [$x, $y]) {
        $s->beam([$x, $y, 0], [$x, $y, 1.8], .6, '#d9cabf');
        [$fx, $fy] = P($x, $y, 1.8);
        $s->polyS([[$fx, $fy], [$fx + 5, $fy + 1.5], [$fx, $fy + 3]], '#ff7a3d');
    }
    $s->box(2.0, 3.4, 0, .9, .6, .5, CRATE);
};

$special['baustelle'] = static function (Scene $s): void {
    pad($s, '#ffb84d', 'baustelle', true);
    // Fundament und Gerüst
    $s->box(-2.6, -2.6, 0, 5.2, 5.2, .35, CONC);
    $s->poly([[-2.4, -2.4, .36], [2.4, -2.4, .36], [2.4, 2.4, .36], [-2.4, 2.4, .36]], '#ffd166', ' opacity=".18"');
    foreach ([[-2.2, -2.2], [2.2, -2.2], [-2.2, 2.2]] as [$x, $y]) {
        $s->beam([$x, $y, .35], [$x, $y, 4.2], .7, '#d9cabf');
    }
    foreach ([1.6, 2.9, 4.2] as $z) {
        $s->polyline([[-2.2, 2.2, $z], [-2.2, -2.2, $z], [2.2, -2.2, $z]], '#d9cabf', .6);
        $s->polyline([[-2.2, 2.2, $z - 1.2], [-2.2, -.2, $z], [-2.2, -2.2, $z - 1.2]], '#a89a90', .4);
    }
    $s->box(-1.8, -1.8, .35, 2.8, 2.8, 1.5, ['#e6dfda', '#c2b5ad', '#93857d']);
    $s->beam([2.2, 2.2, .35], [2.2, 2.2, 4.2], .7, '#d9cabf');
    $s->polyline([[-2.2, 2.2, 4.2], [2.2, 2.2, 4.2], [2.2, -2.2, 4.2]], '#d9cabf', .6);
    // Kran
    $s->beam([3.4, 3.0, 0], [3.4, 3.0, 9.0], 1.4, '#ffb84d');
    foreach ([1.5, 3.0, 4.5, 6.0, 7.5] as $z) {
        $s->line([3.4, 3.0, $z], [3.4, 3.0, $z + 1.4], '#c4840e', .5);
    }
    $s->beam([3.4, 3.0, 9.0], [-1.6, 3.0, 9.0], 1.2, '#ffb84d');
    $s->beam([3.4, 3.0, 9.0], [5.0, 3.0, 9.0], 1.2, '#ffb84d');
    $s->box(4.4, 2.6, 8.4, .9, .8, .6, DARK);
    $s->line([-1.0, 3.0, 9.0], [-1.0, 3.0, 5.2], '#2a221e', .5);
    $s->box(-1.4, 2.6, 4.6, .8, .8, .6, CRATE);
    $s->light(3.4, 3.0, 9.4, '#ff5d5d', .6);
    // Absperrung
    foreach ([[-3.6, 3.6], [-1.2, 3.6], [1.2, 3.6], [3.6, 1.2], [3.6, -1.2]] as [$x, $y]) {
        $s->beam([$x, $y, 0], [$x, $y, .7], .5, '#ff7a3d');
    }
    $s->polyline([[-3.6, 3.6, .6], [1.2, 3.6, .6]], '#ffd166', .7, ' stroke-dasharray="2 1.5"');
    $s->polyline([[3.6, 1.2, .6], [3.6, -1.2, .6]], '#ffd166', .7, ' stroke-dasharray="2 1.5"');
};

$special['abriss_do'] = static function (Scene $s): void {
    pad($s, '#ff5d5d', 'abriss');
    $s->shadowBox(-2.6, -2.6, 3.6, 3.6, 1.6);
    $s->poly([[-2.6, -2.6, 3.2], [1.0, -2.6, 3.0], [1.0, 1.0, 2.2], [-2.6, 1.0, 3.4]], '#2a1a14');
    $s->face([[1, 1, 0], [1, -2.6, 0], [1, -2.6, 3.0], [1, -1.7, 2.2], [1, -.9, 2.7], [1, -.2, 1.6], [1, 1, 2.2]], CONC[2]);
    $s->face([[-2.6, 1, 0], [1, 1, 0], [1, 1, 2.2], [.3, 1, 2.9], [-.4, 1, 1.9], [-1.1, 1, 3.1], [-1.9, 1, 2.5], [-2.6, 1, 3.4]], CONC[1]);
    $s->polyline([[-1.6, 1, .2], [-1.3, 1, .9], [-1.7, 1, 1.5], [-1.2, 1, 2.3]], '#1b0f0a', .6, ' stroke-opacity=".7"');
    $s->polyline([[1, -1.4, .3], [1, -1.0, 1.1], [1, -1.5, 1.8]], '#1b0f0a', .6, ' stroke-opacity=".7"');
    $s->onY(1, -2.2, -1.6, 1.0, 1.7, '#1b0f0a');
    mt_srand(23);
    foreach ([[1.8, 2.0, .6], [2.6, .8, .5], [.6, 2.8, .7], [-1.2, 2.4, .5], [2.2, 3.0, .4], [3.0, -.6, .45]] as [$x, $y, $r]) {
        $s->rock($x, $y, $r, CONC);
    }
    [$sx, $sy] = P(-.8, -.8, 3.4);
    foreach ([[0, 0, 5], [5, -6, 6], [-3, -11, 5], [7, -14, 4]] as [$dx, $dy, $r]) {
        $s->puff($sx + $dx, $sy + $dy, $r, .75);
    }
    $wx = 98;
    $wy = 26;
    $s->add(sprintf('<path d="M%s,%s L%s,%s L%s,%s Z" fill="#ff5d5d" opacity=".5" filter="url(#gl)"/>', $wx, $wy - 12, $wx + 12, $wy + 9, $wx - 12, $wy + 9));
    $s->add(sprintf('<path d="M%s,%s L%s,%s L%s,%s Z" fill="#ff5d5d" stroke="#ffd0cc" stroke-width=".8" stroke-linejoin="round"/>', $wx, $wy - 11, $wx + 11, $wy + 8, $wx - 11, $wy + 8));
    $s->add(sprintf('<path d="M%s,%s v8" stroke="#2a0c08" stroke-width="2.4" stroke-linecap="round"/><circle cx="%s" cy="%s" r="1.4" fill="#2a0c08"/>', $wx, $wy - 5, $wx, $wy + 5.5));
};

// ------------------------------------------------------------------- Ausgabe
$target = $argv[1] ?? dirname(__DIR__, 2) . '/public/image/buildings';
$config = require dirname(__DIR__, 2) . '/config/game.php';
$only = $argv[2] ?? null;
$count = 0;
foreach ($scenes as $type => $draw) {
    if ($only !== null && $only !== $type) {
        continue;
    }
    // Entwürfe ohne Eintrag in der Spielkonfiguration bekommen ihre geplante Kategorie.
    $category = $config['buildings'][$type]['category'] ?? ['tresor' => 'verwaltung', 'zentrale_turm' => 'verwaltung', 'zentrale_kuppelstadt' => 'verwaltung'][$type] ?? 'verwaltung';
    $s = new Scene();
    pad($s, $config['building_categories'][$category]['color'], $type);
    $draw($s);
    $svg = $s->svg();
    if (simplexml_load_string($svg) === false) {
        fwrite(STDERR, "Ungültiges SVG: {$type}\n");
        exit(1);
    }
    file_put_contents($target . '/' . \MarsBattle\Game\Catalog::imageName('buildings', $type) . '.svg', $svg);
    ++$count;
}
foreach ($special as $name => $draw) {
    if ($only !== null && $only !== $name) {
        continue;
    }
    $s = new Scene();
    $draw($s);
    $svg = $s->svg();
    if (simplexml_load_string($svg) === false) {
        fwrite(STDERR, "Ungültiges SVG: {$name}\n");
        exit(1);
    }
    file_put_contents($target . '/' . \MarsBattle\Game\Catalog::imageName('buildings', $name) . '.svg', $svg);
    ++$count;
}
echo "{$count} Icons geschrieben.\n";
