<?php
/** @var string $csrf */
/** @var list<array<string, mixed>> $orders */
/** @var int $serverTime */
/** @var \MarsBattle\Game\Catalog $catalog */
$describe = static function (array $order) use ($catalog): string {
    $subject = (string) $order['subject'];

    return match ((string) $order['kind']) {
        'build' => t('Bau des Gebäudes <strong>{building}</strong> (Feld {field})', ['building' => e($catalog->buildingLabel($subject)), 'field' => (string) (int) $order['field']]),
        'upgrade' => t('Upgrade des Gebäudes <strong>{building}</strong> auf Stufe {level}', ['building' => e($catalog->buildingLabel($subject)), 'level' => (int) $order['level']]),
        'unit' => t('Ausbildung der Einheit <strong>{unit}</strong>', ['unit' => e($catalog->unitLabel($subject))]),
        'research' => t('Erforschung der Technologie <strong>{tech}</strong> (Stufe {level})', ['tech' => e($catalog->research($subject)['label']), 'level' => (int) $order['level']]),
        default => e($subject),
    };
};
// Laufende Aufträge einzeln; wartende Einheiten je Sektor und Typ zusammengefasst.
$running = [];
$queues = [];
foreach ($orders as $order) {
    if ($order['kind'] === 'unit' && (int) $order['started_at'] > $serverTime) {
        $key = $order['sector_id'] . ':' . $order['subject'];
        $queues[$key] ??= ['order' => $order, 'count' => 0, 'last' => 0];
        ++$queues[$key]['count'];
        $queues[$key]['last'] = max($queues[$key]['last'], (int) $order['finishes_at']);
    } else {
        $running[] = $order;
    }
}
?>
<table class="row">
    <tr class="tbl-head"><th><?= e(t('Auftrag')) ?></th><th><?= e(t('Sektor')) ?></th><th><?= e(t('Restzeit')) ?></th><th><?= e(t('Fertig um')) ?></th><th></th></tr>
    <?php if ($orders === []): ?>
        <tr><td colspan="5"><?= e(t('Keine laufenden Aufträge.')) ?></td></tr>
    <?php endif; ?>
    <?php foreach ($running as $order): ?>
        <tr>
            <td><?= $describe($order) ?></td>
            <td><?= e($order['sector_name']) ?> (<?= e($order['x']) ?>|<?= e($order['y']) ?>)</td>
            <td><span data-countdown="<?= (int) $order['finishes_at'] ?>"><?= e(duration((int) $order['finishes_at'] - $serverTime)) ?></span></td>
            <td><?= e(datetime((int) $order['finishes_at'])) ?></td>
            <td>
                <form method="post" action="/game/orders/<?= (int) $order['id'] ?>/cancel" data-confirm="<?= e(t('Auftrag abbrechen? Die Rohstoffe werden nicht erstattet.')) ?>">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <button type="submit" class="link-button" title="<?= e(t('Abbrechen')) ?>"><img src="/image/ui/cancel.svg" alt="<?= e(t('Abbrechen')) ?>"></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php foreach ($queues as $queue): ?>
        <?php $order = $queue['order']; ?>
        <tr class="is-queued">
            <td><?= t('Warteschlange: {n} × <strong>{unit}</strong>', ['n' => fmt($queue['count']), 'unit' => e($catalog->unitLabel((string) $order['subject']))]) ?></td>
            <td><?= e($order['sector_name']) ?> (<?= e($order['x']) ?>|<?= e($order['y']) ?>)</td>
            <td><span data-countdown="<?= $queue['last'] ?>"><?= e(duration($queue['last'] - $serverTime)) ?></span></td>
            <td><?= e(datetime($queue['last'])) ?></td>
            <td>
                <form method="post" action="/game/orders/queue/cancel" data-confirm="<?= e(t('Alle wartenden Einheiten dieses Typs abbrechen? Die Kosten werden vollständig erstattet.')) ?>">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="sector" value="<?= (int) $order['sector_id'] ?>">
                    <input type="hidden" name="type" value="<?= e($order['subject']) ?>">
                    <button type="submit" class="link-button" title="<?= e(t('Warteschlange abbrechen')) ?>"><img src="/image/ui/cancel.svg" alt="<?= e(t('Warteschlange abbrechen')) ?>"></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<p class="small muted"><?= e(t('Beim Abbruch eines laufenden Auftrags werden die eingesetzten Rohstoffe nicht erstattet. Wartende Einheiten werden beim Abbruch vollständig erstattet.')) ?></p>
