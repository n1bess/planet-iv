<?php
/** @var string $csrf */
/** @var array<string, mixed> $post */
?>
<div class="box">» <a class="link" href="/game/forum/thread/<?= (int) $post['thread_id'] ?>"><?= e($post['title']) ?></a> » <?= e(t('Beitrag bearbeiten')) ?></div>
<form method="post" action="/game/forum/post/<?= (int) $post['id'] ?>/edit">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <textarea name="body" rows="10" required><?= e($post['body']) ?></textarea><br>
    <button type="submit"><?= e(t('Speichern')) ?></button> <a class="link" href="/game/forum/thread/<?= (int) $post['thread_id'] ?>"><?= e(t('Abbrechen')) ?></a>
</form>
