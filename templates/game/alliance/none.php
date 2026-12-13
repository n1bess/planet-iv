<?php
/** @var string $csrf */
/** @var list<array<string, mixed>> $alliances */
?>
<h1 class="page-title"><?= e(t('Allianz beitreten')) ?></h1>
<?php if ($alliances === []): ?>
    <p class="muted"><?= e(t('Es gibt noch keine Allianzen. Gründe die erste!')) ?></p>
<?php else: ?>
    <form method="post" action="/game/alliance/join">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <table class="form">
            <tr><td><?= e(t('Allianz wählen')) ?></td><td><select name="alliance">
                <?php foreach ($alliances as $alliance): ?>
                    <option value="<?= (int) $alliance['id'] ?>">[<?= e($alliance['tag']) ?>] <?= e($alliance['name']) ?></option>
                <?php endforeach; ?>
            </select></td></tr>
            <tr><td><?= e(t('Allianzpasswort')) ?></td><td><input type="password" name="password" required autocomplete="off"></td></tr>
            <tr><td></td><td><button type="submit"><?= e(t('Beitreten')) ?></button></td></tr>
        </table>
    </form>
<?php endif; ?>

<h1 class="page-title"><?= e(t('Allianz gründen')) ?></h1>
<form method="post" action="/game/alliance/found">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <table class="form">
        <tr><td><?= e(t('Tag')) ?><br><small class="muted"><?= e(t('maximal 5 Zeichen')) ?></small></td><td><input type="text" name="tag" maxlength="5" required></td></tr>
        <tr><td><?= e(t('Vollständiger Name')) ?></td><td><input type="text" name="name" maxlength="50" required></td></tr>
        <tr><td><?= e(t('Allianzpasswort')) ?><br><small class="muted"><?= e(t('benötigen neue Mitglieder zum Beitritt')) ?></small></td><td><input type="password" name="password" minlength="4" required autocomplete="new-password"></td></tr>
        <tr><td></td><td><button type="submit"><?= e(t('Gründen')) ?></button></td></tr>
    </table>
</form>
