<?php
/** @var string $term */
/** @var list<array<string, mixed>> $players */
/** @var int $now */
$roles = [1 => t('Spieler'), 2 => t('Moderator'), 3 => t('Administrator')];
?>
<?= $view->partial('game/admin/nav', ['currentPath' => '/game/admin/players']) ?>

<form method="get" action="/game/admin/players" class="inline">
    <input type="text" name="suche" value="<?= e($term) ?>" placeholder="<?= e(t('Name, E-Mail oder IP-Adresse')) ?>" aria-label="<?= e(t('Suchbegriff')) ?>">
    <button type="submit"><?= e(t('Suchen')) ?></button>
</form>
<p class="small muted"><?= e($term === '' ? t('Die 50 neuesten Konten.') : t('{n} Treffer', ['n' => count($players)])) ?></p>

<table class="row responsive">
    <tr class="tbl-head"><th><?= e(t('Spieler')) ?></th><th><?= e(t('E-Mail')) ?></th><th><?= e(t('Rolle')) ?></th><th><?= e(t('Registriert')) ?></th><th><?= e(t('Zuletzt aktiv')) ?></th><th><?= e(t('Status')) ?></th></tr>
    <?php foreach ($players as $p): ?>
        <?php
        $status = match (true) {
            \MarsBattle\Service\AdminService::isBanned($p, $now) => t('gesperrt'),
            $p['activated_at'] === null => t('nicht freigeschaltet'),
            (int) $p['vacation_mode'] === 1 => t('Urlaub'),
            default => '–',
        };
        ?>
        <tr>
            <td class="cell-title"><a class="link" href="/game/admin/players/<?= (int) $p['id'] ?>"><strong><?= e($p['name']) ?></strong></a></td>
            <td data-label="<?= e(t('E-Mail')) ?>" class="small"><?= e($p['email']) ?></td>
            <td data-label="<?= e(t('Rolle')) ?>"><?= e($roles[(int) $p['role']] ?? (string) $p['role']) ?></td>
            <td data-label="<?= e(t('Registriert')) ?>" class="small"><?= e(date_only((int) $p['created_at'])) ?></td>
            <td data-label="<?= e(t('Zuletzt aktiv')) ?>" class="small"><?= (int) $p['last_active_at'] > 0 ? e(datetime((int) $p['last_active_at'])) : '–' ?></td>
            <td data-label="<?= e(t('Status')) ?>"><?= e($status) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
