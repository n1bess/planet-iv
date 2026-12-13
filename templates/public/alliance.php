<?php
use MarsBattle\View\BbCode;

/** @var array<string, mixed> $alliance */
/** @var list<array<string, mixed>> $members */
/** @var \MarsBattle\Game\WorldService $world */
?>
<h1>
    [<?= e($alliance['tag']) ?>] <?= e($alliance['name']) ?>
    <?php if ($alliance['avatar_ext'] !== null): ?><img class="avatar" src="/uploads/alliances/<?= (int) $alliance['id'] ?>.png" alt=""><?php endif; ?>
</h1>
<table class="pretty">
    <tr><td><?= e(t('Gegründet')) ?></td><td><?= e(date_only((int) $alliance['founded_at'])) ?></td></tr>
    <tr><td><?= e(t('Punkte')) ?></td><td><?= e(fmt((int) $alliance['points'])) ?></td></tr>
    <tr><td><?= e(t('Mitglieder')) ?></td><td><?= e($alliance['member_count']) ?></td></tr>
    <?php if ($alliance['website'] !== ''): ?>
        <tr><td><?= e(t('Webseite')) ?></td><td><a class="link" href="<?= e($alliance['website']) ?>" rel="nofollow noopener noreferrer" target="_blank"><?= e($alliance['website']) ?></a></td></tr>
    <?php endif; ?>
    <tr><td><?= e(t('Beschreibung')) ?></td><td><?= BbCode::render((string) ($alliance['description'] ?? '')) ?></td></tr>
</table>

<h2><?= e(t('Mitglieder')) ?></h2>
<table class="pretty">
    <?php foreach ($members as $member): ?>
        <tr>
            <td><a class="link" href="/player/<?= e(rawurlencode((string) $member['name'])) ?>"><?= e($member['name']) ?></a> <span class="muted"><?= e($member['alliance_rank']) ?></span></td>
            <td><?= e(t('{points} Punkte', ['points' => (int) $member['points']])) ?>
                <img src="/image/ui/<?= $world->isOnline((int) $member['last_active_at']) ? 'online' : 'offline' ?>.svg" alt=""></td>
        </tr>
    <?php endforeach; ?>
</table>
