<?php
/** @var string $currentPath */
$tabs = [
    '/game/admin' => t('Übersicht'),
    '/game/admin/players' => t('Spieler'),
    '/game/admin/multi-accounts' => t('Multi-Accounts'),
    '/game/admin/moderation' => t('Moderation'),
    '/game/admin/log' => t('Protokoll'),
    '/game/admin/server' => t('Server'),
];
?>
<h1 class="page-title"><?= e(t('Administration')) ?></h1>
<div class="tabs">
    <?php foreach ($tabs as $path => $label): ?>
        <?php $active = $currentPath === $path || ($path === '/game/admin/players' && str_starts_with($currentPath, $path . '/')); ?>
        <a class="link<?= $active ? ' active' : '' ?>" href="<?= e($path) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>
