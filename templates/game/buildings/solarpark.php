<?php
/** @var int $level */
/** @var array<string, float|int> $rates */
/** @var array{key: string, label: string, solar: int} $weather */
/** @var list<array{day: int, weather: array<string, mixed>}> $forecast */
/** @var \MarsBattle\Game\Catalog $catalog */
$full = (int) $catalog->productionRow($level)['energie'];
?>
<h2 class="section"><?= e(t('Leistung')) ?></h2>
<table class="list">
    <tr><td><?= e(t('Bei klarem Himmel')) ?></td><td><?= e(fmt($full)) ?> E</td></tr>
    <tr><td><?= e(t('Heute ({weather})', ['weather' => $weather['label']])) ?></td><td><strong><?= e(fmt((int) $rates['energy_solar'])) ?> E</strong> (<?= e($weather['solar']) ?> %)</td></tr>
    <tr><td><?= e(t('Kernreaktor')) ?></td><td><?= e(fmt((int) $rates['energy_reactor'])) ?> E</td></tr>
    <tr><td><?= e(t('Versorgung')) ?></td><td><strong><?= e(fmt((float) $rates['energy_percent'])) ?> %</strong>
        <?php if ((float) $rates['energy_percent'] < 100): ?><span class="warn">– <?= e(t('Energiemangel senkt die Förderung von Stahl, Wasser und Uran!')) ?></span><?php endif; ?></td></tr>
</table>

<h2 class="section"><?= e(t('Leistung je Wetter')) ?></h2>
<table class="row">
    <tr class="tbl-head"><th><?= e(t('Wetter')) ?></th><th><?= e(t('Leistung')) ?></th><th><?= e(t('auf Stufe {level}', ['level' => $level])) ?></th></tr>
    <?php foreach ($catalog->weatherTypes() as $key => $type): ?>
        <tr<?= $key === $weather['key'] ? ' class="is-active"' : '' ?>><td class="left"><img src="/image/weather/<?= e($type['icon']) ?>" alt=""> <?= e($type['label']) ?></td><td><?= e($type['solar']) ?> %</td><td><?= e(fmt((int) round($full * $type['solar'] / 100))) ?> E</td></tr>
    <?php endforeach; ?>
</table>
<p class="small muted"><?= e(t('Tipp: Ein Kernreaktor als Rückhalt verhindert, dass Staubstürme die Förderung lahmlegen. Eine Wetterstation zeigt dir, wann es soweit ist.')) ?></p>
<?php if ($forecast !== []): ?>
    <h2 class="section"><?= e(t('Wettervorhersage')) ?></h2>
    <?= $view->partial('game/partials/forecast', ['forecast' => $forecast]) ?>
<?php endif; ?>
