<?php
/** @var array{groups: list<array{ip: string, members: list<array<string, mixed>>}>, flows: list<array<string, mixed>>} $result */
?>
<?= $view->partial('game/admin/nav', ['currentPath' => '/game/admin/multi-accounts']) ?>
<p class="small muted"><?= e(t('Hinweise, keine Beweise: Mehrere Accounts an einem Anschluss sind erlaubt, wenn sie unter „Netzwerke“ eingetragen sind und nicht miteinander interagieren (Regeln 1 und 2).')) ?></p>

<h2 class="section"><?= e(t('Credits und Rohstoffe zwischen verbundenen Accounts')) ?></h2>
<table class="row responsive">
    <tr class="tbl-head"><th><?= e(t('Spieler')) ?></th><th><?= e(t('Verbindung')) ?></th><th><?= e(t('Credits')) ?></th><th><?= e(t('Rohstoffe')) ?></th></tr>
    <?php if ($result['flows'] === []): ?><tr><td colspan="4" class="muted"><?= e(t('Keine Auffälligkeiten.')) ?></td></tr><?php endif; ?>
    <?php foreach ($result['flows'] as $flow): ?>
        <tr>
            <td class="cell-title"><?php foreach ($flow['players'] as $i => $p): ?><?= $i > 0 ? ' ⇄ ' : '' ?><a class="link" href="/game/admin/players/<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a><?php endforeach; ?></td>
            <td data-label="<?= e(t('Verbindung')) ?>"><?= e($flow['reason'] === 'ip' ? t('gleiche IP-Adresse') : t('eingetragenes Netzwerk')) ?></td>
            <td data-label="<?= e(t('Credits')) ?>"><?= e(fmt((int) $flow['credits'])) ?> ₡</td>
            <td data-label="<?= e(t('Rohstoffe')) ?>"><?= e(fmt((float) $flow['resources'])) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2 class="section"><?= e(t('Accounts mit gleicher IP-Adresse')) ?></h2>
<?php if ($result['groups'] === []): ?>
    <p class="muted"><?= e(t('Keine Auffälligkeiten.')) ?></p>
<?php endif; ?>
<?php foreach ($result['groups'] as $group): ?>
    <div class="box">
        <strong><?= e($group['ip']) ?></strong> ·
        <?php foreach ($group['members'] as $member): ?>
            <a class="chip" href="/game/admin/players/<?= (int) $member['id'] ?>"><?= e($member['name']) ?></a>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
