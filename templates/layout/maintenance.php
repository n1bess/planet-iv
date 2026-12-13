<?php
/** Schlanker Rahmen für die Wartungsseite – ohne Anmeldung, Navigation oder Datenbankzugriff. */
/** @var string $content */
/** @var string $locale */
/** @var string $currentPath */
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0e0a09">
    <meta name="robots" content="noindex">
    <title><?= e(t('Wartungsarbeiten')) ?> | Planet IV</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<header class="site-header">
    <div class="site-header-inner">
        <a class="brand" href="/"><img src="/image/ui/logo.svg" alt="">Planet <span class="brand-accent">IV</span></a>
        <?= $view->partial('partials/language', ['locale' => $locale, 'currentPath' => $currentPath]) ?>
    </div>
</header>
<main id="inhalt">
    <div class="page">
        <div class="card"><?= $content ?></div>
    </div>
</main>
<footer class="site-footer">
    <div class="site-footer-inner">
        <span>© 2008–<?= e(date('Y')) ?> Planet IV</span>
        <span><a href="/rules"><?= e(t('Regeln')) ?></a> · <a href="/imprint"><?= e(t('Impressum')) ?></a><?php if (($sourceUrl ?? '') !== ''): ?> · <a href="<?= e($sourceUrl) ?>" rel="noopener"><?= e(t('Quellcode')) ?></a><?php endif; ?></span>
    </div>
</footer>
</body>
</html>
