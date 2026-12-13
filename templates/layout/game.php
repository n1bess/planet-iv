<?php
/** @var string $content */
/** @var string $title */
/** @var string $csrf */
/** @var list<array{type: string, message: string}> $flashes */
/** @var array<string, mixed> $user */
/** @var array<string, mixed> $sector */
/** @var list<array<string, mixed>> $userSectors */
/** @var array{geld: float, stahl: float, wasser: float, uran: float} $stock */
/** @var array<string, float|int> $rates */
/** @var array{key: string, label: string, icon: string, travel_modifier: int} $weather */
/** @var int $rank */
/** @var int $unread */
/** @var array{nachricht: int, system: int} $unreadByKind */
/** @var int $openOrders */
/** @var string $currentPath */
/** @var int $serverTime */
/** @var bool $isAdmin */
/** @var \MarsBattle\Game\Catalog $catalog */
$capacity = max(1, (int) $rates['capacity']);
/** @var int $cavernLevel */
// Lager voll: Ausbau der Lagerkaverne – oder erst bauen, wenn es noch keine gibt.
$cavernUrl = $cavernLevel > 0 ? '/game/buildings/kaverne' : '/game/sector-view';
$avatar = $user['avatar_ext'] !== null ? '/uploads/avatars/' . (int) $user['id'] . '.png' : '/image/ui/player.svg';

// Navigation: [Pfad, Beschriftung, Icon, Badge]
$accountGroup = t('Account');
$navigation = [
    t('Übersicht') => [
        ['/game', t('Start'), '/image/ui/logo.svg', 0],
        ['/game/sector-view', t('Sektoransicht'), '/image/ui/sector.svg', 0],
        ['/game/buildings', t('Gebäude'), '/image/buildings/colony-hub.svg', 0],
        ['/game/troops', t('Truppen'), '/image/units/exo-marine.svg', 0],
        ['/game/orders', t('Aufträge'), '/image/resources/time.svg', $openOrders],
        ['/game/operations', t('Operationen'), '/image/units/dust-runner.svg', 0],
        ['/game/calculator', t('Kampfrechner'), '/image/units/railgun-crawler.svg', 0],
        ['/game/map', t('Karte'), '/image/ui/map.svg', 0],
        ['/game/ranking', t('Rangliste'), '/image/ui/ranking.svg', 0],
        ['/game/achievements', t('Erfolge'), '/image/ui/max.svg', 0],
        ['/game/search', t('Suche'), '/image/ui/search.svg', 0],
    ],
    t('Kommunikation') => [
        ['/game/messages/inbox', t('Posteingang'), '/image/ui/post.svg', $unreadByKind['nachricht']],
        ['/game/messages/reports', t('Berichte'), '/image/ui/system.svg', $unreadByKind['system']],
        ['/game/messages/outbox', t('Postausgang'), '/image/ui/post-read.svg', 0],
        ['/game/messages/new', t('Neue Nachricht'), '/image/ui/edit.svg', 0],
        ['/game/forum', t('Forum'), '/image/ui/forum-new.svg', 0],
    ],
    t('Allianz & Partner') => [
        ['/game/alliance', t('Allianz'), '/image/ui/flag-green.svg', 0],
        ['/game/alliance/members', t('Mitglieder'), '/image/ui/player.svg', 0],
        ['/game/alliance/log', t('Logbuch'), '/image/ui/list.svg', 0],
        ['/game/contracts', t('Verträge'), '/image/ui/treaty.svg', 0],
    ],
    $accountGroup => [
        ['/game/control-center', t('Kontrollzentrum'), '/image/ui/control-centre.svg', 0],
        ['/game/wiki', t('Wiki'), '/image/ui/info.svg', 0],
    ],
];
if ($isAdmin) {
    $navigation[$accountGroup][] = ['/game/admin', t('Administration'), '/image/ui/admin.svg', 0];
}
// Einklappbare Gruppen: Schlüssel (für den gemerkten Zustand im Browser) => Überschrift
$collapsibleGroups = ['kommunikation' => t('Kommunikation'), 'allianz' => t('Allianz & Partner')];

$isActive = static function (string $path) use ($currentPath): bool {
    if ($path === '/game') {
        return $currentPath === '/game';
    }
    if ($path === '/game/alliance') {
        return $currentPath === '/game/alliance' || $currentPath === '/game/alliance/manage';
    }

    return $currentPath === $path || str_starts_with($currentPath, $path . '/');
};
$current = static fn (string $path): string => $isActive($path) ? ' aria-current="page"' : '';

$resources = [
    'geld' => [t('Credits'), '₡'],
    'stahl' => [t('Stahl'), 'kg'],
    'wasser' => [t('Wasser'), 'l'],
    'uran' => [t('Uran'), 'kg'],
];
?>
<!DOCTYPE html>
<html lang="<?= e($locale ?? 'de') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0e0a09">
    <title><?= e($title) ?> | Planet IV</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#inhalt"><?= e(t('Zum Inhalt springen')) ?></a>

<div class="game">
    <header class="topbar">
        <a class="brand" href="/game"><img src="/image/ui/logo.svg" alt=""><span class="hide-mobile">Planet <span class="brand-accent">IV</span></span></a>

        <details class="sector-switch">
            <summary title="<?= e(t('Aktiver Sektor – zum Wechseln klicken')) ?>">
                <img src="/image/ui/sector.svg" alt="">
                <span class="name"><?= e($sector['name']) ?></span>
                <span class="dim">(<?= e($sector['x']) ?>|<?= e($sector['y']) ?>)</span> ▾
            </summary>
            <div class="sector-menu">
                <?php foreach ($userSectors as $s): ?>
                    <form method="post" action="/game/sector/switch">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="sector" value="<?= (int) $s['id'] ?>">
                        <button type="submit"<?= (int) $s['id'] === (int) $sector['id'] ? ' aria-current="true"' : '' ?>>
                            <span><?= e($s['name']) ?></span><span class="dim xs">(<?= e($s['x']) ?>|<?= e($s['y']) ?>)</span>
                        </button>
                    </form>
                <?php endforeach; ?>
                <a href="/game/buildings/zentrale">+ <?= e(t('Neuen Sektor gründen')) ?></a>
            </div>
        </details>

        <div class="topbar-meta">
            <span class="chip hide-mobile" title="<?= e(t('Serverzeit')) ?>"><img src="/image/resources/time.svg" alt="">
                <span id="server-clock" class="server-clock" role="button" tabindex="0" data-server-time="<?= e($serverTime) ?>"><?= e(date('H:i:s', $serverTime)) ?></span></span>
            <a class="chip hide-mobile" href="/game/wiki/weather" title="<?= e($weather['description'] . ($forecast !== [] ? ' · ' . t('Morgen: {weather}', ['weather' => $forecast[0]['weather']['label']]) : '')) ?>"><img src="/image/weather/<?= e($weather['icon']) ?>" alt="">
                <?= e($weather['label']) ?> · <?= e(t('RZ +{percent} %', ['percent' => $weather['travel_modifier']])) ?></a>
            <a class="chip chip-accent" href="/game/ranking" title="<?= e(t('Platz und Punkte')) ?>">#<?= e($rank) ?><span class="hide-mobile">&nbsp;· <?= e(t('{points} Pkt.', ['points' => (int) $user['points']])) ?></span></a>
            <span class="hide-mobile"><?= $view->partial('partials/language', ['locale' => $locale ?? 'de', 'currentPath' => $currentPath ?? '/']) ?></span>
            <a class="user-pill" href="/player/<?= e(rawurlencode((string) $user['name'])) ?>">
                <img class="avatar-sm" src="<?= e($avatar) ?>" alt=""><span class="hide-mobile"><?= e($user['name']) ?></span>
            </a>
        </div>
    </header>

    <section class="resources" aria-label="<?= e(t('Rohstoffe des aktiven Sektors')) ?>">
        <div class="card resource res-geld">
            <img src="/image/resources/credits.svg" alt="Credits">
            <div class="value"><?= e(fmt(floor($stock['geld']))) ?> <small>₡</small></div>
            <div class="value-short"><?= e(fmt_short(floor($stock['geld']))) ?></div>
            <div class="rate<?= $rates['geld'] > 0 ? '' : ' is-zero' ?>">+<?= e(fmt($rates['geld'] * 3600)) ?> / h</div>
            <meter min="0" max="100" value="100"></meter>
            <div class="cap"><span><?= e(t('unbegrenzt lagerbar')) ?></span></div>
        </div>
        <?php foreach (['stahl', 'wasser', 'uran'] as $resource): ?>
            <?php
            [$label, $unit] = $resources[$resource];
            $amount = $stock[$resource];
            $full = $amount >= $capacity;
            ?>
            <div class="card resource res-<?= $resource ?><?= $full ? ' is-full' : '' ?>">
                <img src="<?= e($catalog->resourceImage($resource)) ?>" alt="<?= e($label) ?>">
                <div class="value"><?= e(fmt(floor($amount))) ?> <small><?= $unit ?></small></div>
                <div class="value-short"><?= e(fmt_short(floor($amount))) ?></div>
                <div class="rate<?= $rates[$resource] > 0 ? '' : ' is-zero' ?>">+<?= e(fmt($rates[$resource] * 3600)) ?> / h</div>
                <meter min="0" max="<?= $capacity ?>" low="<?= (int) ($capacity * 0.75) ?>" high="<?= (int) ($capacity * 0.95) ?>" optimum="0" value="<?= e(round(min($amount, $capacity))) ?>"></meter>
                <div class="cap"><span><?php if ($full): ?><a class="cap-action" href="<?= e($cavernUrl) ?>"><?= e(t('Lager voll – ausbauen')) ?></a><?php else: ?><?= e(fmt($amount * 100 / $capacity)) ?> %<?php endif; ?></span><span><?= e(t('max. {amount}', ['amount' => $capacity])) ?></span></div>
                <?php
                $deposit = (float) ($sector['deposit_' . $resource] ?? 0);
                $hoursLeft = $rates[$resource] > 0 ? $deposit / ($rates[$resource] * 3600) : INF;
                ?>
                <?php if ($deposit <= 0): ?>
                    <div class="deposit-note is-empty" title="<?= e(t('Das Vorkommen ist erschöpft – die Anlage fördert nur noch minderwertiges Erz.')) ?>"><?= e(t('Vorkommen erschöpft · Restförderung {percent} %', ['percent' => $catalog->residualMiningFactor() * 100])) ?></div>
                <?php elseif ($hoursLeft < 72): ?>
                    <div class="deposit-note" title="<?= e(t('Verbleibendes Vorkommen: {amount}', ['amount' => fmt($deposit) . ' ' . $unit])) ?>"><?= e(t('Vorkommen reicht noch {time}', ['time' => duration((int) ($hoursLeft * 3600))])) ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="card resource res-energie<?= $rates['energy_percent'] < 100 ? ' is-full' : '' ?>">
            <img src="/image/resources/energy.svg" alt="<?= e(t('Energie')) ?>">
            <div class="value"><?= e(fmt((float) $rates['energy_percent'])) ?> <small>%</small></div>
            <div class="value-short"><?= e(fmt((float) $rates['energy_percent'])) ?> %</div>
            <div class="rate"><?= e(t('{demand} von {production} E', ['demand' => fmt((int) $rates['energy_demand']), 'production' => fmt((int) $rates['energy_production'])])) ?></div>
            <meter min="0" max="100" low="60" high="99" optimum="100" value="<?= e(round((float) $rates['energy_percent'])) ?>"></meter>
            <div class="cap"><span><?= e($rates['energy_percent'] < 100 ? t('Energiemangel!') : t('Bedarf von Erzeugung')) ?></span></div>
        </div>
    </section>

    <nav class="sidebar" id="menue" aria-label="<?= e(t('Spielnavigation')) ?>">
        <a class="btn btn-ghost btn-sm sidebar-close" href="#"><?= e(t('Schließen')) ?> ✕</a>
        <div class="nav-lang show-mobile"><span><?= e(t('Sprache')) ?></span>
            <?= $view->partial('partials/language', ['locale' => $locale ?? 'de', 'currentPath' => $currentPath ?? '/']) ?></div>
        <?php foreach ($navigation as $group => $items): ?>
            <?php
            // Kommunikation und Allianz lassen sich einklappen; offen bleiben sie, solange
            // die aktuelle Seite darin liegt oder etwas Neues (Badge) wartet.
            $collapsible = in_array($group, $collapsibleGroups, true);
            $badges = array_sum(array_column($items, 3));
            $forcedOpen = $badges > 0 || array_filter($items, static fn (array $item): bool => $isActive($item[0])) !== [];
            ?>
            <?php if ($collapsible): ?>
            <details class="nav-group nav-collapsible" data-nav-group="<?= e(array_search($group, $collapsibleGroups, true)) ?>"<?= $forcedOpen ? ' open data-forced-open' : '' ?>>
                <summary><h2><?= e($group) ?></h2><?php if ($badges > 0): ?><span class="badge"><?= e($badges) ?></span><?php endif; ?></summary>
            <?php else: ?>
            <div class="nav-group">
                <h2><?= e($group) ?></h2>
            <?php endif; ?>
                <ul>
                    <?php foreach ($items as [$path, $label, $icon, $badge]): ?>
                        <li><a href="<?= e($path) ?>"<?= $current($path) ?>><img src="<?= e($icon) ?>" alt=""><?= e($label) ?>
                            <?php if ($badge > 0): ?><span class="badge"><?= e($badge) ?></span><?php endif; ?></a></li>
                    <?php endforeach; ?>
                    <?php if ($group === $accountGroup): ?>
                        <li>
                            <form method="post" action="/logout">
                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                <button type="submit"><img src="/image/ui/logout.svg" alt=""><?= e(t('Logout')) ?></button>
                            </form>
                        </li>
                    <?php endif; ?>
                </ul>
            <?= $collapsible ? '</details>' : '</div>' ?>
        <?php endforeach; ?>
    </nav>

    <main class="main" id="inhalt">
        <?= $view->partial('partials/maintenance_notice', ['notice' => $maintenanceNotice ?? null]) ?>
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <img src="/image/ui/<?= $flash['type'] === 'error' ? 'nein' : 'ja' ?>.svg" alt=""> <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>
        <?= $content ?>
    </main>

    <footer class="game-footer">
        © 2008–<?= e(date('Y')) ?> Planet IV · Version 1.0 · <a href="/rules"><?= e(t('Regeln')) ?></a> · <a href="/imprint"><?= e(t('Impressum')) ?></a> · <a href="/game/support"><?= e(t('Support')) ?></a><?php if (($sourceUrl ?? '') !== ''): ?> · <a href="<?= e($sourceUrl) ?>" rel="noopener"><?= e(t('Quellcode')) ?></a><?php endif; ?>
    </footer>
</div>

<nav class="tabbar" aria-label="<?= e(t('Schnellnavigation')) ?>">
    <a href="/game"<?= $current('/game') ?>><img src="/image/ui/logo.svg" alt=""><?= e(t('Start')) ?></a>
    <a href="/game/sector-view"<?= $current('/game/sector-view') ?>><img src="/image/ui/sector.svg" alt=""><?= e(t('Sektor')) ?></a>
    <a href="/game/troops"<?= $current('/game/troops') ?>><img src="/image/units/exo-marine.svg" alt=""><?= e(t('Truppen')) ?></a>
    <a href="/game/messages/inbox"<?= $current('/game/messages/inbox') ?>><img src="/image/ui/post.svg" alt=""><?= e(t('Post')) ?>
        <?php if ($unread > 0): ?><span class="badge"><?= e($unread) ?></span><?php endif; ?></a>
    <a href="#menue"><img src="/image/ui/list.svg" alt=""><?= e(t('Menü')) ?></a>
</nav>
</body>
</html>
