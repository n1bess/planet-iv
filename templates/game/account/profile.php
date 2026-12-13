<?php
/** @var string $csrf */
/** @var array<string, mixed> $user */
?>
<h1 class="page-title"><?= e(t('Profil')) ?></h1>

<h2 class="section"><?= e(t('Benutzerbild')) ?></h2>
<div class="columns">
    <div>
        <img class="avatar" src="<?= $user['avatar_ext'] !== null ? '/uploads/avatars/' . (int) $user['id'] . '.png?v=' . time() : '/image/ui/player.svg' ?>" alt="Avatar">
    </div>
    <div class="wide">
        <form method="post" action="/game/control-center/avatar" enctype="multipart/form-data">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <input type="file" name="avatar" accept="image/png,image/jpeg,image/gif" required>
            <button type="submit"><?= e(t('Hochladen')) ?></button>
        </form>
        <p class="small muted"><?= e(t('Maximale Größe: 512 KB. Dateitypen: JPG, GIF, PNG. Das Bild wird auf 48 × 48 Pixel skaliert.')) ?></p>
        <?php if ($user['avatar_ext'] !== null): ?>
            <form method="post" action="/game/control-center/avatar/delete">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <button type="submit"><?= e(t('Bild löschen')) ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<form method="post" action="/game/control-center/profile">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <table class="form">
        <tr><td><?= e(t('Persönlicher Text')) ?></td>
            <td><textarea name="profile" rows="6" maxlength="5000"><?= e($user['profile_text'] ?? '') ?></textarea><br>
                <small><?= e(t('Dein Benutzerprofil:')) ?> <a class="link" href="/player/<?= e(rawurlencode((string) $user['name'])) ?>">/player/<?= e($user['name']) ?></a></small></td></tr>
        <tr><td><?= e(t('Signatur im Forum')) ?></td>
            <td><textarea name="signature" rows="3" maxlength="160"><?= e($user['signature']) ?></textarea><br><small class="muted"><?= e(t('maximal 160 Zeichen')) ?></small></td></tr>
        <tr><td></td><td><button type="submit"><?= e(t('Speichern')) ?></button></td></tr>
    </table>
</form>
<p><a class="link" href="/game/control-center"><?= e(t('Zurück zum Kontrollzentrum')) ?></a></p>
