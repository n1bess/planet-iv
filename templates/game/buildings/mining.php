<?php
/** @var string $resource */
/** @var string $unit */
/** @var array<string, mixed> $sector */
/** @var array<string, float|int> $rates */
$deposit = (float) $sector['deposit_' . $resource];
$perHour = (float) $rates[$resource] * 3600;
?>
<h2 class="section"><?= e(t('Förderung')) ?></h2>
<table class="list">
    <tr><td><img class="avatar" src="/image/resources/<?= e(\MarsBattle\Game\Catalog::imageName('resources', $resource)) ?>.svg" alt=""></td>
        <td><?= e(t('Produktion pro Stunde:')) ?> <strong><?= e(fmt($perHour)) ?> <?= e($unit) ?></strong>
            <?= e(t('(bei {percent} % Energie)', ['percent' => (float) $rates['energy_percent']])) ?><br>
            <?= e(t('Verbleibende Vorkommen im Sektor:')) ?> <strong><?= e(fmt($deposit)) ?> <?= e($unit) ?></strong>
            <?php if ($perHour > 0 && $deposit > 0): ?>
                <span class="muted small"><?= e(t('(reicht noch ca. {time})', ['time' => duration($deposit / $perHour * 3600)])) ?></span>
            <?php elseif ($deposit <= 0): ?>
                <span class="warn"><?= e(t('Die Vorkommen sind erschöpft – die Anlage fördert nur noch {percent} % (minderwertiges Erz).', ['percent' => $catalog->residualMiningFactor() * 100])) ?></span>
            <?php endif; ?>
            <br><?= e(t('Lagerkapazität: {amount} (abhängig von der Lagerkaverne)', ['amount' => fmt((int) $rates['capacity']) . ' ' . $unit])) ?></td></tr>
</table>
