<?php
/** @var string $csrf */
?>
<h1 class="page-title"><?= e(t('Kontrollzentrum')) ?></h1>
<table class="dotted">
    <tr>
        <td><a href="/game/control-center/account"><img src="/image/ui/control-centre.svg" alt=""><br><?= e(t('Accountverwaltung')) ?></a></td>
        <td><a href="/game/control-center/profile"><img src="/image/ui/profile.svg" alt=""><br><?= e(t('Profil bearbeiten')) ?></a></td>
        <td><a href="/game/control-center/delete"><img src="/image/ui/delete.svg" alt=""><br><?= e(t('Account löschen')) ?></a></td>
    </tr>
    <tr>
        <td>
            <form method="post" action="/game/control-center/vacation" data-confirm="<?= e(t('Urlaubsmodus aktivieren? Die Produktion deiner Sektoren ruht dann, bis du ihn wieder beendest. Angriffe, die bereits unterwegs sind, treffen trotzdem ein.')) ?>">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <button type="submit" class="link-button"><img src="/image/ui/vacation.svg" alt=""><br><?= e(t('Urlaubsmodus')) ?></button>
            </form>
        </td>
        <td><a href="/game/support"><img src="/image/ui/support.svg" alt=""><br><?= e(t('Fehler melden')) ?></a></td>
        <td><a href="/game/syntax"><img src="/image/ui/bbcode.svg" alt=""><br><?= e(t('Syntax')) ?></a></td>
    </tr>
</table>
