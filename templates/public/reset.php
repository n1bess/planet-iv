<?php
/** @var string $csrf */
/** @var string $token */
?>
<h1><?= e(t('Neues Passwort festlegen')) ?></h1>
<form method="post" action="/reset-password/<?= e($token) ?>">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <table class="pretty">
        <tr><td><label for="password"><?= e(t('Neues Passwort')) ?></label></td><td><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></td></tr>
        <tr><td><label for="password_repeat"><?= e(t('Wiederholen')) ?></label></td><td><input id="password_repeat" name="password_repeat" type="password" minlength="8" required autocomplete="new-password"></td></tr>
        <tr><td></td><td><button type="submit"><?= e(t('Speichern')) ?></button></td></tr>
    </table>
</form>
