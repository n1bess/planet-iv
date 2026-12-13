<?php
use MarsBattle\View\BbCode;

/** @var array<string, mixed> $player */
/** @var array<string, int> $achievements Erfolg => Zeitpunkt */
/** @var \MarsBattle\Game\Catalog $catalog */
$allAchievements = $catalog->achievements();
?>
<h1>
    <?= e($player['name']) ?>
    <img class="avatar" src="<?= $player['avatar_ext'] !== null ? '/uploads/avatars/' . (int) $player['id'] . '.png' : '/image/ui/player.svg' ?>" alt="">
</h1>
<table class="pretty">
    <?php if ($player['protected_until'] !== null && (int) $player['protected_until'] > time()): ?>
        <tr><td><?= e(t('Anfängerschutz')) ?></td><td><?= e(t('bis {date}', ['date' => datetime((int) $player['protected_until'])])) ?></td></tr>
    <?php endif; ?>
    <tr><td><?= e(t('Platz')) ?></td><td><?= e($player['rank']) ?> (<?= e(t('{points} Punkte', ['points' => (int) $player['points']])) ?>)</td></tr>
    <tr><td><?= e(t('Militär-/Wirtschaftspunkte')) ?></td><td><?= e(fmt((int) $player['military_points'])) ?> / <?= e(fmt((int) $player['economy_points'])) ?></td></tr>
    <tr><td><?= e(t('Allianz')) ?></td><td>
        <?php if ($player['alliance_tag'] !== null): ?>
            <a class="link" href="/alliance/<?= e(rawurlencode((string) $player['alliance_tag'])) ?>">[<?= e($player['alliance_tag']) ?>] <?= e($player['alliance_name']) ?></a>
            <?php if ($player['alliance_rank'] !== ''): ?>(<?= e($player['alliance_rank']) ?>)<?php endif; ?>
        <?php else: ?>–<?php endif; ?>
    </td></tr>
    <tr><td><?= e(t('Dabei seit')) ?></td><td><?= e(date_only((int) $player['created_at'])) ?></td></tr>
    <tr><td><?= e(t('Sektoren')) ?></td><td>
        <?php foreach ($player['sectors'] as $s): ?>
            <?= e($s['name']) ?> (<?= e($s['x']) ?>|<?= e($s['y']) ?>)<br>
        <?php endforeach; ?>
    </td></tr>
    <tr><td><?= e(t('Erfolge')) ?></td><td class="badge-row">
        <?php foreach ($achievements as $key => $at): ?>
            <?php if (!isset($allAchievements[$key])) { continue; } $a = $allAchievements[$key]; ?>
            <img class="achievement-badge small" src="<?= e($a['image']) ?>" alt="<?= e($a['label']) ?>" title="<?= e($a['label'] . ' – ' . $a['description'] . ' (' . date_only($at) . ')') ?>">
        <?php endforeach; ?>
        <?= $achievements === [] ? '–' : '' ?>
    </td></tr>
    <tr><td><?= e(t('Profil')) ?></td><td><?= BbCode::render((string) ($player['profile_text'] ?? '')) ?: '<span class="muted">' . e(t('Kein Profiltext.')) . '</span>' ?></td></tr>
</table>
<p><a class="link" href="/game/messages/new?an=<?= e(rawurlencode((string) $player['name'])) ?>"><?= e(t('Nachricht schreiben')) ?></a></p>
