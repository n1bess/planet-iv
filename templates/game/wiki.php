<?php
/** @var string $page */
/** @var \MarsBattle\Game\Catalog $catalog */
$c = $catalog;
$protectionHours = fmt($c->combatFloat('newbie_protection_hours'));
?>
<div class="columns">
    <div class="narrow box">
        <strong><?= e(t('Wiki')) ?></strong><br>
        <a class="link" href="/game/wiki/interface"><?= e(t('Seitenaufbau')) ?></a><br>
        <a class="link" href="/game/wiki/resources"><?= e(t('Rohstoffe')) ?></a><br>
        <a class="link" href="/game/wiki/buildings"><?= e(t('Gebäude')) ?></a><br>
        <a class="link" href="/game/wiki/units"><?= e(t('Einheiten')) ?></a><br>
        <a class="link" href="/game/wiki/research"><?= e(t('Forschung')) ?></a><br>
        <a class="link" href="/game/wiki/weather"><?= e(t('Wetter')) ?></a><br>
        <a class="link" href="/game/wiki/operations"><?= e(t('Operationen')) ?></a><br>
        <a class="link" href="/game/wiki/contracts"><?= e(t('Verträge')) ?></a><br>
        <a class="link" href="/game/wiki/achievements"><?= e(t('Erfolge')) ?></a><br>
        <a class="link" href="/game/wiki/faq"><?= e(t('FAQ')) ?></a>
    </div>
    <div class="wide">
<?php if ($page === '' || $page === 'seitenaufbau'): ?>
        <h2 class="section"><?= e(t('Seitenaufbau')) ?></h2>
        <p><?= t('Oben siehst du die <strong>Kopfzeile</strong> mit Serverzeit, aktivem Sektor, den Rohstoffen des aktiven Sektors (inklusive Produktion pro Stunde und Lagergrenze), dem Wetter und deinen Punkten. Links findest du die <strong>Spielnavigation</strong>, rechts <strong>Kommunikation, Allianz und Partner</strong>.') ?></p>
        <p><?= e(t('Jeder Sektor wirtschaftet für sich: Rohstoffe werden im Sektor produziert und auch dort ausgegeben. Den aktiven Sektor wechselst du auf der Startseite.')) ?></p>
        <p><?= e(t('Oben rechts wählst du die Sprache (DE/EN). Sie wird in deinem Account gespeichert; Berichte und E-Mails erhältst du ebenfalls in dieser Sprache.')) ?></p>

<?php elseif ($page === 'rohstoffe'): ?>
        <h2 class="section"><?= e(t('Rohstoffe')) ?></h2>
        <table class="list">
            <tr><td><strong><?= e(t('Credits')) ?></strong></td><td><?= e(t('Erwirtschaftet von der Kolonie-Zentrale. Unbegrenzt lagerbar.')) ?></td></tr>
            <tr><td><strong><?= e(t('Stahl')) ?></strong></td><td><?= e(t('Gewonnen von der Regolith-Schmelze aus den Stahlvorkommen des Sektors.')) ?></td></tr>
            <tr><td><strong><?= e(t('Wasser')) ?></strong></td><td><?= e(t('Gefördert vom Eisbohrer. Dient auch als Treibstoff für Operationen.')) ?></td></tr>
            <tr><td><strong><?= e(t('Uran')) ?></strong></td><td><?= e(t('Abgebaut vom Uranschacht.')) ?></td></tr>
            <tr><td><strong><?= e(t('Energie')) ?></strong></td><td><?= e(t('Erzeugt vom Kernreaktor. Liegt der Verbrauch über der Erzeugung, sinkt die Förderung von Stahl, Wasser und Uran anteilig. Credits fließen immer.')) ?></td></tr>
        </table>
        <p><?= e(t('Stahl, Wasser und Uran können nur bis zur Lagerkapazität der Lagerkaverne gelagert werden.')) ?></p>
        <h3><?= e(t('Vorkommen')) ?></h3>
        <p><?= t('Jeder Sektor hat begrenzte Vorkommen an Stahl, Wasser und Uran. Regolith für Stahl gibt es reichlich, Wassereis mittel und Uran nur wenig. Wie groß die Vorkommen sind, hängt vom <strong>Gelände</strong> am Standort ab – wähle die Koordinaten für eine Neugründung also mit Bedacht. Ist ein Vorkommen erschöpft, fördern die Anlagen mit <strong>{percent} %</strong> weiter (minderwertiges Erz). Die Ressourcenkarte oben warnt dich, wenn ein Vorkommen in weniger als drei Tagen aufgebraucht ist.', ['percent' => $c->residualMiningFactor() * 100]) ?></p>
        <?php $terrainNames = ['ebene' => t('Ebene'), 'duenen' => t('Dünenfeld'), 'krater' => t('Krater'), 'gebirge' => t('Gebirge'), 'vulkan' => t('Vulkan (Tharsis)'), 'canyon' => t('Canyon (Valles Marineris)'), 'polar' => t('Polkappe')]; ?>
        <table class="row responsive">
            <tr class="tbl-head"><th><?= e(t('Gelände')) ?></th><th><?= e(t('Stahl')) ?></th><th><?= e(t('Wasser')) ?></th><th><?= e(t('Uran')) ?></th></tr>
            <?php foreach ($c->terrainDepositFactors() as $terrain => $f): ?>
                <tr><td class="cell-title"><img class="smiley" src="/image/map/<?= e(\MarsBattle\Game\Catalog::imageName('terrain', $terrain)) ?>.svg" alt=""> <?= e($terrainNames[$terrain] ?? $terrain) ?></td>
                    <td data-label="<?= e(t('Stahl')) ?>">×<?= e(fmt($f['stahl'] ?? 1, 1)) ?></td>
                    <td data-label="<?= e(t('Wasser')) ?>">×<?= e(fmt($f['wasser'] ?? 1, 1)) ?></td>
                    <td data-label="<?= e(t('Uran')) ?>">×<?= e(fmt($f['uran'] ?? 1, 1)) ?></td></tr>
            <?php endforeach; ?>
        </table>
        <p class="small muted"><?= e(t('Grundmenge je Sektor: Stahl {steel} kg, Wasser {water} l, Uran {uranium} kg – multipliziert mit dem Geländefaktor.', [
            'steel' => fmt($c->depositRange('stahl')[0]) . '–' . fmt($c->depositRange('stahl')[1]),
            'water' => fmt($c->depositRange('wasser')[0]) . '–' . fmt($c->depositRange('wasser')[1]),
            'uranium' => fmt($c->depositRange('uran')[0]) . '–' . fmt($c->depositRange('uran')[1]),
        ])) ?></p>
        <table class="row">
            <tr class="tbl-head"><th><?= e(t('Stufe')) ?></th><th><?= e(t('Credits/h')) ?></th><th><?= e(t('Stahl/h')) ?></th><th><?= e(t('Wasser/h')) ?></th><th><?= e(t('Uran/h')) ?></th><th><?= e(t('Energie')) ?></th><th><?= e(t('Lager')) ?></th></tr>
            <?php for ($level = 1; $level <= 10; ++$level): ?>
                <?php $row = $c->productionRow($level); ?>
                <tr><td><?= $level ?></td><td><?= e(fmt($row['geld'] * 3600)) ?></td><td><?= e(fmt($row['stahl'] * 3600)) ?></td>
                    <td><?= e(fmt($row['wasser'] * 3600)) ?></td><td><?= e(fmt($row['uran'] * 3600)) ?></td>
                    <td><?= e(fmt($row['energie'])) ?></td><td><?= e(fmt($row['lagerkapa'])) ?></td></tr>
            <?php endfor; ?>
        </table>

<?php elseif ($page === 'gebaeude'): ?>
        <h2 class="section"><?= e(t('Gebäude')) ?></h2>
        <p><?= e(t('Jeder Sektor hat 13 Bauplätze, es gibt aber mehr Gebäude – du entscheidest also, wofür ein Sektor da ist. Die Gebäude sind nach ihrer Aufgabe in Kategorien eingeteilt; die Farbe des Rands der Bauplatte im Bild zeigt die Kategorie.')) ?></p>
        <table class="list">
            <?php foreach ($c->buildingsByCategory() as $category => $types): ?>
                <tr><th colspan="2" class="small"><?= e($category) ?></th></tr>
                <?php foreach ($types as $type): ?>
                    <tr><td><img class="avatar" src="<?= e($c->buildingImage($type)) ?>" alt=""></td>
                        <td><a class="link" href="/game/wiki/<?= e($type) ?>"><strong><?= e($c->buildingLabel($type)) ?></strong></a><br>
                            <span class="small"><?= e($c->building($type)['description']) ?></span></td></tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </table>

<?php elseif ($c->isBuilding($page)): ?>
        <?php $b = $c->building($page); ?>
        <h2 class="section"><img src="<?= e($c->buildingImage($page)) ?>" alt=""> <?= e($b['label']) ?></h2>
        <p class="small muted"><?= e(t('Kategorie: {category}', ['category' => $c->buildingCategories()[$b['category']]['label'] ?? $b['category']])) ?></p>
        <p><?= e($b['description']) ?></p>
        <?php $producible = $c->unitsBuiltIn($page); ?>
        <?php if ($producible !== []): ?>
            <p><?= e(t('Produziert: {units}', ['units' => implode(', ', array_map(static fn (string $u): string => t('{unit} (ab Stufe {level})', ['unit' => $c->unitLabel($u), 'level' => $c->unit($u)['min_level']]), $producible))])) ?></p>
        <?php endif; ?>
        <?php
        // Wirkung je Stufe (sofern das Gebäude eine hat): Förderung, Energie, Lager, Vorhersage, Ausbildungsplätze.
        $perHour = static fn (int $level, string $resource): float => $c->productionRow($level)[$resource] * 3600;
        $effect = match (true) {
            $page === 'zentrale' => [t('Credits/h'), static fn (int $l): string => fmt($perHour($l, 'geld')) . ' ₡'],
            $page === 'schmelze' => [t('Stahl/h'), static fn (int $l): string => fmt($perHour($l, 'stahl')) . ' kg'],
            $page === 'eisbohrer' => [t('Wasser/h'), static fn (int $l): string => fmt($perHour($l, 'wasser')) . ' l'],
            $page === 'uranschacht' => [t('Uran/h'), static fn (int $l): string => fmt($perHour($l, 'uran')) . ' kg'],
            $page === 'reaktor' => [t('Energie'), static fn (int $l): string => fmt($c->productionRow($l)['energie']) . ' E'],
            $page === 'solarpark' => [t('Energie bei klarem Himmel'), static fn (int $l): string => fmt($c->productionRow($l)['energie']) . ' E'],
            $page === 'kaverne' => [t('Lagerkapazität je Rohstoff'), static fn (int $l): string => fmt($c->productionRow($l)['lagerkapa'])],
            $page === 'habitatring' => [t('Zusätzliche EP pro Tag'), static fn (int $l): string => '+' . fmt($l * $c->worldFloat('habitat_expansion_per_level'), 1)],
            $page === 'wetterstation' => [t('Vorhersage'),static fn (int $l): string => $l === 1 ? t('1 Tag') : t('{n} Tage', ['n' => $l])],
            $producible !== [] => [t('Gleichzeitige Ausbildung'), static fn (int $l): string => $l === 1 ? t('1 Einheit') : t('{n} Einheiten', ['n' => $l])],
            default => null,
        };
        ?>
        <table class="row">
            <tr class="tbl-head"><th><?= e(t('Stufe')) ?></th><?php if ($effect !== null): ?><th><?= e($effect[0]) ?></th><?php endif; ?><th><?= e(t('Credits')) ?></th><th><?= e(t('Stahl')) ?></th><th><?= e(t('Energiebedarf')) ?></th><th><?= e(t('Bauzeit')) ?></th></tr>
            <?php foreach ($b['levels'] as $level => [$geld, $stahl, $energy, $seconds]): ?>
                <tr><td><?= e($level) ?></td><?php if ($effect !== null): ?><td><strong><?= e($effect[1]((int) $level)) ?></strong></td><?php endif; ?><td><?= e(fmt($geld)) ?></td><td><?= e(fmt($stahl)) ?></td><td><?= e(fmt($energy)) ?></td><td><?= e(duration($seconds)) ?></td></tr>
            <?php endforeach; ?>
        </table>
        <?php if ($page === 'kaverne'): ?>
            <p class="small muted"><?= e(t('Ohne Lagerkaverne fasst ein Sektor {amount} je Rohstoff. Die Kapazität gilt jeweils für Stahl, Wasser und Uran; Credits sind unbegrenzt lagerbar.', ['amount' => fmt($c->productionRow(0)['lagerkapa'])])) ?></p>
        <?php endif; ?>
        <?php if ($page === 'relais'): ?>
            <h3><?= e(t('Fähigkeiten je Stufe')) ?></h3>
            <?= $view->partial('game/partials/relay_abilities', ['catalog' => $c, 'level' => 0]) ?>
        <?php endif; ?>

<?php elseif ($page === 'einheiten' || $c->isUnit($page)): ?>
        <h2 class="section"><?= e(t('Einheiten (Wertetabelle)')) ?></h2>
        <p><?= t('Angriff und Verteidigung zählen im <a class="link" href="/game/wiki/operations">Kampf</a>. Tempo = Sekunden pro Feld („–“ = ortsfest, verteidigt nur den eigenen Sektor). Treibstoff = Liter Wasser pro Einheit und Feld.') ?></p>
        <?php if ($c->isUnit($page)): ?>
            <?php $selected = $c->unit($page); ?>
            <div class="box">
                <img class="avatar" src="<?= e($selected['image']) ?>" alt="">
                <strong><?= e($selected['label']) ?></strong><br>
                <span class="small"><?= e($selected['description']) ?></span>
            </div>
        <?php endif; ?>
        <?php
        $traitLabels = ['capture' => t('übernimmt Sektoren'), 'stealth' => t('unsichtbar fürs Relais'), 'hack_bonus' => t('Hackbonus'),
            'scout' => t('Aufklärung'), 'air' => t('Flugeinheit')];
        $categoryLabels = ['infanterie' => t('Infanterie'), 'fahrzeug' => t('Fahrzeuge'), 'flugzeug' => t('Flugeinheiten'),
            'anlage' => t('Verteidigungsanlagen'), 'rakete' => t('Raketen')];
        $lastCategory = null;
        ?>
        <table class="row responsive">
            <tr class="tbl-head"><th></th><th><?= e(t('Einheit')) ?></th><th><?= e(t('Bauort')) ?></th><th><?= e(t('Kosten')) ?></th><th><?= e(t('Angriff')) ?></th><th><?= e(t('Verteidigung')) ?></th><th><?= e(t('Tempo')) ?></th><th><?= e(t('Laderaum')) ?></th><th><?= e(t('Treibstoff')) ?></th></tr>
            <?php foreach ($c->unitTypes() as $type): ?>
                <?php $u = $c->unit($type); ?>
                <?php if ($u['category'] !== $lastCategory): $lastCategory = $u['category']; ?>
                    <tr class="group-row"><th colspan="9" class="small"><?= e($categoryLabels[$u['category']] ?? $u['category']) ?></th></tr>
                <?php endif; ?>
                <tr<?= $type === $page ? ' class="tbl-head"' : '' ?>>
                    <td class="cell-icon"><img class="unit-icon" src="<?= e($u['image']) ?>" alt=""></td>
                    <td class="cell-title"><a class="link" href="/game/wiki/<?= e($type) ?>" title="<?= e($u['description']) ?>"><?= e($u['label']) ?></a>
                        <?php if ($u['single_use']): ?><br><span class="small muted"><?= e(t('einmalig')) ?></span><?php endif; ?>
                        <?php foreach ($u['traits'] as $trait): ?><br><span class="small muted"><?= e($traitLabels[$trait] ?? $trait) ?></span><?php endforeach; ?></td>
                    <td data-label="<?= e(t('Bauort')) ?>"><?= e($c->buildingLabel($u['building'])) ?> <?= e($u['min_level']) ?></td>
                    <td data-label="<?= e(t('Kosten')) ?>" class="small"><?= $view->partial('partials/cost', ['cost' => $u['cost'], 'stock' => null]) ?></td>
                    <td data-label="<?= e(t('Angriff')) ?>"><?= e($u['attack']) ?></td><td data-label="<?= e(t('Verteidigung')) ?>"><?= e($u['defense']) ?></td>
                    <td data-label="<?= e(t('Tempo')) ?>"><?= $u['speed'] > 0 ? e($u['speed']) . ' s' : '–' ?></td>
                    <td data-label="<?= e(t('Laderaum')) ?>"><?= e(fmt($u['cargo'])) ?></td><td data-label="<?= e(t('Treibstoff')) ?>"><?= e($u['fuel']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p class="small"><?= t('<strong>Einmalig:</strong> Minen detonieren bei jedem Angriff auf ihren Sektor, Phobos-Raketen und Deimos-Lanzen werden beim Angriff verbraucht – unabhängig vom Ausgang des Kampfes.') ?></p>
        <p class="small"><?= t('<strong>Sonderfähigkeiten:</strong> Nur ein überlebendes <em>Enterkommando</em> übernimmt einen Sektor. Angriffe nur mit <em>Tunnelspähern</em> erscheinen nicht im Orbital-Relais des Gegners, und jeder Späher im Sektor verbessert Hackangriffe. <em>Rotordrohnen</em> klären fremde Sektoren auf. <em>Flugeinheiten</em> können im Staubsturm nicht starten (ab Repulsorantrieb Stufe 5 doch). Details unter <a class="link" href="/game/wiki/operations">Operationen</a>.') ?></p>

<?php elseif ($page === 'forschung' || $c->isResearch($page)): ?>
        <h2 class="section"><?= e(t('Forschung')) ?></h2>
        <p><?= e(t('Forschung findet in der Forschungskuppel statt und gilt für den gesamten Account. Es kann immer nur eine Technologie gleichzeitig erforscht werden. Die Kosten steigen je Stufe um 30 %.')) ?></p>
        <p><?= e(t('Jede Technologie hat eine dauerhafte Wirkung, die mit jeder Stufe wächst – sie gilt für alle deine Sektoren.')) ?></p>
        <table class="row responsive">
            <tr class="tbl-head"><th><?= e(t('Technologie')) ?></th><th><?= e(t('Wirkung je Stufe')) ?></th><th><?= e(t('Voraussetzung')) ?></th><th><?= e(t('Kosten Stufe 1')) ?></th><th><?= e(t('Kosten Stufe 10')) ?></th></tr>
            <?php foreach ($c->researchTypes() as $type): ?>
                <?php $r = $c->research($type); $first = $c->researchCost($type, 1); $last = $c->researchCost($type, 10); ?>
                <tr<?= $type === $page ? ' class="tbl-head"' : '' ?>>
                    <td class="cell-title"><img src="<?= e($c->researchImage($type)) ?>" alt="" class="unit-icon"> <strong><?= e($r['label']) ?></strong></td>
                    <td data-label="<?= e(t('Wirkung')) ?>" class="small left"><?= e($r['description']) ?></td>
                    <td data-label="<?= e(t('Voraussetzung')) ?>"><?= $r['requires'] > 0 ? e(t('Grundlagenforschung {level}', ['level' => $r['requires']])) : '–' ?></td>
                    <td data-label="<?= e(t('Stufe 1')) ?>" class="small"><?= $first !== null ? $view->partial('partials/cost', ['cost' => $first, 'stock' => null]) : '' ?></td>
                    <td data-label="<?= e(t('Stufe 10')) ?>" class="small"><?= $last !== null ? $view->partial('partials/cost', ['cost' => $last, 'stock' => null]) : '' ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

<?php elseif ($page === 'operationen'): ?>
        <h2 class="section"><?= e(t('Operationen')) ?></h2>
        <p><?= t('<strong>Transport:</strong> Regolith-Crawler, Solar-Rover und Skyhopper bringen Stahl, Wasser und Uran zu einem beliebigen Sektor – auch zu Mitspielern – und kehren danach zurück. Abgeladen wird nur, was ins Lager des Zielsektors passt; der Rest fährt wieder mit nach Hause. Credits überweist du im Datenkern – auch an deine eigenen Sektoren.') ?></p>
        <p><?= t('<strong>Stationieren:</strong> Einheiten werden dauerhaft in einen anderen eigenen Sektor verlegt.') ?></p>
        <p><?= t('<strong>Aufklärung:</strong> Nur mit Rotordrohnen möglich. Beim Eintreffen erhältst du eine Nachricht mit allen Einheiten im Zielsektor und dessen geschätzter Verteidigungsstärke; danach kehren die Drohnen zurück. Steht im Zielsektor ein Orbital-Relais, bemerkt der Besitzer die Drohnen.') ?></p>
        <p><?= e(t('Die Reisezeit hängt von der Entfernung, der langsamsten Einheit und dem Wetter ab. Als Treibstoff wird Wasser verbraucht. Operationen auf dem Hinweg können zurückgerufen werden.')) ?></p>
        <p><?= t('<strong>Wetter:</strong> Staubschleier, Staubteufel und Staubsturm verlängern die Reisezeit. Im Staubsturm können Flugeinheiten (Rotordrohne, Dünnluft-Gleiter, Skyhopper) nicht starten – außer mit Repulsorantrieb ab Stufe 5. Bereits gestartete Flüge sind nicht betroffen. Mehr unter <a class="link" href="/game/wiki/weather">Wetter</a>.') ?></p>
        <p><?= t('<strong>Forschung:</strong> Satellitennavigation verkürzt alle Reisezeiten, der Repulsorantrieb zusätzlich reine Flugoperationen, der Sabatier-Prozess senkt den Wasserverbrauch (zusammen höchstens um 60 %).') ?></p>

        <h2 class="section"><?= e(t('Angriff')) ?></h2>
        <p><?= e(t('Mit einem Angriff schickst du Truppen gegen einen fremden Sektor. Beim Eintreffen kommt es zum Kampf:')) ?></p>
        <ol>
            <li><?= t('<strong>Angriffsstärke</strong> = Summe aus Angriffswert × Anzahl aller angreifenden Einheiten, plus 5 % je Stufe Waffentechnik.') ?></li>
            <li><?= t('<strong>Verteidigungsstärke</strong> = Summe aus Verteidigungswert × Anzahl aller Einheiten und Anlagen im Zielsektor, plus 5 % je Stufe Verbundpanzerung des Verteidigers.') ?></li>
            <li><?= e(t('Die höhere Stärke gewinnt, bei Gleichstand der Verteidiger.')) ?></li>
            <li><?= t('Der Verlierer verliert alle beteiligten Einheiten. Der Sieger verliert den Anteil (Stärke des Verlierers ÷ eigene Stärke)<sup>{exponent}</sup>. Beispiel: 100 gegen 50 kostet den Sieger rund 35 % seiner Einheiten, 100 gegen 10 nur rund 3 %.', ['exponent' => e(fmt($c->combatFloat('loss_exponent'), 1))]) ?></li>
            <li><?= t('Gewinnt der Angreifer und hat dabei mindestens ein <strong>Enterkommando</strong> überlebt, <strong>übernimmt er den Sektor</strong> mit allen Gebäuden und dem Lager. Laufende Bauaufträge des Verlierers in diesem Sektor verfallen. Ohne überlebendes Enterkommando bleibt der Sektor beim Verteidiger, wird aber <strong>geplündert</strong> (siehe unten).') ?></li>
            <li><?= e(t('Gelagerte Angriffsraketen (Phobos-Rakete, Deimos-Lanze) verteidigen nicht und bleiben bei einem Angriff unangetastet. Nur wenn der Sektor erobert wird, gehen sie verloren.')) ?></li>
            <li><?= e(t('Überlebende Angreifer kehren automatisch in ihren Heimatsektor zurück.')) ?></li>
        </ol>
        <p><?= e(t('Beide Seiten erhalten einen Kampfbericht unter „Berichte“. Mit einem Orbital-Relais im angegriffenen Sektor siehst du anrückende feindliche Angriffe auf der Startseite und in deiner Truppenübersicht. Was das Relais verrät, hängt von seiner Stufe ab (siehe Tabelle).')) ?></p>

        <h3><a class="link" href="/game/wiki/relais"><?= e(t('Orbital-Relais')) ?></a></h3>
        <?= $view->partial('game/partials/relay_abilities', ['catalog' => $c, 'level' => 0]) ?>
        <h3><?= e(t('Plünderung')) ?></h3>
        <ul>
            <li><?= t('Gewinnt der Angreifer, ohne den Sektor zu erobern, nehmen die <strong>überlebenden Einheiten Beute</strong> mit: bis zu {percent} % von Stahl, Wasser und Uran im Lager. Credits lassen sich nicht plündern.', ['percent' => e(fmt($c->combatFloat('plunder_percent')))]) ?></li>
            <li><?= t('Wie viel mitkommt, bestimmt der <strong>Laderaum</strong> der Überlebenden (siehe Einheiten): Staubläufer, Olympus-Läufer und einige Infanteristen tragen etwas, Transporter wie der Regolith-Crawler viel. Transporter kämpfen nicht, erleiden aber dieselben Verluste wie die übrigen Angreifer.') ?></li>
            <li><?= e(t('Reicht der Laderaum nicht für alles, wird jeder Rohstoff im Verhältnis zum Vorrat mitgenommen. Die Beute kommt mit den Überlebenden in den Heimatsektor.')) ?></li>
            <li><?= e(t('Nach einer Plünderung ist der Sektor {hours} Stunden lang vor weiterer Plünderung geschützt. Angegriffen werden kann er in dieser Zeit trotzdem – nur ohne Beute.', ['hours' => (int) $c->combatFloat('plunder_protection_hours')])) ?></li>
            <li><?= e(t('Tipp für Verteidiger: Das Orbital-Relais meldet anrückende Angriffe. Wer rechtzeitig baut, forscht oder Rohstoffe wegschickt, lässt dem Angreifer wenig übrig.')) ?></li>
        </ul>

        <h3><?= e(t('Hackbonus')) ?></h3>
        <p><?= e(t('Jeder Tunnelspäher im aktiven Sektor erhöht die Erfolgschance von Hackangriffen im Datenkern um 2 Punkte (höchstens 20).')) ?></p>

        <h3><?= e(t('Wer kann nicht angegriffen werden?')) ?></h3>
        <ul>
            <li><?= e(t('Spieler im Urlaubsmodus – aber nur bei Angriffen, die nach Beginn des Urlaubs gestartet werden')) ?></li>
            <li><?= e(t('Spieler unter Anfängerschutz ({hours} Stunden nach der Anmeldung bzw. nach einem Neuanfang). Wer selbst angreift, verliert seinen Anfängerschutz sofort.', ['hours' => $protectionHours])) ?></li>
            <li><?= e(t('Mitglieder der eigenen Allianz')) ?></li>
            <li><?= e(t('Spieler, mit denen ein Friedensvertrag besteht')) ?></li>
        </ul>
        <p><?= e(t('Gelten diese Bedingungen erst beim Eintreffen der Truppen, findet kein Kampf statt und die Truppen kehren um. Ausnahme Urlaubsmodus: Wer den Urlaub erst einschaltet, als ein Angriff schon unterwegs ist, wird trotzdem angegriffen – so lässt sich ein anrückender Angriff nicht im letzten Moment abwehren.')) ?></p>

        <h3><?= e(t('Letzten Sektor verloren?')) ?></h3>
        <p><?= e(t('Wer seinen letzten Sektor verliert, beginnt neu: Er erhält einen neuen Startsektor an zufälliger Position mit Startrohstoffen und erneut {hours} Stunden Anfängerschutz. Forschung (samt ihren Punkten) und Allianzmitgliedschaft bleiben erhalten.', ['hours' => $protectionHours])) ?></p>

<?php elseif ($page === 'wetter'): ?>
        <h2 class="section"><?= e(t('Wetter')) ?></h2>
        <p><?= e(t('Das Marswetter wechselt jeden Tag um Mitternacht (UTC) und gilt für alle Sektoren gleichzeitig. Das aktuelle Wetter siehst du oben in der Kopfzeile. Regen gibt es auf dem Mars nicht – dafür Staub in allen Formen.')) ?></p>
        <table class="row responsive">
            <tr class="tbl-head"><th></th><th><?= e(t('Wetter')) ?></th><th><?= e(t('Häufigkeit')) ?></th><th><?= e(t('Reisezeit')) ?></th><th><?= e(t('Förderung')) ?></th><th><?= e(t('Solarpark')) ?></th><th><?= e(t('Besonderheit')) ?></th></tr>
            <?php foreach ($c->weatherTypes() as $key => $w): ?>
                <tr>
                    <td class="cell-icon"><img class="unit-icon" src="/image/weather/<?= e($w['icon']) ?>" alt=""></td>
                    <td class="cell-title"><strong><?= e($w['label']) ?></strong></td>
                    <td data-label="<?= e(t('Häufigkeit')) ?>"><?= e($w['weight']) ?> %</td>
                    <td data-label="<?= e(t('Reisezeit')) ?>"><?= $w['travel_modifier'] > 0 ? '+' . e($w['travel_modifier']) . ' %' : '–' ?></td>
                    <td data-label="<?= e(t('Förderung')) ?>"><?= $w['production_modifier'] < 0 ? e($w['production_modifier']) . ' %' : '–' ?></td>
                    <td data-label="<?= e(t('Solarpark')) ?>"><?= e($w['solar']) ?> %</td>
                    <td data-label="<?= e(t('Besonderheit')) ?>" class="small left"><?= e($w['description']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p class="small"><?= t('<strong>Förderung</strong> betrifft Stahl, Wasser und Uran, Credits sind vom Wetter unabhängig. Der <strong>Solarpark</strong> liefert nur bei klarem Himmel volle Leistung – fehlt dann Energie, sinkt die Förderung zusätzlich; der Kernreaktor ist wetterfest. Mit der Forschung Areologie gleichst du Förderverluste aus, mit dem Repulsorantrieb (ab Stufe 5) fliegen deine Einheiten auch im Staubsturm. Im Staubsturm sind Orbital-Relais gestört (außer auf Stufe 10) – ideal für Überraschungsangriffe. Eine <strong>Wetterstation</strong> sagt das Wetter bis zu drei Tage voraus.') ?></p>

<?php elseif ($page === 'vertraege'): ?>
        <h2 class="section"><?= e(t('Verträge')) ?></h2>
        <p><?= e(t('Unter „Verträge“ kannst du anderen Spielern einen Friedens-, Handels- oder Kooperationsvertrag anbieten. Nimmt der Partner an, gilt der Vertrag 14 Tage und kann jederzeit gekündigt werden.')) ?></p>

<?php elseif ($page === 'erfolge'): ?>
        <?php
        $tierLabels = ['bronze' => t('Bronze'), 'silber' => t('Silber'), 'gold' => t('Gold')];
        // Versteckte Abzeichen verrät das Wiki nicht.
        $achievements = array_filter($c->achievements(), static fn (array $a): bool => !$a['hidden']);
        ?>
        <h2 class="section"><?= e(t('Erfolge')) ?></h2>
        <p><?= e(t('Erfolge sind Abzeichen für besondere Leistungen in deiner Kolonie. Jedes Abzeichen gibt es nur einmal; erreichte Abzeichen erscheinen in deinem öffentlichen Profil, und du bekommst eine Nachricht unter „Berichte“.')) ?></p>
        <p><?= t('Eine Übersicht mit deinem Fortschritt findest du unter <a class="link" href="/game/achievements">Erfolge</a>.') ?></p>

        <h3><?= e(t('Stufen')) ?></h3>
        <table class="list">
            <?php foreach (['bronze' => t('Erste Schritte – mit etwas Spielzeit erreichbar.'), 'silber' => t('Fortgeschritten – braucht Ausdauer oder Erfolg im Kampf.'), 'gold' => t('Meisterleistung – für die erfahrensten Kolonisten.')] as $tier => $text): ?>
                <?php $example = array_key_first(array_filter($achievements, static fn (array $a): bool => $a['tier'] === $tier)); ?>
                <tr><td><?php if ($example !== null): ?><img class="achievement-badge small" src="<?= e($achievements[$example]['image']) ?>" alt=""><?php endif; ?></td>
                    <td><strong><?= e($tierLabels[$tier]) ?></strong> – <?= e($text) ?></td></tr>
            <?php endforeach; ?>
        </table>

        <h3><?= e(t('Wann werden Abzeichen vergeben?')) ?></h3>
        <ul>
            <li><?= t('<strong>Sofort beim Ereignis:</strong> Siege, Eroberungen, Plünderungen und der erste Verkauf am Raumhafen.') ?></li>
            <li><?= t('<strong>Beim nächsten Besuch:</strong> alle übrigen Abzeichen (Sektoren, Gebäude, Forschung, Einheiten, Punkte …) werden geprüft, wenn du die Startseite, die Erfolge-Seite oder ein Profil aufrufst.') ?></li>
        </ul>

        <h3><?= e(t('Alle Abzeichen')) ?></h3>
        <table class="row responsive">
            <tr class="tbl-head"><th><?= e(t('Abzeichen')) ?></th><th><?= e(t('So erreichst du es')) ?></th><th><?= e(t('Vergabe')) ?></th></tr>
            <?php foreach ($achievements as $a): ?>
                <tr>
                    <td class="cell-title wiki-badge"><img class="achievement-badge small" src="<?= e($a['image']) ?>" alt="">
                        <span><strong><?= e($a['label']) ?></strong><br><span class="small muted"><?= e($tierLabels[$a['tier']] ?? $a['tier']) ?></span></span></td>
                    <td data-label="<?= e(t('So erreichst du es')) ?>" class="small left"><?= e($a['description']) ?></td>
                    <td data-label="<?= e(t('Vergabe')) ?>" class="small"><?= e($a['condition'][0] === 'event' ? t('sofort') : t('beim nächsten Besuch')) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

<?php else: ?>
        <h2 class="section"><?= e(t('FAQ')) ?></h2>
        <p><?= t('<strong>Wie bekomme ich mehr Sektoren?</strong> Mit Expansionspunkten (1 pro Sektor und Tag, mit Habitatringen mehr) in der Kolonie-Zentrale – oder durch Eroberung.') ?></p>
        <p><?= t('<strong>Warum produziere ich nichts mehr?</strong> Prüfe Energie (Kernreaktor), Lagerkapazität (Lagerkaverne) und die Vorkommen des Sektors.') ?></p>
        <p><?= t('<strong>Ich bin länger weg – was tun?</strong> Aktiviere den Urlaubsmodus im Kontrollzentrum oder trage eine Vertretung ein. Im Urlaubsmodus kannst du nicht angegriffen werden – Angriffe, die beim Einschalten schon unterwegs sind, treffen aber noch ein.') ?></p>
        <p><?= t('<strong>Wie schütze ich meinen Sektor?</strong> Mit Kolonialmiliz, Truppen und Verteidigungsanlagen des Waffenwerks (Minen, Laserturm, Abfangbatterie) sowie der Forschung Verbundpanzerung. Ein Orbital-Relais warnt dich vor anrückenden Angriffen und schätzt sie ab Stufe 3 ein.') ?></p>
        <p><?= t('<strong>Ich habe gewonnen, aber den Sektor nicht bekommen?</strong> Für eine Übernahme muss mindestens ein Enterkommando den Kampf überleben.') ?></p>
        <p><?= t('<strong>Wie sehe ich, was mein Gegner hat?</strong> Schick eine Aufklärung mit Rotordrohnen oder hacke ihn im Datenkern.') ?></p>
        <p><?= t('<strong>Wie werden Punkte berechnet?</strong> Nach dem, was du gerade besitzt: <strong>Wirtschaftspunkte</strong> für alle Gebäudestufen und Forschungen, <strong>Militärpunkte</strong> für alle Einheiten und Anlagen (auch unterwegs) – jeweils Kosten ÷ 100. Die Gesamtpunkte sind die Summe. Gefallene Einheiten, abgerissene Gebäude und verlorene Sektoren senken die Punkte wieder.') ?></p>
        <p><?= t('<strong>Meine Skyhopper starten nicht?</strong> Im Staubsturm bleiben alle Flugeinheiten am Boden – es sei denn, du hast den Repulsorantrieb auf Stufe 5 erforscht.') ?></p>
        <p><?= t('<strong>Was passiert, wenn ich alle Sektoren verliere?</strong> Du bekommst einen neuen Startsektor und erneut Anfängerschutz.') ?></p>
        <p><?= t('<strong>Kann ich auf Englisch spielen?</strong> Ja – oben rechts auf EN umschalten. Im Forum kennzeichnet jedes Thema seine Sprache; mit dem Filter „nur meine Sprache“ siehst du nur Themen in deiner Sprache.') ?></p>
<?php endif; ?>
    </div>
</div>
