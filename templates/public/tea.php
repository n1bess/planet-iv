<?php
/** @var bool $found */
/** @var bool $loggedIn */
?>
<section class="tea">
    <img class="tea-icon" src="/image/resources/water.svg" alt="">
    <h1><?= e(t('418 – Ich bin eine Teekanne')) ?></h1>
    <p><?= e(t('Tut uns leid, aber auf dem Mars wird das nichts mit dem Tee: Beim dünnen Luftdruck kocht Wasser schon bei etwa 10 °C. Dein Tee wird höchstens lauwarm.')) ?></p>
    <?php if ($found): ?>
        <p class="ok"><?= e(t('Du hast ein verstecktes Abzeichen gefunden: Teekenner!')) ?> <a class="link" href="/game/achievements"><?= e(t('Zu deinen Erfolgen')) ?></a></p>
    <?php elseif (!$loggedIn): ?>
        <p class="small muted"><?= e(t('Angemeldete Kolonisten finden hier übrigens etwas.')) ?></p>
    <?php endif; ?>
    <p><a class="link" href="/"><?= e(t('Zurück zur Startseite')) ?></a></p>
</section>
