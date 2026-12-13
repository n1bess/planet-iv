<?php

declare(strict_types=1);

// Erzeugt alle Oberflächen-Symbole (Navigation, Status, Post, Forum, Konto, Karte),
// Forschungs- und Wettersymbole, Smilies sowie Logo/Favicon als SVG.
// Aufruf: php tools/icons/ui.php
// Stil: glänzende 2,5D-Symbole mit Verläufen, Kontur, Glanzlicht und leichtem Schlagschatten.
// Die Eigengröße (width/height) entspricht der Größe der früheren Rastergrafik,
// damit Stellen ohne CSS-Größe unverändert aussehen.

$root = dirname(__DIR__, 2) . '/public';

/** Zähler für eindeutige IDs innerhalb einer Datei. */
final class Ids
{
    public static int $n = 0;
    /** @var list<string> */
    public static array $defs = [];

    public static function reset(): void
    {
        self::$n = 0;
        self::$defs = [];
    }
}

function lg(array $stops, bool $vertical = true): string
{
    $id = 'g' . ++Ids::$n;
    $s = '';
    foreach ($stops as $st) {
        $s .= sprintf('<stop offset="%s" stop-color="%s"%s/>', $st[0], $st[1], isset($st[2]) ? ' stop-opacity="' . $st[2] . '"' : '');
    }
    Ids::$defs[] = sprintf('<linearGradient id="%s" x1="0" y1="0" x2="%s" y2="%s">%s</linearGradient>', $id, $vertical ? 0 : 1, $vertical ? 1 : 0, $s);

    return "url(#{$id})";
}

function rg(array $stops, float $cx = .38, float $cy = .3, float $r = .75): string
{
    $id = 'g' . ++Ids::$n;
    $s = '';
    foreach ($stops as $st) {
        $s .= sprintf('<stop offset="%s" stop-color="%s"%s/>', $st[0], $st[1], isset($st[2]) ? ' stop-opacity="' . $st[2] . '"' : '');
    }
    Ids::$defs[] = sprintf('<radialGradient id="%s" cx="%s" cy="%s" r="%s">%s</radialGradient>', $id, $cx, $cy, $r, $s);

    return "url(#{$id})";
}

function clip(string $shape): string
{
    $id = 'c' . ++Ids::$n;
    Ids::$defs[] = "<clipPath id=\"{$id}\">{$shape}</clipPath>";

    return "url(#{$id})";
}

function svg(int $w, int $h, string $body, bool $shadow = true): string
{
    $filter = '<filter id="ds" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="1.6" stdDeviation="1.3" flood-color="#000" flood-opacity=".45"/></filter>'
        . '<filter id="gl" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="2"/></filter>';

    return sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="%d" height="%d"><defs>%s%s</defs>%s%s%s</svg>' . "\n",
        $w,
        $h,
        $filter,
        implode('', Ids::$defs),
        $shadow ? '<g filter="url(#ds)">' : '',
        $body,
        $shadow ? '</g>' : '',
    );
}

/** Glanzlicht oben auf runden Formen. */
function gloss(float $cx, float $cy, float $rx, float $ry, float $op = .55): string
{
    return sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s" opacity="%s"/>', $cx, $cy, $rx, $ry, lg([[0, '#ffffff', .95], [1, '#ffffff', 0]]), $op);
}

/** Glänzende runde Plakette. */
function badge(string $light, string $mid, string $dark, string $inner, float $r = 27): string
{
    return sprintf('<circle cx="32" cy="32" r="%s" fill="%s" stroke="%s" stroke-width="1.6"/>', $r, rg([[0, $light], [.55, $mid], [1, $dark]]), $dark)
        . gloss(32, 32 - $r * .45, $r * .66, $r * .36) . $inner;
}

function star(float $cx, float $cy, float $r1, float $r2, int $n = 5): string
{
    $p = [];
    for ($i = 0; $i < $n * 2; ++$i) {
        $r = $i % 2 === 0 ? $r1 : $r2;
        $a = -M_PI / 2 + $i * M_PI / $n;
        $p[] = round($cx + cos($a) * $r, 1) . ',' . round($cy + sin($a) * $r, 1);
    }

    return implode(' ', $p);
}

function gear(float $cx, float $cy, float $ro, float $ri, int $teeth): string
{
    $d = '';
    $step = 2 * M_PI / $teeth;
    for ($i = 0; $i < $teeth; ++$i) {
        $a = $i * $step;
        foreach ([[-.5, $ri], [-.28, $ro], [.28, $ro], [.5, $ri]] as $k => [$f, $r]) {
            $x = round($cx + cos($a + $f * $step) * $r, 1);
            $y = round($cy + sin($a + $f * $step) * $r, 1);
            $d .= ($i === 0 && $k === 0 ? 'M' : 'L') . "{$x},{$y} ";
        }
    }

    return $d . 'Z';
}

/** Briefumschlag. */
function envelope(): string
{
    return sprintf('<rect x="6" y="16" width="52" height="34" rx="4" fill="%s" stroke="#6b5e57" stroke-width="1.6"/>', lg([[0, '#ffffff'], [1, '#d9cabf']]))
        . '<path d="M8 48 L26 31 M56 48 L38 31" stroke="#b5a89f" stroke-width="1.6" fill="none"/>'
        . sprintf('<path d="M7 18 L32 37 L57 18" fill="%s" stroke="#8f8179" stroke-width="1.8" stroke-linejoin="round"/>', lg([[0, '#f6efe9'], [1, '#e2d6cd']]));
}

/** Kolonist als Brustbild (Helm mit Visier). */
function bust(float $dx = 0, float $dy = 0, float $k = 1): string
{
    $t = sprintf(' transform="translate(%s %s) scale(%s)"', $dx, $dy, $k);

    return "<g{$t}>"
        . sprintf('<path d="M8 62 Q8 42 32 40 Q56 42 56 62Z" fill="%s" stroke="#6b5e57" stroke-width="1.5"/>', lg([[0, '#ffffff'], [1, '#bfb2a9']]))
        . sprintf('<path d="M20 44 Q32 50 44 44 L46 48 Q32 55 18 48Z" fill="%s"/>', lg([[0, '#ffa066'], [1, '#d9622a']]))
        . sprintf('<circle cx="32" cy="24" r="16" fill="%s" stroke="#6b5e57" stroke-width="1.5"/>', rg([[0, '#ffffff'], [.6, '#ece4de'], [1, '#a89a90']]))
        . sprintf('<ellipse cx="32" cy="27" rx="11.5" ry="7.5" fill="%s" stroke="#1b3a55" stroke-width="1.2"/>', lg([[0, '#c8f1ff'], [.4, '#4fb3e6'], [1, '#14476e']]))
        . '<ellipse cx="27" cy="24.5" rx="4" ry="1.8" fill="#fff" opacity=".8"/>'
        . '</g>';
}

/** Wolke (Grundlinie unten flach). */
function cloud(string $fill, string $stroke, float $dx = 0, float $dy = 0, float $k = 1): string
{
    return sprintf('<path d="M14 44 A10 10 0 0 1 15 25 A14 14 0 0 1 42 19 A11 11 0 0 1 52 44 Z" fill="%s" stroke="%s" stroke-width="1.6" stroke-linejoin="round" transform="translate(%s %s) scale(%s)"/>', $fill, $stroke, $dx, $dy, $k);
}

function drop(float $x, float $y, float $s = 1): string
{
    return sprintf('<path d="M%s %s q-4 6 -4 9 a4 4 0 0 0 8 0 q0 -3 -4 -9Z" fill="%s" stroke="#174f80" stroke-width="1" transform="rotate(15 %s %s) scale(1)"/>', $x, $y, lg([[0, '#c8f1ff'], [1, '#2b8bc9']]), $x, $y);
}

function smileyFace(string $l = '#fff3b0', string $m = '#ffd23f', string $d = '#e09a12', string $line = '#8a5a00'): string
{
    return sprintf('<circle cx="32" cy="33" r="28" fill="%s" stroke="%s" stroke-width="2.5"/>', rg([[0, $l], [.55, $m], [1, $d]]), $line)
        . gloss(32, 18, 17, 9, .5);
}

const EYE_L = '<ellipse cx="23" cy="27" rx="3.6" ry="5.4" fill="#4a2c00"/>';
const EYE_R = '<ellipse cx="41" cy="27" rx="3.6" ry="5.4" fill="#4a2c00"/>';
const MOUTH = ' fill="none" stroke="#4a2c00" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"';

$icons = [];

// ------------------------------------------------------------------ Logo
// Planet IV: Logo und Favicon zeigen nur den roten Planeten – ohne Schrift, Ring oder Monde.
$planet = static function (): string {
    $fill = rg([[0, '#ffc59a'], [.35, '#f0773a'], [.75, '#b3441a'], [1, '#5e1f0b']], .36, .32, .78);
    $clipId = clip('<circle cx="32" cy="32" r="26"/>');

    return sprintf('<circle cx="32" cy="32" r="26" fill="%s"/>', $fill)
        . sprintf('<g clip-path="%s" opacity=".55"><ellipse cx="23" cy="30" rx="10" ry="4.5" fill="#7a2a10" transform="rotate(-15 23 30)"/><ellipse cx="43" cy="39" rx="8" ry="3.4" fill="#7a2a10" transform="rotate(10 43 39)"/><ellipse cx="35" cy="21" rx="6" ry="2.3" fill="#7a2a10"/><path d="M9 46 Q32 53 56 41" stroke="#7a2a10" stroke-width="3.4" fill="none"/></g>', $clipId)
        . sprintf('<g clip-path="%s"><ellipse cx="32" cy="7" rx="10.5" ry="3.6" fill="#fff4ec" opacity=".9"/><circle cx="49" cy="46" r="28" fill="#000" opacity=".25"/></g>', $clipId)
        . gloss(25, 18, 12, 6, .45)
        . '<circle cx="32" cy="32" r="26" fill="none" stroke="#4a1808" stroke-width="1.2"/>';
};
$icons['ui/logo'] = [48, 48, $planet];

// ------------------------------------------------------------------ Status
$icons['ui/yes'] = [22, 22, static fn (): string => badge('#b6f5c6', '#3fae6a', '#1d6639', '<path d="M18 33 l9 9 l18 -19" stroke="#fff" stroke-width="7" fill="none" stroke-linecap="round" stroke-linejoin="round"/>')];
$icons['ui/no'] = [22, 22, static fn (): string => badge('#ffbdb4', '#e0483c', '#86201a', '<path d="M22 22 L42 42 M42 22 L22 42" stroke="#fff" stroke-width="7" stroke-linecap="round"/>')];
$icons['ui/cancel'] = [16, 16, static fn (): string => sprintf('<polygon points="%s" fill="%s" stroke="#86201a" stroke-width="1.6" stroke-linejoin="round"/>', '21,5 43,5 59,21 59,43 43,59 21,59 5,43 5,21', rg([[0, '#ffbdb4'], [.55, '#e0483c'], [1, '#86201a']])) . gloss(32, 18, 18, 9) . '<path d="M23 23 L41 41 M41 23 L23 41" stroke="#fff" stroke-width="7" stroke-linecap="round"/>'];
$icons['ui/info'] = [28, 28, static fn (): string => badge('#d6ebff', '#3f8de0', '#173f75', '<circle cx="32" cy="19" r="4.6" fill="#fff"/><rect x="27.5" y="27" width="9" height="21" rx="3.5" fill="#fff"/>')];
$icons['ui/tip'] = [16, 16, static fn (): string => badge('#ffeab0', '#f0a52c', '#93590c', '<text x="32" y="46" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-weight="700" font-size="38" fill="#fff">?</text>')];
$icons['ui/online'] = [16, 16, static fn (): string => '<circle cx="32" cy="32" r="22" fill="#67d391" opacity=".45" filter="url(#gl)"/>' . badge('#d4ffe0', '#3fc26f', '#1d6639', '', 15)];
$icons['ui/offline'] = [16, 16, static fn (): string => badge('#e6dfda', '#9a8d85', '#4f4540', '', 15)];
$icons['ui/max'] = [16, 16, static fn (): string => sprintf('<polygon points="%s" fill="%s" stroke="#8a5a00" stroke-width="2" stroke-linejoin="round"/>', star(32, 34, 29, 12.5), rg([[0, '#fff4c2'], [.5, '#ffc93d'], [1, '#c47f0e']])) . sprintf('<polygon points="%s" fill="#fff" opacity=".35"/>', star(28, 28, 10, 4.5))];
$icons['ui/notice'] = [22, 22, static function (): string {
    return '<circle cx="32" cy="26" r="22" fill="#ffd166" opacity=".35" filter="url(#gl)"/>'
        . sprintf('<path d="M32 6 A18 18 0 0 1 43 38 Q40 41 40 46 H24 Q24 41 21 38 A18 18 0 0 1 32 6Z" fill="%s" stroke="#a8731a" stroke-width="1.6"/>', rg([[0, '#ffffff'], [.4, '#fff1a8'], [1, '#f0b429']], .42, .35, .7))
        . '<path d="M27 38 Q27 26 32 30 Q37 26 37 38" stroke="#c46a0e" stroke-width="1.8" fill="none"/>'
        . sprintf('<rect x="23" y="46" width="18" height="10" rx="2" fill="%s" stroke="#4f4540" stroke-width="1.2"/>', lg([[0, '#e2dbd6'], [1, '#7f746e']], false))
        . '<path d="M23 49.5 H41 M23 53 H41" stroke="#5d534e" stroke-width="1.2"/><rect x="28" y="56" width="8" height="4" rx="2" fill="#4f4540"/>'
        . gloss(26, 16, 7, 5, .7);
}];

// ------------------------------------------------------------------ Navigation
$icons['ui/sector'] = [22, 22, static function (): string {
    return sprintf('<polygon points="4,46 32,33 60,46 32,59" fill="%s" stroke="#5e2410" stroke-width="1.2"/>', rg([[0, '#d97a46'], [1, '#8b3e1d']], .5, .45, .6))
        . '<path d="M4 46 V50 L32 63 L60 50 V46 L32 59Z" fill="#5e2410"/>'
        . '<polygon points="4,46 32,33 60,46 32,59" fill="none" stroke="#67d391" stroke-width="1.6"/>'
        . '<rect x="30.5" y="6" width="3" height="42" rx="1.5" fill="#e6dfda" stroke="#6b5e57" stroke-width=".6"/>'
        . sprintf('<path d="M33 8 Q41 4 47 9 Q53 14 60 10 V28 Q53 32 47 27 Q41 22 33 26Z" fill="%s" stroke="#1d6639" stroke-width="1.4" stroke-linejoin="round"/>', lg([[0, '#a6f0b8'], [1, '#2f9a58']]))
        . '<circle cx="32" cy="6" r="3" fill="#ffd166" stroke="#8a5a00" stroke-width=".8"/>';
}];
foreach (['blue' => ['#c3e0ff', '#3a7cd0', '#173f75'], 'green' => ['#b6f5c6', '#2f9a58', '#1d6639'], 'red' => ['#ffbdb4', '#d9483c', '#86201a']] as $name => [$l, $m, $d]) {
    $icons['ui/flag-' . $name] = [48, 48, static function () use ($l, $m, $d): string {
        return '<ellipse cx="20" cy="58" rx="11" ry="3.5" fill="#000" opacity=".3"/>'
            . sprintf('<path d="M12 59 Q20 52 28 59Z" fill="%s"/>', lg([[0, '#b5602f'], [1, '#6e2c13']]))
            . sprintf('<rect x="18" y="6" width="4" height="52" rx="2" fill="%s" stroke="#4f4540" stroke-width=".8"/>', lg([[0, '#ffffff'], [1, '#93857d']], false))
            . sprintf('<path d="M22 9 Q32 3 42 9 Q51 15 60 9 V35 Q51 41 42 35 Q32 29 22 34Z" fill="%s" stroke="%s" stroke-width="1.6" stroke-linejoin="round"/>', lg([[0, $l], [.5, $m], [1, $d]]), $d)
            . '<path d="M25 13 Q33 8 41 13" stroke="#fff" stroke-width="2.4" fill="none" opacity=".5" stroke-linecap="round"/>'
            . '<circle cx="20" cy="6" r="3.6" fill="#ffd166" stroke="#8a5a00" stroke-width=".8"/>';
    }];
}
$icons['ui/map'] = [32, 32, static function (): string {
    return '<polygon points="6,14 24,8 24,52 6,58" fill="#ecd9b6" stroke="#6b4a1e" stroke-width="1.4" stroke-linejoin="round"/>'
        . '<polygon points="24,8 40,14 40,58 24,52" fill="#d1b78c" stroke="#6b4a1e" stroke-width="1.4" stroke-linejoin="round"/>'
        . '<polygon points="40,14 58,8 58,52 40,58" fill="#ecd9b6" stroke="#6b4a1e" stroke-width="1.4" stroke-linejoin="round"/>'
        . '<path d="M8 40 Q14 34 20 38 Q24 41 24 36 L24 52 L8 57Z M40 44 Q48 40 56 44 L56 51 L40 57Z" fill="#d97a46" opacity=".6"/>'
        . '<path d="M10 22 Q20 30 30 24 Q40 18 46 30" stroke="#ff7a3d" stroke-width="2.2" stroke-dasharray="3 2.5" fill="none"/>'
        . sprintf('<path d="M46 34 C40 26 40 18 46 16 C52 18 52 26 46 34Z" fill="%s" stroke="#86201a" stroke-width="1.2"/>', rg([[0, '#ffbdb4'], [1, '#d9483c']]))
        . '<circle cx="46" cy="22" r="2.6" fill="#fff"/>';
}];
$icons['ui/ranking'] = [32, 32, static function (): string {
    $gold = lg([[0, '#fff4c2'], [.45, '#ffc93d'], [1, '#b36f0c']], false);

    return '<path d="M17 16 Q4 16 6 26 Q8 34 19 34" fill="none" stroke="#c4840e" stroke-width="4.5"/><path d="M47 16 Q60 16 58 26 Q56 34 45 34" fill="none" stroke="#c4840e" stroke-width="4.5"/>'
        . sprintf('<path d="M15 8 H49 V20 Q49 40 32 42 Q15 40 15 20Z" fill="%s" stroke="#8a5a00" stroke-width="1.6"/>', $gold)
        . sprintf('<rect x="28" y="41" width="8" height="9" fill="%s"/>', $gold)
        . sprintf('<rect x="18" y="49" width="28" height="9" rx="2" fill="%s" stroke="#3b1a10" stroke-width="1.2"/>', lg([[0, '#8a4a2a'], [1, '#4a2210']]))
        . '<rect x="25" y="52" width="14" height="3" rx="1" fill="#ffd166"/>'
        . sprintf('<polygon points="%s" fill="#fff7d6"/>', star(32, 23, 8, 3.5))
        . '<path d="M19 12 Q20 26 26 34" stroke="#fff" stroke-width="2.6" fill="none" opacity=".55" stroke-linecap="round"/>';
}];
$icons['ui/search'] = [22, 22, static function (): string {
    return '<path d="M40 40 L56 56" stroke="#3b322d" stroke-width="11" stroke-linecap="round"/><path d="M40 40 L56 56" stroke="#8a5e3c" stroke-width="7" stroke-linecap="round"/><path d="M43 42 L53 52" stroke="#c9915e" stroke-width="2" stroke-linecap="round"/>'
        . sprintf('<circle cx="27" cy="27" r="18" fill="%s" stroke="%s" stroke-width="6"/>', rg([[0, '#ffffff', .95], [.6, '#a9e4f7', .6], [1, '#3f8de0', .7]]), lg([[0, '#f2ece8'], [1, '#6b5e57']]))
        . '<circle cx="27" cy="27" r="18" fill="none" stroke="#3b322d" stroke-width="1.2"/><circle cx="27" cy="27" r="21" fill="none" stroke="#3b322d" stroke-width="1"/>'
        . '<path d="M16 24 A12 12 0 0 1 26 15" stroke="#fff" stroke-width="3.4" fill="none" stroke-linecap="round"/>';
}];
$icons['ui/post'] = [32, 32, static fn (): string => envelope()];
$icons['ui/post-new'] = [32, 32, static fn (): string => envelope() . '<circle cx="52" cy="16" r="12" fill="#ff7a3d" opacity=".5" filter="url(#gl)"/>' . sprintf('<circle cx="52" cy="16" r="8.5" fill="%s" stroke="#8a3a12" stroke-width="1.4"/>', rg([[0, '#ffd0b0'], [1, '#e5763b']])) . gloss(51, 13, 5, 3, .7)];
$icons['ui/post-read'] = [32, 32, static function (): string {
    return sprintf('<path d="M6 28 L32 8 L58 28 V54 H6Z" fill="%s" stroke="#6b5e57" stroke-width="1.6" stroke-linejoin="round"/>', lg([[0, '#cfc2b8'], [1, '#a89a90']]))
        . sprintf('<rect x="14" y="12" width="36" height="32" rx="2" fill="%s" stroke="#8f8179" stroke-width="1.2"/>', lg([[0, '#ffffff'], [1, '#efe7e1']]))
        . '<path d="M19 19 H45 M19 25 H45 M19 31 H38" stroke="#b5a89f" stroke-width="2" stroke-linecap="round"/>'
        . sprintf('<path d="M6 28 L32 46 L58 28 V54 H6Z" fill="%s" stroke="#6b5e57" stroke-width="1.6" stroke-linejoin="round"/>', lg([[0, '#ffffff'], [1, '#d9cabf']]));
}];
$icons['ui/contact'] = [48, 48, static fn (): string => envelope() . sprintf('<circle cx="49" cy="47" r="13" fill="%s" stroke="#8a3a12" stroke-width="1.4"/>', rg([[0, '#ffd0b0'], [1, '#e5763b']])) . '<text x="49" y="53" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-weight="700" font-size="18" fill="#fff">@</text>'];
$icons['ui/system'] = [22, 22, static function (): string {
    return sprintf('<path d="%s" fill="%s" stroke="#3b322d" stroke-width="1.6" stroke-linejoin="round"/>', gear(32, 32, 28, 21, 9), lg([[0, '#f2ece8'], [.5, '#b5a89f'], [1, '#6b5e57']]))
        . '<circle cx="32" cy="32" r="13" fill="none" stroke="#6b5e57" stroke-width="2"/>'
        . sprintf('<circle cx="32" cy="32" r="8" fill="%s" stroke="#2a221e" stroke-width="1.2"/>', rg([[0, '#6b5e57'], [1, '#2a221e']]))
        . '<path d="M14 24 A19 19 0 0 1 30 13" stroke="#fff" stroke-width="2.6" fill="none" opacity=".6" stroke-linecap="round"/>';
}];
$icons['ui/edit'] = [16, 16, static function (): string {
    return sprintf('<path d="M10 6 H38 L48 16 V58 H10Z" fill="%s" stroke="#6b5e57" stroke-width="1.6" stroke-linejoin="round"/>', lg([[0, '#ffffff'], [1, '#e2d6cd']]))
        . '<path d="M38 6 V16 H48" fill="#d9cabf" stroke="#6b5e57" stroke-width="1.4" stroke-linejoin="round"/>'
        . '<path d="M16 24 H38 M16 32 H34 M16 40 H28" stroke="#b5a89f" stroke-width="2.2" stroke-linecap="round"/>'
        . '<g transform="rotate(45 42 36)">'
        . sprintf('<rect x="37" y="6" width="11" height="38" fill="%s" stroke="#8a3a12" stroke-width="1.2"/>', lg([[0, '#ffc199'], [.5, '#ff8a4d'], [1, '#c4581f']], false))
        . '<rect x="37" y="2" width="11" height="6" fill="#ff9aa8" stroke="#8a3a12" stroke-width="1.2"/><rect x="37" y="8" width="11" height="3.5" fill="#c2b5ad"/>'
        . '<path d="M37 44 L42.5 56 L48 44Z" fill="#f0d9b5" stroke="#8a3a12" stroke-width="1.2"/><path d="M41 52 L42.5 56 L44 52Z" fill="#2a221e"/>'
        . '</g>';
}];
$icons['ui/delete'] = [16, 16, static function (): string {
    $steel = lg([[0, '#d9d2cd'], [.45, '#a89a90'], [1, '#5d534e']], false);

    return '<rect x="25" y="5" width="14" height="7" rx="3" fill="none" stroke="#4f4540" stroke-width="2.6"/>'
        . sprintf('<rect x="10" y="11" width="44" height="8" rx="3" fill="%s" stroke="#3b322d" stroke-width="1.5"/>', $steel)
        . sprintf('<path d="M14 21 H50 L46 57 Q46 60 43 60 H21 Q18 60 18 57Z" fill="%s" stroke="#3b322d" stroke-width="1.5"/>', $steel)
        . '<path d="M24 27 L25.5 53 M32 27 V53 M40 27 L38.5 53" stroke="#4f4540" stroke-width="2.6" stroke-linecap="round"/>'
        . '<rect x="14" y="21" width="36" height="4" fill="#e0483c" opacity=".85"/>';
}];
$icons['ui/report'] = [16, 16, static function (): string {
    return sprintf('<path d="M32 5 L60 55 H4Z" fill="%s" stroke="#8a5a00" stroke-width="2.4" stroke-linejoin="round"/>', lg([[0, '#fff0b0'], [.5, '#ffc93d'], [1, '#d98a0e']]))
        . '<rect x="28.5" y="21" width="7" height="20" rx="3" fill="#3b2400"/><circle cx="32" cy="48" r="4" fill="#3b2400"/>';
}];
$bubble = static fn (string $l, string $d, string $s): string => sprintf('<path d="M11 10 H53 Q58 10 58 15 V39 Q58 44 53 44 H29 L16 55 L18 44 H11 Q6 44 6 39 V15 Q6 10 11 10Z" fill="%s" stroke="%s" stroke-width="1.6" stroke-linejoin="round"/>', lg([[0, $l], [1, $d]]), $s) . gloss(32, 17, 20, 5, .5);
$icons['ui/forum'] = [18, 18, static fn (): string => $bubble('#f4ebe5', '#b5a89f', '#5d534e') . '<path d="M16 22 H48 M16 31 H40" stroke="#8f8179" stroke-width="3" stroke-linecap="round"/>'];
$icons['ui/forum-new'] = [18, 18, static fn (): string => $bubble('#ffd0b0', '#e5763b', '#8a3a12') . '<circle cx="21" cy="27" r="3.6" fill="#fff"/><circle cx="32" cy="27" r="3.6" fill="#fff"/><circle cx="43" cy="27" r="3.6" fill="#fff"/>'];
// Neues Thema: helle Sprechblase mit grünem Plus-Abzeichen.
$icons['ui/topic-new'] = [20, 20, static fn (): string => $bubble('#f4ebe5', '#b5a89f', '#5d534e')
    . '<path d="M14 22 H36 M14 31 H30" stroke="#8f8179" stroke-width="3" stroke-linecap="round"/>'
    . '<g transform="translate(29 27) scale(.56)">'
    . badge('#b6f5c6', '#3fae6a', '#1d6639', '<path d="M32 18 V46 M18 32 H46" stroke="#fff" stroke-width="9" stroke-linecap="round"/>')
    . '</g>'];
$icons['ui/forum-locked'] = [18, 18, static function () use ($bubble): string {
    return $bubble('#e6dfda', '#9a8d85', '#4f4540')
        . '<path d="M36 33 V27 A8 8 0 0 1 52 27 V33" fill="none" stroke="#4f4540" stroke-width="4"/>'
        . sprintf('<rect x="31" y="32" width="26" height="22" rx="3" fill="%s" stroke="#8a5a00" stroke-width="1.5"/>', lg([[0, '#fff0b0'], [1, '#d98a0e']]))
        . '<circle cx="44" cy="41" r="3" fill="#3b2400"/><rect x="42.8" y="42" width="2.4" height="7" fill="#3b2400"/>';
}];
$icons['ui/player'] = [22, 22, static fn (): string => bust()];
$icons['ui/register'] = [48, 48, static fn (): string => bust(-4, 0, .95) . sprintf('<circle cx="50" cy="47" r="12" fill="%s" stroke="#1d6639" stroke-width="1.4"/>', rg([[0, '#b6f5c6'], [1, '#2f9a58']])) . '<path d="M50 40 V54 M43 47 H57" stroke="#fff" stroke-width="4" stroke-linecap="round"/>'];
$icons['ui/list'] = [16, 16, static function (): string {
    return sprintf('<rect x="9" y="8" width="46" height="53" rx="5" fill="%s" stroke="#4a2210" stroke-width="1.5"/>', lg([[0, '#d9944e'], [1, '#7a4a1c']], false))
        . '<rect x="14" y="14" width="36" height="43" rx="2" fill="#fffaf5"/>'
        . sprintf('<rect x="23" y="3" width="18" height="11" rx="3" fill="%s" stroke="#3b322d" stroke-width="1.4"/>', lg([[0, '#f2ece8'], [1, '#7f746e']]))
        . '<path d="M18 26 l3 3 l5 -6 M18 37 l3 3 l5 -6 M18 48 l3 3 l5 -6" stroke="#2f9a58" stroke-width="2.6" fill="none" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<path d="M30 27 H45 M30 38 H45 M30 49 H41" stroke="#8f8179" stroke-width="2.6" stroke-linecap="round"/>';
}];
$icons['ui/treaty'] = [32, 32, static function (): string {
    return sprintf('<rect x="9" y="5" width="40" height="52" rx="3" fill="%s" stroke="#8a6a3a" stroke-width="1.5"/>', lg([[0, '#fffaf0'], [1, '#e6d3b0']]))
        . '<path d="M15 15 H43 M15 22 H43 M15 29 H37" stroke="#b5a07a" stroke-width="2.2" stroke-linecap="round"/>'
        . '<path d="M15 41 Q19 35 23 41 T31 40" stroke="#3b2a1a" stroke-width="1.8" fill="none" stroke-linecap="round"/>'
        . '<path d="M40 50 L36 62 L42 58 L46 62 L46 50Z" fill="#a3362d"/><path d="M48 50 L50 62 L53 57 L58 60 L54 49Z" fill="#86201a"/>'
        . sprintf('<circle cx="46" cy="46" r="11" fill="%s" stroke="#86201a" stroke-width="1.4"/>', rg([[0, '#ff9a8a'], [.6, '#d9483c'], [1, '#86201a']]))
        . sprintf('<polygon points="%s" fill="#ffb3aa" opacity=".8"/>', star(46, 46, 6, 2.8));
}];

// ------------------------------------------------------------------ Konto
$icons['ui/control-centre'] = [48, 48, static function (): string {
    return sprintf('<rect x="5" y="8" width="54" height="38" rx="5" fill="%s" stroke="#2a221e" stroke-width="1.5"/>', lg([[0, '#8f8179'], [1, '#3b322d']]))
        . sprintf('<rect x="10" y="13" width="44" height="28" rx="2" fill="%s"/>', lg([[0, '#1f4650'], [1, '#0b1d22']]))
        . '<path d="M18 36 A14 14 0 0 1 46 36" stroke="#ffb84d" stroke-width="3.4" fill="none"/><path d="M18 36 A14 14 0 0 1 24 25" stroke="#67d391" stroke-width="3.4" fill="none"/><path d="M41 25 A14 14 0 0 1 46 36" stroke="#ff5d5d" stroke-width="3.4" fill="none"/>'
        . '<path d="M32 36 L41 24" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/><circle cx="32" cy="36" r="2.6" fill="#fff"/>'
        . '<path d="M12 15 L28 15" stroke="#4fd1c5" stroke-width="1.4" opacity=".7"/>'
        . sprintf('<path d="M26 46 H38 L40 53 H24Z" fill="%s"/>', lg([[0, '#6b5e57'], [1, '#3b322d']]))
        . sprintf('<rect x="16" y="53" width="32" height="5" rx="2" fill="%s" stroke="#2a221e" stroke-width="1"/>', lg([[0, '#8f8179'], [1, '#4f4540']]))
        . '<path d="M8 12 Q12 9 22 9" stroke="#fff" stroke-width="1.6" fill="none" opacity=".4"/>';
}];
$icons['ui/profile'] = [48, 48, static function (): string {
    return sprintf('<rect x="4" y="12" width="56" height="40" rx="5" fill="%s" stroke="#6b5e57" stroke-width="1.5"/>', lg([[0, '#ffffff'], [1, '#d9cabf']]))
        . '<path d="M4 17 Q4 12 9 12 H55 Q60 12 60 17 V20 H4Z" fill="#ff7a3d"/>'
        . sprintf('<rect x="9" y="24" width="18" height="22" rx="2" fill="%s"/>', lg([[0, '#3f8de0'], [1, '#173f75']]))
        . bust(9.4, 25, .28)
        . '<path d="M32 28 H54 M32 35 H50 M32 42 H45" stroke="#8f8179" stroke-width="2.6" stroke-linecap="round"/>';
}];
$icons['ui/vacation'] = [48, 48, static function (): string {
    // Koffer mit Reiseaufkleber (Planet)
    return '<path d="M24 16 V10 Q24 6 28 6 H36 Q40 6 40 10 V16" fill="none" stroke="#3b322d" stroke-width="4"/>'
        . sprintf('<rect x="6" y="15" width="52" height="42" rx="6" fill="%s" stroke="#8a3a12" stroke-width="1.6"/>', lg([[0, '#ffc199'], [.45, '#ff8a4d'], [1, '#c4581f']]))
        . '<rect x="17" y="15" width="5" height="42" fill="#8a3a12" opacity=".55"/><rect x="42" y="15" width="5" height="42" fill="#8a3a12" opacity=".55"/>'
        . gloss(32, 21, 22, 4, .5)
        . sprintf('<circle cx="32" cy="38" r="9" fill="%s" stroke="#fff" stroke-width="2"/>', rg([[0, '#86c0ff'], [1, '#2f5fa3']]))
        . '<path d="M25 36 Q29 33 32 37 Q35 41 39 38" stroke="#67d391" stroke-width="3" fill="none" stroke-linecap="round"/>'
        . '<rect x="10" y="53" width="7" height="6" rx="2" fill="#3b322d"/><rect x="47" y="53" width="7" height="6" rx="2" fill="#3b322d"/>';
}];
$icons['ui/support'] = [48, 48, static function (): string {
    $cup = lg([[0, '#8ff0e6'], [.5, '#2fb3a6'], [1, '#126b63']], false);

    return '<path d="M11 36 Q9 8 32 8 Q55 8 53 36" stroke="#3b322d" stroke-width="7" fill="none" stroke-linecap="round"/><path d="M11 36 Q9 8 32 8 Q55 8 53 36" stroke="#8f8179" stroke-width="3.4" fill="none" stroke-linecap="round"/>'
        . sprintf('<rect x="4" y="29" width="15" height="21" rx="6" fill="%s" stroke="#0b3d38" stroke-width="1.5"/>', $cup)
        . sprintf('<rect x="45" y="29" width="15" height="21" rx="6" fill="%s" stroke="#0b3d38" stroke-width="1.5"/>', $cup)
        . '<path d="M52 49 Q52 58 38 58" stroke="#3b322d" stroke-width="3" fill="none" stroke-linecap="round"/>'
        . '<rect x="30" y="54" width="10" height="7" rx="3.5" fill="#3b322d"/><circle cx="35" cy="57.5" r="1.6" fill="#4fd1c5"/>'
        . gloss(10, 34, 3, 4, .6) . gloss(51, 34, 3, 4, .6);
}];
$icons['ui/bbcode'] = [48, 48, static function (): string {
    return sprintf('<rect x="8" y="5" width="48" height="54" rx="5" fill="%s" stroke="#6b5e57" stroke-width="1.5"/>', lg([[0, '#ffffff'], [1, '#d9cabf']]))
        . '<path d="M18 16 H12 V48 H18 M46 16 H52 V48 H46" stroke="#ff7a3d" stroke-width="4" fill="none" stroke-linejoin="round"/>'
        . '<text x="32" y="42" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-weight="700" font-size="28" fill="#3b322d">b</text>';
}];
$icons['ui/admin'] = [48, 48, static function (): string {
    return sprintf('<path d="M32 4 L56 12 V30 Q56 49 32 60 Q8 49 8 30 V12Z" fill="%s" stroke="#173f75" stroke-width="1.8" stroke-linejoin="round"/>', lg([[0, '#c3e0ff'], [.5, '#3f8de0'], [1, '#173f75']]))
        . '<path d="M32 9 L51 15 V30 Q51 45 32 55" fill="#ffffff" opacity=".12"/>'
        . sprintf('<polygon points="%s" fill="%s" stroke="#8a5a00" stroke-width="1.2" stroke-linejoin="round"/>', star(32, 31, 15, 6.5), lg([[0, '#fff4c2'], [1, '#ffb84d']]));
}];
$icons['ui/imprint'] = [48, 48, static function (): string {
    return sprintf('<path d="M10 4 H40 L52 16 V60 H10Z" fill="%s" stroke="#6b5e57" stroke-width="1.5" stroke-linejoin="round"/>', lg([[0, '#ffffff'], [1, '#d9cabf']]))
        . '<path d="M40 4 V16 H52" fill="#d9cabf" stroke="#6b5e57" stroke-width="1.4" stroke-linejoin="round"/>'
        . '<text x="31" y="47" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="34" fill="#ff7a3d">§</text>';
}];
$icons['ui/screenshots'] = [48, 48, static function (): string {
    return sprintf('<rect x="4" y="9" width="56" height="46" rx="3" fill="%s" stroke="#2a221e" stroke-width="1.5"/>', lg([[0, '#8f8179'], [1, '#3b322d']]))
        . sprintf('<rect x="9" y="14" width="46" height="36" fill="%s"/>', lg([[0, '#2a1208'], [.6, '#a8502a'], [1, '#e08a55']]))
        . '<circle cx="44" cy="24" r="4.5" fill="#ffd166"/>'
        . '<path d="M9 42 L20 30 L28 38 L38 27 L55 41 V50 H9Z" fill="#7a3216"/><path d="M9 46 Q26 40 55 46 V50 H9Z" fill="#c26c3f"/>'
        . '<rect x="9" y="14" width="46" height="36" fill="none" stroke="#1b0f0a" stroke-width="1"/>';
}];
$icons['ui/logout'] = [32, 32, static fn (): string => badge('#ffbdb4', '#e0483c', '#86201a', '<path d="M22 22 A15 15 0 1 0 42 22" stroke="#fff" stroke-width="5.5" fill="none" stroke-linecap="round"/><path d="M32 13 V32" stroke="#fff" stroke-width="5.5" stroke-linecap="round"/>')];

// ------------------------------------------------------------------ Karte: Pfeile
foreach (['right' => 0, 'down' => 90, 'left' => 180, 'up' => 270] as $name => $angle) {
    $icons['ui/arrow-' . $name] = [24, 24, static fn (): string => sprintf('<g transform="rotate(%s 32 32)"><path d="M6 23 H32 V10 L58 32 L32 54 V41 H6Z" fill="%s" stroke="#8a3a12" stroke-width="2" stroke-linejoin="round"/><path d="M9 26 H35 V17 L52 31" stroke="#fff" stroke-width="2.2" fill="none" opacity=".5" stroke-linejoin="round"/></g>', $angle, rg([[0, '#ffe2b8'], [.5, '#ffa34d'], [1, '#d9622a']], .35, .3, .9))];
}

// ------------------------------------------------------------------ Wetter
$dust = static fn (): string => lg([[0, '#f6efe9'], [1, '#c4b2a6']]);
$sun = static fn (float $cx, float $cy, float $r, float $op = 1): string => sprintf('<circle cx="%s" cy="%s" r="%s" fill="#9fd0ff" opacity="%s" filter="url(#gl)"/>', $cx, $cy, $r * 1.9, .55 * $op)
    . sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s" opacity="%s"/>', $cx, $cy, $r, rg([[0, '#ffffff'], [.6, '#fff4dc'], [1, '#ffd9a8']]), $op);
$ground = static fn (string $top = '#d97a46'): string => sprintf('<path d="M2 50 Q18 44 32 48 Q46 52 62 46 V62 H2Z" fill="%s" stroke="#5e2410" stroke-width="1.2"/>', lg([[0, $top], [1, '#7a3216']]));
$icons['weather/clear'] = [24, 24, static fn (): string => $sun(32, 26, 13) . $ground()];
$icons['weather/dust-haze'] = [24, 24, static fn (): string => $sun(32, 24, 12, .55) . $ground('#c4703f')
    . '<path d="M4 30 H38 M14 37 H60 M6 44 H44" stroke="#e8b48a" stroke-width="4" stroke-linecap="round" opacity=".75"/>'];
$icons['weather/dust-devils'] = [24, 24, static function () use ($ground): string {
    return $ground()
        . sprintf('<path d="M14 8 Q32 2 50 8 Q48 14 32 14 Q20 14 18 18 Q24 22 40 22 Q44 26 34 30 Q26 32 28 36 Q34 40 32 44 Q30 48 31 52" fill="none" stroke="%s" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>', lg([[0, '#f6d2b0'], [1, '#b5602f']]))
        . '<path d="M14 8 Q32 2 50 8" stroke="#fff" stroke-width="1.6" fill="none" opacity=".6"/>'
        . '<circle cx="46" cy="38" r="2" fill="#b5602f"/><circle cx="18" cy="28" r="1.6" fill="#b5602f"/><circle cx="50" cy="24" r="1.4" fill="#c4703f"/>';
}];
$icons['weather/dust-storm'] = [24, 24, static function () use ($ground): string {
    return $ground('#a8502a')
        . sprintf('<path d="M4 14 Q24 6 42 14 T62 12 V40 Q44 48 24 40 T4 42Z" fill="%s" opacity=".95"/>', lg([[0, '#e0a070'], [1, '#8a3d1c']]))
        . '<path d="M8 20 Q24 14 40 20 M6 28 Q26 22 50 28 M12 36 Q30 30 56 34" stroke="#ffe0c0" stroke-width="2.6" fill="none" stroke-linecap="round" opacity=".7"/>'
        . sprintf('<path d="M40 22 L32 36 H39 L35 50 L48 32 H41 L45 22Z" fill="%s" stroke="#8a5a00" stroke-width="1.2" stroke-linejoin="round"/>', lg([[0, '#fff4c2'], [1, '#ffb84d']]));
}];

// ------------------------------------------------------------------ Forschung
$icons['research/basic-research'] = [48, 48, static function (): string {
    $o = '';
    foreach ([0, 60, 120] as $a) {
        $o .= sprintf('<ellipse cx="32" cy="32" rx="27" ry="10" fill="none" stroke="#6cb8ff" stroke-width="6" opacity=".25" filter="url(#gl)" transform="rotate(%s 32 32)"/><ellipse cx="32" cy="32" rx="27" ry="10" fill="none" stroke="#9fd0ff" stroke-width="2.6" transform="rotate(%s 32 32)"/>', $a, $a);
    }

    return $o . sprintf('<circle cx="32" cy="32" r="8.5" fill="%s" stroke="#8a3a12" stroke-width="1.2"/>', rg([[0, '#ffe0c0'], [.5, '#ff7a3d'], [1, '#a3361a']]))
        . '<circle cx="59" cy="32" r="3.4" fill="#ffffff"/><circle cx="18.5" cy="55.4" r="3.4" fill="#ffffff"/><circle cx="18.5" cy="8.6" r="3.4" fill="#ffffff"/>';
}];
$icons['research/areology'] = [48, 48, static function (): string {
    $c = clip('<path d="M6 52 L11 30 L26 18 L46 21 L58 38 L52 56Z"/>');

    return sprintf('<g clip-path="%s"><rect x="0" y="0" width="64" height="64" fill="#c26c3f"/><path d="M0 26 L64 36 V44 L0 34Z" fill="#e08a55"/><path d="M0 40 L64 48 V54 L0 47Z" fill="#7a3216"/><path d="M0 16 L64 26 V30 L0 21Z" fill="#9a4a24"/><rect x="0" y="0" width="64" height="64" fill="%s"/></g>', $c, lg([[0, '#ffffff', .25], [1, '#000000', .35]], false))
        . '<path d="M6 52 L11 30 L26 18 L46 21 L58 38 L52 56Z" fill="none" stroke="#3b1a10" stroke-width="1.6" stroke-linejoin="round"/>'
        . '<path d="M42 4 L28 34" stroke="#3b2a1a" stroke-width="6" stroke-linecap="round"/><path d="M42 4 L28 34" stroke="#a8743a" stroke-width="3.6" stroke-linecap="round"/>'
        . sprintf('<path d="M33 2 L52 10 L50 14 L31 6Z" fill="%s" stroke="#2a221e" stroke-width="1.2" stroke-linejoin="round"/>', lg([[0, '#f2ece8'], [1, '#6b5e57']]));
}];
$icons['research/satellite-navigation'] = [48, 48, static function (): string {
    return sprintf('<circle cx="30" cy="36" r="24" fill="%s" stroke="#2a221e" stroke-width="1.6"/>', lg([[0, '#f2ece8'], [.5, '#a89a90'], [1, '#4f4540']]))
        . sprintf('<circle cx="30" cy="36" r="19" fill="%s"/>', rg([[0, '#1f4650'], [1, '#0b1d22']]))
        . '<path d="M30 20 V24 M30 48 V52 M14 36 H18 M42 36 H46" stroke="#4fd1c5" stroke-width="2" stroke-linecap="round"/>'
        . '<path d="M30 22 L35 36 L30 50 L25 36Z" fill="#ff5d5d"/><path d="M30 36 L35 36 L30 50 L25 36Z" fill="#e6dfda"/><circle cx="30" cy="36" r="2.4" fill="#fff"/>'
        . '<g transform="rotate(-25 50 12)"><rect x="40" y="9" width="6" height="6" fill="#2f5fa3" stroke="#d9cabf" stroke-width=".6"/><rect x="54" y="9" width="6" height="6" fill="#2f5fa3" stroke="#d9cabf" stroke-width=".6"/><rect x="47" y="8" width="6" height="8" rx="1" fill="#e0a85c"/></g>'
        . '<path d="M42 22 Q46 20 48 16 M38 18 Q44 15 46 10" stroke="#4fd1c5" stroke-width="1.6" fill="none" stroke-linecap="round"/>';
}];
$icons['research/cyber-warfare'] = [48, 48, static function (): string {
    return sprintf('<path d="M4 28 Q4 18 16 18 Q26 18 32 24 Q38 18 48 18 Q60 18 60 28 Q60 44 46 44 Q38 44 32 36 Q26 44 18 44 Q4 44 4 28Z" fill="%s" stroke="#1b1225" stroke-width="1.6"/>', lg([[0, '#6a5a86'], [1, '#231a33']]))
        . '<ellipse cx="18" cy="30" rx="8" ry="5" fill="#67d391" opacity=".6" filter="url(#gl)"/><ellipse cx="46" cy="30" rx="8" ry="5" fill="#67d391" opacity=".6" filter="url(#gl)"/>'
        . '<ellipse cx="18" cy="30" rx="6.5" ry="4" fill="#b6ffc9"/><ellipse cx="46" cy="30" rx="6.5" ry="4" fill="#b6ffc9"/>'
        . '<path d="M6 24 Q14 16 26 20" stroke="#fff" stroke-width="1.8" fill="none" opacity=".4"/>'
        . '<text x="32" y="58" text-anchor="middle" font-family="Consolas, monospace" font-size="9" fill="#67d391">01101</text>';
}];
$icons['research/repulsor-drive'] = [48, 48, static function (): string {
    return sprintf('<path d="M24 38 Q32 64 40 38Z" fill="%s"/>', lg([[0, '#d6f4ff'], [.5, '#4fc3f7', .8], [1, '#4fc3f7', 0]]))
        . '<ellipse cx="32" cy="46" rx="14" ry="4" fill="none" stroke="#86c0ff" stroke-width="2" opacity=".8"/><ellipse cx="32" cy="54" rx="10" ry="3" fill="none" stroke="#86c0ff" stroke-width="1.6" opacity=".55"/>'
        . sprintf('<rect x="20" y="6" width="24" height="16" rx="3" fill="%s" stroke="#2a221e" stroke-width="1.4"/>', lg([[0, '#f2ece8'], [.5, '#a89a90'], [1, '#5d534e']], false))
        . sprintf('<path d="M22 22 H42 L48 40 H16Z" fill="%s" stroke="#2a221e" stroke-width="1.4" stroke-linejoin="round"/>', lg([[0, '#e2dbd6'], [.45, '#93857d'], [1, '#3b322d']], false))
        . '<ellipse cx="32" cy="40" rx="16" ry="3.4" fill="#4fc3f7" stroke="#2a221e" stroke-width="1.2"/>'
        . '<path d="M24 12 H40" stroke="#4fc3f7" stroke-width="2"/><path d="M26 26 L24 36" stroke="#fff" stroke-width="2" opacity=".5"/>';
}];
$icons['research/fusion-technology'] = [48, 48, static function (): string {
    return '<ellipse cx="32" cy="34" rx="28" ry="14" fill="#b18cff" opacity=".35" filter="url(#gl)"/>'
        . sprintf('<ellipse cx="32" cy="34" rx="27" ry="13" fill="none" stroke="%s" stroke-width="9"/>', lg([[0, '#f2ece8'], [.5, '#93857d'], [1, '#3b322d']]))
        . '<ellipse cx="32" cy="34" rx="27" ry="13" fill="none" stroke="#2a221e" stroke-width="1"/>'
        . '<ellipse cx="32" cy="34" rx="27" ry="13" fill="none" stroke="#e6d6ff" stroke-width="2.6" stroke-dasharray="6 5"/>'
        . sprintf('<ellipse cx="32" cy="34" rx="14" ry="6" fill="%s"/>', rg([[0, '#ffffff'], [.4, '#d6c2ff'], [1, '#7a4fd6']], .5, .5, .6))
        . '<path d="M22 34 Q27 28 32 34 T42 34" stroke="#fff" stroke-width="1.8" fill="none"/>'
        . '<path d="M10 18 L14 24 M54 18 L50 24 M32 10 V16" stroke="#ffd166" stroke-width="2.4" stroke-linecap="round"/>';
}];
$icons['research/sabatier-process'] = [48, 48, static function (): string {
    $flask = 'M26 5 H38 V22 L55 52 Q57 59 50 59 H14 Q7 59 9 52 L26 22Z';
    $c = clip('<path d="' . $flask . '"/>');

    return sprintf('<g clip-path="%s"><path d="M0 38 Q16 34 32 38 T64 38 V64 H0Z" fill="%s"/></g>', $c, lg([[0, '#b6ffc9'], [1, '#2f9a58']]))
        . sprintf('<path d="%s" fill="#e6f8ff" fill-opacity=".25" stroke="#d9cabf" stroke-width="2.2" stroke-linejoin="round"/>', $flask)
        . '<rect x="23" y="3" width="18" height="5" rx="2" fill="#93857d"/>'
        . '<circle cx="24" cy="48" r="3" fill="#fff" opacity=".8"/><circle cx="34" cy="44" r="2" fill="#fff" opacity=".8"/><circle cx="40" cy="52" r="2.6" fill="#fff" opacity=".7"/><circle cx="30" cy="30" r="2" fill="#b6ffc9"/><circle cx="35" cy="20" r="1.6" fill="#b6ffc9"/>'
        . '<path d="M14 50 Q18 40 24 32" stroke="#fff" stroke-width="2.4" fill="none" opacity=".6" stroke-linecap="round"/>'
        . sprintf('<polygon points="%s" fill="#ffd166"/>', star(52, 14, 6, 2, 4));
}];
$icons['research/weapons-technology'] = [48, 48, static function (): string {
    $o = '';
    foreach ([[12, 14], [28, 8], [44, 14]] as [$x, $y]) {
        $o .= sprintf('<path d="M%1$s %2$s Q%1$s %3$s %4$s %3$s Q%5$s %3$s %5$s %2$s Z" fill="%6$s" stroke="#5e2a12" stroke-width="1.2"/>', $x, $y + 12, $y, $x + 4, $x + 8, lg([[0, '#f0a27a'], [.5, '#c4582a'], [1, '#6e2c13']], false))
            . sprintf('<rect x="%s" y="%s" width="8" height="%s" fill="%s" stroke="#6b4a10" stroke-width="1.2"/>', $x, $y + 12, 46 - $y, lg([[0, '#fff0b0'], [.45, '#e8b23a'], [1, '#8a5e14']], false))
            . sprintf('<rect x="%s" y="56" width="10" height="4" rx="1" fill="#8a5e14"/>', $x - 1);
    }

    return $o;
}];
$icons['research/composite-armour'] = [48, 48, static function (): string {
    $plate = 'M10 8 H54 V30 Q54 50 32 60 Q10 50 10 30Z';

    return sprintf('<path d="%s" fill="%s" stroke="#2a221e" stroke-width="1.8" stroke-linejoin="round"/>', $plate, lg([[0, '#f2ece8'], [.45, '#a89a90'], [1, '#4f4540']], false))
        . sprintf('<path d="M16 14 H48 V30 Q48 45 32 53 Q16 45 16 30Z" fill="none" stroke="%s" stroke-width="2.2"/>', '#6b5e57')
        . '<path d="M16 26 H48 V31 H16Z" fill="#ff7a3d"/>'
        . '<circle cx="15" cy="13" r="2.2" fill="#3b322d"/><circle cx="49" cy="13" r="2.2" fill="#3b322d"/><circle cx="15" cy="36" r="2.2" fill="#3b322d"/><circle cx="49" cy="36" r="2.2" fill="#3b322d"/>'
        . '<path d="M36 40 L42 34 M38 44 L43 39" stroke="#3b322d" stroke-width="1.4"/>'
        . '<path d="M14 10 H30" stroke="#fff" stroke-width="2.4" opacity=".6" stroke-linecap="round"/>';
}];

// ------------------------------------------------------------------ Smilies
$sm = static fn (string $features, ?array $palette = null): callable => static fn (): string => ($palette === null ? smileyFace() : smileyFace(...$palette)) . $features;
$icons['smilies/smile'] = [16, 16, $sm(EYE_L . EYE_R . '<path d="M18 38 Q32 52 46 38"' . MOUTH . '/>')];
$icons['smilies/biggrin'] = [16, 16, $sm(EYE_L . EYE_R . '<path d="M15 35 Q32 60 49 35Z" fill="#4a2c00" stroke="#4a2c00" stroke-width="2" stroke-linejoin="round"/><path d="M18 36 Q32 43 46 36 L45 40 Q32 46 19 40Z" fill="#fff"/>')];
$icons['smilies/wink'] = [16, 16, $sm(EYE_L . '<path d="M36 28 Q41 22 46 28"' . MOUTH . '/><path d="M18 38 Q32 52 46 38"' . MOUTH . '/>')];
$icons['smilies/sad'] = [16, 16, $sm(EYE_L . EYE_R . '<path d="M20 48 Q32 36 44 48"' . MOUTH . '/>')];
$icons['smilies/cry'] = [16, 16, $sm(EYE_L . EYE_R . '<path d="M20 48 Q32 36 44 48"' . MOUTH . '/><path d="M19 32 q-5 8 -5 11 a5 5 0 0 0 10 0 q0 -3 -5 -11Z" fill="#6cc4ff" stroke="#1f5f8a" stroke-width="1.2"/>')];
$icons['smilies/razz'] = [16, 16, $sm(EYE_L . EYE_R . '<path d="M26 41 Q26 54 33 54 Q40 54 39 41Z" fill="#ff7a8a" stroke="#8a2030" stroke-width="1.6"/><path d="M18 40 Q32 45 46 40"' . MOUTH . '/>')];
$icons['smilies/neutral'] = [16, 16, $sm(EYE_L . EYE_R . '<path d="M20 43 H44"' . MOUTH . '/>')];
$icons['smilies/confused'] = [16, 16, $sm('<ellipse cx="23" cy="28" rx="3.2" ry="4.6" fill="#4a2c00"/><ellipse cx="41" cy="27" rx="4.2" ry="6.2" fill="#4a2c00"/><path d="M36 17 Q42 13 47 17"' . MOUTH . '/><path d="M19 44 Q25 38 32 44 Q39 50 45 43"' . MOUTH . '/>')];
$icons['smilies/cool'] = [16, 16, $sm('<path d="M10 23 H54 L52 28 Q50 36 41 36 Q34 36 33 29 H31 Q30 36 23 36 Q14 36 12 28Z" fill="#1b1512" stroke="#000" stroke-width="1"/><path d="M15 26 L20 26 L18 30Z M37 26 L42 26 L40 30Z" fill="#fff" opacity=".6"/><path d="M22 44 Q34 50 44 41"' . MOUTH . '/>')];
$icons['smilies/lol'] = [16, 16, $sm('<path d="M17 29 Q22 21 28 29 M36 29 Q41 21 47 29"' . MOUTH . '/><path d="M15 36 Q32 62 49 36Z" fill="#4a2c00"/><path d="M24 48 Q32 44 40 48 Q36 54 32 54 Q28 54 24 48Z" fill="#ff7a8a"/><path d="M10 30 q-4 6 -4 8 a4 4 0 0 0 8 0 q0 -2 -4 -8Z M54 30 q-4 6 -4 8 a4 4 0 0 0 8 0 q0 -2 -4 -8Z" fill="#6cc4ff"/>')];
$icons['smilies/twisted'] = [16, 16, $sm('<path d="M10 16 L6 2 L20 10Z M54 16 L58 2 L44 10Z" fill="#d94f43" stroke="#5b1a14" stroke-width="1.2" stroke-linejoin="round"/><path d="M16 22 L28 28 M48 22 L36 28"' . MOUTH . '/><ellipse cx="23" cy="31" rx="3.4" ry="3.6" fill="#4a2c00"/><ellipse cx="41" cy="31" rx="3.4" ry="3.6" fill="#4a2c00"/><path d="M16 40 Q32 54 48 40 Q32 46 16 40Z" fill="#4a2c00"/><path d="M22 42 L24 46 L26 43 M38 43 L40 46 L42 42" fill="#fff"/>', ['#e6c8ff', '#a86ad9', '#5b2a8a', '#3b1a5e'])];
$icons['smilies/thumbsup'] = [16, 16, static function (): string {
    $skin = lg([[0, '#fff3b0'], [.5, '#ffd23f'], [1, '#e09a12']], false);

    return sprintf('<path d="M20 30 L28 8 Q31 3 35 6 Q38 9 36 16 L34 26 H50 Q56 26 55 32 L52 52 Q51 58 45 58 H24 Q20 58 20 54Z" fill="%s" stroke="#8a5a00" stroke-width="2.2" stroke-linejoin="round"/>', $skin)
        . '<path d="M36 36 H53 M36 45 H51" stroke="#8a5a00" stroke-width="1.8" stroke-linecap="round"/>'
        . sprintf('<rect x="6" y="28" width="14" height="32" rx="3" fill="%s" stroke="#173f75" stroke-width="1.6"/>', lg([[0, '#86c0ff'], [1, '#2f5fa3']], false))
        . '<path d="M27 12 Q29 8 32 8" stroke="#fff" stroke-width="2.2" fill="none" opacity=".6" stroke-linecap="round"/>';
}];

// ------------------------------------------------------------------ Ausgabe
$count = 0;
foreach ($icons as $path => [$w, $h, $draw]) {
    Ids::reset();
    $body = $draw();
    $svg = svg($w, $h, $body);
    if (simplexml_load_string($svg) === false) {
        fwrite(STDERR, "Ungültiges SVG: {$path}\n");
        exit(1);
    }
    $file = "{$root}/image/{$path}.svg";
    if (!is_dir(dirname($file))) {
        mkdir(dirname($file), 0o775, true);
    }
    file_put_contents($file, $svg);
    ++$count;
}
// Favicon = Logo (nur der Planet)
Ids::reset();
file_put_contents("{$root}/favicon.svg", svg(32, 32, $planet()));
echo $count + 1, " Icons geschrieben.\n";
