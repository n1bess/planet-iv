<?php
/** @var string $csrf */
/** @var string $tab */
/** @var list<array<string, mixed>> $investments */
/** @var list<array<string, mixed>> $hackReports */
/** @var int $serverTime */
/** @var \MarsBattle\Game\Catalog $catalog */
/** @var list<array<string, mixed>> $userSectors */
/** @var array<string, mixed> $sector */
$tab = in_array($tab, ['anlagen', 'ueberweisung', 'hacken'], true) ? $tab : 'anlagen';
$hackKinds = ['gebaeude' => t('Gebäude'), 'lager' => t('Lager'), 'einheiten' => t('Einheiten')];
?>
<div class="tabs">
    <a class="link <?= $tab === 'anlagen' ? 'active' : '' ?>" href="?tab=anlagen"><?= e(t('Credit-Anlagen')) ?></a>
    <a class="link <?= $tab === 'ueberweisung' ? 'active' : '' ?>" href="?tab=ueberweisung"><?= e(t('Überweisung')) ?></a>
    <a class="link <?= $tab === 'hacken' ? 'active' : '' ?>" href="?tab=hacken"><?= e(t('Hacken')) ?></a>
</div>

<?php if ($tab === 'anlagen'): ?>
    <h2 class="section"><?= e(t('Credits anlegen')) ?></h2>
    <form method="post" action="/game/finance/investment">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <table class="form">
            <tr><td><?= e(t('Kapital')) ?></td><td><input type="number" name="capital" min="1" required> ₡</td></tr>
            <tr><td><?= e(t('Anlageform')) ?></td><td>
                <?php foreach ($catalog->investmentOptions() as $id => $option): ?>
                    <label><input type="radio" name="option" value="<?= (int) $id ?>" <?= $id === 1 ? 'checked' : '' ?>>
                        <?= e(t('{days} Tag(e), {rate} % Zinsen pro Tag', ['days' => $option['days'], 'rate' => $option['rate']])) ?></label><br>
                <?php endforeach; ?>
            </td></tr>
            <tr><td></td><td><button type="submit"><?= e(t('Anlegen')) ?></button></td></tr>
        </table>
    </form>
    <h2 class="section"><?= e(t('Laufende Anlagen')) ?></h2>
    <?php if ($investments === []): ?>
        <p class="muted"><?= e(t('Keine Credit-Anlagen.')) ?></p>
    <?php else: ?>
        <table class="row">
            <tr class="tbl-head"><th><?= e(t('Kapital')) ?></th><th><?= e(t('Zinssatz')) ?></th><th><?= e(t('Auszahlung')) ?></th><th><?= e(t('Fällig')) ?></th><th></th></tr>
            <?php foreach ($investments as $investment): ?>
                <tr>
                    <td><?= e(fmt((int) $investment['capital'])) ?> ₡</td>
                    <td><?= e(t('{rate} % × {days} Tage', ['rate' => $investment['rate'], 'days' => $investment['days']])) ?></td>
                    <td><?= e(fmt((int) $investment['payout'])) ?> ₡</td>
                    <td><?= e(datetime((int) $investment['matures_at'])) ?></td>
                    <td>
                        <?php if ((int) $investment['matures_at'] <= $serverTime): ?>
                            <form method="post" action="/game/finance/investment/<?= (int) $investment['id'] ?>/payout">
                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                <button type="submit"><?= e(t('Auszahlen')) ?></button>
                            </form>
                        <?php else: ?>
                            <span class="small" data-countdown="<?= (int) $investment['matures_at'] ?>"></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

<?php elseif ($tab === 'ueberweisung'): ?>
    <h2 class="section"><?= e(t('Credits überweisen')) ?></h2>
    <form method="post" action="/game/finance/transfer">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <table class="form">
            <tr><td><?= e(t('Ziel')) ?></td><td>
                <select name="target">
                    <?php foreach ($userSectors as $own): ?>
                        <?php if ((int) $own['id'] !== (int) $sector['id']): ?>
                            <option value="sektor:<?= (int) $own['id'] ?>"><?= e(t('Eigener Sektor: {name}', ['name' => $own['name']])) ?> (<?= (int) $own['x'] ?>|<?= (int) $own['y'] ?>)</option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <option value="spieler"><?= e(t('Anderer Spieler (Startsektor)')) ?></option>
                    <option value="koordinaten"><?= e(t('Sektor nach Koordinaten')) ?></option>
                </select>
            </td></tr>
            <tr><td><?= e(t('Spieler')) ?></td><td><img src="/image/ui/player.svg" alt=""> <input type="text" name="recipient" maxlength="20" placeholder="<?= e(t('nur bei „Anderer Spieler“')) ?>"></td></tr>
            <tr><td><?= e(t('Koordinaten')) ?></td><td>X <input type="number" class="tiny" name="x" min="1" max="50"> Y <input type="number" class="tiny" name="y" min="1" max="50">
                <span class="small muted"><?= e(t('nur bei „Sektor nach Koordinaten“')) ?></span></td></tr>
            <tr><td><?= e(t('Betrag')) ?></td><td><input type="number" name="amount" min="1" required> ₡</td></tr>
            <tr><td></td><td><button type="submit"><?= e(t('Überweisen')) ?></button></td></tr>
        </table>
    </form>
    <p class="small muted"><?= t('Credits werden sofort gutgeschrieben – an deine eigenen Sektoren (z. B. um einen neuen Sektor zu versorgen), an den Startsektor eines Mitspielers oder an einen bestimmten Sektor. Fremde Empfänger erhalten einen Bericht. Stahl, Wasser und Uran verschickst du per <a class="link" href="/game/operations">Transport</a>.') ?></p>

<?php else: ?>
    <h2 class="section"><?= e(t('Hackangriff')) ?></h2>
    <form method="post" action="/game/finance/hack" data-confirm="<?= e(t('Hackangriff für {cost} ₡ starten?', ['cost' => $catalog->financeInt('hack_cost')])) ?>">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <table class="form">
            <tr><td><?= e(t('Ziel')) ?></td><td>X <input type="number" class="tiny" name="x" min="1" max="50" required> Y <input type="number" class="tiny" name="y" min="1" max="50" required></td></tr>
            <tr><td><?= e(t('Informationen')) ?></td><td>
                <label><input type="radio" name="kind" value="gebaeude" checked> <?= e(t('Gebäude')) ?></label>
                <label><input type="radio" name="kind" value="lager"> <?= e(t('Lager')) ?></label>
                <label><input type="radio" name="kind" value="einheiten"> <?= e(t('Einheiten')) ?></label>
            </td></tr>
            <tr><td></td><td><button type="submit"><?= e(t('Hacken')) ?></button></td></tr>
            <tr><td colspan="2" class="small muted">* <?= e(t('Kosten pro Hack: {cost} ₡. Je höher der Datenkern, desto besser die Erfolgschance. Jeder Tunnelspäher im Sektor gibt +2 (max. +20).', ['cost' => $catalog->financeInt('hack_cost')])) ?></td></tr>
        </table>
    </form>
    <h2 class="section"><?= e(t('Hackberichte')) ?></h2>
    <?php if ($hackReports === []): ?>
        <p class="muted"><?= e(t('Noch keine erfolgreichen Hacks.')) ?></p>
    <?php else: ?>
        <table class="row">
            <tr class="tbl-head"><th><?= e(t('Nr.')) ?></th><th><?= e(t('Opfer')) ?></th><th><?= e(t('Koordinaten')) ?></th><th><?= e(t('Art')) ?></th><th><?= e(t('Datum')) ?></th></tr>
            <?php foreach ($hackReports as $report): ?>
                <tr>
                    <td><a class="link" href="/game/hack-report/<?= (int) $report['id'] ?>"><?= (int) $report['id'] ?></a></td>
                    <td><?= e($report['victim_name'] ?? t('Gelöschter Spieler')) ?></td>
                    <td><a class="link" href="/game/map?x=<?= (int) $report['x'] ?>&amp;y=<?= (int) $report['y'] ?>">(<?= (int) $report['x'] ?>|<?= (int) $report['y'] ?>)</a></td>
                    <td><?= e($hackKinds[(string) $report['kind']] ?? ucfirst((string) $report['kind'])) ?></td>
                    <td><?= e(datetime((int) $report['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
<?php endif; ?>
