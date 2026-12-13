<?php
/** @var string $csrf */
/** @var array<string, string> $old */
?>
<h1>Planet IV – <?= e(t('Registrieren')) ?> <img src="/image/ui/register.svg" alt="" title="<?= e(t('Werde ein Teil der Community')) ?>"></h1>

<form method="post" action="/register">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <table class="pretty">
        <tr>
            <td><label for="name"><?= e(t('Spielername')) ?></label><br><small class="muted"><?= e(t('3–20 Zeichen: Buchstaben, Ziffern, _ und -')) ?></small></td>
            <td><input id="name" name="name" type="text" value="<?= e($old['name'] ?? '') ?>" required minlength="3" maxlength="20" autocomplete="username"></td>
        </tr>
        <tr>
            <td><label for="password"><?= e(t('Passwort')) ?></label><br><small class="muted"><?= e(t('mindestens 8 Zeichen')) ?></small></td>
            <td><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></td>
        </tr>
        <tr>
            <td><label for="password_repeat"><?= e(t('Passwort wiederholen')) ?></label></td>
            <td><input id="password_repeat" name="password_repeat" type="password" required minlength="8" autocomplete="new-password"></td>
        </tr>
        <tr>
            <td><label for="email"><?= e(t('E-Mail')) ?></label><br><small class="muted"><?= e(t('benötigt zur Freischaltung des Kontos')) ?></small></td>
            <td><input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" required autocomplete="email"></td>
        </tr>
        <tr>
            <td><?= e(t('Regeln')) ?></td>
            <td><label><input type="checkbox" name="rules" value="1" required> <?= t('Ich habe die <a class="link" href="/rules">Regeln</a> gelesen und akzeptiere sie.') ?></label></td>
        </tr>
        <tr>
            <td></td>
            <td><button type="submit"><?= e(t('Registrieren')) ?></button></td>
        </tr>
    </table>
</form>
