<?php
/** @var string $csrf */
/** @var array<string, int> $researchLevels */
/** @var array<string, mixed>|null $researchOrder */
/** @var \MarsBattle\Game\ResearchService $research */
/** @var array{geld: float, stahl: float, wasser: float, uran: float} $stock */
/** @var int $serverTime */
/** @var \MarsBattle\Game\Catalog $catalog */
?>
<h2 class="section"><?= e(t('Forschung')) ?></h2>
<?php if ($researchOrder !== null): ?>
    <div class="flash flash-info"><?= e(t('Es wird erforscht: {tech} (Stufe {level}) – fertig in', ['tech' => $catalog->research((string) $researchOrder['subject'])['label'], 'level' => (int) $researchOrder['level']])) ?>
        <span data-countdown="<?= (int) $researchOrder['finishes_at'] ?>"><?= e(duration((int) $researchOrder['finishes_at'] - $serverTime)) ?></span></div>
<?php endif; ?>
<table class="list">
    <?php foreach ($catalog->researchTypes() as $tech): ?>
        <?php
        $info = $catalog->research($tech);
        $current = $researchLevels[$tech] ?? 0;
        $cost = $catalog->researchCost($tech, $current + 1);
        $unlocked = $research->isUnlocked($tech, $researchLevels);
        ?>
        <tr>
            <td><img class="avatar" src="<?= e($catalog->researchImage($tech)) ?>" alt=""></td>
            <td>
                <a class="link" href="/game/wiki/<?= e($tech) ?>"><strong><?= e($info['label']) ?></strong></a> – <?= e(t('Stufe {level}', ['level' => $current])) ?><br>
                <?php if ($cost === null): ?>
                    <span class="muted"><?= e(t('Technologie ist auf dem höchsten Stand.')) ?></span>
                <?php elseif (!$unlocked): ?>
                    <span class="muted"><?= e(t('Benötigt Grundlagenforschung Stufe {level}.', ['level' => $info['requires']])) ?></span>
                <?php else: ?>
                    <span class="small"><?= e(t('Stufe {level}', ['level' => $current + 1])) ?>: <?= $view->partial('partials/cost', ['cost' => $cost, 'stock' => $stock]) ?></span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($cost !== null && $unlocked && $researchOrder === null && $cost->isCoveredBy($stock)): ?>
                    <form method="post" action="/game/research">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="type" value="<?= e($tech) ?>">
                        <button type="submit"><?= e(t('Erforschen')) ?></button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
