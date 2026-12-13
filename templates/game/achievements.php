<?php
/** @var array<string, int> $earned Erfolg => Zeitpunkt */
/** @var array<string, array{current: int, target: int}> $progress */
/** @var \MarsBattle\Game\Catalog $catalog */
$achievements = $catalog->achievements();
$tiers = ['bronze' => t('Bronze'), 'silber' => t('Silber'), 'gold' => t('Gold')];
// Versteckte Abzeichen zählen nicht zur Gesamtzahl.
$regular = array_filter($achievements, static fn (array $a): bool => !$a['hidden']);
$hiddenFound = count(array_intersect_key($earned, array_filter($achievements, static fn (array $a): bool => $a['hidden'])));
?>
<h1 class="page-title"><?= e(t('Erfolge')) ?></h1>
<p><?= e(t('{earned} von {total} Abzeichen erreicht. Erreichte Abzeichen erscheinen auch in deinem öffentlichen Profil.', ['earned' => count(array_intersect_key($earned, $regular)), 'total' => count($regular)])) ?>
    <?php if ($hiddenFound > 0): ?><?= e(t('Dazu {n} verstecktes Abzeichen gefunden.', ['n' => $hiddenFound])) ?><?php endif; ?></p>

<div class="achievement-grid">
    <?php foreach ($achievements as $key => $a): ?>
        <?php $done = isset($earned[$key]); ?>
        <?php if ($a['hidden'] && !$done): ?>
            <article class="card achievement is-locked is-secret">
                <img class="achievement-badge" src="/image/ui/tip.svg" alt="">
                <div>
                    <h3>???</h3>
                    <p class="small muted"><?= e(t('Ein verstecktes Abzeichen. Wo es zu finden ist, verraten wir nicht.')) ?></p>
                </div>
            </article>
            <?php continue; ?>
        <?php endif; ?>
        <article class="card achievement<?= $done ? ' is-earned' : ' is-locked' ?> tier-<?= e($a['tier']) ?>">
            <img class="achievement-badge" src="<?= e($a['image']) ?>" alt="">
            <div>
                <h3><?= e($a['label']) ?> <span class="chip"><?= e($a['hidden'] ? t('Versteckt') : ($tiers[$a['tier']] ?? $a['tier'])) ?></span></h3>
                <p class="small"><?= e($a['description']) ?></p>
                <?php if ($done): ?>
                    <p class="small ok"><?= e(t('Erreicht am {date}', ['date' => date_only($earned[$key])])) ?></p>
                <?php elseif (isset($progress[$key])): ?>
                    <meter min="0" max="<?= $progress[$key]['target'] ?>" value="<?= $progress[$key]['current'] ?>"></meter>
                    <span class="small muted"><?= e(fmt($progress[$key]['current'])) ?> / <?= e(fmt($progress[$key]['target'])) ?></span>
                <?php else: ?>
                    <p class="small muted"><?= e(t('Noch nicht erreicht')) ?></p>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
