<?php
/** @var int $limit */
/** @var int $wait */
?>
<h1><?= e(t('Zu viele Anfragen')) ?></h1>
<p><?= e(t('Du hast in dieser Minute mehr als {limit} Seiten aufgerufen. Bitte warte {seconds} Sekunden und lade die Seite dann neu.', ['limit' => $limit, 'seconds' => $wait])) ?></p>
<p><a class="link" href="/game"><?= e(t('Zurück zum Spiel')) ?></a></p>
