<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

// Erzeugt die 2,5D-Einheitenicons (isometrisch) in public/image/units/.
// Aufruf: php tools/icons/units.php [zielordner] [nur-dieser-typ]
// Jede Einheit steht auf einer runden Regolith-Basis, deren Rand in der Kategoriefarbe leuchtet.

require __DIR__ . '/iso_lib.php';

const U_WHITE = ['#ffffff', '#e4dcd6', '#b0a39b'];
const U_HAB = ['#f6efe9', '#d9cabf', '#a9958a'];
const U_ORANGE = ['#ffa066', '#e5763b', '#b5541f'];
const U_STEEL = ['#c2b5ad', '#94867e', '#695c55'];
const U_DARK = ['#74675f', '#544943', '#3b322d'];
const U_GUN = ['#5d534e', '#3f3733', '#2a2420'];
const U_STEALTH = ['#6a6176', '#4a4254', '#322c3a'];
const U_RED = ['#ff8a7a', '#d94f43', '#a3362d'];
const U_RUST = ['#d27a46', '#a3562e', '#783a1c'];
const U_SAND = ['#e0c79c', '#bfa57a', '#927b56'];
const U_BLUE = ['#86c0ff', '#4f8bd9', '#2f5fa3'];
const U_OLIVE = ['#a7b07c', '#7e8757', '#5c643e'];

$rims = ['infanterie' => '#ff7a3d', 'fahrzeug' => '#ffb84d', 'flugzeug' => '#6cb8ff', 'anlage' => '#67d391', 'rakete' => '#ff5d5d'];

/** Runde Regolith-Basis mit leuchtendem Rand. */
function base(Scene $s, string $rim, string $seed): void
{
    $r = 5.6;
    $top = $s->rad([[0, '#cf7342'], [.6, '#ad552c'], [1, '#8b3e1d']], .45, .38, .7);
    $s->cyl(0, 0, -.9, $r, .9, ['#b5602f', '#8a3d1c', '#4f1f0c'], $top);
    mt_srand(crc32($seed));
    for ($i = 0; $i < 70; ++$i) {
        $a = mt_rand(0, 628) / 100;
        $d = sqrt(mt_rand(0, 100) / 100) * ($r - .5);
        [$px, $py] = P($d * cos($a), $d * sin($a), 0);
        $dark = mt_rand(0, 2) > 0;
        $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s" opacity="%s"/>', n($px), n($py), n(mt_rand(4, 11) / 10), n(mt_rand(2, 5) / 10), $dark ? '#5e2410' : '#eb9561', $dark ? '.45' : '.55'));
    }
    [$cx, $cy, $rx, $ry] = $s->ell(0, 0, 0, $r);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="%s" stroke-width="3.4" stroke-opacity=".35" filter="url(#gl)"/>', n($cx), n($cy), n($rx), n($ry), $rim));
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="%s" stroke-width="1.3"/>', n($cx), n($cy), n($rx), n($ry), $rim));
    [, $cy2] = P(0, 0, -.45);
    $s->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="%s" stroke-width=".7" stroke-opacity=".55"/>', n($cx - $rx), n($cy2), n($rx), n($ry), n($cx + $rx), n($cy2), $rim));
}

/** Helm als glänzende Kugel mit Visier. */
function helmet(Scene $s, float $x, float $y, float $z, float $r, array $m, string $visor): void
{
    [$hx, $hy] = P($x, $y, $z);
    $rr = $r * S;
    $g = $s->rad([[0, '#ffffff'], [.35, $m[0]], [.8, $m[1]], [1, $m[2]]], .35, .3, .75);
    $s->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s" stroke="#1b0f0a" stroke-opacity=".45" stroke-width=".5"/>', n($hx), n($hy), n($rr), $g));
    $v = $s->lin([[0, '#ffffff', .9], [.3, $visor], [1, mix($visor, '#000000', .55)]], true);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s" stroke="#1b0f0a" stroke-opacity=".5" stroke-width=".45"/>', n($hx), n($hy + $rr * .22), n($rr * .74), n($rr * .42), $v));
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="#fff" opacity=".7"/>', n($hx - $rr * .32), n($hy + $rr * .1), n($rr * .2), n($rr * .1)));
}

/**
 * Isometrische Figur, Blickrichtung zur Ecke vorne (+x/+y).
 *
 * @param array{visor?: string, accent?: string, pack?: array|null, gun?: bool, exo?: bool, k?: float, legs?: array, helmet?: array} $o
 */
function human(Scene $s, float $x, float $y, array $suit, array $o = []): void
{
    $k = $o['k'] ?? 1.0;
    $legs = $o['legs'] ?? $suit;
    $accent = $o['accent'] ?? '#ff7a3d';
    $s->shadowEll($x, $y, 1.2 * $k, 1.4);
    // Rucksack hinter dem Oberkörper
    if (($o['pack'] ?? null) !== null) {
        $s->box($x - 1.45 * $k, $y - 1.45 * $k, 3.2 * $k, 1.05 * $k, 1.05 * $k, 2.4 * $k, $o['pack']);
        if ($o['exo'] ?? false) {
            foreach ([[-1.2, -.7], [-.7, -1.2]] as [$dx, $dy]) {
                $s->cyl($x + $dx * $k, $y + $dy * $k, 2.6 * $k, .28 * $k, .7 * $k, U_DARK);
                $s->light($x + $dx * $k, $y + $dy * $k, 2.4 * $k, '#ffb84d', .6 * $k);
            }
        }
    }
    // Beine mit Stiefeln
    foreach ([[-.72, .12], [.12, -.72]] as [$dx, $dy]) {
        $s->box($x + $dx * $k, $y + $dy * $k, 0, .62 * $k, .62 * $k, .7 * $k, U_GUN);
        $s->box($x + ($dx + .03) * $k, $y + ($dy + .03) * $k, .7 * $k, .56 * $k, .56 * $k, 2.4 * $k, $legs);
        if ($o['exo'] ?? false) {
            $s->beam([$x + ($dx + .3) * $k, $y + ($dy + .62) * $k, .5 * $k], [$x + ($dx + .3) * $k, $y + ($dy + .62) * $k, 3.0 * $k], 1.0, '#93857d');
        }
    }
    // Oberkörper, Gürtel, Brustplatte
    $s->box($x - .82 * $k, $y - .82 * $k, 3.0 * $k, 1.64 * $k, 1.64 * $k, 2.6 * $k, $suit);
    $s->box($x - .86 * $k, $y - .86 * $k, 3.0 * $k, 1.72 * $k, 1.72 * $k, .35 * $k, U_GUN, false);
    $s->onY($y + .82 * $k, $x - .5 * $k, $x + .5 * $k, 4.2 * $k, 5.2 * $k, $accent, ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".4"');
    $s->light($x + .82 * $k, $y + .3 * $k, 4.9 * $k, '#4fd1c5', .35 * $k);
    // Arme
    $gun = $o['gun'] ?? false;
    $s->beam([$x + .95 * $k, $y - .95 * $k, 5.2 * $k], $gun ? [$x + 1.2 * $k, $y + .4 * $k, 4.1 * $k] : [$x + 1.2 * $k, $y - .7 * $k, 3.4 * $k], 3.0 * $k, $suit[2]);
    if ($gun) {
        $s->beam([$x + 1.4 * $k, $y + .1 * $k, 3.9 * $k], [$x - .2 * $k, $y + 2.3 * $k, 5.2 * $k], 1.7 * $k, '#3b322d');
        $s->light($x - .25 * $k, $y + 2.35 * $k, 5.25 * $k, '#ffb84d', .25 * $k);
    }
    $s->beam([$x - .95 * $k, $y + .95 * $k, 5.2 * $k], $gun ? [$x + .1 * $k, $y + 1.5 * $k, 4.7 * $k] : [$x - .7 * $k, $y + 1.2 * $k, 3.4 * $k], 3.0 * $k, $suit[1]);
    // Schulterpolster
    $s->box($x - 1.15 * $k, $y + .45 * $k, 5.0 * $k, .7 * $k, .7 * $k, .45 * $k, $o['helmet'] ?? $suit);
    $s->box($x + .45 * $k, $y - 1.15 * $k, 5.0 * $k, .7 * $k, .7 * $k, .45 * $k, $o['helmet'] ?? $suit);
    // Hals und Helm
    $s->cyl($x, $y, 5.6 * $k, .4 * $k, .4 * $k, U_GUN);
    helmet($s, $x, $y, 6.7 * $k, 1.12 * $k, $o['helmet'] ?? $suit, $o['visor'] ?? '#4fc3f7');
}

/** Rad in der Ebene y = const (Reifen mit Felge). */
function wheel(Scene $s, float $x, float $y, float $z, float $r, float $w, string $tire = '#2a221e'): void
{
    $s->poly($s->circY($x, $y - $w, $z, $r), '#1b1512');
    $s->poly($s->circY($x, $y, $z, $r), $tire, ' stroke="#1b0f0a" stroke-width=".5"');
    $s->poly($s->circY($x, $y, $z, $r * .82), 'none', ' stroke="#5d534e" stroke-width=".6" stroke-dasharray="1.2 1"');
    $s->poly($s->circY($x, $y + .01, $z, $r * .45), '#a89a90', ' stroke="#3b322d" stroke-width=".4"');
    $s->poly($s->circY($x, $y + .02, $z, $r * .15), '#544943');
}

/** Kettenlaufwerk entlang x, sichtbare Seite bei $y + $d. */
function track(Scene $s, float $x, float $y, float $len, float $d, float $h): void
{
    $s->box($x, $y, 0, $len, $d, $h, ['#5d534e', '#3b322d', '#2a221e']);
    $yy = $y + $d;
    for ($i = 0; $i < 5; ++$i) {
        $wx = $x + .55 + $i * ($len - 1.1) / 4;
        $s->poly($s->circY($wx, $yy + .01, $h / 2, $h * .34), '#93857d', ' stroke="#1b0f0a" stroke-width=".4"');
        $s->poly($s->circY($wx, $yy + .02, $h / 2, $h * .12), '#3b322d');
    }
    for ($t = $x + .2; $t < $x + $len; $t += .45) {
        $s->line([$t, $yy, 0], [$t, $yy, .18], '#1b1512', .6);
        $s->line([$t, $yy, $h - .15], [$t, $yy, $h], '#1b1512', .6);
    }
}

/** Gesteinshaufen (Kegel) an Bildschirmkoordinaten. */
function heap(Scene $s, float $x, float $y, float $z, float $r, float $h, array $c = ['#c9744a', '#a5532d', '#5e2a12']): void
{
    [$hx, $hy] = P($x, $y, $z);
    $w = $r * S * R2;
    $hh = $h * S;
    $g = $s->lin([[0, $c[0]], [.45, $c[1]], [1, $c[2]]]);
    $s->add(sprintf('<path d="M%s,%s L%s,%s Q%s,%s %s,%s L%s,%s A%s,%s 0 0 1 %s,%s Z" fill="%s" stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".45"/>', n($hx - $w), n($hy), n($hx - $w * .2), n($hy - $hh), n($hx), n($hy - $hh * 1.15), n($hx + $w * .2), n($hy - $hh), n($hx + $w), n($hy), n($w), n($w / 2), n($hx - $w), n($hy), $g));
}

$units = [];

// ------------------------------------------------------------------ Infanterie
$units['kolonialmiliz'] = static function (Scene $s): void {
    human($s, 0, .2, U_WHITE, ['accent' => '#ff7a3d', 'pack' => U_ORANGE, 'gun' => true, 'helmet' => U_ORANGE, 'k' => 1.25]);
};

$units['exomarine'] = static function (Scene $s): void {
    human($s, 0, .2, U_STEEL, ['accent' => '#ffb84d', 'pack' => U_DARK, 'exo' => true, 'gun' => true, 'legs' => U_DARK, 'helmet' => U_SAND, 'visor' => '#ffb84d', 'k' => 1.25]);
    [$px, $py] = P(-.8, -.8, 1.2);
    foreach ([[0, 4, 3], [-4, 7, 2.5], [4, 7, 2.5]] as [$dx, $dy, $r]) {
        $s->puff($px + $dx, $py + $dy, $r, .5);
    }
};

$units['tunnelspaeher'] = static function (Scene $s): void {
    // Tunnelmund hinter der Figur
    $s->tower(-1.2, -1.6, 0, 3.6, 3.0, 1.6, 3.6, ['#c26c3f', '#9a4a24', '#5e2a12']);
    $arch = [];
    for ($i = 0; $i <= 12; ++$i) {
        $t = M_PI * $i / 12;
        $arch[] = [-1.2 + 1.5 * cos($t), 1.5, 1.6 * sin($t) * 1.25];
    }
    $s->poly($arch, '#0d0806');
    $s->poly($arch, 'none', ' stroke="#67d391" stroke-width="1.6" stroke-opacity=".35" filter="url(#gl)"');
    human($s, .6, 1.4, U_STEALTH, ['accent' => '#4a4254', 'pack' => U_GUN, 'helmet' => U_STEALTH, 'visor' => '#67d391', 'k' => 1.15]);
};

$units['enterkommando'] = static function (Scene $s): void {
    // Flagge auf dem Rücken
    $s->beam([-1.2, -1.2, 3.5], [-1.2, -1.2, 10.4], .8, '#d9cabf');
    [$fx, $fy] = P(-1.2, -1.2, 10.3);
    $s->add(sprintf('<path d="M%s,%s Q%s,%s %s,%s Q%s,%s %s,%s L%s,%s Q%s,%s %s,%s Q%s,%s %s,%s Z" fill="#ff5d5d" stroke="#8a1f18" stroke-width=".5"/>', n($fx), n($fy), n($fx + 4), n($fy - 2), n($fx + 8), n($fy), n($fx + 12), n($fy + 2), n($fx + 16), n($fy), n($fx + 16), n($fy + 8), n($fx + 12), n($fy + 10), n($fx + 8), n($fy + 8), n($fx + 4), n($fy + 6), n($fx), n($fy + 8)));
    human($s, 0, .2, U_RED, ['accent' => '#ffd166', 'pack' => U_DARK, 'gun' => true, 'helmet' => U_STEEL, 'legs' => U_DARK, 'visor' => '#ffd166', 'k' => 1.2]);
    // Rammschild links
    $s->face([[-2.3, 2.0, .4], [-.7, 2.7, .4], [-.7, 2.7, 4.8], [-2.3, 2.0, 4.8]], U_STEEL[1]);
    $s->poly([[-2.3, 2.0, 4.8], [-.7, 2.7, 4.8], [-.5, 2.5, 4.8], [-2.1, 1.8, 4.8]], U_STEEL[0]);
    $s->poly([[-1.95, 2.15, 2.9], [-1.05, 2.55, 2.9], [-1.05, 2.55, 3.6], [-1.95, 2.15, 3.6]], '#ff5d5d');
    $s->poly([[-1.95, 2.15, 4.1], [-1.05, 2.55, 4.1], [-1.05, 2.55, 4.35], [-1.95, 2.15, 4.35]], '#1b1512');
};

// ------------------------------------------------------------------ Fahrzeuge
$units['regolithcrawler'] = static function (Scene $s): void {
    $s->shadowBox(-3.4, -2.2, 6.8, 4.4, 1.2);
    track($s, -3.4, -2.2, 6.8, .8, 1.3);
    $s->box(-3.2, -1.5, 1.0, 6.4, 3.0, .9, U_STEEL);
    $s->box(-3.2, -1.5, 1.9, 4.0, 3.0, 1.3, U_ORANGE);
    $s->onY(1.5, -3.0, .6, 2.3, 2.5, '#1b1512', ' opacity=".5"');
    heap($s, -1.2, 0, 3.2, 1.5, 1.2);
    $s->box(1.0, -1.3, 1.9, 2.1, 2.6, 1.9, U_WHITE);
    $s->winX(3.1, -1.0, 1.0, 2.6, 3.5, '#5ab9e5');
    $s->winY(1.3, 1.3, 2.7, 2.6, 3.5, '#5ab9e5');
    $s->box(1.4, -.9, 3.8, 1.2, 1.8, .2, U_DARK);
    $s->light(2.0, -.9, 4.1, '#ffb84d', .45);
    $s->light(2.0, .9, 4.1, '#ffb84d', .45);
    $s->light(3.15, -.9, 1.5, '#fff4c2', .45);
    $s->light(3.15, .9, 1.5, '#fff4c2', .45);
    track($s, -3.4, 1.5, 6.8, .8, 1.3);
};

$units['solarrover'] = static function (Scene $s): void {
    // Solarflügel links und rechts vom Rumpf
    $wing = static function (Scene $s, float $ya, float $yb, float $z): void {
        $s->poly([[-2.4, $yb, $z], [2.0, $yb, $z], [2.0, $yb, $z - .2], [-2.4, $yb, $z - .2]], '#8f8179');
        $s->poly([[2.0, $ya, $z], [2.0, $yb, $z], [2.0, $yb, $z - .2], [2.0, $ya, $z - .2]], '#6b5e57');
        $s->poly([[-2.4, $ya, $z], [2.0, $ya, $z], [2.0, $yb, $z], [-2.4, $yb, $z]], $s->lin([[0, '#7fc4ff'], [.5, '#2f6fb8'], [1, '#173c6b']]), ' stroke="#d9cabf" stroke-width=".6"');
        for ($i = 1; $i < 4; ++$i) {
            $xg = -2.4 + $i * 4.4 / 4;
            $s->line([$xg, $ya, $z + .01], [$xg, $yb, $z + .01], '#9fd0ff', .35, ' stroke-opacity=".7"');
        }
        $s->line([-2.4, ($ya + $yb) / 2, $z + .01], [2.0, ($ya + $yb) / 2, $z + .01], '#9fd0ff', .35, ' stroke-opacity=".7"');
        $s->poly([[-2.4, $ya, $z + .02], [-.4, $ya, $z + .02], [-2.4, ($ya + $yb) / 2, $z + .02]], '#ffffff', ' opacity=".25"');
    };
    $s->shadowBox(-3.0, -4.6, 5.6, 9.2, .6);
    foreach ([-2.0, 0, 2.0] as $x) {
        wheel($s, $x, -1.4, .75, .75, .4);
    }
    $s->beam([-.2, -1.2, 2.1], [-.2, -1.9, 2.6], .8, '#93857d');
    $wing($s, -4.6, -1.9, 2.7);
    $s->box(-2.6, -1.3, 1.1, 5.2, 2.6, 1.0, U_WHITE);
    $s->winY(1.3, -2.2, -.8, 1.4, 1.8, '#ffb84d');
    $s->box(-2.2, -.8, 2.1, 1.4, 1.6, .5, U_STEEL);
    // Mast mit Kamerakopf
    $s->beam([1.8, 0, 2.1], [1.8, 0, 5.4], .9, '#d9cabf');
    $s->box(1.4, -.4, 5.4, .8, .8, .6, U_WHITE);
    $s->winX(2.2, -.2, .2, 5.55, 5.85, '#4fc3f7');
    $s->light(1.8, 0, 6.2, '#ffb84d', .4);
    $s->beam([-.2, 1.2, 2.1], [-.2, 1.9, 2.6], .8, '#93857d');
    $wing($s, 1.9, 4.6, 2.7);
    foreach ([-2.0, 0, 2.0] as $x) {
        wheel($s, $x, 1.75, .75, .75, .4);
    }
};

$units['staublaeufer'] = static function (Scene $s): void {
    [$dx, $dy] = P(-3.2, .6, .6);
    foreach ([[0, 0, 5], [-6, -3, 4], [-3, 4, 4]] as [$ox, $oy, $r]) {
        $s->puff($dx + $ox, $dy + $oy, $r, .55);
    }
    $s->shadowBox(-2.6, -1.9, 5.2, 3.8, .8);
    wheel($s, -1.8, -1.6, 1.05, 1.05, .55);
    wheel($s, 1.9, -1.6, 1.05, 1.05, .55);
    $s->box(-2.4, -1.2, 1.0, 4.8, 2.4, .8, U_ORANGE);
    $s->box(1.4, -1.0, 1.8, 1.1, 2.0, .4, U_ORANGE);
    // Sitze
    $s->box(-1.4, -.9, 1.8, .8, .7, 1.0, U_DARK);
    $s->box(-1.4, .2, 1.8, .8, .7, 1.0, U_DARK);
    // Überrollbügel
    foreach ([[-1.6, -1.1], [-1.6, 1.1], [.6, -1.1], [.6, 1.1]] as [$x, $y]) {
        $s->beam([$x, $y, 1.8], [$x + .3, $y * .8, 3.6], .8, '#3b322d');
    }
    $s->beam([-1.3, -.88, 3.6], [-1.3, .88, 3.6], .8, '#3b322d');
    $s->beam([.9, -.88, 3.6], [.9, .88, 3.6], .8, '#3b322d');
    $s->beam([-1.3, -.88, 3.6], [.9, -.88, 3.6], .8, '#3b322d');
    $s->beam([-1.3, .88, 3.6], [.9, .88, 3.6], .8, '#3b322d');
    $s->beam([-2.0, -.9, 2.0], [-2.4, -.9, 5.8], .5, '#d9cabf');
    [$fx, $fy] = P(-2.4, -.9, 5.8);
    $s->polyS([[$fx, $fy], [$fx + 6, $fy + 2], [$fx, $fy + 4]], '#ffb84d');
    $s->light(2.45, -.7, 1.7, '#fff4c2', .45);
    $s->light(2.45, .7, 1.7, '#fff4c2', .45);
    wheel($s, -1.8, 1.95, 1.05, 1.05, .55);
    wheel($s, 1.9, 1.95, 1.05, 1.05, .55);
};

$units['olympuslaeufer'] = static function (Scene $s): void {
    $s->shadowEll(0, 0, 3.0, 1.5);
    $leg = static function (Scene $s, float $sx, float $sy): void {
        $hip = [$sx * 1.3, $sy * 1.1, 4.6];
        $knee = [$sx * 2.7, $sy * 2.4, 5.6];
        $foot = [$sx * 3.0, $sy * 2.8, .2];
        $s->beam($hip, $knee, 3.4, '#93857d');
        $s->beam($knee, $foot, 2.8, '#a89a90');
        $s->ellipse($knee[0], $knee[1], $knee[2], .5, '#544943', ' stroke="#1b0f0a" stroke-width=".4"');
        $s->box($foot[0] - .45, $foot[1] - .45, 0, .9, .9, .35, U_DARK);
    };
    $leg($s, -1, -1);
    $leg($s, 1, -1);
    $leg($s, -1, 1);
    $s->box(-1.7, -1.5, 4.0, 3.4, 3.0, 1.8, U_STEEL);
    $s->box(-1.3, -1.1, 5.8, 2.4, 2.2, .7, U_SAND);
    $s->winX(1.7, -.9, .9, 4.5, 5.2, '#ffb84d');
    $s->onY(1.5, -1.4, 1.4, 4.3, 4.55, '#ffb84d');
    // Kanone
    $s->beam([1.0, -.3, 6.2], [4.6, -.3, 7.0], 1.8, '#544943');
    $s->beam([4.2, -.3, 6.9], [4.9, -.3, 7.05], 2.4, '#3b322d');
    $s->light(-.5, 0, 6.6, '#ff5d5d', .45);
    $leg($s, 1, 1);
};

$units['railguncrawler'] = static function (Scene $s): void {
    $s->shadowBox(-3.0, -2.1, 6.0, 4.2, 1.0);
    track($s, -3.0, -2.1, 6.0, .8, 1.2);
    $s->box(-2.8, -1.4, .9, 5.6, 2.8, 1.0, U_DARK);
    $s->cyl(-.6, 0, 1.9, 1.5, .8, U_STEEL);
    $s->box(-1.6, -1.0, 2.7, 2.4, 2.0, 1.0, U_STEEL);
    // Doppelschiene mit Energiefeld
    $a1 = [-.4, -.55, 3.4];
    $b1 = [4.6, -.55, 8.0];
    $a2 = [-.4, .55, 3.4];
    $b2 = [4.6, .55, 8.0];
    $s->beam($a1, $b1, 1.4, '#6b5e57');
    $s->glowLine([[.2, 0, 3.9], [4.4, 0, 7.8]], '#4fc3f7', 1.0);
    foreach ([.25, .5, .75] as $f) {
        $p = [$a1[0] + ($b1[0] - $a1[0]) * $f, 0, $a1[2] + ($b1[2] - $a1[2]) * $f];
        $s->ellipse($p[0], $p[1], $p[2] - .3, .75, 'none', ' stroke="#86c0ff" stroke-width="1.2" opacity=".8"');
    }
    $s->beam($a2, $b2, 1.4, '#93857d');
    $s->light(4.7, 0, 8.1, '#d6f4ff', .8);
    $s->light(-1.4, 1.0, 3.8, '#4fc3f7', .35);
    track($s, -3.0, 1.3, 6.0, .8, 1.2);
};

// --------------------------------------------------------------- Flugeinheiten
$units['rotordrohne'] = static function (Scene $s): void {
    $s->ellipse(.4, -.1, 0, 2.4, '#000', ' opacity=".35" filter="url(#bl)"');
    $z = 3.6;
    foreach ([[2.4, 0], [0, -2.4], [-2.4, 0], [0, 2.4]] as $i => [$hx, $hy]) {
        if ($i === 3) {
            $s->box(-.8, -.8, $z - .6, 1.6, 1.6, .9, U_WHITE);
            $s->onY(.8, -.4, .4, $z - .35, $z + .05, '#6cb8ff');
            $s->cyl(0, 0, $z - 1.3, .45, .7, U_DARK);
            $s->light(.32, .32, $z - 1.0, '#4fc3f7', .45);
        }
        $s->beam([0, 0, $z], [$hx, $hy, $z], 1.3, '#d9cabf');
        $s->cyl($hx, $hy, $z, .3, .45, U_DARK);
        $s->ellipse($hx, $hy, $z + .5, 1.7, '#e8f4ff', ' opacity=".28" stroke="#ffffff" stroke-opacity=".5" stroke-width=".5"');
        [$cx, $cy, $rx, $ry] = $s->ell($hx, $hy, $z + .5, 1.65);
        $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#3b322d" stroke-width="1" stroke-linecap="round"/>', n($cx - $rx * .9), n($cy + $ry * .3), n($cx + $rx * .9), n($cy - $ry * .3)));
    }
    $s->light(0, 0, $z + .35, '#ff5d5d', .45);
};

$units['duennluftgleiter'] = static function (Scene $s): void {
    $s->poly([[-.6, -5.0, 0], [1.0, -5.0, 0], [1.0, 5.0, 0], [-.6, 5.0, 0]], '#000', ' opacity=".3" filter="url(#bl)"');
    $s->ellipse(.4, 0, 0, 1.6, '#000', ' opacity=".3" filter="url(#bl)"');
    $z = 5.2;
    // Leitwerk hinten
    $s->poly([[-3.6, 0, $z], [-2.6, 0, $z], [-3.7, 0, $z + 1.8]], U_ORANGE[1], ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".4"');
    $s->poly([[-3.7, -1.6, $z + .1], [-2.9, -1.6, $z + .1], [-2.9, 1.6, $z + .1], [-3.7, 1.6, $z + .1]], U_WHITE[1], ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".4"');
    // Rumpf
    $s->box(-3.4, -.35, $z - .4, 6.4, .7, .7, U_WHITE);
    // Tragfläche
    $s->poly([[-.4, 5.6, $z + .3], [.9, 5.6, $z + .3], [.9, 5.6, $z + .1], [-.4, 5.6, $z + .1]], '#a89a90');
    $s->poly([[.9, -5.6, $z + .3], [.9, 5.6, $z + .3], [.9, 5.6, $z + .1], [.9, -5.6, $z + .1]], '#8f8179');
    $s->poly([[-.4, -5.6, $z + .3], [.9, -5.6, $z + .3], [.9, 5.6, $z + .3], [-.4, 5.6, $z + .3]], $s->lin([[0, '#ffffff'], [1, '#d9cabf']], true), ' stroke="#1b0f0a" stroke-opacity=".35" stroke-width=".45"');
    foreach ([-4.5, 4.5] as $y) {
        $s->poly([[-.4, $y, $z + .31], [.9, $y, $z + .31], [.9, $y + .5, $z + .31], [-.4, $y + .5, $z + .31]], '#ff7a3d');
    }
    // Kanzel und Propeller
    $s->box(.6, -.32, $z + .3, 1.4, .64, .45, ['#bfefff', '#5ab9e5', '#2b6f9c']);
    $s->poly($s->circX(3.1, 0, $z - .05, 1.5), '#e8f4ff', ' opacity=".3" stroke="#ffffff" stroke-opacity=".5" stroke-width=".5"');
    $s->beam([3.1, -1.4, $z - .05], [3.1, 1.4, $z - .05], .9, '#3b322d');
    $s->cyl(3.0, 0, $z - .3, .22, .5, U_DARK);
    $s->light(.2, -5.4, $z + .4, '#ff5d5d', .4);
    $s->light(.2, 5.4, $z + .4, '#67d391', .4);
};

$units['skyhopper'] = static function (Scene $s): void {
    $s->ellipse(.5, 0, 0, 2.6, '#ffb84d', ' opacity=".35" filter="url(#bl)"');
    [$gx, $gy] = P(0, 0, .2);
    foreach ([[-9, -2, 5], [9, -1, 5], [0, 3, 5], [-5, 3, 4], [6, 3, 4]] as [$ox, $oy, $r]) {
        $s->puff($gx + $ox, $gy + $oy, $r, .65);
    }
    foreach ([[-.6, -.6], [.9, -.6], [-.6, .9]] as [$lx, $ly]) {
        $s->beam([$lx * .7, $ly * .7, 2.6], [$lx * 2.4, $ly * 2.4, 0], .9, '#d9cabf');
    }
    [$cx, $yb] = P(0, 0, 1.4);
    $rr = .95 * S * R2;
    $flame = $s->lin([[0, '#fff4c2'], [.5, '#ffb84d'], [1, '#ff7a3d', 0]], true);
    $s->add(sprintf('<path d="M%s,%s Q%s,%s %s,%s Q%s,%s %s,%s Z" fill="%s"/>', n($cx - 4), n($yb), n($cx - 2), n($yb + 9), n($cx), n($yb + 14), n($cx + 2), n($yb + 9), n($cx + 4), n($yb), $flame));
    $s->cyl(0, 0, 1.4, .95, 6.6, U_WHITE);
    $s->cyl(0, 0, 5.6, .96, .4, U_BLUE);
    $s->cyl(0, 0, 2.2, .96, .25, U_BLUE);
    [, $top] = P(0, 0, 8.0);
    $nose = $s->lin([[0, '#e4dcd6'], [.3, '#ffffff'], [1, '#a89a90']]);
    $s->add(sprintf('<path d="M%s,%s Q%s,%s %s,%s Q%s,%s %s,%s A%s,%s 0 0 1 %s,%s Z" fill="%s" stroke="#1b0f0a" stroke-opacity=".35" stroke-width=".45"/>', n($cx - $rr), n($top), n($cx - $rr * .7), n($top - 9), n($cx), n($top - 15), n($cx + $rr * .7), n($top - 9), n($cx + $rr), n($top), n($rr), n($rr / 2), n($cx - $rr), n($top), $nose));
    $s->add(sprintf('<circle cx="%s" cy="%s" r="2.4" fill="#5ab9e5" stroke="#1b0f0a" stroke-width=".5"/><circle cx="%s" cy="%s" r=".8" fill="#fff"/>', n($cx - 1.5), n($top + 6), n($cx - 2.2), n($top + 5.3)));
    foreach ([-1, 1] as $side) {
        $s->polyS([[$cx + $side * $rr, $yb - 12], [$cx + $side * ($rr + 7), $yb + 1], [$cx + $side * $rr, $yb - 1]], $side < 0 ? '#d94f43' : '#a3362d', ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".4"');
    }
    $s->polyS([[$cx - 1.1, $yb - 8], [$cx + 1.1, $yb - 8], [$cx + .7, $yb + 5], [$cx - .7, $yb + 5]], '#ff7a6b');
};

// ------------------------------------------------------------------ Anlagen
$units['regolithmine'] = static function (Scene $s): void {
    $s->ellipse(0, 0, 0, 3.2, '#d6844f', ' opacity=".5"');
    heap($s, 0, 0, 0, 3.0, .8, ['#d6844f', '#b5602f', '#7a3418']);
    $d = $s->dome(0, 0, .5, 2.1, $s->rad([[0, '#c2b5ad'], [.5, '#6b5e57'], [1, '#2a221e']], .35, .3, .85));
    $s->domeFrame($d, '#1b1512', .5, [.45], [45, 90, 135]);
    $s->domeHighlight($d, .45);
    foreach ([[0, 0, 3.3, 0, 0, 4.4], [-1.2, -1.2, 2.6, -1.6, -1.6, 3.3], [1.2, -1.2, 2.6, 1.6, -1.6, 3.3], [-1.2, 1.2, 2.6, -1.6, 1.6, 3.3], [1.2, 1.2, 2.6, 1.6, 1.6, 3.3], [1.7, 0, 1.9, 2.4, 0, 2.3], [0, 1.7, 1.9, 0, 2.4, 2.3]] as [$x1, $y1, $z1, $x2, $y2, $z2]) {
        $s->beam([$x1, $y1, $z1], [$x2, $y2, $z2], .9, '#d9cabf');
        $s->ellipse($x2, $y2, $z2, .18, '#ff5d5d');
    }
    $s->light(0, 0, 4.6, '#ff5d5d', .7);
    heap($s, 1.6, 2.2, 0, 1.2, .5, ['#d6844f', '#b5602f', '#7a3418']);
};

$units['empmine'] = static function (Scene $s): void {
    $s->shadowEll(0, 0, 2.8, .6);
    $s->cyl(0, 0, 0, 2.8, .6, U_DARK);
    $s->cyl(0, 0, .6, 2.2, .35, U_STEEL);
    [$cx, $cy, $rx, $ry] = $s->ell(0, 0, .97, 1.7);
    $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="#6cb8ff" stroke-width="4" stroke-opacity=".45" filter="url(#gl)"/><ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="none" stroke="#c8e6ff" stroke-width="1.2"/>', n($cx), n($cy), n($rx), n($ry), n($cx), n($cy), n($rx), n($ry)));
    $d = $s->dome(0, 0, .95, .8, $s->rad([[0, '#ffffff'], [.5, '#86c0ff'], [1, '#2f5fa3']], .35, .3, .85));
    $s->domeHighlight($d, .7);
    foreach ([[-2.5, 1.2, 1.3, 2.4, 2.8, 5.2], [2.2, -1.6, 1.2, 2.8, -1.4, 5.6], [.4, .4, 1.6, -2.6, -2.0, 6.2]] as [$x1, $y1, $z1, $x2, $y2, $z2]) {
        $pts = [];
        for ($i = 0; $i <= 5; ++$i) {
            $f = $i / 5;
            $pts[] = [$x1 + ($x2 - $x1) * $f + ($i % 2 ? .35 : -.35), $y1 + ($y2 - $y1) * $f, $z1 + ($z2 - $z1) * $f];
        }
        $s->glowLine($pts, '#86c0ff', .8);
        $s->polyline($pts, '#ffffff', .35);
    }
};

$units['laserturm'] = static function (Scene $s): void {
    $s->shadowEll(0, 0, 2.6, 1.6);
    $s->cyl(0, 0, 0, 2.6, .8, U_DARK);
    $s->cyl(0, 0, .8, 1.3, 1.8, U_STEEL);
    $s->box(-1.6, -1.4, 2.6, 3.0, 2.8, 1.6, U_HAB);
    $s->onY(1.4, -1.6, 1.4, 3.6, 3.8, '#67d391');
    $s->winX(1.4, -1.0, 0, 3.3, 3.9, '#ff5d5d');
    $s->box(-1.2, -1.0, 4.2, 1.6, 2.0, .5, U_STEEL);
    // Lauf und Strahl
    $s->beam([1.3, .5, 3.6], [3.4, .5, 5.0], 2.2, '#544943');
    $s->beam([3.3, .5, 4.95], [3.9, .5, 5.3], 2.8, '#3b322d');
    $s->glowLine([[3.9, .5, 5.3], [7.4, .5, 7.6], [10.5, .5, 9.6]], '#ff5d5d', 1.4);
    $s->polyline([[3.9, .5, 5.3], [10.5, .5, 9.6]], '#ffffff', .5);
    $s->light(3.9, .5, 5.3, '#ff8a7a', 1.0);
};

$units['abfangbatterie'] = static function (Scene $s): void {
    $s->shadowBox(-2.6, -2.4, 4.4, 4.4, 1.4);
    $s->box(-2.6, -2.4, 0, 4.4, 4.4, .8, U_DARK);
    $s->cyl(-.4, -.2, .8, 1.4, .6, U_STEEL);
    // Werferkasten, schräg nach vorne
    $s->face([[1.6, -1.6, 2.2], [1.6, 1.4, 2.2], [1.6, 1.4, 4.6], [1.6, -1.6, 4.6]], U_OLIVE[2]);
    $s->face([[-1.8, 1.4, 1.6], [1.6, 1.4, 2.2], [1.6, 1.4, 4.6], [-1.8, 1.4, 4.0]], U_OLIVE[1]);
    $s->face([[-1.8, -1.6, 4.0], [1.6, -1.6, 4.6], [1.6, 1.4, 4.6], [-1.8, 1.4, 4.0]], U_OLIVE[0], false);
    foreach ([-.9, .1, 1.0] as $ty) {
        foreach ([2.9, 3.9] as $tz) {
            $s->poly($s->circX(1.61, $ty, $tz, .38), '#1b1512', ' stroke="#3b322d" stroke-width=".5"');
            $s->poly($s->circX(1.62, $ty, $tz, .2), '#ff5d5d', ' opacity=".7"');
        }
    }
    // Startende Abfangrakete
    $s->glowLine([[2.2, .1, 4.4], [5.0, .1, 9.6]], '#ffb84d', .8);
    [$mx, $my] = P(5.2, .1, 10.0);
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round"/>', n($mx - 3), n($my + 6), n($mx + 1), n($my - 2)));
    $s->polyS([[$mx + 1, $my - 2], [$mx + 3.2, $my - 6], [$mx - .4, $my - 3]], '#ff5d5d');
    // Radarpaneel
    $s->beam([-2.2, -2.0, .8], [-2.2, -2.0, 5.4], .8, '#93857d');
    $s->poly([[-2.2, -3.2, 5.0], [-2.2, -.8, 5.0], [-2.2, -.8, 6.6], [-2.2, -3.2, 6.6]], '#2f5fa3', ' stroke="#d9cabf" stroke-width=".6"');
    $s->light(-2.2, -2.0, 6.9, '#67d391', .45);
};

// ------------------------------------------------------------------ Raketen
$units['phobosrakete'] = static function (Scene $s): void {
    // Phobos im Hintergrund
    $moon = $s->rad([[0, '#d9c2b0'], [.6, '#8a776d'], [1, '#4a3d36']], .35, .3, .8);
    $s->add(sprintf('<ellipse cx="36" cy="28" rx="12" ry="9" fill="%s" transform="rotate(-20 36 28)"/>', $moon));
    foreach ([[32, 26, 2.2], [40, 31, 1.5], [37, 23, 1.1]] as [$x, $y, $r]) {
        $s->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="#4a3d36" opacity=".6"/>', $x, $y, $r));
    }
    $s->ellipse(.6, 0, 0, 2.4, '#000', ' opacity=".3" filter="url(#bl)"');
    // Rauchspur
    foreach ([[38, 98, 5], [45, 92, 5.5], [52, 86, 5]] as [$x, $y, $r]) {
        $s->puff($x, $y, $r, .6);
    }
    $a = [56, 82];
    $b = [96, 42];
    $ux = ($b[0] - $a[0]) / 56.6;
    $uy = ($b[1] - $a[1]) / 56.6;
    [$nx, $ny] = [-$uy, $ux];
    $flame = $s->lin([[0, '#ff7a3d', 0], [.6, '#ffb84d'], [1, '#fff4c2']]);
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="%s" stroke-width="5" stroke-linecap="round"/>', n($a[0] - $ux * 12), n($a[1] - $uy * 12), n($a[0]), n($a[1]), $flame));
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#1b0f0a" stroke-width="8.2" stroke-opacity=".45" stroke-linecap="round"/>', n($a[0]), n($a[1]), n($b[0]), n($b[1])));
    $body = $s->lin([[0, '#ffffff'], [.5, '#e4dcd6'], [1, '#a89a90']], true);
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#e4dcd6" stroke-width="7.2" stroke-linecap="round"/>', n($a[0]), n($a[1]), n($b[0]), n($b[1])));
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" transform="translate(-1.2 -1.2)"/>', n($a[0]), n($a[1]), n($b[0]), n($b[1])));
    $s->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="#d94f43" stroke-width="7.3"/>', n($a[0] + $ux * 22), n($a[1] + $uy * 22), n($a[0] + $ux * 26), n($a[1] + $uy * 26)));
    $tip = [$b[0] + $ux * 9, $b[1] + $uy * 9];
    $s->polyS([[$b[0] + $nx * 3.6, $b[1] + $ny * 3.6], $tip, [$b[0] - $nx * 3.6, $b[1] - $ny * 3.6]], '#ff5d5d', ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".5"');
    foreach ([-1, 1] as $side) {
        $s->polyS([[$a[0] + $ux * 2, $a[1] + $uy * 2], [$a[0] + $nx * 9 * $side - $ux * 2, $a[1] + $ny * 9 * $side - $uy * 2], [$a[0] + $ux * 10, $a[1] + $uy * 10]], '#a3362d', ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".4"');
    }
};

$units['deimoslanze'] = static function (Scene $s): void {
    $moon = $s->rad([[0, '#e6d2c2'], [.6, '#9c877b'], [1, '#54453d']], .35, .3, .8);
    $s->add(sprintf('<circle cx="98" cy="24" r="7" fill="%s"/>', $moon));
    // Einschlag
    $s->ellipse(0, 0, 0, 3.6, '#ff7a3d', ' opacity=".55" filter="url(#bl)"');
    $s->ellipse(0, 0, .02, 2.2, '#5e2410');
    [$cx, $cy, $rx, $ry] = $s->ell(0, 0, .02, 2.2);
    $s->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="#ffd166" stroke-width="1.4"/>', n($cx - $rx), n($cy), n($rx), n($ry), n($cx + $rx), n($cy)));
    $s->ellipse(0, 0, .03, 1.1, '#fff4c2', ' filter="url(#gl)"');
    mt_srand(31);
    for ($i = 0; $i < 10; ++$i) {
        $a = mt_rand(0, 628) / 100;
        [$px, $py] = P(cos($a) * 2.6, sin($a) * 2.6, mt_rand(5, 30) / 10);
        $s->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s"/>', n($px), n($py), n(mt_rand(6, 14) / 10), mt_rand(0, 1) ? '#ffb84d' : '#8a3d1c'));
    }
    // Wolframstab mit Glutspur
    $trail = $s->lin([[0, '#ff7a3d', 0], [.6, '#ffb84d', .7], [1, '#fff4c2']]);
    $s->add(sprintf('<line x1="112" y1="4" x2="%s" y2="%s" stroke="%s" stroke-width="10" stroke-linecap="round" filter="url(#gl)"/>', n($cx + 8), n($cy - 16), $trail));
    $s->add(sprintf('<line x1="104" y1="10" x2="%s" y2="%s" stroke="#e8e1dc" stroke-width="4.2" stroke-linecap="round"/>', n($cx + 8), n($cy - 16)));
    $s->add(sprintf('<line x1="104" y1="10" x2="%s" y2="%s" stroke="#ffffff" stroke-width="1.3" stroke-linecap="round" transform="translate(-.8 -.6)"/>', n($cx + 8), n($cy - 16)));
    $s->add(sprintf('<circle cx="%s" cy="%s" r="5" fill="#fff4c2" filter="url(#gl)"/>', n($cx + 8), n($cy - 16)));
    foreach ([[-14, -6, 5], [12, -5, 5], [-6, -12, 4.5]] as [$dx, $dy, $r]) {
        $s->puff($cx + $dx, $cy + $dy, $r, .7);
    }
};

// ------------------------------------------------------------------- Ausgabe
$target = $argv[1] ?? dirname(__DIR__, 2) . '/public/image/units';
$only = $argv[2] ?? null;
$config = require dirname(__DIR__, 2) . '/config/game.php';
$count = 0;
foreach ($units as $type => $draw) {
    if ($only !== null && $only !== $type) {
        continue;
    }
    $s = new Scene();
    base($s, $rims[$config['units'][$type]['category']], $type);
    $draw($s);
    // Etwas vergrößert, damit die Einheiten auch als 32-px-Icon gut erkennbar sind.
    $svg = $s->svg('translate(64 93) scale(1.3) translate(-64 -82)');
    if (simplexml_load_string($svg) === false) {
        fwrite(STDERR, "Ungültiges SVG: {$type}\n");
        exit(1);
    }
    file_put_contents($target . '/' . \MarsBattle\Game\Catalog::imageName('units', $type) . '.svg', $svg);
    ++$count;
}
$missing = array_diff(array_keys($config['units']), array_keys($units));
if ($missing !== []) {
    fwrite(STDERR, 'Ohne Icon: ' . implode(', ', $missing) . "\n");
    exit(1);
}
echo "{$count} Icons geschrieben.\n";
