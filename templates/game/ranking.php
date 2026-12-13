<?php
/** @var bool $alliances */
/** @var array{rows: list<array<string, mixed>>, pages: int, page: int} $ranking */
/** @var array<string, mixed> $user */
/** @var string $sort */
$offset = ($ranking['page'] - 1) * \MarsBattle\Game\WorldService::RANKING_PAGE_SIZE;
$sortUrl = static fn (string $key): string => $key === 'punkte' ? '/game/ranking' : '/game/ranking?sortierung=' . $key;
$sortHead = static fn (string $key, string $label): string => $key === $sort
    ? '<th>' . e($label) . ' ▾</th>'
    : '<th><a class="link" href="' . e($sortUrl($key)) . '" title="' . e(t('Danach sortieren')) . '">' . e($label) . '</a></th>';
?>
<div class="tabs">
    <a class="link <?= $alliances ? '' : 'active' ?>" href="/game/ranking"><?= e(t('Spieler')) ?></a>
    <a class="link <?= $alliances ? 'active' : '' ?>" href="/game/ranking/alliances"><?= e(t('Allianzen')) ?></a>
</div>
<table class="row">
    <?php if ($alliances): ?>
        <tr class="tbl-head"><th><?= e(t('Platz')) ?></th><th><?= e(t('Tag')) ?></th><th><?= e(t('Name')) ?></th><th><?= e(t('Mitglieder')) ?></th><th><?= e(t('Punkte')) ?></th></tr>
        <?php foreach ($ranking['rows'] as $i => $row): ?>
            <tr>
                <td><?= $offset + $i + 1 ?></td>
                <td><a class="link" href="/alliance/<?= e(rawurlencode((string) $row['tag'])) ?>"><?= e($row['tag']) ?></a></td>
                <td><?= e($row['name']) ?></td>
                <td><?= e($row['members']) ?></td>
                <td><?= e(fmt((int) $row['points'])) ?></td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr class="tbl-head"><th><?= e(t('Platz')) ?></th><th><?= e(t('Spieler')) ?></th><th><?= e(t('Allianz')) ?></th><th><?= e(t('Sektoren')) ?></th><?= $sortHead('militaer', t('Militär')) ?><?= $sortHead('wirtschaft', t('Wirtschaft')) ?><?= $sortHead('punkte', t('Punkte')) ?></tr>
        <?php foreach ($ranking['rows'] as $i => $row): ?>
            <tr>
                <td><?= $offset + $i + 1 ?></td>
                <td><a class="link" href="/player/<?= e(rawurlencode((string) $row['name'])) ?>"><?= (int) $row['id'] === (int) $user['id'] ? '<strong>' . e($row['name']) . '</strong>' : e($row['name']) ?></a></td>
                <td><?php if ($row['alliance_tag'] !== null): ?><a class="link" href="/alliance/<?= e(rawurlencode((string) $row['alliance_tag'])) ?>"><?= e($row['alliance_tag']) ?></a><?php endif; ?></td>
                <td><?= e($row['sectors']) ?></td>
                <td><?= e(fmt((int) $row['military_points'])) ?></td>
                <td><?= e(fmt((int) $row['economy_points'])) ?></td>
                <td><?= e(fmt((int) $row['points'])) ?></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</table>
<?= $view->partial('partials/pagination', ['page' => $ranking['page'], 'pages' => $ranking['pages'], 'url' => $alliances ? '/game/ranking/alliances' : $sortUrl($sort)]) ?>
<?php if (!$alliances): ?>
    <p class="small muted"><?= e(t('Wirtschaftspunkte zählen alle Gebäude und Forschungen, Militärpunkte alle Einheiten und Anlagen – jeweils Kosten ÷ 100. Verluste und verlorene Sektoren senken die Punkte wieder.')) ?></p>
<?php endif; ?>
