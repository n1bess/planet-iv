<?php
/** @var array{active: bool, since: int|null, until: int|null, message: string} $state */
?>
<div class="maintenance">
    <img src="/image/buildings/construction-site.svg" alt="" class="maintenance-image">
    <h1><?= e(t('Wartungsarbeiten')) ?></h1>
    <p><?= e(t('Planet IV wird gerade gewartet. Bitte schau gleich noch einmal vorbei – dein Spielstand bleibt erhalten.')) ?></p>
    <?php if ($state['until'] !== null): ?>
        <p><strong><?= e(t('Voraussichtlich wieder erreichbar: {date}', ['date' => datetime($state['until'])])) ?></strong></p>
    <?php endif; ?>
    <?php if ($state['message'] !== ''): ?>
        <p class="maintenance-message"><?= e($state['message']) ?></p>
    <?php endif; ?>
</div>
