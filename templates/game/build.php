<?php
/** @var string $csrf */
/** @var array<string, mixed> $user */
/** @var int $field */
/** @var bool $innerField */
/** @var list<string> $buildable */
/** @var array<string, mixed>|null $buildOrder */
/** @var bool $fieldTaken */
/** @var array{geld: float, stahl: float, wasser: float, uran: float} $stock */
/** @var \MarsBattle\Game\Catalog $catalog */
?>
<?php if ($field < 1 || $field > 13): ?>
    <div class="flash flash-error"><?= t('Bitte wähle in der <a class="link" href="/game/sector-view">Sektoransicht</a> einen freien Bauplatz.') ?></div>
    <?php return; ?>
<?php endif; ?>

<?php if ((int) $user['show_tips'] === 1): ?>
    <div class="box">
        <img src="/image/ui/tip.svg" alt=""> <strong><?= e(t('Tipp: Platzierung der Gebäude')) ?></strong><br>
        <?php if ($innerField): ?>
            <?= t('Du möchtest ein Gebäude auf Feld <strong>{field}</strong> platzieren. Dieses Feld befindet sich in der ersten Außenschale, weshalb es sicherer ist, da zuerst die äußere Schale angegriffen wird. Bedenke, dass es nur wenige dieser Felder pro Sektor gibt!', ['field' => $field]) ?>
        <?php else: ?>
            <?= t('Du möchtest ein Gebäude auf Feld <strong>{field}</strong> platzieren. Dieses Feld befindet sich in der äußeren Außenschale, weshalb es im Falle eines Angriffes zuerst Schaden nehmen wird!', ['field' => $field]) ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

<table class="row">
    <tr class="tbl-head"><th colspan="3"><?= e(t('Gebäude auf Feld {field} errichten', ['field' => $field])) ?></th></tr>
    <?php if ($fieldTaken): ?>
        <tr><td colspan="3" class="flash-info"><?= e(t('Auf diesem Feld steht bereits ein Gebäude.')) ?></td></tr>
    <?php elseif ($buildOrder !== null): ?>
        <tr><td colspan="3" class="flash-info"><img src="/image/ui/notice.svg" alt=""> <?= e(t('Du baust bereits!')) ?></td></tr>
    <?php elseif ($buildable === []): ?>
        <tr><td colspan="3"><?= e(t('Alle Gebäude bereits gebaut.')) ?></td></tr>
    <?php else: ?>
        <?php foreach ($catalog->buildingsByCategory($buildable) as $category => $types): ?>
        <tr><th colspan="3" class="small left"><?= e($category) ?></th></tr>
        <?php foreach ($types as $type): ?>
            <?php $cost = $catalog->buildingCost($type, 1); ?>
            <?php if ($cost === null) { continue; } ?>
            <tr>
                <td><img src="<?= e($catalog->buildingImage($type)) ?>" alt="" class="avatar"> <a class="link" href="/game/wiki/<?= e($type) ?>"><?= e($catalog->buildingLabel($type)) ?></a></td>
                <td class="small"><?= $view->partial('partials/cost', ['cost' => $cost, 'stock' => $stock]) ?></td>
                <td>
                    <?php if ($cost->isCoveredBy($stock)): ?>
                        <form method="post" action="/game/build">
                            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="type" value="<?= e($type) ?>">
                            <input type="hidden" name="field" value="<?= $field ?>">
                            <button type="submit"><?= e(t('Bauen')) ?></button>
                        </form>
                    <?php else: ?>
                        <span class="warn"><?= e(t('Zu wenig {resources}', ['resources' => implode(', ', array_map(static fn (string $r): string => $catalog->resources()[$r]['label'] ?? ucfirst($r), $cost->missing($stock)))])) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</table>
