<?php
/** @var string $csrf */
/** @var array<string, mixed> $user */
/** @var list<array<string, mixed>> $networks */
/** @var string|null $deputy */
/** @var list<array<string, mixed>> $ownSectors */
?>
<h1 class="page-title"><?= e(t('Accountverwaltung')) ?> <img src="/image/ui/control-centre.svg" alt=""></h1>

<form method="post" action="/game/control-center/account">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <h2 class="section"><?= e(t('E-Mail')) ?></h2>
    <table class="form">
        <tr><td><?= e(t('Permanente E-Mail-Adresse')) ?></td><td><input type="email" name="email" value="<?= e($user['email']) ?>" required autocomplete="email"></td></tr>
    </table>
    <p class="small muted"><?= e(t('Die Mailadresse wird zur Passwortwiederherstellung und (selten) zur Zusendung spielrelevanter Informationen genutzt. Bei einer Änderung informieren wir die bisherige Adresse.')) ?> <?= e(t('Zum Ändern gib unten dein aktuelles Passwort ein.')) ?></p>

    <h2 class="section"><?= e(t('Passwort')) ?></h2>
    <table class="form">
        <tr><td><?= e(t('Aktuelles Passwort')) ?></td><td><input type="password" name="current_password" autocomplete="current-password"></td></tr>
        <tr><td><?= e(t('Neues Passwort')) ?></td><td><input type="password" name="new_password" minlength="8" autocomplete="new-password"></td></tr>
        <tr><td><?= e(t('Neues Passwort wiederholen')) ?></td><td><input type="password" name="new_password_repeat" minlength="8" autocomplete="new-password"></td></tr>
    </table>
    <p class="small muted"><?= e(t('Leer lassen, wenn du das Passwort nicht ändern möchtest.')) ?></p>

    <h2 class="section"><?= e(t('Einstellungen')) ?></h2>
    <table class="form">
        <tr><td><?= e(t('Startsektor')) ?></td><td><select name="home_sector">
            <?php foreach ($ownSectors as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) $user['home_sector_id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['x']) ?>|<?= e($s['y']) ?>)</option>
            <?php endforeach; ?>
        </select></td></tr>
        <tr><td><?= e(t('Sektoransicht')) ?></td><td>
            <label><input type="radio" name="sector_view" value="grafik" <?= $user['sector_view'] !== 'tabelle' ? 'checked' : '' ?>> <?= e(t('Grafik')) ?></label>
            <label><input type="radio" name="sector_view" value="tabelle" <?= $user['sector_view'] === 'tabelle' ? 'checked' : '' ?>> <?= e(t('Tabelle')) ?></label>
        </td></tr>
        <tr><td><?= e(t('Tipps')) ?></td><td><label><input type="checkbox" name="show_tips" value="1" <?= (int) $user['show_tips'] === 1 ? 'checked' : '' ?>> <?= e(t('kleine Hilfen anzeigen')) ?></label></td></tr>
    </table>
    <button type="submit"><?= e(t('Aktualisieren')) ?></button>
</form>

<h2 class="section"><?= e(t('Netzwerke')) ?></h2>
<p class="small"><?= e(t('Spielst du mit anderen über denselben Internetanschluss, tragt euch gegenseitig ein.')) ?></p>
<form method="post" action="/game/control-center/network">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <?= e(t('Neues Netzwerk eintragen:')) ?> <input type="text" name="name" maxlength="20" required aria-label="<?= e(t('Spielername')) ?>"> <button type="submit"><?= e(t('Eintragen')) ?></button>
</form>
<table class="row">
    <?php foreach ($networks as $network): ?>
        <tr>
            <td><?= e($network['partner_name']) ?></td>
            <td><?= (int) $network['valid'] > 0 ? '<img src="/image/ui/yes.svg" alt=""> ' . e(t('Gültig')) : '<img src="/image/ui/no.svg" alt=""> ' . e(t('Noch nicht bestätigt')) ?></td>
            <td><form method="post" action="/game/control-center/network/<?= (int) $network['id'] ?>/end">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <button type="submit" class="link-button"><img src="/image/ui/cancel.svg" alt=""> <?= e(t('Beenden')) ?></button></form></td>
        </tr>
    <?php endforeach; ?>
</table>
<p class="small"><img src="/image/ui/yes.svg" alt=""> = <?= e(t('beide Spieler haben den jeweils anderen eingetragen;')) ?>
    <img src="/image/ui/no.svg" alt=""> = <?= e(t('der eingetragene Spieler hat dich noch nicht eingetragen')) ?></p>

<h2 class="section"><?= e(t('Vertretung')) ?></h2>
<?php if ($deputy !== null): ?>
    <p><?= e(t('Eingetragen:')) ?> <strong><?= e($deputy) ?></strong></p>
    <form method="post" action="/game/control-center/deputy/remove">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <button type="submit"><?= e(t('Vertretung entfernen')) ?></button>
    </form>
<?php else: ?>
    <form method="post" action="/game/control-center/deputy">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <?= e(t('Vertretung eintragen:')) ?> <input type="text" name="name" maxlength="20" required aria-label="<?= e(t('Spielername')) ?>"> <button type="submit"><?= e(t('Eintragen')) ?></button>
    </form>
<?php endif; ?>
<p class="small muted"><?= e(t('Die Vertretung wird für die Spielleitung dokumentiert, falls jemand deinen Account während deiner Abwesenheit betreut.')) ?></p>
<p><a class="link" href="/game/control-center"><?= e(t('Zurück zum Kontrollzentrum')) ?></a></p>
