<?php
/** @var string $csrf */
/** @var array<string, mixed> $alliance */
/** @var bool $isAllianceAdmin */
?>
<?= $view->partial('game/alliance/nav', ['alliance' => $alliance, 'isAllianceAdmin' => $isAllianceAdmin]) ?>
<?php if (!$isAllianceAdmin): ?>
    <div class="flash flash-error"><?= e(t('Dafür benötigst du Administratorrechte in deiner Allianz.')) ?></div>
    <?php return; ?>
<?php endif; ?>

<h2 class="section"><?= e(t('Admin-Bedienkonsole')) ?></h2>
<form method="post" action="/game/alliance/settings">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <table class="form">
        <tr><td><?= e(t('Allianzname')) ?></td><td><input type="text" name="name" maxlength="50" value="<?= e($alliance['name']) ?>" required></td></tr>
        <tr><td><?= e(t('Allianztext')) ?><br><small><a class="link" href="/game/syntax"><?= e(t('Syntax')) ?></a></small></td><td><textarea name="description" rows="6"><?= e($alliance['description'] ?? '') ?></textarea></td></tr>
        <tr><td><?= e(t('Externe Webseite')) ?></td><td><input type="url" name="website" maxlength="255" value="<?= e($alliance['website']) ?>" placeholder="https://"></td></tr>
        <tr><td><?= e(t('Allianzboard aktiviert')) ?></td><td><input type="checkbox" name="board_enabled" value="1" <?= (int) $alliance['board_enabled'] === 1 ? 'checked' : '' ?>></td></tr>
        <tr><td></td><td><button type="submit"><?= e(t('Speichern')) ?></button></td></tr>
    </table>
</form>

<h2 class="section"><?= e(t('Allianzpasswort ändern')) ?></h2>
<form method="post" action="/game/alliance/password">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <input type="password" name="password" minlength="4" required autocomplete="new-password" aria-label="<?= e(t('Neues Allianzpasswort')) ?>">
    <button type="submit"><?= e(t('Ändern')) ?></button>
</form>

<h2 class="section"><?= e(t('Allianzbild')) ?></h2>
<form method="post" action="/game/alliance/image" enctype="multipart/form-data">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <input type="file" name="avatar" accept="image/png,image/jpeg,image/gif" required>
    <button type="submit"><?= e(t('Hochladen')) ?></button>
    <p class="small muted"><?= e(t('JPG, GIF oder PNG, maximal 512 KB. Das Bild wird auf 48 × 48 Pixel skaliert.')) ?></p>
</form>

<h2 class="section"><?= e(t('Allianz auflösen')) ?></h2>
<form method="post" action="/game/alliance/dissolve" data-confirm="<?= e(t('Die Allianz wird mit allen Daten unwiderruflich gelöscht. Fortfahren?')) ?>">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <label><input type="checkbox" name="confirm" value="1" required> <?= e(t('Ich möchte die Allianz unwiderruflich auflösen.')) ?></label>
    <button type="submit"><?= e(t('Auflösen')) ?></button>
</form>
