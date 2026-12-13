<?php
/** @var list<array<string, mixed>> $categories */
?>
<h1 class="page-title"><?= e(t('Forum')) ?></h1>
<p class="small muted"><?= e(t('Im Forum wird Deutsch und Englisch geschrieben. Beiträge werden nicht übersetzt; jedes Thema ist mit seiner Sprache gekennzeichnet.')) ?></p>
<table class="row">
    <?php foreach ($categories as $category): ?>
        <tr class="tbl-head"><th colspan="5"><?= e($category['name']) ?></th></tr>
        <?php foreach ($category['boards'] as $board): ?>
            <tr>
                <td><img src="/image/ui/<?= $board['unread'] ? 'forum-new' : 'forum' ?>.svg" alt="<?= e($board['unread'] ? t('Neue Beiträge') : t('Keine neuen Beiträge')) ?>"></td>
                <td class="left"><a class="link" href="/game/forum/<?= (int) $board['id'] ?>"><strong><?= e($board['name']) ?></strong></a><br>
                    <span class="small muted"><?= e($board['description']) ?></span></td>
                <td><?= e(t('{n} Themen', ['n' => (int) $board['threads']])) ?></td>
                <td><?= e(t('{n} Beiträge', ['n' => (int) $board['posts']])) ?></td>
                <td class="small">
                    <?php if ($board['last_post'] !== null): ?>
                        <a class="link" href="/game/forum/thread/<?= (int) $board['last_post']['thread_id'] ?>?seite=letzte"><?= e($board['last_post']['title']) ?></a><br>
                        <?= e($board['last_post']['author_name'] ?? t('Gelöschter Spieler')) ?>, <?= e(datetime((int) $board['last_post']['created_at'])) ?>
                    <?php else: ?>–<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endforeach; ?>
</table>
