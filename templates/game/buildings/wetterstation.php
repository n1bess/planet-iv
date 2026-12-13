<?php
/** @var int $level */
/** @var list<array{day: int, weather: array<string, mixed>}> $forecast */
/** @var \MarsBattle\Game\Catalog $catalog */
$max = $catalog->maxLevel('wetterstation');
?>
<h2 class="section"><?= e(t('Wettervorhersage')) ?></h2>
<p class="small muted"><?= e(t('Das Wetter gilt für den ganzen Mars und wechselt jeden Tag um Mitternacht (UTC). Die Vorhersage reicht so viele Tage, wie deine beste Wetterstation Stufen hat – sie gilt für alle deine Sektoren und erscheint auch auf der Startseite.')) ?></p>
<?php if ($forecast !== []): ?>
    <?= $view->partial('game/partials/forecast', ['forecast' => $forecast]) ?>
<?php endif; ?>
<?php if ($level < $max): ?>
    <p class="small"><?= e(t('Mit Stufe {level} siehst du {days} Tage voraus.', ['level' => $level + 1, 'days' => $level + 1])) ?></p>
<?php endif; ?>
