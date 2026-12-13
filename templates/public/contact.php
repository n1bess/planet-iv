<?php
/** @var string $csrf */
/** @var array<string, string> $old */
?>
<h1>Planet IV – <?= e(t('Kontakt')) ?> <img src="/image/ui/contact.svg" alt="" title="<?= e(t('Webmaster kontaktieren')) ?>"></h1>
<form method="post" action="/contact">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <!-- Honeypot: für Menschen unsichtbar; wer es ausfüllt, ist ein Bot -->
    <div class="hp-field" aria-hidden="true">
        <label for="website"><?= e(t('Webseite (bitte leer lassen)')) ?></label>
        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
    </div>
    <table class="pretty">
        <tr><td><label for="name"><?= e(t('Name')) ?></label></td><td><input id="name" name="name" type="text" maxlength="50" value="<?= e($old['name'] ?? '') ?>" required></td></tr>
        <tr><td><label for="email"><?= e(t('E-Mail')) ?></label></td><td><input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" required></td></tr>
        <tr><td><label for="subject"><?= e(t('Betreff')) ?></label></td><td><input id="subject" name="subject" type="text" maxlength="100" class="wide-input" value="<?= e($old['subject'] ?? '') ?>" required></td></tr>
        <tr><td><label for="message"><?= e(t('Nachricht')) ?></label></td><td><textarea id="message" name="message" rows="8" maxlength="5000" required><?= e($old['message'] ?? '') ?></textarea></td></tr>
        <tr><td></td><td><button type="submit"><?= e(t('Absenden')) ?></button></td></tr>
    </table>
</form>
