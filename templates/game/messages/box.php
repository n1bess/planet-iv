<?php
/** @var string $csrf */
/** @var string $box */
/** @var string $title */
/** @var array{messages: list<array<string, mixed>>, total: int, pages: int} $result */
/** @var int $page */
$outgoing = $box === 'ausgang';
// Interne Postfachnamen → Adresse.
$boxUrl = '/game/messages/' . ['eingang' => 'inbox', 'ausgang' => 'outbox', 'berichte' => 'reports'][$box];
?>
<h1 class="page-title"><?= e($title) ?></h1>
<div class="columns">
    <div class="wide"><?= $view->partial('partials/pagination', ['page' => min($page, $result['pages']), 'pages' => $result['pages'], 'url' => $boxUrl]) ?></div>
    <div class="right"><?= e(t('{n} Nachrichten', ['n' => $result['total']])) ?></div>
</div>

<form method="post" action="/game/messages/delete" data-confirm="<?= e(t('Ausgewählte Nachrichten löschen?')) ?>">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="_back" value="<?= e($boxUrl) ?>">
    <table class="row">
        <tr class="tbl-head"><th></th><th><?= e(t('Betreff')) ?></th><th><?= e($outgoing ? t('Empfänger') : t('Absender')) ?></th><th><?= e(t('Datum und Zeit')) ?></th><th></th></tr>
        <?php if ($result['messages'] === []): ?>
            <tr><td colspan="5"><?= e(t('{box} ist leer!', ['box' => $title])) ?></td></tr>
        <?php endif; ?>
        <?php foreach ($result['messages'] as $message): ?>
            <?php $read = $message['read_at'] !== null; ?>
            <tr>
                <td><img src="/image/ui/<?= $read ? ($outgoing ? 'post-read' : 'post') : 'post-new' ?>.svg" alt="<?= e($read ? t('Gelesen') : t('Ungelesen')) ?>" title="<?= e($read ? t('Gelesen') : t('Ungelesen')) ?>"></td>
                <td><a class="link" href="/game/messages/<?= (int) $message['id'] ?>"><?= $read || $outgoing ? e($message['subject']) : '<strong>' . e($message['subject']) . '</strong>' ?></a></td>
                <td>
                    <?php if ($message['kind'] === 'system'): ?>
                        <img src="/image/ui/system.svg" alt=""> <?= e(t('System')) ?>
                    <?php else: ?>
                        <?php $name = $outgoing ? $message['recipient_name'] : $message['sender_name']; ?>
                        <img src="/image/ui/player.svg" alt="">
                        <?= $name === null ? '<span class="muted">' . e(t('Gelöschter Spieler')) . '</span>' : '<a class="link" href="/player/' . e(rawurlencode((string) $name)) . '">' . e($name) . '</a>' ?>
                    <?php endif; ?>
                </td>
                <td><?= e(datetime((int) $message['created_at'])) ?></td>
                <td><input type="checkbox" name="ids[]" value="<?= (int) $message['id'] ?>" aria-label="<?= e(t('Auswählen')) ?>"></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($result['messages'] !== []): ?>
            <tr><td colspan="4" class="right"><label><?= e(t('Alle auswählen')) ?> <input type="checkbox" data-select-all></label></td>
                <td><button type="submit"><?= e(t('Löschen')) ?></button></td></tr>
        <?php endif; ?>
    </table>
</form>
