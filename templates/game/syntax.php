<?php
use MarsBattle\View\BbCode;

$examples = [
    ['[b]Text[/b]', t('Fett')],
    ['[i]Text[/i]', t('Kursiv')],
    ['[u]Text[/u]', t('Unterstrichen')],
    ['[center]Text[/center]', t('Zentriert')],
    [':)', t('glücklich')],
    [':(', t('traurig')],
    [';)', t('zwinkern')],
    [':cool', t('cool')],
    [':P', t('Zunge rausstrecken, aufziehen')],
    [':D', t('großes Grinsen')],
    [':lol', t('lachen')],
    [':cry', t('weinen')],
    ['=|', t('neutral')],
    [':thumbsup', t('Daumen hoch, begeistert')],
    [':confused', t('verwirrt, durcheinander')],
    [':twisted', t('verdreht, frech')],
];
?>
<h1 class="page-title"><?= e(t('Syntax im Spiel')) ?></h1>
<table class="row">
    <tr class="tbl-head"><th><?= e(t('Syntax')) ?></th><th><?= e(t('Beispiel')) ?></th><th><?= e(t('Erklärung')) ?></th></tr>
    <?php foreach ($examples as [$code, $description]): ?>
        <tr><td><code><?= e($code) ?></code></td><td><?= BbCode::render($code) ?></td><td><?= e($description) ?></td></tr>
    <?php endforeach; ?>
</table>
<p><?= e(t('Diese Formatierungen können im Forum, bei Nachrichten, im Spielerprofil und im Allianzprofil genutzt werden.')) ?></p>
