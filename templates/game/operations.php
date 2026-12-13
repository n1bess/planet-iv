<?php
/** @var string $csrf */
/** @var array<string, int> $sectorUnits */
/** @var array{distance: float, duration: int, fuel: int, capacity: int, attack: float, target: array<string, mixed>}|null $plan */
/** @var array{x: int, y: int, kind: string, units: array<string, int>, cargo: array<string, int>} $input */
/** @var array{key: string, label: string, icon: string, travel_modifier: int} $weather */
/** @var \MarsBattle\Game\Catalog $catalog */
/** @var array<string, mixed>|null $target von der Karte gewähltes Ziel */
$target ??= null;
$mobile = array_values(array_filter($catalog->mobileUnitTypes(), static fn (string $t): bool => ($sectorUnits[$t] ?? 0) > 0));
$kinds = \MarsBattle\Game\MovementService::KINDS;
$selected = array_key_exists($input['kind'], $kinds) ? $input['kind'] : 'transport';
?>
<h1 class="page-title"><?= e(t('Operationen')) ?></h1>

<?php if ($plan === null && $target !== null): ?>
    <div class="box target-box">
        <img src="/image/buildings/colony-hub.svg" alt="" class="avatar">
        <div><strong><?= e(t('Ziel: {sector} ({x}|{y}) von {player}', ['sector' => $target['name'], 'x' => (string) (int) $target['x'], 'y' => (string) (int) $target['y'], 'player' => $target['owner_name']])) ?></strong><br>
            <a class="link small" href="/game/map?x=<?= (int) $target['x'] ?>&amp;y=<?= (int) $target['y'] ?>"><?= e(t('Zurück zur Karte')) ?></a></div>
    </div>
<?php endif; ?>

<?php if ($plan === null): ?>
    <p><?= t('Mit Regolith-Crawlern, Solar-Rovern und Skyhoppern kannst du Rohstoffe zu jedem Sektor transportieren. Einheiten lassen sich in eigenen Sektoren stationieren, mit Rotordrohnen zur <strong>Aufklärung</strong> schicken oder für einen <strong>Angriff</strong> auf fremde Sektoren einsetzen – überlebt ein Enterkommando den Sieg, übernimmst du den Sektor. Treibstoff ist Wasser; im Staubsturm starten keine Flugeinheiten.') ?>
        <a class="link" href="/game/wiki/operations"><?= e(t('Mehr im Wiki')) ?></a></p>
    <?php if ($mobile === []): ?>
        <div class="flash flash-info"><?= e(t('In diesem Sektor sind keine beweglichen Einheiten stationiert.')) ?></div>
    <?php else: ?>
        <form method="post" action="/game/operations/plan">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <table class="form">
                <tr><td><?= e(t('Ziel')) ?></td><td>X <input type="number" class="tiny" name="x" min="1" max="50" value="<?= $input['x'] ?: '' ?>" required>
                    Y <input type="number" class="tiny" name="y" min="1" max="50" value="<?= $input['y'] ?: '' ?>" required></td></tr>
                <tr><td><?= e(t('Auftrag')) ?></td><td>
                    <?php foreach ($kinds as $kind => $label): ?>
                        <label><input type="radio" name="kind" value="<?= e($kind) ?>" <?= $kind === $selected ? 'checked' : '' ?>> <?= e(t($label)) ?></label>
                    <?php endforeach; ?>
                </td></tr>
                <?php foreach ($mobile as $type): ?>
                    <?php $unit = $catalog->unit($type); ?>
                    <tr><td><?= e($unit['label']) ?> <span class="small muted">(<?= e(t('A {attack} / V {defense}', ['attack' => $unit['attack'], 'defense' => $unit['defense']])) ?><?= $unit['cargo'] > 0 ? ' · ' . e(t('Laderaum {amount}', ['amount' => $unit['cargo']])) : '' ?>)</span></td>
                        <td><input type="number" class="short" name="unit_<?= e($type) ?>" min="0" max="<?= (int) $sectorUnits[$type] ?>" value="0"> / <?= e(fmt($sectorUnits[$type])) ?></td></tr>
                <?php endforeach; ?>
                <tr><td></td><td><button type="submit"><?= e(t('Weiter')) ?></button></td></tr>
            </table>
        </form>
    <?php endif; ?>
<?php else: ?>
    <div class="box">
        <strong><?= e(t('Bestätigung: {kind}', ['kind' => t($kinds[$input['kind']] ?? $input['kind'])])) ?></strong><br>
        <?= e(t('Ziel: {sector} ({x}|{y}) von {player}', ['sector' => $plan['target']['name'], 'x' => (string) $input['x'], 'y' => (string) $input['y'], 'player' => $plan['target']['owner_name']])) ?><br>
        <?= e(t('Entfernung: {distance} Felder · Reisezeit: {time}', ['distance' => fmt($plan['distance'], 1), 'time' => duration($plan['duration'])])) ?>
        <?= e(t('(Wetter: {weather}, Reisezeit +{percent} %)', ['weather' => $weather['label'], 'percent' => $weather['travel_modifier']])) ?><br>
        <?= e(t('Treibstoff: {amount} l Wasser', ['amount' => $plan['fuel']])) ?>
        <?php if ($input['kind'] === 'transport'): ?> · <?= e(t('Ladekapazität: {amount}', ['amount' => $plan['capacity']])) ?><?php endif; ?>
        <?php if ($input['kind'] === 'attack'): ?> · <?= e(t('Laderaum für Beute: {amount}', ['amount' => fmt($plan['capacity'])])) ?><?php endif; ?>
        <?php if ($input['kind'] === 'attack'): ?>
            <br><?= e(t('Angriffsstärke:')) ?> <strong><?= e(fmt($plan['attack'])) ?></strong>
            <span class="small muted">– <?= e(t('die Verteidigung des Ziels ist unbekannt. Eine Aufklärung mit Rotordrohnen oder ein Hack im Datenkern verrät die stationierten Einheiten.')) ?></span>
            <?php if (($input['units']['enterkommando'] ?? 0) <= 0): ?>
                <br><span class="warn"><?= e(t('Ohne Enterkommando kann der Sektor nicht übernommen werden – bei einem Sieg wird er aber geplündert.')) ?></span>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php if ($input['kind'] === 'attack'): ?>
        <p class="small"><a class="link" href="/game/calculator?<?= e(http_build_query(array_combine(array_map(static fn (string $t): string => 'a_' . $t, array_keys($input['units'])), array_values($input['units'])))) ?>"><?= e(t('Im Kampfrechner durchspielen')) ?></a></p>
    <?php endif; ?>
    <form method="post" action="/game/operations"<?= $input['kind'] === 'attack' ? ' data-confirm="' . e(t('Angriff wirklich starten?')) . '"' : '' ?>>
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="x" value="<?= (int) $input['x'] ?>">
        <input type="hidden" name="y" value="<?= (int) $input['y'] ?>">
        <input type="hidden" name="kind" value="<?= e($input['kind']) ?>">
        <?php foreach ($input['units'] as $type => $quantity): ?>
            <input type="hidden" name="unit_<?= e($type) ?>" value="<?= (int) $quantity ?>">
        <?php endforeach; ?>
        <table class="form">
            <?php foreach ($input['units'] as $type => $quantity): ?>
                <tr><td><?= e($catalog->unitLabel((string) $type)) ?></td><td><?= e(fmt($quantity)) ?></td></tr>
            <?php endforeach; ?>
            <?php if ($input['kind'] === 'transport'): ?>
                <?php foreach (['stahl' => t('Stahl (kg)'), 'wasser' => t('Wasser (l)'), 'uran' => t('Uran (kg)')] as $resource => $label): ?>
                    <tr><td><?= e($label) ?></td><td><input type="number" name="<?= $resource ?>" min="0" value="<?= (int) ($input['cargo'][$resource] ?? 0) ?>"></td></tr>
                <?php endforeach; ?>
            <?php endif; ?>
            <tr><td></td><td><button type="submit"><?= e($input['kind'] === 'attack' ? t('Angriff starten') : t('Operation starten')) ?></button>
                <a class="link" href="/game/operations"><?= e(t('Abbrechen')) ?></a></td></tr>
        </table>
    </form>
<?php endif; ?>
