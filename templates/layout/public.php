<?php
/** @var string $content */
$csrf = (string) ($csrf ?? '');
/** @var list<array{type: string, message: string}> $flashes */
$flashes ??= [];
$loggedIn = (bool) ($loggedIn ?? false);
/** Die Startseite bringt ihren eigenen Hero-Bereich mit, alle anderen Seiten stehen in einer Karte. */
$fullWidth = (bool) ($fullWidth ?? false);
?>
<!DOCTYPE html>
<html lang="<?= e($locale ?? 'de') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0e0a09">
    <meta name="description" content="<?= e(t('Planet IV – das kostenlose, werbefreie Strategie-Browserspiel um die Besiedlung des Mars.')) ?>">
    <meta name="author" content="nikbes">
    <title>Planet IV</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#inhalt"><?= e(t('Zum Inhalt springen')) ?></a>

<header class="site-header">
    <div class="site-header-inner">
        <a class="brand" href="/"><img src="/image/ui/logo.svg" alt="">Planet <span class="brand-accent">IV</span></a>
        <nav class="site-nav" aria-label="<?= e(t('Hauptnavigation')) ?>">
            <a href="/"><?= e(t('Startseite')) ?></a>
            <a href="/screenshots"><?= e(t('Screenshots')) ?></a>
            <a href="/rules"><?= e(t('Regeln')) ?></a>
            <a href="/contact"><?= e(t('Kontakt')) ?></a>
        </nav>
        <?= $view->partial('partials/language', ['locale' => $locale ?? 'de', 'currentPath' => $currentPath ?? '/']) ?>
        <div class="header-cta">
            <?php if ($loggedIn): ?>
                <a class="btn btn-sm" href="/game"><?= e(t('Zurück ins Spiel')) ?></a>
                <form method="post" action="/logout">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <button class="btn-ghost btn-sm" type="submit"><?= e(t('Logout')) ?></button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="/#login"><?= e(t('Anmelden')) ?></a>
                <a class="btn btn-sm" href="/register"><?= e(t('Jetzt registrieren')) ?></a>
            <?php endif; ?>
        </div>
        <details class="mobile-menu">
            <summary class="btn btn-ghost btn-sm" aria-label="<?= e(t('Menü öffnen')) ?>">☰ <?= e(t('Menü')) ?></summary>
            <nav aria-label="<?= e(t('Mobile Navigation')) ?>">
                <?php if ($loggedIn): ?>
                    <a href="/game"><?= e(t('Zurück ins Spiel')) ?></a>
                <?php else: ?>
                    <a href="/#login"><?= e(t('Anmelden')) ?></a>
                    <a href="/register"><?= e(t('Registrieren')) ?></a>
                <?php endif; ?>
                <a href="/"><?= e(t('Startseite')) ?></a>
                <a href="/screenshots"><?= e(t('Screenshots')) ?></a>
                <a href="/rules"><?= e(t('Regeln')) ?></a>
                <a href="/contact"><?= e(t('Kontakt')) ?></a>
                <a href="/imprint"><?= e(t('Impressum')) ?></a>
            </nav>
        </details>
    </div>
</header>

<main id="inhalt">
    <?php if (($maintenanceNotice ?? null) !== null): ?>
        <div class="notice-bar"><?= $view->partial('partials/maintenance_notice', ['notice' => $maintenanceNotice]) ?></div>
    <?php endif; ?>
    <?php if ($fullWidth): ?>
        <?php if ($flashes !== []): ?>
            <div class="hero-flashes">
                <?php foreach ($flashes as $flash): ?>
                    <div class="flash flash-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?= $content ?>
    <?php else: ?>
        <div class="page">
            <?php foreach ($flashes as $flash): ?>
                <div class="flash flash-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>
            <div class="card"><?= $content ?></div>
        </div>
    <?php endif; ?>
</main>

<footer class="site-footer">
    <div class="site-footer-inner">
        <span>© 2008–<?= e(date('Y')) ?> Planet IV · Version 1.0</span>
        <span><a href="/rules"><?= e(t('Regeln')) ?></a> · <a href="/imprint"><?= e(t('Impressum')) ?></a> · <a href="/contact"><?= e(t('Kontakt')) ?></a><?php if (($sourceUrl ?? '') !== ''): ?> · <a href="<?= e($sourceUrl) ?>" rel="noopener"><?= e(t('Quellcode')) ?></a><?php endif; ?></span>
    </div>
</footer>
</body>
</html>
