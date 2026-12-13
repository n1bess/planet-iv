<?php
/** @var array{cpu_limit: float|null, cpu_usage_usec: int, throttled: int, memory: int, memory_max: int|null, memory_peak: int|null, pids: int|null}|null $account */
/** @var array{load: array{float, float, float}|null, cores: int|null, memory_total: int|null, memory_available: int|null} $system */
/** @var array{disk_free: int|null, disk_total: int|null, uploads: int, logs: int, database: int|null} $storage */
/** @var array{driver: string, version: string, ping_ms: float, tables: array<string, int>} $database */
/** @var array{version: string, memory_limit: string, request_peak: int, opcache: array{enabled: bool, hit_rate: float|null, memory_used: int|null}} $php */
/** @var array{last_tick: int|null, due_orders: int, due_movements: int, movements: int, orders: int} $gameStatus */
/** @var list<array{t: int, cpu: float|null, memory: int|null, load: float|null, usage: int|null}> $history */
/** @var int $now */
/** @var float $renderMs */
$bytes = static function (?int $value): string {
    if ($value === null) {
        return '–';
    }
    foreach (['GB' => 1024 ** 3, 'MB' => 1024 ** 2, 'KB' => 1024] as $unit => $size) {
        if ($value >= $size) {
            return fmt($value / $size, 1) . ' ' . $unit;
        }
    }

    return fmt($value) . ' B';
};
$na = t('nicht verfügbar');
$latest = $history === [] ? null : $history[count($history) - 1];
$cpuNow = $latest['cpu'] ?? null;
$tickAge = $gameStatus['last_tick'] !== null ? $now - $gameStatus['last_tick'] : null;

/** Balkendiagramm der letzten Stunde als SVG (ohne Inline-Styles, passend zur Content-Security-Policy). */
$chart = static function (array $values, float $max, string $class, callable $label): string {
    if ($values === []) {
        return '<p class="small muted">' . e(t('Noch keine Messwerte – der Cronjob erfasst jede Minute einen.')) . '</p>';
    }
    $width = 600;
    $height = 80;
    $slot = $width / 60;
    $bars = '';
    foreach (array_values($values) as $i => [$time, $value]) {
        if ($value === null) {
            continue;
        }
        $h = max(1.0, min(1.0, $value / max($max, 0.0001)) * ($height - 4));
        $bars .= sprintf(
            '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="1.5"><title>%s</title></rect>',
            (60 - count($values) + $i) * $slot + 1,
            $height - $h,
            $slot - 2,
            $h,
            e(date('H:i', $time) . ' – ' . $label($value)),
        );
    }

    return sprintf('<svg class="load-chart %s" viewBox="0 0 %d %d" preserveAspectRatio="none" role="img"><line x1="0" y1="%d" x2="%d" y2="%d" class="axis-line"/>%s</svg>', $class, $width, $height, $height - 0.5, $width, $height - 0.5, $bars);
};
?>
<?= $view->partial('game/admin/nav', ['currentPath' => '/game/admin/server']) ?>
<p class="small muted"><?= e(t('Stand: {date}', ['date' => datetime($now)])) ?> · <a class="link" href="/game/admin/server"><?= e(t('Aktualisieren')) ?></a></p>

<?php if ($tickAge === null || $tickAge > 300): ?>
    <div class="flash flash-error"><?= e($tickAge === null ? t('Der Cronjob hat noch keinen Messpunkt geschrieben. Läuft „bin/console tick“ jede Minute?') : t('Der Cronjob lief zuletzt vor {time}. Bitte prüfen, ob er noch läuft (oder ob gerade Wartung ist).', ['time' => duration($tickAge)])) ?></div>
<?php endif; ?>

<h2 class="section"><?= e(t('Kontingent dieses Accounts')) ?></h2>
<?php if ($account === null): ?>
    <p class="muted"><?= e(t('Auf diesem System sind keine Kontingent-Daten lesbar (z. B. lokal unter Windows).')) ?></p>
<?php else: ?>
    <div class="stat-grid admin-stats">
        <div class="stat"><strong><?= e($cpuNow !== null ? fmt($cpuNow, 1) . ' %' : '–') ?></strong>
            <span><?= e(t('CPU (letzte Minute)')) ?></span>
            <meter min="0" max="100" low="60" high="85" optimum="0" value="<?= e((string) ($cpuNow ?? 0)) ?>"></meter>
            <small class="muted"><?= e($account['cpu_limit'] !== null ? t('von {cores} Kernen', ['cores' => fmt($account['cpu_limit'], 1)]) : t('ohne festes Limit')) ?></small></div>
        <div class="stat"><strong><?= e($bytes($account['memory'])) ?></strong>
            <span><?= e(t('Arbeitsspeicher')) ?></span>
            <?php if ($account['memory_max'] !== null): ?>
                <meter min="0" max="<?= $account['memory_max'] ?>" low="<?= (int) ($account['memory_max'] * .6) ?>" high="<?= (int) ($account['memory_max'] * .85) ?>" optimum="0" value="<?= $account['memory'] ?>"></meter>
            <?php endif; ?>
            <small class="muted"><?= e($account['memory_max'] !== null ? t('von {limit}', ['limit' => $bytes($account['memory_max'])]) : t('ohne festes Limit')) ?></small></div>
        <div class="stat"><strong><?= e($bytes($account['memory_peak'])) ?></strong><span><?= e(t('Speicher-Spitze')) ?></span>
            <small class="muted"><?= e(t('seit dem letzten Neustart')) ?></small></div>
        <div class="stat"><strong><?= e(fmt($account['throttled'])) ?></strong><span><?= e(t('CPU gedrosselt')) ?></span>
            <small class="muted"><?= e(t('Zeitabschnitte am Limit (0 = nie)')) ?></small></div>
        <div class="stat"><strong><?= e($account['pids'] !== null ? fmt($account['pids']) : '–') ?></strong><span><?= e(t('Prozesse')) ?></span></div>
    </div>
<?php endif; ?>

<h2 class="section"><?= e(t('Verlauf der letzten Stunde')) ?></h2>
<div class="load-charts">
    <div>
        <h3><?= e(t('CPU in % des Kontingents')) ?></h3>
        <?= $chart(array_map(static fn (array $s): array => [$s['t'], $s['cpu']], $history), 100, 'is-cpu', static fn (float $v): string => fmt($v, 1) . ' %') ?>
    </div>
    <div>
        <h3><?= e(t('Arbeitsspeicher')) ?></h3>
        <?php $memMax = (float) ($account['memory_max'] ?? max(1, ...array_map(static fn (array $s): int => (int) $s['memory'], $history ?: [['memory' => 1]]))); ?>
        <?= $chart(array_map(static fn (array $s): array => [$s['t'], $s['memory']], $history), $memMax, 'is-memory', static fn (float $v): string => $bytes((int) $v)) ?>
    </div>
</div>

<div class="columns">
    <div class="wide">
        <h2 class="section"><?= e(t('Server gesamt')) ?></h2>
        <table class="list">
            <tr><td><?= e(t('Systemlast (1 / 5 / 15 min)')) ?></td>
                <td><?= e($system['load'] !== null ? implode(' / ', array_map(static fn (float $l): string => fmt($l, 2), $system['load'])) : $na) ?>
                    <?= $system['cores'] !== null ? '<span class="small muted">· ' . e(t('{n} Kerne', ['n' => $system['cores']])) . '</span>' : '' ?></td></tr>
            <tr><td><?= e(t('Arbeitsspeicher frei')) ?></td>
                <td><?= e($system['memory_available'] !== null ? t('{free} von {total}', ['free' => $bytes($system['memory_available']), 'total' => $bytes($system['memory_total'])]) : $na) ?></td></tr>
            <tr><td><?= e(t('Speicherplatz frei')) ?></td>
                <td><?= e($storage['disk_free'] !== null ? t('{free} von {total}', ['free' => $bytes($storage['disk_free']), 'total' => $bytes($storage['disk_total'])]) : $na) ?></td></tr>
            <tr><td><?= e(t('Seitenaufbau dieser Seite')) ?></td><td><?= e(fmt($renderMs, 1)) ?> ms</td></tr>
        </table>
        <p class="small muted"><?= e(t('Der Server wird mit anderen Uberspace-Accounts geteilt – entscheidend ist das eigene Kontingent oben.')) ?></p>

        <h2 class="section"><?= e(t('Spielbetrieb')) ?></h2>
        <table class="list">
            <tr><td><?= e(t('Letzter Cronjob-Lauf')) ?></td>
                <td><?= e($tickAge !== null ? t('vor {time}', ['time' => duration($tickAge)]) : '–') ?></td></tr>
            <tr><td><?= e(t('Überfällige Ereignisse')) ?></td>
                <td><?= e(t('{orders} Aufträge, {movements} Truppenbewegungen', ['orders' => $gameStatus['due_orders'], 'movements' => $gameStatus['due_movements']])) ?></td></tr>
            <tr><td><?= e(t('Laufend')) ?></td>
                <td><?= e(t('{orders} Aufträge, {movements} Truppenbewegungen', ['orders' => $gameStatus['orders'], 'movements' => $gameStatus['movements']])) ?></td></tr>
        </table>
    </div>
    <div class="wide">
        <h2 class="section"><?= e(t('Datenbank')) ?></h2>
        <table class="list">
            <tr><td><?= e(t('System')) ?></td><td><?= e(($database['driver'] === 'mysql' ? 'MariaDB/MySQL' : 'SQLite') . ' ' . $database['version']) ?></td></tr>
            <tr><td><?= e(t('Antwortzeit')) ?></td><td><?= e(fmt($database['ping_ms'], 2)) ?> ms</td></tr>
            <tr><td><?= e(t('Größe')) ?></td><td><?= e($bytes($storage['database'])) ?></td></tr>
            <?php foreach ($database['tables'] as $table => $rows): ?>
                <tr><td class="small muted"><?= e($table) ?></td><td class="small"><?= e(t('{n} Einträge', ['n' => $rows])) ?></td></tr>
            <?php endforeach; ?>
        </table>

        <h2 class="section"><?= e(t('PHP und Dateien')) ?></h2>
        <table class="list">
            <tr><td><?= e(t('PHP-Version')) ?></td><td><?= e($php['version']) ?> · <span class="small muted">memory_limit <?= e($php['memory_limit']) ?></span></td></tr>
            <tr><td>OPcache</td><td><?= e($php['opcache']['enabled'] ? t('aktiv, Trefferquote {rate} %', ['rate' => fmt((float) $php['opcache']['hit_rate'], 1)]) : t('aus')) ?></td></tr>
            <tr><td><?= e(t('Speicher dieser Anfrage')) ?></td><td><?= e($bytes($php['request_peak'])) ?></td></tr>
            <tr><td><?= e(t('Hochgeladene Bilder')) ?></td><td><?= e($bytes($storage['uploads'])) ?></td></tr>
            <tr><td><?= e(t('Logdateien')) ?></td><td><?= e($bytes($storage['logs'])) ?></td></tr>
        </table>
    </div>
</div>
