<?php
/** @var list<array<string, mixed>> $movements */
/** @var array<string, mixed> $user */
/** @var string $csrf */
/** @var \MarsBattle\Game\Catalog $catalog */
$kinds = ['transport' => t('Transport'), 'station' => t('Stationierung'), 'attack' => t('Angriff'), 'scout' => t('Aufklärung'), 'return' => t('Rückkehr'), 'delivery' => t('Raumhafen-Lieferung')];
?>
<table class="row">
    <tr class="tbl-head"><th><?= e(t('Auftrag')) ?></th><th><?= e(t('Von')) ?></th><th><?= e(t('Nach')) ?></th><th><?= e(t('Einheiten / Ladung')) ?></th><th><?= e(t('Ankunft')) ?></th><th></th></tr>
    <?php foreach ($movements as $m): ?>
        <?php
        $own = (int) $m['user_id'] === (int) $user['id'];
        $hostile = !$own && $m['kind'] === 'attack';
        ?>
        <tr<?= $hostile ? ' class="flash-error"' : '' ?>>
            <td>
                <?php if ($hostile): ?><strong><?= e(t('Feindlicher Angriff')) ?></strong> <?= e(t('von {player}', ['player' => $m['owner_name']])) ?>
                <?php else: ?><?= e($kinds[(string) $m['kind']] ?? $m['kind']) ?><?= $own ? '' : ' ' . e(t('von {player}', ['player' => $m['owner_name']])) ?><?php endif; ?>
            </td>
            <td><?= e($m['origin_name'] ?? t('Raumhafen')) ?> (<?= e($m['origin_x']) ?>|<?= e($m['origin_y']) ?>)</td>
            <td><?= e($m['target_name'] ?? '–') ?> (<?= e($m['target_x']) ?>|<?= e($m['target_y']) ?>)</td>
            <td class="small">
                <?php if ($hostile && ($m['assessment'] ?? null) !== null): ?>
                    <?php $assessment = ['schwaecher' => [t('deutlich schwächer als deine Verteidigung'), 'chip-on'], 'ebenbuertig' => [t('etwa so stark wie deine Verteidigung'), 'chip-accent'], 'ueberlegen' => [t('deiner Verteidigung überlegen'), 'chip-danger']][$m['assessment']]; ?>
                    <span class="chip <?= $assessment[1] ?>"><?= e(t('Einschätzung: {text}', ['text' => $assessment[0]])) ?></span><br>
                <?php endif; ?>
                <?php if ($hostile && !($m['show_units'] ?? false)): ?>
                    <span class="muted"><?= e(($m['assessment'] ?? null) === null ? t('vom Orbital-Relais erfasst – Stärke unbekannt') : t('Truppenaufstellung ab Relais-Stufe {level}', ['level' => $catalog->relayLevel('units')])) ?></span>
                <?php else: ?>
                    <?php foreach ($m['units'] as $type => $quantity): ?>
                        <?= e(fmt($quantity)) ?> <?= e($catalog->unitLabel((string) $type)) ?><br>
                    <?php endforeach; ?>
                    <?php foreach (['stahl' => t('kg Stahl'), 'wasser' => t('l Wasser'), 'uran' => t('kg Uran')] as $r => $label): ?>
                        <?php if ((float) $m[$r] > 0): ?><?= e(fmt((float) $m[$r])) ?> <?= e($label) ?><br><?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </td>
            <td><?= e(datetime((int) $m['arrives_at'])) ?><br><span class="small" data-countdown="<?= (int) $m['arrives_at'] ?>"></span></td>
            <td>
                <?php if ($own && in_array($m['kind'], ['transport', 'station', 'attack'], true)): ?>
                    <form method="post" action="/game/operations/<?= (int) $m['id'] ?>/recall" data-confirm="<?= e(t('Einheiten wirklich zurückrufen?')) ?>">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <button type="submit" class="link-button"><?= e(t('Zurückrufen')) ?></button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
