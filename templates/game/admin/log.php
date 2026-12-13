<?php
/** @var list<array<string, mixed>> $entries */
?>
<?= $view->partial('game/admin/nav', ['currentPath' => '/game/admin/log']) ?>
<p class="small muted"><?= e(t('Alle Maßnahmen der Spielleitung mit Zeitpunkt und Begründung (die letzten 200).')) ?></p>
<?= $view->partial('game/admin/log_table', ['entries' => $entries]) ?>
