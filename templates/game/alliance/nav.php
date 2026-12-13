<?php
/** @var array<string, mixed> $alliance */
/** @var bool $isAllianceAdmin */
?>
<h1 class="page-title">
    <?php if ($alliance['avatar_ext'] !== null): ?><img class="avatar" src="/uploads/alliances/<?= (int) $alliance['id'] ?>.png" alt=""><?php endif; ?>
    [<?= e($alliance['tag']) ?>] <?= e($alliance['name']) ?>
</h1>
<div class="tabs">
    <a class="link" href="/game/alliance"><?= e(t('Startseite')) ?></a>
    <a class="link" href="/game/alliance/members"><?= e(t('Mitglieder')) ?></a>
    <a class="link" href="/game/alliance/log"><?= e(t('Logbuch')) ?></a>
    <?php if ($isAllianceAdmin): ?><a class="link" href="/game/alliance/manage"><?= e(t('Verwaltung')) ?></a><?php endif; ?>
</div>
