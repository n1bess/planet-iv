<?php
use MarsBattle\View\BbCode;

/** @var string $csrf */
/** @var array<string, mixed> $alliance */
/** @var list<array<string, mixed>> $posts */
/** @var bool $isAllianceAdmin */
?>
<?= $view->partial('game/alliance/nav', ['alliance' => $alliance, 'isAllianceAdmin' => $isAllianceAdmin]) ?>

<table class="form">
    <tr><td><?= e(t('Öffentliches Profil')) ?></td><td><a class="link" href="/alliance/<?= e(rawurlencode((string) $alliance['tag'])) ?>">/alliance/<?= e($alliance['tag']) ?></a></td></tr>
    <tr><td><?= e(t('Externe Webseite')) ?></td><td><?= $alliance['website'] !== '' ? '<a class="link" href="' . e($alliance['website']) . '" rel="nofollow noopener noreferrer" target="_blank">' . e($alliance['website']) . '</a>' : '–' ?></td></tr>
    <tr><td><?= e(t('Punkte / Mitglieder')) ?></td><td><?= e(fmt((int) $alliance['points'])) ?> / <?= e($alliance['member_count']) ?></td></tr>
    <tr><td><?= e(t('Allianztext')) ?></td><td><?= BbCode::render((string) ($alliance['description'] ?? '')) ?></td></tr>
</table>

<h2 class="section"><?= e(t('Allianzboard')) ?></h2>
<?php if ((int) $alliance['board_enabled'] === 1): ?>
    <form method="post" action="/game/alliance/board">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <input type="text" name="body" maxlength="160" required placeholder="<?= e(t('Neuer Eintrag (max. 160 Zeichen)')) ?>" aria-label="<?= e(t('Neuer Eintrag')) ?>">
        <button type="submit"><?= e(t('Eintragen')) ?></button>
    </form>
    <?php foreach ($posts as $post): ?>
        <div class="post">
            <div><?php if ($post['avatar_ext'] !== null): ?><img class="avatar" src="/uploads/avatars/<?= (int) $post['user_id'] ?>.png" alt=""><?php endif; ?></div>
            <div class="body"><?= t('<strong>{player}</strong> schreibt am {date}:', ['player' => e($post['author_name'] ?? t('Ehemaliges Mitglied')), 'date' => e(datetime((int) $post['created_at']))]) ?><br>
                <?= BbCode::render((string) $post['body']) ?></div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p class="muted"><?= e(t('Das Allianzboard ist deaktiviert.')) ?></p>
<?php endif; ?>

<h2 class="section"><?= e(t('Allianz verlassen')) ?></h2>
<form method="post" action="/game/alliance/leave" data-confirm="<?= e(t('Allianz wirklich verlassen?')) ?>">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <button type="submit"><?= e(t('Allianz verlassen')) ?></button>
</form>
