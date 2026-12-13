<?php
/** @var string $csrf */
/** @var array<string, mixed> $user */
/** @var array{center_x: int, center_y: int, radius: int, region: string, rows: list<list<array<string, mixed>>>} $map */
/** @var string $zoom */
/** @var \MarsBattle\Game\Catalog $catalog */
/** @var list<array<string, mixed>> $bookmarks */
/** @var array<string, mixed> $sector aktiver Sektor */
$cx = $map['center_x'];
$cy = $map['center_y'];
$step = max(2, $map['radius']);
$terrainLabels = ['ebene' => t('Ebene'), 'duenen' => t('Dünenfeld'), 'krater' => t('Krater'), 'gebirge' => t('Gebirge'), 'vulkan' => t('Vulkan'), 'canyon' => t('Canyon'), 'polar' => t('Polkappe')];
$zoomLabels = ['nah' => t('Nah'), 'normal' => t('Normal'), 'weit' => t('Weit')];
$url = static fn (int $x, int $y, string $z): string => '/game/map?x=' . $x . '&y=' . $y . '&zoom=' . $z;
?>
<h1 class="page-title"><?= e(t('Karte')) ?></h1>
<p class="map-region"><img src="/image/ui/map.svg" alt="" class="smiley"> <strong><?= e($map['region']) ?></strong>
    <span class="muted">· <?= e(t('Mittelpunkt')) ?> (<?= $cx ?>|<?= $cy ?>)</span></p>
<div class="map-nav">
    <a class="link" href="<?= e($url($cx, $cy + $step, $zoom)) ?>"><img src="/image/ui/arrow-up.svg" alt="<?= e(t('Norden')) ?>"></a>
    <a class="link" href="<?= e($url($cx - $step, $cy, $zoom)) ?>"><img src="/image/ui/arrow-left.svg" alt="<?= e(t('Westen')) ?>"></a>
    <a class="link" href="<?= e($url($cx + $step, $cy, $zoom)) ?>"><img src="/image/ui/arrow-right.svg" alt="<?= e(t('Osten')) ?>"></a>
    <a class="link" href="<?= e($url($cx, $cy - $step, $zoom)) ?>"><img src="/image/ui/arrow-down.svg" alt="<?= e(t('Süden')) ?>"></a>
    <span class="map-zoom" aria-label="Zoom">
        <?php foreach ($zoomLabels as $key => $label): ?>
            <a class="chip<?= $key === $zoom ? ' chip-accent' : '' ?>" href="<?= e($url($cx, $cy, $key)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </span>
    <form class="inline" method="get" action="/game/map">
        <input type="hidden" name="zoom" value="<?= e($zoom) ?>">
        <?= e(t('Gehe zu:')) ?> X <input type="number" class="tiny" name="x" min="1" max="50" value="<?= $cx ?>">
        Y <input type="number" class="tiny" name="y" min="1" max="50" value="<?= $cy ?>">
        <button type="submit"><?= e(t('Los')) ?></button>
    </form>
</div>

<div class="mapgrid zoom-<?= e($zoom) ?>">
    <span class="axis"></span>
    <?php foreach ($map['rows'][0] as $cell): ?><span class="axis"><?= e($cell['x']) ?></span><?php endforeach; ?>
    <?php foreach ($map['rows'] as $row): ?>
        <span class="axis"><?= e($row[0]['y']) ?></span>
        <?php foreach ($row as $column => $cell): ?>
            <?php
            $sectorCell = $cell['sector'];
            $own = $sectorCell !== null && (int) $sectorCell['user_id'] === (int) $user['id'];
            $classes = 'tile t-' . $cell['terrain'] . ($sectorCell !== null ? ($own ? ' own' : ' foreign') : ($cell['spaceport'] !== null ? ' port' : ''))
                . ($cell['x'] === $cx && $cell['y'] === $cy ? ' center-cell' : '');
            $factors = $catalog->terrainDepositFactors()[$cell['terrain']] ?? [];
            $where = '(' . $cell['x'] . '|' . $cell['y'] . ') – ' . ($terrainLabels[$cell['terrain']] ?? $cell['terrain'])
                . ': ' . t('Stahl ×{steel}, Wasser ×{water}, Uran ×{uranium}', ['steel' => fmt($factors['stahl'] ?? 1, 1), 'water' => fmt($factors['wasser'] ?? 1, 1), 'uranium' => fmt($factors['uran'] ?? 1, 1)]);
            ?>
            <?php if ($sectorCell !== null): ?>
                <?php
                $active = (int) $sectorCell['id'] === (int) $sector['id'];
                $owner = (string) $sectorCell['owner_name'];
                $target = '/game/operations?x=' . (int) $cell['x'] . '&y=' . (int) $cell['y'] . '&art=';
                // Operationen starten immer im aktiven Sektor.
                $actions = match (true) {
                    $active => [],
                    $own => [
                        ['transport', t('Rohstoffe transportieren'), '/image/units/regolith-crawler.svg'],
                        ['station', t('Einheiten stationieren'), '/image/units/exo-marine.svg'],
                    ],
                    default => [
                        ['attack', t('Angreifen'), '/image/units/dust-runner.svg'],
                        ['scout', t('Aufklären'), '/image/units/rotor-drone.svg'],
                        ['transport', t('Rohstoffe liefern'), '/image/units/regolith-crawler.svg'],
                    ],
                };
                $align = $column <= 1 ? ' align-left' : ($column >= count($row) - 2 ? ' align-right' : '');
                ?>
                <details class="tile-menu<?= $align ?>">
                    <summary class="<?= e($classes) ?>" title="<?= e(t('{sector} von {player}', ['sector' => $sectorCell['name'], 'player' => $owner]) . ' ' . $where) ?>">
                        <img class="tile-icon" src="/image/buildings/colony-hub.svg" alt="">
                        <span class="tile-name"><?= e($sectorCell['name']) ?></span>
                        <span class="tile-owner"><?= e($owner) ?><?= $sectorCell['alliance_tag'] !== null ? ' [' . e($sectorCell['alliance_tag']) . ']' : '' ?></span>
                    </summary>
                    <div class="tile-popover">
                        <strong><?= e($sectorCell['name']) ?> (<?= (int) $cell['x'] ?>|<?= (int) $cell['y'] ?>)</strong>
                        <span class="small muted"><?= e($owner) ?><?= $sectorCell['alliance_tag'] !== null ? ' [' . e($sectorCell['alliance_tag']) . ']' : '' ?> · <?= e($terrainLabels[$cell['terrain']] ?? $cell['terrain']) ?></span>
                        <?php if ($active): ?>
                            <span class="small"><?= e(t('Dein aktiver Sektor – Operationen starten von hier.')) ?></span>
                        <?php endif; ?>
                        <?php foreach ($actions as [$kind, $label, $icon]): ?>
                            <a href="<?= e($target . $kind) ?>"><img src="<?= e($icon) ?>" alt=""> <?= e($label) ?></a>
                        <?php endforeach; ?>
                        <?php if (!$own): ?>
                            <a href="/player/<?= e(rawurlencode($owner)) ?>"><img src="/image/ui/player.svg" alt=""> <?= e(t('Spielerprofil')) ?></a>
                            <a href="/game/messages/new?an=<?= e(rawurlencode($owner)) ?>"><img src="/image/ui/post.svg" alt=""> <?= e(t('Nachricht schreiben')) ?></a>
                        <?php endif; ?>
                        <?php if ($actions !== []): ?>
                            <span class="small muted"><?= e(t('Start: {sector} ({x}|{y})', ['sector' => $sector['name'], 'x' => (string) (int) $sector['x'], 'y' => (string) (int) $sector['y']])) ?></span>
                        <?php endif; ?>
                    </div>
                </details>
            <?php elseif ($cell['spaceport'] !== null): ?>
                <div class="<?= e($classes) ?>" title="<?= e(t('Raumhafen {name}', ['name' => $cell['spaceport']['name']]) . ' ' . $where) ?>">
                    <img class="tile-icon" src="/image/buildings/spaceport.svg" alt="">
                    <span class="tile-name"><?= e($cell['spaceport']['name']) ?></span>
                </div>
            <?php else: ?>
                <a class="<?= e($classes) ?>" href="<?= e($url((int) $cell['x'], (int) $cell['y'], $zoom)) ?>" title="<?= e($where . ' – ' . t('frei')) ?>"><span class="sr-only"><?= e($where) ?></span></a>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endforeach; ?>
</div>
<p class="map-legend small muted">
    <span class="legend own"></span> <?= e(t('eigener Sektor')) ?> <span class="legend foreign"></span> <?= e(t('fremder Sektor')) ?> <span class="legend port"></span> <?= e(t('Raumhafen')) ?> ·
    <?= t('Klick auf einen Sektor öffnet seine Aktionen (Angriff, Aufklärung, Transport …), ein Klick auf ein freies Feld zentriert die Karte. Das Gelände bestimmt die Vorkommen neu gegründeter Sektoren – Details im <a class="link" href="/game/wiki/resources">Wiki unter Rohstoffe</a>.') ?>
</p>

<h2 class="section"><?= e(t('Koordinaten vormerken')) ?></h2>
<form method="post" action="/game/map/bookmarks">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    X <input type="number" class="tiny" name="x" min="1" max="50" value="<?= $cx ?>" required>
    Y <input type="number" class="tiny" name="y" min="1" max="50" value="<?= $cy ?>" required>
    <?= e(t('Bemerkung')) ?> <input type="text" name="note" maxlength="200">
    <button type="submit"><?= e(t('Merken')) ?></button>
</form>
<?php if ($bookmarks !== []): ?>
    <table class="list">
        <?php foreach ($bookmarks as $bookmark): ?>
            <tr>
                <td><a class="link" href="/game/map?x=<?= (int) $bookmark['x'] ?>&amp;y=<?= (int) $bookmark['y'] ?>">(<?= (int) $bookmark['x'] ?>|<?= (int) $bookmark['y'] ?>)</a></td>
                <td><?= e($bookmark['note']) ?></td>
                <td class="small muted"><?= e(datetime((int) $bookmark['created_at'])) ?></td>
                <td>
                    <form method="post" action="/game/map/bookmarks/<?= (int) $bookmark['id'] ?>/delete">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <button type="submit" class="link-button"><?= e(t('Löschen')) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <p class="small muted"><?= e(t('Vorgemerkte Koordinaten werden nach 30 Stunden automatisch entfernt.')) ?></p>
<?php endif; ?>
