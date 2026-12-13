<?php
/** @var string $csrf */
/** @var array<string, mixed> $user */
/** @var list<array<string, mixed>> $sectorList */
/** @var array<int, array<string, int>> $units */
/** @var list<array<string, mixed>> $movements */
/** @var \MarsBattle\Game\Catalog $catalog */
$types = $catalog->unitTypes();
$categoryLabels = ['infanterie' => t('Infanterie'), 'fahrzeug' => t('Fahrzeuge'), 'flugzeug' => t('Flugeinheiten'), 'anlage' => t('Anlagen'), 'rakete' => t('Raketen')];
$total = [];
foreach ($sectorList as $s) {
    foreach ($units[(int) $s['id']] ?? [] as $type => $quantity) {
        $total[$type] = ($total[$type] ?? 0) + $quantity;
    }
}
/** @param array<string, int> $present */
$renderUnits = static function (array $present) use ($types, $catalog, $categoryLabels): string {
    $groups = [];
    foreach ($types as $type) {
        if (($present[$type] ?? 0) > 0) {
            $groups[$catalog->unit($type)['category']][] = $type;
        }
    }
    if ($groups === []) {
        return '<p class="muted small">' . e(t('Keine Einheiten stationiert.')) . '</p>';
    }
    $html = '';
    foreach ($groups as $category => $list) {
        $html .= '<div class="unit-group"><span class="unit-group-label">' . e($categoryLabels[$category] ?? $category) . '</span><div class="unit-chips">';
        foreach ($list as $type) {
            $unit = $catalog->unit($type);
            $html .= sprintf(
                '<a class="unit-chip" href="/game/wiki/%s" title="%s"><img class="unit-icon" src="%s" alt=""><span><strong>%s</strong><small>%s</small></span></a>',
                e($type),
                e($unit['description']),
                e($unit['image']),
                e(fmt($present[$type])),
                e($unit['label']),
            );
        }
        $html .= '</div></div>';
    }

    return $html;
};
?>
<h1 class="page-title"><?= e(t('Truppenübersicht')) ?></h1>
<div class="troop-cards">
    <?php if (count($sectorList) > 1): ?>
        <section class="card troop-card troop-total">
            <h2><?= e(t('Alle Sektoren')) ?> <span class="muted small"><?= e(t('{n} Einheiten', ['n' => array_sum($total)])) ?></span></h2>
            <?= $renderUnits($total) ?>
        </section>
    <?php endif; ?>
    <?php foreach ($sectorList as $s): ?>
        <?php $present = $units[(int) $s['id']] ?? []; ?>
        <section class="card troop-card">
            <h2><img class="smiley" src="/image/ui/sector.svg" alt=""> <?= e($s['name']) ?>
                <span class="muted small">(<?= e($s['x']) ?>|<?= e($s['y']) ?>) · <?= e(t('{n} Einheiten', ['n' => array_sum($present)])) ?></span></h2>
            <?= $renderUnits($present) ?>
        </section>
    <?php endforeach; ?>
</div>

<p class="small"><a class="link" href="/game/calculator?eigene=verteidigung"><?= e(t('Eigene Verteidigung im Kampfrechner testen')) ?></a></p>

<h2 class="section"><?= e(t('Unterwegs')) ?></h2>
<?php if ($movements === []): ?>
    <p class="muted"><?= e(t('Keine Einheiten unterwegs.')) ?> <a class="link" href="/game/operations"><?= e(t('Operation planen')) ?></a></p>
<?php else: ?>
    <?= $view->partial('game/partials/movements', ['movements' => $movements, 'user' => $user, 'csrf' => $csrf, 'catalog' => $catalog]) ?>
<?php endif; ?>
