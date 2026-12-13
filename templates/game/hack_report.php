<?php
/** @var array<string, mixed> $report */
/** @var \MarsBattle\Game\Catalog $catalog */
$data = is_array($report['data']) ? $report['data'] : [];
?>
<h1 class="page-title"><?= e(t('Hackbericht Nr. {id}', ['id' => (string) (int) $report['id']])) ?></h1>
<p><?= e(t('Ziel: {player} – Sektor', ['player' => $report['victim_name'] ?? t('Gelöschter Spieler')])) ?> (<?= (int) $report['x'] ?>|<?= (int) $report['y'] ?>),
    <?= e(datetime((int) $report['created_at'])) ?></p>

<table class="row">
    <?php if ($report['kind'] === 'gebaeude'): ?>
        <tr class="tbl-head"><th><?= e(t('Feld')) ?></th><th><?= e(t('Gebäude')) ?></th><th><?= e(t('Stufe')) ?></th></tr>
        <?php foreach ($data as $row): ?>
            <tr><td><?= e($row['field']) ?></td><td><?= e($catalog->buildingLabel((string) $row['type'])) ?></td><td><?= e($row['level']) ?></td></tr>
        <?php endforeach; ?>
    <?php elseif ($report['kind'] === 'lager'): ?>
        <tr class="tbl-head"><th><?= e(t('Rohstoff')) ?></th><th><?= e(t('Bestand')) ?></th></tr>
        <?php foreach ($data as $resource => $amount): ?>
            <tr><td><?= e($catalog->resources()[(string) $resource]['label'] ?? ucfirst((string) $resource)) ?></td><td><?= e(fmt((float) $amount)) ?></td></tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr class="tbl-head"><th><?= e(t('Einheit')) ?></th><th><?= e(t('Anzahl')) ?></th></tr>
        <?php foreach ($data as $row): ?>
            <tr><td><?= e($catalog->unitLabel((string) $row['type'])) ?></td><td><?= e(fmt((int) $row['quantity'])) ?></td></tr>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($data === []): ?><tr><td colspan="3"><?= e(t('Keine Daten gefunden.')) ?></td></tr><?php endif; ?>
</table>
<?php if ($report['kind'] === 'einheiten' && $data !== []): ?>
    <p><a class="btn btn-sm" href="/game/calculator?<?= e(http_build_query(array_combine(array_map(static fn (array $row): string => 'd_' . $row['type'], $data), array_map(static fn (array $row): int => (int) $row['quantity'], $data)))) ?>"><?= e(t('Diese Verteidigung im Kampfrechner prüfen')) ?></a></p>
<?php endif; ?>
<p><a class="link" href="/game/buildings/datenkern?tab=hacken"><?= e(t('Zurück zum Datenkern')) ?></a></p>
