<?php
/** @var array{step: int, total: int, title: string, text: string, reward: array<string, int>, current: int, target: int, done: bool}|null $quest */
/** @var string $csrf */
/** @var array<string, mixed> $user */
/** @var array<string, mixed> $sector */
/** @var list<array<string, mixed>> $sectors */
/** @var int $editSector */
/** @var list<array<string, mixed>> $movements */
/** @var list<array<string, mixed>> $latestPosts */
/** @var int $expansionCost */
/** @var int $playerCount */
/** @var int $rank */
/** @var int $openOrders */
/** @var array<string, float|int> $rates */
/** @var array{geld: float, stahl: float, wasser: float, uran: float} $stock */
/** @var int $serverTime */
/** @var int $cavernLevel */
/** @var \MarsBattle\Game\Catalog $catalog */
$hour = (int) date('G', $serverTime);
$greeting = match (true) {
    $hour < 5 => t('Gute Nacht, {name}', ['name' => $user['name']]),
    $hour < 11 => t('Guten Morgen, {name}', ['name' => $user['name']]),
    $hour < 18 => t('Hallo, {name}', ['name' => $user['name']]),
    default => t('Guten Abend, {name}', ['name' => $user['name']]),
};
$hostile = array_filter($movements, static fn (array $m): bool => $m['kind'] === 'attack' && (int) $m['user_id'] !== (int) $user['id']);
$kinds = ['transport' => t('Transport'), 'station' => t('Stationierung'), 'attack' => t('Angriff'), 'scout' => t('Aufklärung'), 'return' => t('Rückkehr'), 'delivery' => t('Raumhafen-Lieferung')];
$icons = ['transport' => '/image/units/regolith-crawler.svg', 'station' => '/image/units/exo-marine.svg', 'attack' => '/image/units/dust-runner.svg',
    'scout' => '/image/units/rotor-drone.svg', 'return' => '/image/ui/sector.svg', 'delivery' => '/image/units/sky-hopper.svg'];
$capacity = max(1, (int) $rates['capacity']);
$fullStorage = array_keys(array_filter(['stahl' => $stock['stahl'], 'wasser' => $stock['wasser'], 'uran' => $stock['uran']], static fn (float $v): bool => $v >= $capacity));
$expansion = (float) $user['expansion_points'];
$chip = static fn (bool $active, string $label): string => '<span class="chip' . ($active ? ' chip-on' : '') . '">' . ($active ? '● ' : '') . e($label) . '</span>';
?>
<div class="page-head">
    <div>
        <h1><?= e($greeting) ?></h1>
        <p><?= e(count($sectors) === 1 ? t('{n} Sektor', ['n' => 1]) : t('{n} Sektoren', ['n' => count($sectors)])) ?> ·
            <?= e(count($movements) === 1 ? t('{n} Truppenbewegung', ['n' => 1]) : t('{n} Truppenbewegungen', ['n' => count($movements)])) ?> ·
            <?= e($openOrders === 1 ? t('{n} laufender Auftrag', ['n' => 1]) : t('{n} laufende Aufträge', ['n' => $openOrders])) ?></p>
    </div>
    <a class="btn" href="/game/operations"><?= e(t('Neue Operation')) ?></a>
</div>

<?php if ($user['deletion_requested_at'] !== null): ?>
    <div class="flash flash-info"><?= e(t('Die Löschung deines Accounts ist beantragt.')) ?> <a href="/game/control-center/delete"><?= e(t('Abbrechen')) ?></a></div>
<?php endif; ?>
<?php if ($hostile !== []): ?>
    <div class="flash flash-error" role="alert"><img src="/image/ui/no.svg" alt="">
        <?= e(count($hostile) === 1 ? t('Achtung: Dein Orbital-Relais meldet einen anrückenden Angriff!') : t('Achtung: Dein Orbital-Relais meldet {n} anrückende Angriffe!', ['n' => count($hostile)])) ?>
        <a href="/game/troops"><?= e(t('Zur Truppenübersicht')) ?></a></div>
<?php endif; ?>

<div class="dashboard">
    <div class="stack">
        <?php if ($quest !== null): ?>
            <?php
            $rewardLabels = ['geld' => '₡', 'stahl' => t('kg Stahl'), 'wasser' => t('l Wasser'), 'uran' => t('kg Uran')];
            $rewardText = implode(' + ', array_map(static fn (string $r, int $a): string => fmt($a) . ' ' . $rewardLabels[$r], array_keys($quest['reward']), $quest['reward']));
            ?>
            <section class="card quest<?= $quest['done'] ? ' is-done' : '' ?>">
                <div class="quest-head">
                    <span class="quest-step"><?= e(t('Aufgabe {step}/{total}', ['step' => $quest['step'], 'total' => $quest['total']])) ?></span>
                    <strong><?= e($quest['title']) ?></strong>
                </div>
                <p><?= e($quest['text']) ?></p>
                <meter min="0" max="<?= e($quest['target']) ?>" value="<?= e($quest['current']) ?>"></meter>
                <div class="quest-foot">
                    <span class="small muted"><?= e(t('Fortschritt {current}/{target} · Belohnung: {reward}', ['current' => $quest['current'], 'target' => $quest['target'], 'reward' => $rewardText])) ?></span>
                    <?php if ($quest['done']): ?>
                        <form method="post" action="/game/quest">
                            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                            <button type="submit"><?= e(t('Belohnung abholen')) ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
        <?php if ($fullStorage !== []): ?>
            <div class="storage-alert" role="status">
                <img src="/image/ui/notice.svg" alt="">
                <p><?= e(t('Dein Lager für {resources} ist voll – weitere Förderung verpufft.', ['resources' => implode(t(' und '), array_map(static fn (string $r): string => $catalog->resources()[$r]['label'], $fullStorage))])) ?></p>
                <a class="btn btn-sm" href="<?= $cavernLevel > 0 ? '/game/buildings/kaverne' : '/game/sector-view' ?>"><?= e($cavernLevel > 0 ? t('Lagerkaverne ausbauen') : t('Lagerkaverne bauen')) ?></a>
            </div>
        <?php endif; ?>
        <?php if ((int) $user['show_tips'] === 1): ?>
            <div class="tip">
                <img src="/image/ui/tip.svg" alt="">
                <p><strong><?= e(t('Tipp:')) ?></strong>
                    <?php if ($rates['energy_percent'] < 100): ?>
                        <?= t('Deine Gebäude haben zu wenig Energie und produzieren langsamer. Baue den <a href="/game/buildings/reaktor">Kernreaktor</a> aus.') ?>
                    <?php elseif (count($sectors) === 1): ?>
                        <?= t('Klicke in der <a href="/game/sector-view">Sektoransicht</a> auf einen freien Bauplatz. Ein Kernreaktor liefert Energie, die Regolith-Schmelze Stahl.') ?>
                    <?php else: ?>
                        <?= t('Mit einem <a href="/game/buildings/relais">Orbital-Relais</a> siehst du feindliche Angriffe kommen, bevor sie eintreffen.') ?>
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>

        <section class="card" id="sektoren" aria-labelledby="sektoren-titel">
            <div class="card-header">
                <h2 id="sektoren-titel"><?= e(t('Deine Sektoren')) ?></h2>
                <a class="chip" href="/game/buildings/zentrale" title="<?= e(t('Expansionspunkte für den nächsten Sektor')) ?>"><?= e(t('EP')) ?> <?= e(fmt($expansion, 1)) ?> / <?= e(fmt($expansionCost)) ?></a>
            </div>
            <div class="sector-list">
                <?php foreach ($sectors as $s): ?>
                    <?php $active = (int) $s['id'] === (int) $sector['id']; ?>
                    <article class="sector-card<?= $active ? ' is-active' : '' ?>">
                        <div class="sector-thumb"><img src="/image/buildings/colony-hub.svg" alt=""></div>
                        <div>
                            <h3><?= e($s['name']) ?> <span class="dim small">(<?= e($s['x']) ?>|<?= e($s['y']) ?>)<?= $active ? ' · ' . e(t('aktiv')) : '' ?></span></h3>
                            <div class="chips">
                                <?= $chip((bool) $s['building_active'], t('Bau')) ?>
                                <?= $chip((bool) $s['upgrade_active'], t('Upgrade')) ?>
                                <?= $chip((bool) $s['research_active'], t('Forschung')) ?>
                                <?= $chip((bool) $s['unit_active'], t('Einheiten')) ?>
                            </div>
                        </div>
                        <div class="sector-actions">
                            <a class="btn btn-ghost btn-sm" href="/game?umbenennen=<?= (int) $s['id'] ?>#sektoren"><?= e(t('Umbenennen')) ?></a>
                            <?php if ($active): ?>
                                <a class="btn btn-sm" href="/game/sector-view"><?= e(t('Öffnen')) ?></a>
                            <?php else: ?>
                                <form method="post" action="/game/sector/switch">
                                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="sector" value="<?= (int) $s['id'] ?>">
                                    <button class="btn-sm" type="submit"><?= e(t('Wechseln')) ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <?php if ($editSector === (int) $s['id']): ?>
                            <form class="rename-form" method="post" action="/game/sector/rename">
                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="sector" value="<?= (int) $s['id'] ?>">
                                <label class="visually-hidden" for="rename-<?= (int) $s['id'] ?>"><?= e(t('Neuer Name')) ?></label>
                                <input id="rename-<?= (int) $s['id'] ?>" type="text" name="name" maxlength="25" value="<?= e($s['name']) ?>" required>
                                <button class="btn-sm" type="submit"><?= e(t('Speichern')) ?></button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card" aria-labelledby="bewegungen-titel">
            <div class="card-header">
                <h2 id="bewegungen-titel"><?= e(t('Truppenbewegungen')) ?></h2>
                <a class="small" href="/game/troops"><?= e(t('Alle anzeigen')) ?></a>
            </div>
            <?php if ($movements === []): ?>
                <p class="empty"><?= e(t('Keine laufenden Operationen.')) ?> <a href="/game/operations"><?= e(t('Operation planen')) ?></a></p>
            <?php else: ?>
                <ul class="timeline">
                    <?php foreach (array_slice($movements, 0, 6) as $m): ?>
                        <?php
                        $own = (int) $m['user_id'] === (int) $user['id'];
                        $isHostile = !$own && $m['kind'] === 'attack';
                        $units = [];
                        foreach ($m['units'] as $type => $quantity) {
                            $units[] = fmt($quantity) . ' ' . $catalog->unitLabel((string) $type);
                        }
                        ?>
                        <li<?= $isHostile ? ' class="is-hostile"' : '' ?>>
                            <span class="icon"><img src="<?= e($isHostile ? '/image/ui/no.svg' : ($icons[(string) $m['kind']] ?? '/image/ui/flag-blue.svg')) ?>" alt=""></span>
                            <div>
                                <div class="title">
                                    <?php if ($isHostile): ?><?= e(t('Feindlicher Angriff von {player}', ['player' => $m['owner_name']])) ?>
                                    <?php else: ?><?= e($kinds[(string) $m['kind']] ?? $m['kind']) ?><?= $own ? '' : ' ' . e(t('von {player}', ['player' => $m['owner_name']])) ?><?= $units !== [] && $own ? ' · ' . e(implode(', ', $units)) : '' ?><?php endif; ?>
                                </div>
                                <div class="sub"><?= e($m['origin_name'] ?? t('Raumhafen')) ?> (<?= e($m['origin_x']) ?>|<?= e($m['origin_y']) ?>) →
                                    <?= e($m['target_name'] ?? '–') ?> (<?= e($m['target_x']) ?>|<?= e($m['target_y']) ?>)</div>
                            </div>
                            <div class="eta"><span data-countdown="<?= (int) $m['arrives_at'] ?>"><?= e(duration((int) $m['arrives_at'] - $serverTime)) ?></span>
                                <small><?= e(date('H:i', (int) $m['arrives_at'])) ?></small></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <div class="stack">
        <section class="card" aria-labelledby="lage-titel">
            <div class="card-header"><h2 id="lage-titel"><?= e(t('Lage')) ?></h2><span class="chip chip-on"><?= e(t('Online')) ?></span></div>
            <div class="stat-grid">
                <div class="stat"><strong><?= e(fmt((int) $user['points'])) ?></strong><span><?= e(t('Punkte')) ?></span></div>
                <div class="stat"><strong>#<?= e($rank) ?></strong><span><?= e(t('Rang von {count}', ['count' => $playerCount])) ?></span></div>
                <div class="stat"><strong><?= e(fmt((int) $user['military_points'])) ?></strong><span><?= e(t('Militärpunkte')) ?></span></div>
                <div class="stat"><strong><?= e(fmt((int) $user['economy_points'])) ?></strong><span><?= e(t('Wirtschaftspunkte')) ?></span></div>
            </div>
            <div class="expansion">
                <div class="row"><span><?= e(t('Nächster Sektor')) ?></span><span><?= e(fmt($expansion, 1)) ?> / <?= e(fmt($expansionCost)) ?> <?= e(t('EP')) ?></span></div>
                <meter min="0" max="<?= max(1, $expansionCost) ?>" value="<?= e(min($expansion, $expansionCost)) ?>"></meter>
            </div>
            <?php if ($user['protected_until'] !== null && (int) $user['protected_until'] > $serverTime): ?>
                <p class="empty"><img src="/image/units/colonial-militia.svg" alt="" class="smiley"> <?= e(t('Anfängerschutz bis {date}', ['date' => datetime((int) $user['protected_until'])])) ?></p>
            <?php endif; ?>
        </section>

        <?php if ($forecast !== []): ?>
            <section class="card" aria-labelledby="vorhersage-titel">
                <div class="card-header"><h2 id="vorhersage-titel"><?= e(t('Wettervorhersage')) ?></h2><a class="small" href="/game/buildings/wetterstation"><?= e(t('Wetterstation')) ?></a></div>
                <?= $view->partial('game/partials/forecast', ['forecast' => $forecast]) ?>
            </section>
        <?php endif; ?>

        <section class="card" aria-labelledby="forum-titel">
            <div class="card-header"><h2 id="forum-titel"><?= e(t('Neues aus dem Forum')) ?></h2><a class="small" href="/game/forum"><?= e(t('Zum Forum')) ?></a></div>
            <?php if ($latestPosts === []): ?>
                <p class="empty"><?= e(t('Noch keine Beiträge.')) ?></p>
            <?php else: ?>
                <ul class="post-list">
                    <?php foreach ($latestPosts as $post): ?>
                        <li><a href="/game/forum/thread/<?= (int) $post['thread_id'] ?>?seite=letzte"><?= e($post['title']) ?></a>
                            <div class="sub"><?= e($post['author_name'] ?? t('Gelöschter Spieler')) ?> · <?= e(datetime((int) $post['created_at'])) ?></div></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
