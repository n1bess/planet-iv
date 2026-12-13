<?php
/** @var string $csrf */
/** @var array<string, mixed> $user */
/** @var array{outgoing: list<array<string, mixed>>, incoming: list<array<string, mixed>>, active: list<array<string, mixed>>} $contracts */
/** @var \MarsBattle\Game\Catalog $catalog */
$types = $catalog->contractTypes();
$button = static fn (int $id, string $action, string $label, string $csrf): string => sprintf(
    '<form class="inline" method="post" action="/game/contracts/%d/%s"><input type="hidden" name="_token" value="%s"><button type="submit" class="link-button">%s</button></form>',
    $id,
    $action,
    e($csrf),
    e($label),
);
?>
<h1 class="page-title"><?= e(t('Verträge')) ?></h1>

<h2 class="section"><?= e(t('Vertrag anbieten')) ?></h2>
<form method="post" action="/game/contracts">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <?= e(t('Spieler')) ?> <input type="text" name="partner" maxlength="20" required>
    <select name="type"><?php foreach ($types as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
    <button type="submit"><?= e(t('Anfragen')) ?></button>
</form>

<h2 class="section" id="anfragen"><?= e(t('Eingehende Anfragen')) ?></h2>
<table class="row">
    <?php if ($contracts['incoming'] === []): ?><tr><td><?= e(t('Keine Anfragen.')) ?></td></tr><?php endif; ?>
    <?php foreach ($contracts['incoming'] as $c): ?>
        <tr><td><?= e($c['requester_name']) ?></td><td><?= e($types[(string) $c['type']] ?? $c['type']) ?></td>
            <td><?= $button((int) $c['id'], 'accept', t('Annehmen'), $csrf) ?> · <?= $button((int) $c['id'], 'decline', t('Ablehnen'), $csrf) ?></td></tr>
    <?php endforeach; ?>
</table>

<h2 class="section"><?= e(t('Gesendete Anfragen')) ?></h2>
<table class="row">
    <?php if ($contracts['outgoing'] === []): ?><tr><td><?= e(t('Keine offenen Anfragen.')) ?></td></tr><?php endif; ?>
    <?php foreach ($contracts['outgoing'] as $c): ?>
        <tr><td><?= e($c['partner_name']) ?></td><td><?= e($types[(string) $c['type']] ?? $c['type']) ?></td>
            <td><?= $button((int) $c['id'], 'withdraw', t('Zurückziehen'), $csrf) ?></td></tr>
    <?php endforeach; ?>
</table>

<h2 class="section" id="kooperationen"><?= e(t('Bestehende Verträge')) ?></h2>
<table class="row">
    <?php if ($contracts['active'] === []): ?><tr><td><?= e(t('Keine Verträge.')) ?></td></tr><?php endif; ?>
    <?php foreach ($contracts['active'] as $c): ?>
        <?php $partner = (int) $c['requester_id'] === (int) $user['id'] ? $c['partner_name'] : $c['requester_name']; ?>
        <tr><td><a class="link" href="/player/<?= e(rawurlencode((string) $partner)) ?>"><?= e($partner) ?></a></td>
            <td><?= e($types[(string) $c['type']] ?? $c['type']) ?></td>
            <td><?= e(t('gültig bis {date}', ['date' => datetime((int) $c['valid_until'])])) ?></td>
            <td><?= $button((int) $c['id'], 'terminate', t('Kündigen'), $csrf) ?></td></tr>
    <?php endforeach; ?>
</table>
