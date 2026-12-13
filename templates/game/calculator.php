<?php
/** @var list<string> $attackTypes */
/** @var list<string> $defenseTypes */
/** @var array<string, int> $attackers */
/** @var array<string, int> $defenders */
/** @var int $weapons */
/** @var int $armour */
/** @var int $maxLevel */
/** @var int $plunderPercent */
/** @var array{attack: float, defense: float, winner: string, attacker_loss: float, defender_loss: float, attacker_survivors: array<string, int>, defender_survivors: array<string, int>, captured: bool, loot_capacity: int}|null $result */
/** @var \MarsBattle\Game\Catalog $catalog */
$side = static function (string $prefix, array $types, array $values) use ($catalog): string {
    $html = '';
    foreach ($types as $type) {
        $unit = $catalog->unit($type);
        $html .= sprintf(
            '<tr><td><img class="unit-icon" src="%s" alt=""></td><td>%s<br><span class="small muted">%s</span></td><td><input type="number" class="short" name="%s%s" min="0" max="1000000" value="%d" aria-label="%s"></td></tr>',
            e($unit['image']),
            e($unit['label']),
            e($prefix === 'a_' ? t('Angriff {n}', ['n' => $unit['attack']]) : t('Verteidigung {n}', ['n' => $unit['defense']]))
                . ($prefix === 'a_' && $unit['cargo'] > 0 ? ' · ' . e(t('Laderaum {amount}', ['amount' => fmt($unit['cargo'])])) : '')
                . ($unit['single_use'] ? ' · ' . e(t('einmalig')) : ''),
            $prefix,
            e($type),
            $values[$type] ?? 0,
            e($unit['label']),
        );
    }

    return $html;
};
$losses = static function (array $before, array $after) use ($catalog): string {
    $rows = '';
    foreach ($before as $type => $quantity) {
        if ($quantity <= 0) {
            continue;
        }
        $rows .= sprintf(
            '<tr><td>%s</td><td class="right">%s</td><td class="right">%s</td><td class="right warn">−%s</td></tr>',
            e($catalog->unitLabel($type)),
            e(fmt($quantity)),
            e(fmt($after[$type] ?? 0)),
            e(fmt($quantity - ($after[$type] ?? 0))),
        );
    }

    return $rows === '' ? '<tr><td colspan="4" class="muted">' . e(t('keine')) . '</td></tr>' : $rows;
};
?>
<h1 class="page-title"><?= e(t('Kampfrechner')) ?></h1>
<p><?= e(t('Probiere aus, wie ein Kampf ausgehen würde – mit denselben Regeln wie ein echter Angriff. Es werden keine Truppen bewegt.')) ?></p>
<p class="small">
    <a class="chip" href="/game/calculator"><?= e(t('Eigene Angriffstruppen laden')) ?></a>
    <a class="chip" href="/game/calculator?eigene=verteidigung"><?= e(t('Eigene Verteidigung testen')) ?></a>
</p>

<?php if ($result !== null): ?>
    <?php $attackerWins = $result['winner'] === 'angreifer'; ?>
    <div class="box calc-result <?= $attackerWins ? 'is-win' : 'is-loss' ?>">
        <strong class="calc-verdict"><?= e($attackerWins ? t('Der Angreifer gewinnt.') : t('Der Verteidiger hält stand.')) ?></strong>
        <div class="calc-strengths">
            <span><?= e(t('Angriffsstärke')) ?> <strong><?= e(fmt($result['attack'])) ?></strong></span>
            <span>⚔</span>
            <span><?= e(t('Verteidigungsstärke')) ?> <strong><?= e(fmt($result['defense'])) ?></strong></span>
        </div>
        <p class="small">
            <?= e(t('Verluste Angreifer: {percent} %', ['percent' => fmt($result['attacker_loss'] * 100, 1)])) ?> ·
            <?= e(t('Verluste Verteidiger: {percent} %', ['percent' => fmt($result['defender_loss'] * 100, 1)])) ?>
        </p>
        <?php if ($attackerWins): ?>
            <p class="small"><?= e($result['captured'] ? t('Ein Enterkommando überlebt – der Sektor würde übernommen.') : t('Ohne überlebendes Enterkommando wird der Sektor nicht übernommen, sondern geplündert.')) ?></p>
            <?php if (!$result['captured']): ?>
                <p class="small"><?= e($result['loot_capacity'] > 0
                    ? t('Beute: Die Überlebenden können bis zu {amount} Einheiten Stahl, Wasser und Uran mitnehmen – höchstens {percent} % des Lagers.', ['amount' => fmt($result['loot_capacity']), 'percent' => $plunderPercent])
                    : t('Beute: Die Überlebenden haben keinen Laderaum. Nimm Staubläufer oder Transporter mit, um zu plündern.')) ?></p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="calc-tables">
        <div>
            <h3><?= e(t('Angreifer')) ?></h3>
            <table class="list small">
                <tr class="tbl-head"><th><?= e(t('Einheit')) ?></th><th><?= e(t('vorher')) ?></th><th><?= e(t('nachher')) ?></th><th><?= e(t('Verlust')) ?></th></tr>
                <?= $losses($attackers, $result['attacker_survivors']) ?>
            </table>
        </div>
        <div>
            <h3><?= e(t('Verteidiger')) ?></h3>
            <table class="list small">
                <tr class="tbl-head"><th><?= e(t('Einheit')) ?></th><th><?= e(t('vorher')) ?></th><th><?= e(t('nachher')) ?></th><th><?= e(t('Verlust')) ?></th></tr>
                <?= $losses($defenders, $result['defender_survivors']) ?>
            </table>
        </div>
    </div>
<?php endif; ?>

<form method="get" action="/game/calculator">
    <input type="hidden" name="rechnen" value="1">
    <div class="columns calc-sides">
        <div class="wide">
            <h2 class="section"><?= e(t('Angreifer')) ?></h2>
            <label class="small"><?= e(t('Waffentechnik-Stufe')) ?> <input type="number" class="tiny" name="waffen" min="0" max="<?= $maxLevel ?>" value="<?= $weapons ?>"></label>
            <table class="list"><?= $side('a_', $attackTypes, $attackers) ?></table>
        </div>
        <div class="wide">
            <h2 class="section"><?= e(t('Verteidiger')) ?></h2>
            <label class="small"><?= e(t('Verbundpanzerung-Stufe')) ?> <input type="number" class="tiny" name="panzer" min="0" max="<?= $maxLevel ?>" value="<?= $armour ?>"></label>
            <table class="list"><?= $side('d_', $defenseTypes, $defenders) ?></table>
        </div>
    </div>
    <p class="center"><button type="submit"><?= e(t('Berechnen')) ?></button></p>
</form>
<p class="small muted"><?= e(t('Die Forschung des Gegners kennst du meist nicht – rechne im Zweifel mit einer höheren Stufe. Eine Aufklärung oder ein Hackangriff verrät die stationierten Einheiten.')) ?></p>
