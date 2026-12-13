<?php
/** @var string $csrf */
/** @var string $to */
/** @var string $subject */
/** @var int $replyTo */
/** @var array<string, string> $old */
?>
<h1 class="page-title"><?= e(t('Neue Nachricht verfassen')) ?></h1>
<form method="post" action="/game/messages">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="reply_to" value="<?= (int) $replyTo ?>">
    <table class="form">
        <tr><td><?= e(t('Empfänger')) ?><br><small class="muted"><?= e(t('mehrere Empfänger durch Komma trennen')) ?></small></td>
            <td><input type="text" name="to" value="<?= e($old['to'] ?? $to) ?>" required></td></tr>
        <tr><td><?= e(t('Betreff')) ?><br><small class="muted"><?= e(t('maximal 50 Zeichen')) ?></small></td>
            <td><input type="text" name="subject" maxlength="50" value="<?= e($old['subject'] ?? $subject) ?>" required></td></tr>
        <tr><td><?= e(t('Inhalt')) ?><br><small><a class="link" href="/game/syntax"><?= e(t('Hilfe zur Syntax')) ?></a></small></td>
            <td><textarea name="body" rows="8" required><?= e($old['body'] ?? '') ?></textarea></td></tr>
        <tr><td></td><td><button type="submit"><?= e(t('Nachricht senden')) ?></button></td></tr>
    </table>
</form>
