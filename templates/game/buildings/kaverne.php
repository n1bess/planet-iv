<?php
/** @var array{geld: float, stahl: float, wasser: float, uran: float} $stock */
/** @var array<string, float|int> $rates */
$capacity = max(1, (int) $rates['capacity']);
?>
<h2 class="section"><?= e(t('Lagerauslastung')) ?></h2>
<table class="row">
    <tr class="tbl-head"><th><?= e(t('Rohstoff')) ?></th><th><?= e(t('Bestand')) ?></th><th><?= e(t('Kapazität')) ?></th><th><?= e(t('Auslastung')) ?></th></tr>
    <?php foreach (['stahl' => t('Stahl'), 'wasser' => t('Wasser'), 'uran' => t('Uran')] as $resource => $label): ?>
        <?php $percent = min(100, $stock[$resource] * 100 / $capacity); ?>
        <tr>
            <td><?= e($label) ?></td>
            <td><?= e(fmt(floor($stock[$resource]))) ?></td>
            <td><?= e(fmt($capacity)) ?></td>
            <td><progress max="100" value="<?= e(round($percent)) ?>"></progress> <?= e(fmt($percent)) ?> %</td>
        </tr>
    <?php endforeach; ?>
</table>
