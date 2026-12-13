<?php
/** @var array<string, mixed> $board */
/** @var array{threads: list<array<string, mixed>>, pages: int, page: int} $result */
/** @var array<string, mixed> $user */
/** @var string $filter */
$filter ??= 'alle';
?>
<div class="box">
    » <a class="link" href="/game/forum"><?= e(t('Forum')) ?></a> » <?= e($board['category_name']) ?> » <strong><?= e($board['name']) ?></strong>
    <?php if ((int) $user['role'] >= (int) $board['write_role']): ?>
        <span class="right"> · <a class="link new-topic" href="/game/forum/<?= (int) $board['id'] ?>/new"><img src="/image/ui/topic-new.svg" alt=""> <?= e(t('Neues Thema')) ?></a></span>
    <?php endif; ?>
    <div class="small"><?= e(t('Themen anzeigen:')) ?>
        <a class="chip<?= $filter === 'alle' ? ' chip-accent' : '' ?>" href="?sprache=alle"><?= e(t('alle Sprachen')) ?></a>
        <a class="chip<?= $filter === 'meine' ? ' chip-accent' : '' ?>" href="?sprache=meine"><?= e(t('nur meine Sprache')) ?></a></div>
</div>
<table class="row">
    <tr class="tbl-head"><th></th><th><?= e(t('Thema')) ?></th><th><?= e(t('Verfasser')) ?></th><th><?= e(t('Beiträge')) ?></th><th><?= e(t('Letzter Beitrag')) ?></th></tr>
    <?php if ($result['threads'] === []): ?><tr><td colspan="5"><?= e(t('In diesem Forum gibt es noch keine Themen.')) ?></td></tr><?php endif; ?>
    <?php foreach ($result['threads'] as $thread): ?>
        <?php $icon = (int) $thread['locked'] === 1 ? 'gesperrt' : ((int) $thread['unread'] === 1 ? 'ungelesen' : 'gelesen'); ?>
            <?php $iconFile = ['gesperrt' => 'forum-locked', 'ungelesen' => 'forum-new', 'gelesen' => 'forum'][$icon]; ?>
            <?php $iconLabel = ['gesperrt' => t('gesperrt'), 'ungelesen' => t('ungelesen'), 'gelesen' => t('gelesen')][$icon]; ?>
        <tr>
            <td><img src="/image/ui/<?= $iconFile ?>.svg" alt="<?= e($iconLabel) ?>"></td>
            <td class="left">
                <span class="chip" lang="<?= e($thread['language']) ?>" title="<?= e(\MarsBattle\I18n\Translator::LOCALES[(string) $thread['language']] ?? '') ?>"><?= e(strtoupper((string) $thread['language'])) ?></span>
                <a class="link" href="/game/forum/thread/<?= (int) $thread['id'] ?>" lang="<?= e($thread['language']) ?>"><?= e($thread['title']) ?></a>
                <?php if ((int) $thread['done'] === 1): ?><span class="small ok">[<?= e(t('erledigt')) ?>]</span><?php endif; ?>
            </td>
            <td><?= e($thread['author_name'] ?? t('Gelöschter Spieler')) ?></td>
            <td><?= e($thread['post_count']) ?></td>
            <td><?= e(datetime((int) $thread['last_post_at'])) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
<?= $view->partial('partials/pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'url' => '/game/forum/' . (int) $board['id']]) ?>
