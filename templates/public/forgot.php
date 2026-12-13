<?php /** @var string $csrf */ ?>
<h1><?= e(t('Passwort vergessen')) ?></h1>
<p><?= e(t('Gib die E-Mail-Adresse deines Kontos an. Wir schicken dir einen Link, mit dem du ein neues Passwort festlegen kannst.')) ?></p>
<form method="post" action="/forgot-password">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <input name="email" type="email" class="wide-input" required autocomplete="email" aria-label="<?= e(t('E-Mail-Adresse')) ?>">
    <button type="submit"><?= e(t('Link anfordern')) ?></button>
</form>
