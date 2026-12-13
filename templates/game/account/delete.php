<?php
/** @var string $csrf */
/** @var array<string, mixed> $user */
?>
<h1 class="page-title"><?= e(t('Account löschen')) ?></h1>
<?php if ($user['deletion_requested_at'] !== null): ?>
    <div class="flash flash-info"><?= e(t('Die Löschung wurde am {requested} beantragt. Dein Account wird am {deleted} endgültig gelöscht.', ['requested' => datetime((int) $user['deletion_requested_at']), 'deleted' => datetime((int) $user['deletion_requested_at'] + 10 * 86400)])) ?></div>
    <form method="post" action="/game/control-center/delete/cancel">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <button type="submit"><?= e(t('Löschung abbrechen')) ?></button>
    </form>
<?php else: ?>
    <form method="post" action="/game/control-center/delete" data-confirm="<?= e(t('Account wirklich zur Löschung vormerken?')) ?>">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <table class="form">
            <tr><td><img src="/image/ui/delete.svg" alt=""> <?= e(t('Passwortbestätigung')) ?></td><td><input type="password" name="password" required autocomplete="current-password"></td></tr>
            <tr><td><img src="/image/ui/profile.svg" alt=""> <?= e(t('Grund (optional)')) ?></td><td><textarea name="reason" rows="4" maxlength="2000" placeholder="<?= e(t('Bitte Grund der Löschung angeben ;-)')) ?>"></textarea></td></tr>
            <tr><td colspan="2"><?= e(t('Der Account wird nach 10 Tagen endgültig gelöscht. Bis dahin kannst du die Löschung jederzeit abbrechen.')) ?></td></tr>
            <tr><td></td><td><button type="submit"><?= e(t('Beantragen')) ?></button></td></tr>
        </table>
    </form>
<?php endif; ?>
