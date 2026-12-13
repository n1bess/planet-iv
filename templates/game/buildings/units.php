<?php
/** @var string $csrf */
/** @var string $type */
/** @var int $level */
/** @var list<string> $unitTypes */
/** @var list<string> $availableUnits */
/** @var int $busySlots */
/** @var array<string, int> $sectorUnits */
/** @var array{geld: float, stahl: float, wasser: float, uran: float} $stock */
/** @var \MarsBattle\Game\Catalog $catalog */
/** @var int $inTraining */
$queued = max(0, $busySlots - $inTraining);
$free = max(0, \MarsBattle\Game\UnitService::QUEUE_MAX - $busySlots);
?>
<h2 class="section"><?= e(t('Einheiten bauen')) ?></h2>
<p class="small"><?= e(t('In Ausbildung: {busy} von {total} Plätzen · in der Warteschlange: {queued}', ['busy' => $inTraining, 'total' => $level, 'queued' => $queued])) ?>
    · <a class="link" href="/game/orders"><?= e(t('Aufträge ansehen')) ?></a></p>
<p class="small muted"><?= e(t('Bestelle so viele Einheiten, wie du bezahlen kannst: Je Gebäudestufe wird eine gleichzeitig ausgebildet, der Rest wartet und rückt nach. Bezahlt wird bei der Bestellung; wartende Einheiten kannst du unter „Aufträge“ mit voller Erstattung abbrechen.')) ?></p>
<?php if ($free === 0): ?><p class="warn small"><?= e(t('Die Warteschlange ist voll (höchstens {max} Einheiten).', ['max' => \MarsBattle\Game\UnitService::QUEUE_MAX])) ?></p><?php endif; ?>

<table class="list">
    <?php foreach ($unitTypes as $unitType): ?>
        <?php
        $unit = $catalog->unit($unitType);
        $unlocked = in_array($unitType, $availableUnits, true);
        $image = $unit['image'];
        ?>
        <tr<?= $unlocked ? '' : ' class="is-locked"' ?>>
            <td><img class="avatar" src="<?= e($image) ?>" alt=""></td>
            <td>
                <a class="link" href="/game/wiki/<?= e($unitType) ?>"><strong><?= e($unit['label']) ?></strong></a>
                <?= e(t('(vorhanden: {count})', ['count' => $sectorUnits[$unitType] ?? 0])) ?><br>
                <span class="small"><?= e(t('Kosten:')) ?> <?= $view->partial('partials/cost', ['cost' => $unit['cost'], 'stock' => $stock]) ?></span>
            </td>
            <td>
                <?php if (!$unlocked): ?>
                    <span class="muted small unit-lock"><img src="/image/ui/forum-locked.svg" alt="<?= e(t('Noch gesperrt')) ?>"> <?= e(t('ab {building} Stufe {level}', ['building' => $catalog->buildingLabel($type), 'level' => $unit['min_level']])) ?></span>
                <?php elseif ($free > 0): ?>
                    <form method="post" action="/game/units">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="type" value="<?= e($unitType) ?>">
                        <input type="number" class="tiny" name="quantity" value="1" min="1" max="<?= $free ?>" aria-label="<?= e(t('Anzahl')) ?>"> ×
                        <button type="submit"><?= e(t('Bauen')) ?></button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
