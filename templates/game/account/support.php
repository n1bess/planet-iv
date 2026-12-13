<?php
/** @var string $csrf */
/** @var array<string, string> $categories */
?>
<h1 class="page-title"><?= e(t('Support')) ?></h1>
<form method="post" action="/game/support">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <table class="form">
        <tr><td colspan="2"><?= e(t('Hinweis: Bitte nur ein Ticket verfassen, wenn du einen schwerwiegenden Fehler gefunden hast oder die Angelegenheit besser nicht im Forum veröffentlicht wird. Bitte sachlich und genau schildern.')) ?></td></tr>
        <tr><td><?= e(t('Betreff')) ?></td><td><select name="category" required>
            <option value=""><?= e(t('Bitte auswählen')) ?></option>
            <?php foreach ($categories as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?>
        </select></td></tr>
        <tr><td><?= e(t('Ticket')) ?></td><td><textarea name="body" rows="8" minlength="10" maxlength="5000" required></textarea></td></tr>
        <tr><td><?= e(t('Bestätigung')) ?></td><td><label><input type="checkbox" name="confirm" value="1" required> <?= e(t('Ich habe den Hinweis gelesen.')) ?></label></td></tr>
        <tr><td></td><td><button type="submit"><?= e(t('Ticket erstellen')) ?></button></td></tr>
    </table>
</form>
