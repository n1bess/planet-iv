<?php
/** @var string $csrf */
/** @var array<string, mixed> $board */
/** @var array<string, string> $old */
$current = $old['language'] ?? \MarsBattle\I18n\Translator::current()->locale();
?>
<div class="box">» <a class="link" href="/game/forum"><?= e(t('Forum')) ?></a> » <a class="link" href="/game/forum/<?= (int) $board['id'] ?>"><?= e($board['name']) ?></a> » <?= e(t('Neues Thema')) ?></div>
<form method="post" action="/game/forum/<?= (int) $board['id'] ?>/new">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <table class="form">
        <tr><td><?= e(t('Titel')) ?></td><td><input type="text" name="title" maxlength="100" value="<?= e($old['title'] ?? '') ?>" required></td></tr>
        <tr><td><?= e(t('Sprache')) ?></td><td><select name="language" aria-label="<?= e(t('Sprache des Themas')) ?>"><?php foreach (\MarsBattle\I18n\Translator::LOCALES as $code => $name): ?><option value="<?= e($code) ?>"<?= $code === ($current ?? 'de') ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select> <small class="muted"><?= e(t('In welcher Sprache schreibst du?')) ?></small></td></tr>
        <tr><td><?= e(t('Beitrag')) ?><br><small><a class="link" href="/game/syntax"><?= e(t('Hilfe zur Syntax')) ?></a></small></td>
            <td><textarea name="body" rows="10" required><?= e($old['body'] ?? '') ?></textarea></td></tr>
        <tr><td></td><td><button type="submit"><?= e(t('Thema erstellen')) ?></button></td></tr>
    </table>
</form>
