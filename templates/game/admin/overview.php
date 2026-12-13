<?php
/** @var array<string, int|float> $stats */
/** @var list<array{day: int, count: int}> $registrations */
/** @var list<array<string, mixed>> $online */
/** @var array{active: bool, announced_at: int|null} $maintenance */
$maxRegistrations = max(1, ...array_column($registrations, 'count'));
$tiles = [
    [t('Spieler'), fmt((int) $stats['players']), t('{n} nicht freigeschaltet', ['n' => (int) $stats['unactivated']])],
    [t('Online'), fmt((int) $stats['online']), t('letzte 10 Minuten')],
    [t('Aktiv (24 h)'), fmt((int) $stats['active_day']), t('{n} in 7 Tagen', ['n' => (int) $stats['active_week']])],
    [t('Neu (7 Tage)'), fmt((int) $stats['new_week']), t('Registrierungen')],
    [t('Sektoren'), fmt((int) $stats['sectors']), t('{percent} % der Karte belegt', ['percent' => fmt((float) $stats['occupancy'], 1)])],
    [t('Allianzen'), fmt((int) $stats['alliances']), t('{n} Truppenbewegungen', ['n' => (int) $stats['movements']])],
    [t('Gesperrt'), fmt((int) $stats['banned']), t('{n} im Urlaub', ['n' => (int) $stats['vacation']])],
    [t('Kommunikation'), fmt((int) $stats['messages_day']), t('Nachrichten (24 h) · {n} Forenbeiträge (7 Tage)', ['n' => (int) $stats['posts_week']])],
];
?>
<?= $view->partial('game/admin/nav', ['currentPath' => '/game/admin']) ?>

<?php if ($maintenance['active']): ?>
    <div class="flash flash-info"><?= e(t('Wartungsmodus aktiv')) ?> – <code>php bin/console maintenance off</code></div>
<?php elseif ($maintenance['announced_at'] !== null): ?>
    <div class="flash flash-info"><?= e(t('Ab {date} ist das Spiel für kurze Zeit nicht erreichbar.', ['date' => datetime($maintenance['announced_at'])])) ?></div>
<?php endif; ?>
<?php if ((int) $stats['open_tickets'] + (int) $stats['open_reports'] > 0): ?>
    <div class="flash flash-info"><a class="link" href="/game/admin/moderation"><?= e(t('{tickets} offene Tickets, {reports} offene Forenmeldungen', ['tickets' => (int) $stats['open_tickets'], 'reports' => (int) $stats['open_reports']])) ?></a></div>
<?php endif; ?>

<div class="stat-grid admin-stats">
    <?php foreach ($tiles as [$label, $value, $sub]): ?>
        <div class="stat"><strong><?= e($value) ?></strong><span><?= e($label) ?></span><small class="muted"><?= e($sub) ?></small></div>
    <?php endforeach; ?>
</div>

<h2 class="section"><?= e(t('Neuanmeldungen der letzten 14 Tage')) ?></h2>
<table class="list admin-chart">
    <?php foreach ($registrations as $day): ?>
        <tr><td class="nowrap small"><?= e(date_only($day['day'])) ?></td>
            <td><meter min="0" max="<?= $maxRegistrations ?>" value="<?= $day['count'] ?>"></meter></td>
            <td class="small"><?= e($day['count']) ?></td></tr>
    <?php endforeach; ?>
</table>

<h2 class="section"><?= e(t('Gerade online')) ?></h2>
<table class="list">
    <?php if ($online === []): ?><tr><td class="muted"><?= e(t('Niemand online.')) ?></td></tr><?php endif; ?>
    <?php foreach ($online as $player): ?>
        <tr><td><a class="link" href="/game/admin/players/<?= (int) $player['id'] ?>"><?= e($player['name']) ?></a></td>
            <td><?= e(datetime((int) $player['last_active_at'])) ?></td><td class="muted"><?= e($player['last_ip']) ?></td></tr>
    <?php endforeach; ?>
</table>
