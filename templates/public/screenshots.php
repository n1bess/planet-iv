<?php
/** Galerie mit Spielszenen; die Bilder liegen je Sprache unter /image/screenshots/<sprache>/. */
$locale = \MarsBattle\I18n\Translator::current()->locale();
$shots = [
    ['start', t('Kommandozentrale'), t('Rohstoffe, Aufgaben, Sektoren und Truppenbewegungen auf einen Blick.'), 1280, 800],
    ['sector', t('Sektoransicht'), t('Dein Sektor mit 13 Bauplätzen – ein Klick auf ein Gebäude öffnet es.'), 1280, 800],
    ['map', t('Marskarte'), t('Gelände, Regionen und Nachbarn: Das Gelände bestimmt die Vorkommen neuer Sektoren.'), 1280, 800],
    ['buildings', t('Gebäude'), t('Upgrades, Kosten und Funktionen jedes Gebäudes, hier die Kolonie-Zentrale.'), 1280, 800],
    ['units', t('Einheiten'), t('18 Einheiten und Anlagen mit Angriff, Verteidigung, Tempo und Laderaum.'), 1280, 800],
    ['troops', t('Truppen'), t('Alle stationierten Einheiten je Sektor und laufende Operationen.'), 1280, 800],
    ['mobile', t('Auf dem Smartphone'), t('Das ganze Spiel läuft auch im Browser auf dem Handy.'), 780, 1688],
];
?>
<h1>Planet IV – <?= e(t('Screenshots')) ?> <img src="/image/ui/screenshots.svg" alt="" title="<?= e(t('Einblick in das Spiel')) ?>"></h1>
<p><?= e(t('Ein Blick in das Spiel – kostenlos, ohne Download und ohne Werbung. Zum Vergrößern auf ein Bild klicken.')) ?></p>
<div class="screenshot-grid">
    <?php foreach ($shots as [$name, $title, $text, $width, $height]): ?>
        <?php $src = '/image/screenshots/' . $locale . '/' . $name . '.jpg'; ?>
        <figure class="screenshot<?= $height > $width ? ' is-portrait' : '' ?>">
            <a href="<?= e($src) ?>" target="_blank" rel="noopener">
                <img src="<?= e($src) ?>" width="<?= $width ?>" height="<?= $height ?>" loading="lazy" alt="<?= e($title) ?>">
            </a>
            <figcaption><strong><?= e($title) ?></strong> <?= e($text) ?></figcaption>
        </figure>
    <?php endforeach; ?>
</div>
<p class="center"><a class="btn" href="/register"><?= e(t('Kostenlos mitspielen')) ?></a></p>
