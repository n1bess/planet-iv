<?php
/** @var int $level */
/** @var float $expansionPoints */
/** @var int $expansionCost */
/** @var float $expansionPerDay */
/** @var \MarsBattle\Game\Catalog $catalog */
$max = $catalog->maxLevel('habitatring');
$perLevel = $catalog->worldFloat('habitat_expansion_per_level');
$missing = max(0.0, $expansionCost - $expansionPoints);
?>
<h2 class="section"><?= e(t('Expansionspunkte')) ?></h2>
<p class="small muted"><?= e(t('Jeder Sektor bringt einen Expansionspunkt (EP) pro Tag. Ein Habitatring bringt je Stufe {bonus} EP pro Tag zusätzlich – in jedem Sektor, in dem er steht.', ['bonus' => fmt($perLevel, 1)])) ?></p>
<table class="list">
    <tr><td><?= e(t('Bonus dieses Habitatrings')) ?></td><td><strong>+<?= e(fmt($level * $perLevel, 1)) ?></strong> <?= e(t('EP pro Tag')) ?></td></tr>
    <tr><td><?= e(t('Alle Sektoren zusammen')) ?></td><td><strong><?= e(fmt($expansionPerDay, 1)) ?></strong> <?= e(t('EP pro Tag')) ?></td></tr>
    <tr><td><?= e(t('EP zur nächsten Gründung:')) ?></td><td><strong><?= e(fmt($expansionPoints, 1)) ?></strong> / <?= e(fmt($expansionCost)) ?>
        <?php if ($missing > 0 && $expansionPerDay > 0): ?>
            <span class="small muted">(<?= e(t('noch etwa {days} Tage', ['days' => fmt(ceil($missing / $expansionPerDay))])) ?>)</span>
        <?php endif; ?></td></tr>
</table>
<?php if ($level < $max): ?>
    <p class="small"><?= e(t('Mit Stufe {level} bringt dieser Habitatring {bonus} EP pro Tag.', ['level' => $level + 1, 'bonus' => fmt(($level + 1) * $perLevel, 1)])) ?></p>
<?php endif; ?>
<p class="small"><a class="link" href="/game/buildings/zentrale"><?= e(t('Neuen Sektor in der Kolonie-Zentrale gründen')) ?></a></p>
