<?php
use MarsBattle\View\BbCode;

/** @var string $csrf */
/** @var array<string, mixed> $message */
/** @var bool $incoming */
$system = $message['kind'] === 'system';
$otherName = $incoming ? $message['sender_name'] : $message['recipient_name'];
$otherId = $incoming ? $message['sender_id'] : $message['recipient_id'];
$otherAvatar = $incoming ? $message['sender_avatar'] : $message['recipient_avatar'];
?>
<div class="box">
    <table class="list">
        <tr>
            <td><?= e($incoming ? t('Von:') : t('An:')) ?></td>
            <td>
                <?php if ($system && $incoming): ?>
                    <img src="/image/ui/system.svg" alt=""> <?= e(t('System')) ?>
                <?php elseif ($otherName === null): ?>
                    <span class="muted"><?= e(t('Gelöschter Spieler')) ?></span>
                <?php else: ?>
                    <img src="/image/ui/player.svg" alt=""> <a class="link" href="/player/<?= e(rawurlencode((string) $otherName)) ?>"><?= e($otherName) ?></a>
                <?php endif; ?>
            </td>
            <td rowspan="3" class="right">
                <?php if (!$system && $otherAvatar !== null): ?>
                    <img class="avatar" src="/uploads/avatars/<?= (int) $otherId ?>.png" alt="">
                <?php endif; ?>
            </td>
        </tr>
        <tr><td><?= e(t('Betreff:')) ?></td><td><?= e($message['subject']) ?></td></tr>
        <tr><td><?= e(t('Datum:')) ?></td><td><?= e(datetime((int) $message['created_at'])) ?></td></tr>
    </table>
</div>
<div class="box"><?= BbCode::render((string) $message['body']) ?></div>

<div class="center">
    <?php if ($incoming && !$system && $otherName !== null): ?>
        <a class="link" href="/game/messages/new?antwort=<?= (int) $message['id'] ?>"><?= e(t('Antworten')) ?></a> |
    <?php endif; ?>
    <form class="inline" method="post" action="/game/messages/delete">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="ids[]" value="<?= (int) $message['id'] ?>">
        <input type="hidden" name="_back" value="/game/messages/<?= $incoming ? ($system ? 'reports' : 'inbox') : 'outbox' ?>">
        <button type="submit" class="link-button"><?= e(t('Löschen')) ?></button>
    </form>
    <?php if ($incoming && !$system): ?>
        | <a class="link" href="/game/support"><?= e(t('Melden')) ?></a>
    <?php endif; ?>
</div>
