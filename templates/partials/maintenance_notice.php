<?php
/** @var array{type: 'announce'|'active', at: int|null, message: string}|null $notice */
$notice ??= null;
?>
<?php if ($notice !== null): ?>
    <div class="flash flash-info maintenance-notice" role="status">
        <img src="/image/buildings/construction-site.svg" alt="">
        <span>
            <?php if ($notice['type'] === 'active'): ?>
                <strong><?= e(t('Wartungsmodus aktiv')) ?></strong> – <?= e(t('Das Spiel ist für alle anderen gesperrt; du siehst es über deinen Zugangslink.')) ?>
            <?php else: ?>
                <strong><?= e(t('Geplante Wartung')) ?></strong> – <?= e(t('Ab {date} ist das Spiel für kurze Zeit nicht erreichbar.', ['date' => datetime((int) $notice['at'])])) ?>
            <?php endif; ?>
            <?php if ($notice['message'] !== ''): ?><?= e($notice['message']) ?><?php endif; ?>
        </span>
    </div>
<?php endif; ?>
