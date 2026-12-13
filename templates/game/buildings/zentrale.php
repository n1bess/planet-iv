<?php
/** @var string $csrf */
/** @var array<string, float|int> $rates */
/** @var float $expansionPoints */
/** @var int $expansionCost */
?>
<h2 class="section"><?= e(t('Credit-Einkommen')) ?></h2>
<table class="list">
    <tr><td><img class="avatar" src="/image/resources/credits.svg" alt="<?= e(t('Credits')) ?>"></td>
        <td><?= e(t('Einkommen pro Stunde:')) ?> <strong><?= e(fmt($rates['geld'] * 3600)) ?> ₡</strong><br>
            <?= e(t('Einkommen pro Tag:')) ?> <strong><?= e(fmt($rates['geld'] * 86400)) ?> ₡</strong></td></tr>
</table>

<h2 class="section"><?= e(t('Expansionspunkte')) ?></h2>
<p><?= e(t('Expansionspunkte werden benötigt, um neue Sektoren zu gründen. Du bekommst pro Sektor täglich einen EP gutgeschrieben, Habitatringe bringen zusätzliche EP.')) ?></p>
<p><?= e(t('EP zur nächsten Gründung:')) ?> <strong><?= e(fmt($expansionPoints, 1)) ?></strong> / <?= e(fmt($expansionCost)) ?>
    · <?= e(t('{points} EP pro Tag', ['points' => fmt($expansionPerDay, 1)])) ?></p>

<h2 class="section"><?= e(t('Neuen Sektor gründen')) ?></h2>
<form method="post" action="/game/sector/found">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <table class="form">
        <tr><td><?= e(t('Koordinaten')) ?></td><td>X <input type="number" class="tiny" name="x" min="1" max="50" required> Y <input type="number" class="tiny" name="y" min="1" max="50" required>
            <a class="link small" href="/game/map"><?= e(t('freie Sektoren auf der Karte suchen')) ?></a></td></tr>
        <tr><td><?= e(t('Name')) ?></td><td><input type="text" name="name" maxlength="25" required></td></tr>
        <tr><td></td><td><button type="submit" <?= $expansionPoints < $expansionCost ? 'disabled' : '' ?>><?= e(t('Sektor gründen')) ?></button></td></tr>
    </table>
</form>
