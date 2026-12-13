<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

/*
 * Erzeugt die Abzeichen der Erfolge (public/image/achievements/<erfolg>.svg).
 * Jede Medaille: orangefarbenes Band, gezackter Rand und Ring in Bronze, Silber oder Gold, dunkle Innenscheibe
 * mit dem passenden Spiel-Icon als Motiv, 1–3 Sterne je Stufe. Das Motiv wird direkt eingebettet (mit
 * umbenannten IDs), damit das Abzeichen als einzelne Datei auch in <img> funktioniert.
 *
 * Aufruf: php tools/icons/achievements.php
 */

$root = dirname(__DIR__, 2);
$config = require $root . '/config/game.php';
$outDir = $root . '/public/image/achievements';
if (!is_dir($outDir)) {
    mkdir($outDir, 0o775, true);
}

/** Metallfarben je Stufe: hell, mittel, dunkel, Kontur. */
$metals = [
    'bronze' => ['#ffd9b0', '#d08a4c', '#8a4f22', '#4a2810'],
    'silber' => ['#ffffff', '#d5dae2', '#8b929c', '#3f454d'],
    'gold' => ['#fff6c8', '#ffcf47', '#c98a12', '#6b4300'],
];
$stars = ['bronze' => 1, 'silber' => 2, 'gold' => 3];

/** Polygonpunkte eines Sterns. */
function star_points(float $cx, float $cy, float $outer, float $inner, int $points = 5): string
{
    $result = [];
    for ($i = 0; $i < $points * 2; ++$i) {
        $r = $i % 2 === 0 ? $outer : $inner;
        $angle = -M_PI / 2 + $i * M_PI / $points;
        $result[] = round($cx + cos($angle) * $r, 2) . ',' . round($cy + sin($angle) * $r, 2);
    }

    return implode(' ', $result);
}

/** Bettet ein vorhandenes SVG-Icon mit eindeutigen IDs als verschachteltes <svg> ein. */
function embed_icon(string $file, string $prefix, float $x, float $y, float $size): string
{
    $svg = (string) file_get_contents($file);
    if (preg_match('#<svg\b([^>]*)>(.*)</svg>#s', $svg, $m) !== 1) {
        throw new RuntimeException('Kein SVG: ' . $file);
    }
    $viewBox = preg_match('#viewBox="([^"]+)"#', $m[1], $vb) === 1 ? $vb[1] : '0 0 64 64';
    $body = preg_replace('#\bid="([^"]+)"#', 'id="' . $prefix . '$1"', $m[2]) ?? '';
    $body = preg_replace('#url\(\#([^)]+)\)#', 'url(#' . $prefix . '$1)', $body) ?? '';
    $body = preg_replace('#((?:xlink:)?href)="\#([^"]+)"#', '$1="#' . $prefix . '$2"', $body) ?? '';

    return sprintf('<svg x="%s" y="%s" width="%s" height="%s" viewBox="%s">%s</svg>', $x, $y, $size, $size, $viewBox, $body);
}

$count = 0;
foreach ($config['achievements'] as $key => $achievement) {
    [$light, $mid, $dark, $edge] = $metals[$achievement['tier']];
    $p = 'a' . preg_replace('/[^a-z0-9]/', '', $key);
    $cx = 64;
    $cy = 54;

    // Gezackter Medaillenrand (32 Zacken).
    $scallop = [];
    for ($i = 0; $i < 64; ++$i) {
        $r = $i % 2 === 0 ? 50 : 46.5;
        $angle = $i * M_PI / 32;
        $scallop[] = round($cx + cos($angle) * $r, 2) . ',' . round($cy + sin($angle) * $r, 2);
    }

    $starMarks = '';
    $n = $stars[$achievement['tier']];
    for ($i = 0; $i < $n; ++$i) {
        $sx = $cx + ($i - ($n - 1) / 2) * 11;
        $starMarks .= sprintf('<polygon points="%s" fill="url(#%sst)" stroke="%s" stroke-width=".8" stroke-linejoin="round"/>', star_points($sx, $cy + 40, 4.6, 2), $p, $edge);
    }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="96" height="96">'
        . '<defs>'
        . sprintf('<radialGradient id="%smetal" cx=".35" cy=".28" r=".85"><stop offset="0" stop-color="%s"/><stop offset=".45" stop-color="%s"/><stop offset="1" stop-color="%s"/></radialGradient>', $p, $light, $mid, $dark)
        . sprintf('<linearGradient id="%sring" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="%s"/><stop offset=".5" stop-color="%s"/><stop offset="1" stop-color="%s"/></linearGradient>', $p, $light, $mid, $dark)
        . sprintf('<radialGradient id="%sdisc" cx=".5" cy=".4" r=".7"><stop offset="0" stop-color="#3d2a22"/><stop offset="1" stop-color="#140d0b"/></radialGradient>', $p)
        . sprintf('<linearGradient id="%sst" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="%s"/><stop offset="1" stop-color="%s"/></linearGradient>', $p, $light, $mid)
        . sprintf('<linearGradient id="%sband" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#b3441a"/><stop offset=".5" stop-color="#ff7a3d"/><stop offset="1" stop-color="#b3441a"/></linearGradient>', $p)
        . sprintf('<linearGradient id="%sgloss" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".75"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>', $p)
        . sprintf('<filter id="%sshadow" x="-20%%" y="-20%%" width="140%%" height="150%%"><feDropShadow dx="0" dy="2" stdDeviation="2" flood-color="#000" flood-opacity=".5"/></filter>', $p)
        . '</defs>'
        // Band
        . sprintf('<path d="M42 84 L30 124 L42 117 L50 126 L58 92 Z" fill="url(#%sband)" stroke="#5e1f0b" stroke-width="1.2" stroke-linejoin="round"/>', $p)
        . sprintf('<path d="M86 84 L98 124 L86 117 L78 126 L70 92 Z" fill="url(#%sband)" stroke="#5e1f0b" stroke-width="1.2" stroke-linejoin="round"/>', $p)
        . sprintf('<g filter="url(#%sshadow)">', $p)
        // Rand, Ring, Innenscheibe
        . sprintf('<polygon points="%s" fill="url(#%sring)" stroke="%s" stroke-width="1.4" stroke-linejoin="round"/>', implode(' ', $scallop), $p, $edge)
        . sprintf('<circle cx="%d" cy="%d" r="44" fill="url(#%smetal)" stroke="%s" stroke-width="1.2"/>', $cx, $cy, $p, $edge)
        . sprintf('<circle cx="%d" cy="%d" r="35" fill="url(#%sdisc)" stroke="%s" stroke-width="2"/>', $cx, $cy, $p, $edge)
        . sprintf('<circle cx="%d" cy="%d" r="32.5" fill="none" stroke="%s" stroke-width=".8" opacity=".55"/>', $cx, $cy, $light)
        . '</g>'
        // Motiv aus dem Spiel
        . embed_icon($root . '/public/image/' . $achievement['icon'] . '.svg', $p . 'i', $cx - 27, $cy - 28, 54)
        // Glanz und Sterne
        . sprintf('<path d="M%d %d A44 44 0 0 1 %d %d A50 30 0 0 0 %d %d Z" fill="url(#%sgloss)" opacity=".55"/>', $cx - 38, $cy - 18, $cx + 38, $cy - 18, $cx - 38, $cy - 18, $p)
        . $starMarks
        . "</svg>\n";

    file_put_contents($outDir . '/' . \MarsBattle\Game\Catalog::imageName('achievements', $key) . '.svg', $svg);
    ++$count;
}
echo $count, " Abzeichen geschrieben.\n";
