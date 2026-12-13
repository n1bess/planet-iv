<?php
/** @var list<array<string, mixed>> $entries */
$actions = [
    'warn' => t('Verwarnung'),
    'ban' => t('Sperre'),
    'unban' => t('Sperre aufgehoben'),
    'role' => t('Rolle geändert'),
    'password_reset' => t('Passwort-Link verschickt'),
    'rename_player' => t('Spieler umbenannt'),
    'rename_sector' => t('Sektor umbenannt'),
    'rename_alliance' => t('Allianz umbenannt'),
    'broadcast' => t('Rundmail'),
];
?>
<table class="row responsive">
    <tr class="tbl-head"><th><?= e(t('Datum')) ?></th><th><?= e(t('Admin')) ?></th><th><?= e(t('Aktion')) ?></th><th><?= e(t('Spieler')) ?></th><th><?= e(t('Details')) ?></th></tr>
    <?php if ($entries === []): ?><tr><td colspan="5" class="muted"><?= e(t('Keine Einträge.')) ?></td></tr><?php endif; ?>
    <?php foreach ($entries as $entry): ?>
        <tr>
            <td class="small nowrap"><?= e(datetime((int) $entry['created_at'])) ?></td>
            <td data-label="<?= e(t('Admin')) ?>"><?= e($entry['admin_name'] ?? '–') ?></td>
            <td data-label="<?= e(t('Aktion')) ?>"><?= e($actions[(string) $entry['action']] ?? (string) $entry['action']) ?></td>
            <td data-label="<?= e(t('Spieler')) ?>"><?php if ($entry['target_user_id'] !== null): ?><a class="link" href="/game/admin/players/<?= (int) $entry['target_user_id'] ?>"><?= e($entry['target_name'] ?? '?') ?></a><?php else: ?>–<?php endif; ?></td>
            <td data-label="<?= e(t('Details')) ?>" class="small left"><?= nl2br(e((string) ($entry['details'] ?? ''))) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
