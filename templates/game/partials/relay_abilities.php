<?php
/** Fähigkeiten des Orbital-Relais je Stufe – auf der Gebäudeseite (mit aktueller Stufe) und im Wiki (Stufe 0). */
/** @var \MarsBattle\Game\Catalog $catalog */
/** @var int $level aktuelle Stufe, 0 = nur Übersicht */
$abilities = [
    1 => t('Frühwarnung: Angriffe auf diesen Sektor erscheinen mit Angreifer, Herkunft und Ankunftszeit auf der Startseite und in der Truppenübersicht.'),
    $catalog->relayLevel('drone_origin') => t('Drohnen-Herkunft: Die Meldung „Drohnen gesichtet“ nennt den Spieler und den Startsektor.'),
    $catalog->relayLevel('assessment') => t('Lageeinschätzung: Jeder Angriff wird mit deiner aktuellen Verteidigung verglichen – deutlich schwächer, etwa gleich stark oder überlegen.'),
    $catalog->relayLevel('units') => t('Truppenaufstellung: genaue Liste der anrückenden Einheiten.'),
    $catalog->relayLevel('tunnel') => t('Tunnelortung: erkennt auch Angriffe, die nur aus Tunnelspähern bestehen.'),
    $catalog->relayLevel('storm') => t('Sturmfest: funktioniert auch im Staubsturm.'),
];
ksort($abilities);
?>
<p class="small muted"><?= e(t('Das Relais überwacht nur den Sektor, in dem es steht. Jede Fähigkeit bleibt auf allen höheren Stufen erhalten.')) ?></p>
<table class="row">
    <tr class="tbl-head"><th><?= e(t('Ab Stufe')) ?></th><th><?= e(t('Fähigkeit')) ?></th><?php if ($level > 0): ?><th></th><?php endif; ?></tr>
    <?php foreach ($abilities as $from => $text): ?>
        <tr<?= $level > 0 && $level >= $from ? ' class="is-active"' : '' ?>>
            <td><?= $from ?></td>
            <td class="left"><?= e($text) ?></td>
            <?php if ($level > 0): ?><td><?= $level >= $from ? '<img src="/image/ui/yes.svg" alt="' . e(t('aktiv')) . '">' : '' ?></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
</table>
