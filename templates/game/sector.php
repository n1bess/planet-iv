<?php
/** @var array<int, array{type: string, level: int, pending: bool}> $fields */
/** @var int $fieldCount */
/** @var array<string, mixed>|null $upgradeOrder */
/** @var array<string, mixed>|null $buildOrder */
/** @var string $mode */
/** @var int $serverTime */
/** @var \MarsBattle\Game\Catalog $catalog */
?>
<div class="tabs">
    <a class="link <?= $mode === 'grafik' ? 'active' : '' ?>" href="/game/sector-view?ansicht=grafik"><?= e(t('Grafische Ansicht')) ?></a>
    <a class="link <?= $mode === 'tabelle' ? 'active' : '' ?>" href="/game/sector-view?ansicht=tabelle"><?= e(t('Tabellarische Ansicht')) ?></a>
</div>

<?php if ($buildOrder !== null): ?>
    <div class="flash flash-info"><?= e(t('Im Bau: {building}', ['building' => $catalog->buildingLabel((string) $buildOrder['subject'])])) ?> –
        <?= e(t('fertig in')) ?> <span data-countdown="<?= (int) $buildOrder['finishes_at'] ?>"><?= e(duration((int) $buildOrder['finishes_at'] - $serverTime)) ?></span></div>
<?php endif; ?>
<?php if ($upgradeOrder !== null): ?>
    <div class="flash flash-info"><?= e(t('Upgrade: {building} auf Stufe {level}', ['building' => $catalog->buildingLabel((string) $upgradeOrder['subject']), 'level' => (int) $upgradeOrder['level']])) ?> –
        <?= e(t('fertig in')) ?> <span data-countdown="<?= (int) $upgradeOrder['finishes_at'] ?>"><?= e(duration((int) $upgradeOrder['finishes_at'] - $serverTime)) ?></span></div>
<?php endif; ?>

<?php if ($mode === 'grafik'): ?>
    <div id="area">
        <?php for ($field = 1; $field <= $fieldCount; ++$field): ?>
            <?php $entry = $fields[$field] ?? null; ?>
            <?php if ($entry === null): ?>
                <a class="field field-<?= $field ?>" href="/game/build?feld=<?= $field ?>">
                    <img src="/image/buildings/building-slot.svg" alt="<?= e(t('Bauplatz {field}', ['field' => $field])) ?>">
                    <span class="tooltip"><?= e(t('Feld {field}: Hier kann ein Gebäude errichtet werden!', ['field' => $field])) ?></span>
                </a>
            <?php else: ?>
                <?php $upgrading = $upgradeOrder !== null && $upgradeOrder['subject'] === $entry['type']; ?>
                <a class="field field-<?= $field ?>" href="/game/buildings/<?= e($entry['type']) ?>">
                    <img src="<?= e($entry['pending'] ? '/image/buildings/construction-site.svg' : $catalog->buildingImage($entry['type'])) ?>" alt="<?= e($catalog->buildingLabel($entry['type'])) ?>">
                    <?php if ($upgrading): ?><img class="badge-upgrade" src="/image/buildings/upgrade.svg" alt="<?= e(t('Upgrade läuft')) ?>"><?php endif; ?>
                    <?php if (!$entry['pending']): ?><span class="level-tag"><?= e($entry['level']) ?></span><?php endif; ?>
                    <span class="tooltip">
                        <?= e($catalog->buildingLabel($entry['type'])) ?>
                        <?= e($entry['pending'] ? t('(im Bau)') : ($upgrading ? t('(Stufe {level}, Upgrade läuft)', ['level' => $entry['level']]) : t('(Stufe {level})', ['level' => $entry['level']]))) ?>
                    </span>
                </a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
<?php else: ?>
    <table class="row">
        <tr class="tbl-head"><th><?= e(t('Feld')) ?></th><th><?= e(t('Gebäude')) ?></th><th><?= e(t('Stufe')) ?></th><th><?= e(t('Nächste Stufe')) ?></th></tr>
        <?php for ($field = 1; $field <= $fieldCount; ++$field): ?>
            <?php $entry = $fields[$field] ?? null; ?>
            <tr>
                <td><?= $field ?></td>
                <?php if ($entry === null): ?>
                    <td colspan="3"><a class="link" href="/game/build?feld=<?= $field ?>">» <?= e(t('Freies Feld – bauen')) ?></a></td>
                <?php else: ?>
                    <td><a class="link" href="/game/buildings/<?= e($entry['type']) ?>"><?= e($catalog->buildingLabel($entry['type'])) ?></a></td>
                    <td><?= $entry['pending'] ? e(t('im Bau')) : e($entry['level']) . ' / ' . e($catalog->maxLevel($entry['type'])) ?></td>
                    <td class="small">
                        <?php $next = $entry['pending'] ? null : $catalog->buildingCost($entry['type'], $entry['level'] + 1); ?>
                        <?= $next === null ? '<span class="muted">–</span>' : $view->partial('partials/cost', ['cost' => $next, 'stock' => null]) ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endfor; ?>
    </table>
<?php endif; ?>
