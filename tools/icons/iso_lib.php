<?php

declare(strict_types=1);

// Kleine Bibliothek für isometrische 2,5D-SVG-Szenen (2:1-Projektion).
// Weltkoordinaten: x nach rechts unten, y nach links unten, z nach oben.
// Licht von links oben: Deckflächen hell, +y-Seiten (links) mittel, +x-Seiten (rechts) dunkel.

const S = 5.6;
const CX = 64.0;
const CY = 82.0;
const R2 = 1.41421356;

/** @return array{float, float} */
function P(float $x, float $y, float $z = 0.0): array
{
    return [CX + ($x - $y) * S, CY + ($x + $y) * S / 2 - $z * S];
}

function n(float $v): string
{
    $s = rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');

    return $s === '-0' || $s === '' ? '0' : $s;
}

/** @param list<array{float, float}> $screen */
function pts(array $screen): string
{
    return implode(' ', array_map(static fn (array $p): string => n($p[0]) . ',' . n($p[1]), $screen));
}

function mix(string $a, string $b, float $t): string
{
    $t = max(0.0, min(1.0, $t));
    $ca = sscanf($a, '#%02x%02x%02x');
    $cb = sscanf($b, '#%02x%02x%02x');

    return sprintf('#%02x%02x%02x', ...array_map(static fn (int $i): int => (int) round($ca[$i] + ($cb[$i] - $ca[$i]) * $t), [0, 1, 2]));
}

final class Scene
{
    /** @var list<string> */
    private array $defs = [];
    /** @var list<string> */
    private array $out = [];
    private int $ids = 0;

    public function add(string $svg): void
    {
        $this->out[] = $svg;
    }

    /** @param list<array> $stops */
    private function gradient(string $tag, array $stops, string $attrs): string
    {
        $id = 'g' . ++$this->ids;
        $s = '';
        foreach ($stops as $stop) {
            $s .= sprintf('<stop offset="%s" stop-color="%s"%s/>', $stop[0], $stop[1], isset($stop[2]) ? ' stop-opacity="' . $stop[2] . '"' : '');
        }
        $this->defs[] = "<{$tag} id=\"{$id}\" {$attrs}>{$s}</{$tag}>";

        return "url(#{$id})";
    }

    public function lin(array $stops, bool $vertical = false): string
    {
        return $this->gradient('linearGradient', $stops, $vertical ? 'x1="0" y1="0" x2="0" y2="1"' : 'x1="0" y1="0" x2="1" y2="0"');
    }

    public function rad(array $stops, float $cx = .35, float $cy = .3, float $r = .8): string
    {
        return $this->gradient('radialGradient', $stops, sprintf('cx="%s" cy="%s" r="%s"', $cx, $cy, $r));
    }

    /** Horizontaler Verlauf für runde Körper: Glanzlicht links, Schatten rechts. */
    public function sideGrad(array $m): string
    {
        return $this->lin([[0, $m[1]], [.28, $m[0]], [.6, $m[1]], [1, $m[2]]]);
    }

    public function poly(array $world, string $fill, string $extra = ''): void
    {
        $this->add('<polygon points="' . pts(array_map(static fn (array $w): array => P(...$w), $world)) . '" fill="' . $fill . '"' . $extra . '/>');
    }

    public function polyS(array $screen, string $fill, string $extra = ''): void
    {
        $this->add('<polygon points="' . pts($screen) . '" fill="' . $fill . '"' . $extra . '/>');
    }

    /** Fläche mit Kontur und Umgebungsverdeckung (unten dunkler). */
    public function face(array $world, string $fill, bool $ao = true): void
    {
        $this->poly($world, $fill, ' stroke="#1b0f0a" stroke-opacity=".35" stroke-width=".45" stroke-linejoin="round"');
        if ($ao) {
            $this->poly($world, 'url(#ao)');
        }
    }

    public function box(float $x, float $y, float $z, float $w, float $d, float $h, array $m, bool $edge = true): void
    {
        [$x2, $y2, $z2] = [$x + $w, $y + $d, $z + $h];
        $this->face([[$x2, $y, $z], [$x2, $y2, $z], [$x2, $y2, $z2], [$x2, $y, $z2]], $m[2]);
        $this->face([[$x, $y2, $z], [$x2, $y2, $z], [$x2, $y2, $z2], [$x, $y2, $z2]], $m[1]);
        $this->face([[$x, $y, $z2], [$x2, $y, $z2], [$x2, $y2, $z2], [$x, $y2, $z2]], $m[0], false);
        if ($edge) {
            $this->polyline([[$x, $y2, $z2], [$x2, $y2, $z2], [$x2, $y, $z2]], '#ffffff', .6, ' stroke-opacity=".4"');
        }
    }

    /** Rechteck auf einer Fläche y = const (linke Seite). */
    public function onY(float $y, float $xa, float $xb, float $za, float $zb, string $fill, string $extra = ''): void
    {
        $this->poly([[$xa, $y, $za], [$xb, $y, $za], [$xb, $y, $zb], [$xa, $y, $zb]], $fill, $extra);
    }

    /** Rechteck auf einer Fläche x = const (rechte Seite). */
    public function onX(float $x, float $ya, float $yb, float $za, float $zb, string $fill, string $extra = ''): void
    {
        $this->poly([[$x, $ya, $za], [$x, $yb, $za], [$x, $yb, $zb], [$x, $ya, $zb]], $fill, $extra);
    }

    /** Leuchtendes Fenster. */
    public function winY(float $y, float $xa, float $xb, float $za, float $zb, string $color): void
    {
        $this->onY($y, $xa, $xb, $za, $zb, $color, ' opacity=".55" filter="url(#gl)"');
        $this->onY($y, $xa, $xb, $za, $zb, $color, ' stroke="#1b0f0a" stroke-opacity=".5" stroke-width=".4"');
    }

    public function winX(float $x, float $ya, float $yb, float $za, float $zb, string $color): void
    {
        $this->onX($x, $ya, $yb, $za, $zb, $color, ' opacity=".55" filter="url(#gl)"');
        $this->onX($x, $ya, $yb, $za, $zb, $color, ' stroke="#1b0f0a" stroke-opacity=".5" stroke-width=".4"');
    }

    public function line(array $a, array $b, string $color, float $width, string $extra = ''): void
    {
        [$x1, $y1] = P(...$a);
        [$x2, $y2] = P(...$b);
        $this->add(sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="%s" stroke-width="%s" stroke-linecap="round"%s/>', n($x1), n($y1), n($x2), n($y2), $color, n($width), $extra));
    }

    public function polyline(array $world, string $color, float $width, string $extra = ''): void
    {
        $this->add('<polyline points="' . pts(array_map(static fn (array $w): array => P(...$w), $world)) . '" fill="none" stroke="' . $color . '" stroke-width="' . n($width) . '" stroke-linecap="round" stroke-linejoin="round"' . $extra . '/>');
    }

    /** Stahlträger: dunkle Kontur, Farbe, Glanzkante. */
    public function beam(array $a, array $b, float $width, string $color = '#93857d'): void
    {
        $this->line($a, $b, '#1b0f0a', $width + 1, ' stroke-opacity=".55"');
        $this->line($a, $b, $color, $width);
        $this->line($a, $b, '#ffffff', $width * .3, ' stroke-opacity=".35" transform="translate(-.25 -.3)"');
    }

    public function pipe(array $world, float $width, string $color): void
    {
        $this->polyline($world, '#1b0f0a', $width + 1.2, ' stroke-opacity=".6"');
        $this->polyline($world, $color, $width);
        $this->polyline($world, '#ffffff', $width * .3, ' stroke-opacity=".45" transform="translate(-.3 -.4)"');
    }

    public function glowLine(array $world, string $color, float $width): void
    {
        $this->polyline($world, $color, $width * 3.2, ' stroke-opacity=".5" filter="url(#gl)"');
        $this->polyline($world, $color, $width);
    }

    /** @return array{float, float, float, float} Mittelpunkt und Radien der Ellipse eines Bodenkreises */
    public function ell(float $x, float $y, float $z, float $r): array
    {
        [$cx, $cy] = P($x, $y, $z);
        $rx = $r * S * R2;

        return [$cx, $cy, $rx, $rx / 2];
    }

    public function ellipse(float $x, float $y, float $z, float $r, string $fill, string $extra = ''): void
    {
        [$cx, $cy, $rx, $ry] = $this->ell($x, $y, $z, $r);
        $this->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s"%s/>', n($cx), n($cy), n($rx), n($ry), $fill, $extra));
    }

    public function cyl(float $x, float $y, float $z, float $r, float $h, array $m, ?string $top = null): void
    {
        [$cx, $yb, $rx, $ry] = $this->ell($x, $y, $z, $r);
        $yt = $yb - $h * S;
        $d = sprintf('M%s,%s L%s,%s A%s,%s 0 0 0 %s,%s L%s,%s Z', n($cx - $rx), n($yt), n($cx - $rx), n($yb), n($rx), n($ry), n($cx + $rx), n($yb), n($cx + $rx), n($yt));
        $this->add('<path d="' . $d . '" fill="' . $this->sideGrad($m) . '" stroke="#1b0f0a" stroke-opacity=".35" stroke-width=".45"/>');
        $this->add('<path d="' . $d . '" fill="url(#ao)"/>');
        $this->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s" stroke="#1b0f0a" stroke-opacity=".3" stroke-width=".45"/>', n($cx), n($yt), n($rx), n($ry), $top ?? $m[0]));
    }

    /** Rotationskörper mit Taille (Kühlturm, Hochofen, Gesteinsschicht). */
    public function tower(float $x, float $y, float $z, float $rb, float $rw, float $rt, float $h, array $m, ?string $inner = null, ?string $top = null): void
    {
        [$cx, $yb, $rxb, $ryb] = $this->ell($x, $y, $z, $rb);
        $rxw = $rw * S * R2;
        $rxt = $rt * S * R2;
        $ryt = $rxt / 2;
        $yt = $yb - $h * S;
        $ym = ($yt + $yb) / 2;
        $clx = 2 * ($cx - $rxw) - .5 * (($cx - $rxt) + ($cx - $rxb));
        $crx = 2 * ($cx + $rxw) - .5 * (($cx + $rxt) + ($cx + $rxb));
        $d = sprintf(
            'M%s,%s Q%s,%s %s,%s A%s,%s 0 0 0 %s,%s Q%s,%s %s,%s Z',
            n($cx - $rxt), n($yt), n($clx), n($ym), n($cx - $rxb), n($yb),
            n($rxb), n($ryb), n($cx + $rxb), n($yb), n($crx), n($ym), n($cx + $rxt), n($yt),
        );
        $this->add('<path d="' . $d . '" fill="' . $this->sideGrad($m) . '" stroke="#1b0f0a" stroke-opacity=".35" stroke-width=".45"/>');
        $this->add('<path d="' . $d . '" fill="url(#ao)"/>');
        $this->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s" stroke="#1b0f0a" stroke-opacity=".3" stroke-width=".45"/>', n($cx), n($yt), n($rxt), n($ryt), $top ?? $m[0]));
        if ($inner !== null) {
            $this->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s"/>', n($cx), n($yt + $ryt * .06), n($rxt * .8), n($ryt * .76), $inner));
        }
    }

    /** @return array{float, float, float, float, float} cx, cy, rx, ry, Höhe in px */
    public function dome(float $x, float $y, float $z, float $r, string $fill, float $stroke = .5): array
    {
        [$cx, $cy, $rx, $ry] = $this->ell($x, $y, $z, $r);
        $hd = $r * S * 1.1;
        $d = sprintf('M%s,%s A%s,%s 0 0 1 %s,%s A%s,%s 0 0 1 %s,%s Z', n($cx - $rx), n($cy), n($rx), n($hd), n($cx + $rx), n($cy), n($rx), n($ry), n($cx - $rx), n($cy));
        $this->add('<path d="' . $d . '" fill="' . $fill . '" stroke="#1b0f0a" stroke-opacity=".35" stroke-width="' . n($stroke) . '"/>');

        return [$cx, $cy, $rx, $ry, $hd];
    }

    public function domeHighlight(array $dome, float $opacity = .6): void
    {
        [$cx, $cy, $rx, , $hd] = $dome;
        $hx = $cx - $rx * .38;
        $hy = $cy - $hd * .62;
        $this->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="#fff" opacity="%s" transform="rotate(-28 %s %s)" filter="url(#gl)"/>', n($hx), n($hy), n($rx * .26), n($hd * .13), $opacity, n($hx), n($hy)));
    }

    /** Ringband auf einer Kuppel zwischen den Höhenanteilen $k1 und $k2 (Vorderseite). */
    public function domeBand(array $dome, float $k1, float $k2, string $fill): void
    {
        [$cx, $cy, $rx, $ry, $hd] = $dome;
        $f1 = sqrt(1 - $k1 * $k1);
        $f2 = sqrt(1 - $k2 * $k2);
        $c1 = $cy - $k1 * $hd;
        $c2 = $cy - $k2 * $hd;
        $d = sprintf(
            'M%s,%s A%s,%s 0 0 0 %s,%s L%s,%s A%s,%s 0 0 1 %s,%s Z',
            n($cx - $rx * $f2), n($c2), n($rx * $f2), n($ry * $f2), n($cx + $rx * $f2), n($c2),
            n($cx + $rx * $f1), n($c1), n($rx * $f1), n($ry * $f1), n($cx - $rx * $f1), n($c1),
        );
        $this->add('<path d="' . $d . '" fill="' . $fill . '" stroke="#1b0f0a" stroke-opacity=".35" stroke-width=".4"/>');
    }

    /** Rahmen einer Kuppel: Breitenkreise und Meridiane. */
    public function domeFrame(array $dome, string $color, float $opacity, array $lat, array $mer): void
    {
        [$cx, $cy, $rx, $ry, $hd] = $dome;
        foreach ($lat as $k) {
            $f = sqrt(1 - $k * $k);
            $c = $cy - $k * $hd;
            $this->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="%s" stroke-opacity="%s" stroke-width=".55"/>', n($cx - $rx * $f), n($c), n($rx * $f), n($ry * $f), n($cx + $rx * $f), n($c), $color, $opacity));
        }
        foreach ($mer as $deg) {
            $t = deg2rad($deg);
            $bx = $cx + $rx * cos($t);
            $by = $cy + $ry * sin($t);
            $this->add(sprintf('<path d="M%s,%s Q%s,%s %s,%s" fill="none" stroke="%s" stroke-opacity="%s" stroke-width=".55"/>', n($bx), n($by), n($bx), n($cy - $hd * .92 + ($by - $cy) * .55), n($cx), n($cy - $hd), $color, $opacity));
        }
    }

    /** Tonnengewölbe entlang x (Hangar), Stirnseite bei $x1. */
    public function vaultX(float $x0, float $x1, float $yc, float $r, float $zb, array $m, int $seg = 14): void
    {
        for ($i = 0; $i < $seg; ++$i) {
            $t1 = M_PI - $i * M_PI / $seg;
            $t2 = M_PI - ($i + 1) * M_PI / $seg;
            $tm = ($t1 + $t2) / 2;
            $col = mix($m[2], $m[0], .55 * sin($tm) + .45 * cos($tm) * .5 + .45);
            $this->poly(
                [[$x0, $yc + $r * cos($t1), $zb + $r * sin($t1)], [$x1, $yc + $r * cos($t1), $zb + $r * sin($t1)], [$x1, $yc + $r * cos($t2), $zb + $r * sin($t2)], [$x0, $yc + $r * cos($t2), $zb + $r * sin($t2)]],
                $col,
                ' stroke="' . $col . '" stroke-width=".35"',
            );
        }
        for ($k = 1; $k < 6; ++$k) {
            $xr = $x0 + ($x1 - $x0) * $k / 6;
            $arch = [];
            for ($i = 0; $i <= 12; ++$i) {
                $arch[] = [$xr, $yc + $r * cos(M_PI * $i / 12), $zb + $r * sin(M_PI * $i / 12)];
            }
            $this->polyline($arch, '#1b0f0a', .5, ' stroke-opacity=".3"');
        }
        $end = [];
        for ($i = 0; $i <= $seg; ++$i) {
            $end[] = [$x1, $yc + $r * cos(M_PI * $i / $seg), $zb + $r * sin(M_PI * $i / $seg)];
        }
        $this->face($end, $m[2]);
    }

    /** @return list<array{float, float, float}> Kreis in der Ebene y = const */
    public function circY(float $x, float $y, float $z, float $r, int $steps = 24): array
    {
        $p = [];
        for ($i = 0; $i < $steps; ++$i) {
            $t = 2 * M_PI * $i / $steps;
            $p[] = [$x + $r * cos($t), $y, $z + $r * sin($t)];
        }

        return $p;
    }

    /** @return list<array{float, float, float}> Kreis in der Ebene x = const */
    public function circX(float $x, float $y, float $z, float $r, int $steps = 24): array
    {
        $p = [];
        for ($i = 0; $i < $steps; ++$i) {
            $t = 2 * M_PI * $i / $steps;
            $p[] = [$x, $y + $r * cos($t), $z + $r * sin($t)];
        }

        return $p;
    }

    public function light(float $x, float $y, float $z, string $color, float $r = 1.0): void
    {
        [$a, $b] = P($x, $y, $z);
        $this->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s" opacity=".6" filter="url(#gl)"/>', n($a), n($b), n($r * 2.8), $color));
        $this->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s"/>', n($a), n($b), n($r), $color));
        $this->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="#fff" opacity=".85"/>', n($a - $r * .2), n($b - $r * .2), n($r * .45)));
    }

    public function puff(float $sx, float $sy, float $r, float $opacity = .9): void
    {
        $this->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="url(#smk)" opacity="%s"/>', n($sx), n($sy), n($r), $opacity));
    }

    public function rock(float $x, float $y, float $size, array $m = ['#c26c3f', '#8f4624', '#5e2a12']): void
    {
        [$cx, $cy] = P($x, $y, 0);
        $w = $size * S;
        $h = $size * S * .6;
        $j = static fn (): float => mt_rand(-15, 15) / 100;
        $outline = [[$cx - $w, $cy], [$cx - $w * (.5 + $j()), $cy - $h * (1.2 + $j())], [$cx + $w * (.3 + $j()), $cy - $h * (1.4 + $j())], [$cx + $w, $cy - $h * .3], [$cx + $w * .6, $cy + $h * .45], [$cx - $w * .4, $cy + $h * .5]];
        $this->polyS($outline, $m[2], ' stroke="#1b0f0a" stroke-opacity=".4" stroke-width=".4"');
        $this->polyS([$outline[0], $outline[1], $outline[2], [$cx + $w * .1, $cy - $h * .15]], $m[0]);
        $this->polyS([$outline[2], $outline[3], [$cx + $w * .1, $cy - $h * .15]], $m[1]);
    }

    public function shadowEll(float $x, float $y, float $r, float $len): void
    {
        $this->ellipse($x + $len / 2, $y - $len / 6, 0.02, $r + $len / 3, '#000', ' opacity=".38" filter="url(#bl)"');
    }

    public function shadowBox(float $x, float $y, float $w, float $d, float $len, float $z = 0.02): void
    {
        $this->poly([[$x, $y, $z], [$x + $w + $len, $y, $z], [$x + $w + $len, $y + $d, $z], [$x, $y + $d, $z]], '#000', ' opacity=".35" filter="url(#bl)"');
    }

    public function trefoil(float $sx, float $sy, float $r): void
    {
        $this->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="#ffd166" stroke="#1b0f0a" stroke-width=".4"/>', n($sx), n($sy), n($r)));
        for ($i = 0; $i < 3; ++$i) {
            $a = deg2rad(-90 + $i * 120);
            $b1 = $a - .45;
            $b2 = $a + .45;
            $this->add(sprintf(
                '<path d="M%s,%s L%s,%s A%s,%s 0 0 1 %s,%s Z" fill="#1b0f0a"/>',
                n($sx), n($sy), n($sx + cos($b1) * $r * .85), n($sy + sin($b1) * $r * .85), n($r * .85), n($r * .85), n($sx + cos($b2) * $r * .85), n($sy + sin($b2) * $r * .85),
            ));
        }
        $this->add(sprintf('<circle cx="%s" cy="%s" r="%s" fill="#ffd166"/><circle cx="%s" cy="%s" r="%s" fill="#1b0f0a"/>', n($sx), n($sy), n($r * .3), n($sx), n($sy), n($r * .17)));
    }

    /** @param string|null $transform optionale Transformation der ganzen Szene (z. B. Vergrößerung) */
    public function svg(?string $transform = null): string
    {
        if ($transform !== null) {
            $this->out = ['<g transform="' . $transform . '">', ...$this->out, '</g>'];
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="64" height="64">' . "\n<defs>"
            . '<filter id="bl" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="1.8"/></filter>'
            . '<filter id="gl" x="-60%" y="-60%" width="220%" height="220%"><feGaussianBlur stdDeviation="1.3"/></filter>'
            . '<linearGradient id="ao" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".3"/></linearGradient>'
            . '<radialGradient id="smk"><stop offset="0" stop-color="#f4ebe5" stop-opacity=".85"/><stop offset=".6" stop-color="#d9cabf" stop-opacity=".45"/><stop offset="1" stop-color="#d9cabf" stop-opacity="0"/></radialGradient>'
            . "\n" . implode("\n", $this->defs) . "\n</defs>\n" . implode("\n", $this->out) . "\n</svg>\n";
    }
}

/** Sechseckige Bauplatte aus Regolith mit Rand in Kategoriefarbe. */
function pad(Scene $s, string $rim, string $seed, bool $dashed = false): void
{
    $t = -1.2;
    $s->poly([[-5, 5, 0], [5, 5, 0], [5, 5, $t], [-5, 5, $t]], '#6e2c13');
    $s->poly([[5, 5, 0], [5, -5, 0], [5, -5, $t], [5, 5, $t]], '#4c1d0b');
    $s->polyline([[-5, 5, -.45], [5, 5, -.45], [5, -5, -.45]], '#a34f27', .6, ' stroke-opacity=".7"');
    $s->polyline([[-5, 5, -.85], [5, 5, -.85], [5, -5, -.85]], '#2e1106', .5, ' stroke-opacity=".6"');
    $top = $s->rad([[0, '#cc703f'], [.55, '#ad552c'], [1, '#8b3e1d']], .5, .42, .72);
    $s->poly([[-5, -5, 0], [5, -5, 0], [5, 5, 0], [-5, 5, 0]], $top);

    mt_srand(crc32($seed));
    for ($i = 0; $i < 110; ++$i) {
        [$px, $py] = P(mt_rand(-48, 48) / 10, mt_rand(-48, 48) / 10);
        $dark = mt_rand(0, 2) > 0;
        $s->add(sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s" opacity="%s"/>', n($px), n($py), n(mt_rand(4, 12) / 10), n(mt_rand(2, 6) / 10), $dark ? '#5e2410' : '#eb9561', $dark ? '.45' : '.55'));
    }
    foreach ([[3.6, -3.3, .7], [-3.7, 3.4, .5]] as [$x, $y, $r]) {
        $s->ellipse($x, $y, 0, $r, '#7a3216', ' opacity=".8"');
        [$cx, $cy, $rx, $ry] = $s->ell($x, $y, 0, $r);
        $s->add(sprintf('<path d="M%s,%s A%s,%s 0 0 0 %s,%s" fill="none" stroke="#e8935f" stroke-width=".7" stroke-opacity=".8"/>', n($cx - $rx), n($cy), n($rx), n($ry), n($cx + $rx), n($cy)));
    }

    $edge = [[-5, -5, 0], [5, -5, 0], [5, 5, 0], [-5, 5, 0]];
    $dash = $dashed ? ' stroke-dasharray="4 3"' : '';
    $s->poly($edge, 'none', ' stroke="' . $rim . '" stroke-width="3.2" stroke-opacity=".35" filter="url(#gl)"');
    $s->poly($edge, 'none', ' stroke="' . $rim . '" stroke-width="1.3" stroke-linejoin="round"' . $dash);
    $s->line([5, 5, 0], [5, 5, $t], $rim, .8, ' stroke-opacity=".8"');
}
