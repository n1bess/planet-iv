<?php
/** @var string $csrf */
/** @var string $type */
/** @var array{label: string, description: string, produces: string|null, levels: array<int, array{int, int, int, int}>} $building */
/** @var int $level */
/** @var \MarsBattle\Game\Cost|null $nextCost */
/** @var array<string, mixed>|null $upgradeOrder */
/** @var array<string, mixed> $sector */
/** @var array{geld: float, stahl: float, wasser: float, uran: float} $stock */
/** @var array<string, float|int> $rates */
/** @var int $serverTime */
/** @var \MarsBattle\Game\Catalog $catalog */
$maxLevel = $catalog->maxLevel($type);
$upgradingThis = $upgradeOrder !== null && $upgradeOrder['subject'] === $type;
?>
<?php if ($level < 1): ?>
    <div class="flash flash-info"><img src="/image/ui/notice.svg" alt=""> <?= e(t('Das Gebäude {building} wurde in diesem Sektor noch nicht errichtet!', ['building' => $building['label']])) ?>
        <a class="link" href="/game/sector-view"><?= e(t('Zur Sektoransicht')) ?></a></div>
    <?php return; ?>
<?php endif; ?>

<div class="columns">
    <div class="narrow box building-box">
        <strong><?= e($building['label']) ?> (<?= e(t('Stufe: {level}/{max}', ['level' => $level, 'max' => $maxLevel])) ?>)</strong><br>
        <img class="building-image" src="<?= e($catalog->buildingImage($type)) ?>" alt="<?= e($building['label']) ?>"><br>
        <a class="link small" href="/game/wiki/<?= e($type) ?>"><?= e(t('Wiki')) ?></a>
        <?php if ($type !== $catalog->world('start_building')): ?>
            · <a class="link small" href="/game/buildings/<?= e($type) ?>/demolish"><img src="/image/buildings/demolish.svg" alt=""> <?= e(t('Abriss')) ?></a>
        <?php endif; ?>
    </div>
    <div class="wide box">
        <div class="center"><strong><?= e(t('Upgrade')) ?></strong></div>
        <?php if ($nextCost === null): ?>
            <p><img src="/image/ui/max.svg" alt=""> <?= e(t('Ausgebaut!')) ?></p>
        <?php else: ?>
            <p><?= e(t('Kosten für Stufe {level}:', ['level' => $level + 1])) ?> <?= $view->partial('partials/cost', ['cost' => $nextCost, 'stock' => $stock]) ?></p>
            <p><?= e(t('Status:')) ?>
                <?php if ($upgradingThis): ?>
                    <?= e(t('Upgrade läuft – fertig in')) ?> <span data-countdown="<?= (int) $upgradeOrder['finishes_at'] ?>"><?= e(duration((int) $upgradeOrder['finishes_at'] - $serverTime)) ?></span>
                <?php elseif ($upgradeOrder !== null): ?>
                    <?= e(t('Du hast schon ein Gebäudeupgrade in Auftrag gegeben.')) ?>
                <?php elseif (!$nextCost->isCoveredBy($stock)): ?>
                    <span class="warn"><?= e(t('Zu wenig {resources}', ['resources' => implode(', ', array_map(static fn (string $r): string => $catalog->resources()[$r]['label'] ?? ucfirst($r), $nextCost->missing($stock)))])) ?></span>
                <?php else: ?>
                    <?= e(t('Upgrade möglich!')) ?>
                    <form class="inline" method="post" action="/game/buildings/<?= e($type) ?>/upgrade">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <button type="submit"><img src="/image/buildings/upgrade.svg" alt=""> <?= e(t('Upgrade')) ?></button>
                    </form>
                <?php endif; ?>
            </p>
        <?php endif; ?>
        <p class="small muted"><?= e($building['description']) ?></p>
    </div>
</div>

<?php
// Gebäudespezifische Funktionen
$specific = 'game/buildings/' . $type;
if (is_file(dirname(__DIR__) . '/' . $specific . '.php')) {
    echo $view->partial($specific, get_defined_vars());
}
if (isset($unitTypes) && $unitTypes !== []) {
    echo $view->partial('game/buildings/units', get_defined_vars());
}
?>
