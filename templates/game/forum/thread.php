<?php
use MarsBattle\View\BbCode;

/** @var string $csrf */
/** @var array<string, mixed> $thread */
/** @var array<string, mixed> $board */
/** @var array{posts: list<array<string, mixed>>, pages: int, page: int} $result */
/** @var array<string, mixed> $user */
/** @var bool $isModerator */
$roles = [1 => t('Spieler'), 2 => t('Moderator'), 3 => t('Administrator')];
$current = (string) $thread['language'];
$canWrite = (int) $user['role'] >= (int) $board['write_role'] && ((int) $thread['locked'] === 0 || $isModerator);
?>
<div class="box">
    » <a class="link" href="/game/forum"><?= e(t('Forum')) ?></a> » <a class="link" href="/game/forum/<?= (int) $board['id'] ?>"><?= e($board['name']) ?></a>
    » <strong lang="<?= e($thread['language']) ?>"><?= e($thread['title']) ?></strong>
    <span class="chip"><?= e(strtoupper((string) $thread['language'])) ?></span>
    <?php if ((int) $thread['locked'] === 1): ?><span class="warn">(<?= e(t('gesperrt')) ?>)</span><?php endif; ?>
    <?php if ((int) $thread['done'] === 1): ?><span class="ok">(<?= e(t('erledigt')) ?>)</span><?php endif; ?>
</div>
<?= $view->partial('partials/pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'url' => '/game/forum/thread/' . (int) $thread['id']]) ?>

<?php foreach ($result['posts'] as $post): ?>
    <?php $mine = (int) $post['author_id'] === (int) $user['id']; ?>
    <div class="post" id="beitrag-<?= (int) $post['id'] ?>" lang="<?= e($thread['language']) ?>">
        <div class="body">
            <span class="small muted"><?= e(datetime((int) $post['created_at'])) ?><?= $post['edited_at'] !== null ? ' · ' . e(t('bearbeitet {date}', ['date' => datetime((int) $post['edited_at'])])) : '' ?></span>
            <div><?= BbCode::render((string) $post['body']) ?></div>
            <?php if (($post['signature'] ?? '') !== ''): ?><div class="signature"><?= BbCode::render((string) $post['signature']) ?></div><?php endif; ?>
        </div>
        <div class="meta">
            <?php if ($post['avatar_ext'] !== null): ?><img class="avatar" src="/uploads/avatars/<?= (int) $post['author_id'] ?>.png" alt=""><br><?php endif; ?>
            <?php if ($post['author_name'] !== null): ?>
                <a class="link" href="/player/<?= e(rawurlencode((string) $post['author_name'])) ?>"><?= e($post['author_name']) ?></a><br>
                (<?= e($roles[(int) $post['author_role']] ?? t('Spieler')) ?>)<br>
                <?= e(t('Beiträge: {n}', ['n' => (int) $post['author_posts']])) ?><br>
            <?php else: ?>
                <span class="muted"><?= e(t('Gelöschter Spieler')) ?></span><br>
            <?php endif; ?>
            <?php if ($mine || $isModerator): ?>
                <a class="link" href="/game/forum/post/<?= (int) $post['id'] ?>/edit"><img src="/image/ui/edit.svg" alt=""> <?= e(t('Bearbeiten')) ?></a><br>
                <form class="inline" method="post" action="/game/forum/post/<?= (int) $post['id'] ?>/delete" data-confirm="<?= e(t('Beitrag wirklich löschen?')) ?>">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <button type="submit" class="link-button"><img src="/image/ui/delete.svg" alt=""> <?= e(t('Löschen')) ?></button>
                </form><br>
            <?php endif; ?>
            <?php if (!$mine): ?>
                <form class="inline" method="post" action="/game/forum/post/<?= (int) $post['id'] ?>/report" data-confirm="<?= e(t('Diesen Beitrag den Moderatoren melden?')) ?>">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <button type="submit" class="link-button"><img src="/image/ui/report.svg" alt=""> <?= e(t('Melden')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?= $view->partial('partials/pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'url' => '/game/forum/thread/' . (int) $thread['id']]) ?>

<?php if ($canWrite): ?>
    <h2 class="section"><?= e(t('Antworten')) ?></h2>
    <form method="post" action="/game/forum/thread/<?= (int) $thread['id'] ?>/reply">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <textarea name="body" rows="6" required></textarea><br>
        <button type="submit"><?= e(t('Beitrag schreiben')) ?></button> <a class="link small" href="/game/syntax"><?= e(t('Hilfe zur Syntax')) ?></a>
    </form>
<?php endif; ?>

<?php if ($isModerator || (int) $thread['author_id'] === (int) $user['id']): ?>
    <form class="small" method="post" action="/game/forum/thread/<?= (int) $thread['id'] ?>/language">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <?= e(t('Sprache des Themas')) ?>: <select name="language" aria-label="<?= e(t('Sprache des Themas')) ?>"><?php foreach (\MarsBattle\I18n\Translator::LOCALES as $code => $name): ?><option value="<?= e($code) ?>"<?= $code === ($current ?? 'de') ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select>
        <button type="submit" class="btn-sm"><?= e(t('Ändern')) ?></button>
    </form>
<?php endif; ?>

<?php if ($isModerator): ?>
    <h2 class="section"><?= e(t('Moderation')) ?></h2>
    <form method="post" action="/game/forum/thread/<?= (int) $thread['id'] ?>/moderate">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <button type="submit" name="action" value="<?= (int) $thread['locked'] === 1 ? 'entsperren' : 'sperren' ?>"><?= e((int) $thread['locked'] === 1 ? t('Entsperren') : t('Sperren')) ?></button>
        <button type="submit" name="action" value="<?= (int) $thread['done'] === 1 ? 'offen' : 'erledigt' ?>"><?= e((int) $thread['done'] === 1 ? t('Als offen markieren') : t('Als erledigt markieren')) ?></button>
    </form>
<?php endif; ?>
