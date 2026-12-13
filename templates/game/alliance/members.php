<?php
/** @var string $csrf */
/** @var array<string, mixed> $alliance */
/** @var list<array<string, mixed>> $members */
/** @var bool $isAllianceAdmin */
/** @var \MarsBattle\Game\WorldService $world */
?>
<?= $view->partial('game/alliance/nav', ['alliance' => $alliance, 'isAllianceAdmin' => $isAllianceAdmin]) ?>
<table class="row">
    <tr class="tbl-head"><th><?= e(t('Spieler')) ?></th><th><?= e(t('Rang')) ?></th><th><?= e(t('Punkte')) ?></th><th><?= e(t('Status')) ?></th><th></th><?php if ($isAllianceAdmin): ?><th><?= e(t('Verwaltung')) ?></th><?php endif; ?></tr>
    <?php foreach ($members as $member): ?>
        <tr>
            <td><a class="link" href="/player/<?= e(rawurlencode((string) $member['name'])) ?>"><?= e($member['name']) ?></a><?= (int) $member['alliance_admin'] === 1 ? ' <span class="small muted">(' . e(t('Admin')) . ')</span>' : '' ?></td>
            <td><?= e($member['alliance_rank']) ?></td>
            <td><?= e(fmt((int) $member['points'])) ?></td>
            <td><img src="/image/ui/<?= $world->isOnline((int) $member['last_active_at']) ? 'online' : 'offline' ?>.svg" alt=""></td>
            <td><a class="link" href="/game/messages/new?an=<?= e(rawurlencode((string) $member['name'])) ?>"><?= e(t('IGM')) ?></a></td>
            <?php if ($isAllianceAdmin): ?>
                <td class="small">
                    <form class="inline" method="post" action="/game/alliance/members/<?= (int) $member['id'] ?>">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="text" class="short" name="rank" maxlength="50" value="<?= e($member['alliance_rank']) ?>" aria-label="<?= e(t('Rang')) ?>">
                        <button type="submit" name="action" value="rang" class="link-button"><?= e(t('Rang')) ?></button> ·
                        <?php if ((int) $member['alliance_admin'] === 1): ?>
                            <button type="submit" name="action" value="degradieren" class="link-button"><?= e(t('Rechte entziehen')) ?></button>
                        <?php else: ?>
                            <button type="submit" name="action" value="befoerdern" class="link-button"><?= e(t('Admin machen')) ?></button>
                        <?php endif; ?> ·
                        <button type="submit" name="action" value="kick" class="link-button"><?= e(t('Rauswerfen')) ?></button>
                    </form>
                </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
</table>
