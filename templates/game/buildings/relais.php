<?php
/** @var int $level */
/** @var \MarsBattle\Game\Catalog $catalog */
?>
<h2 class="section"><?= e(t('Fähigkeiten je Stufe')) ?></h2>
<?= $view->partial('game/partials/relay_abilities', ['catalog' => $catalog, 'level' => $level]) ?>
