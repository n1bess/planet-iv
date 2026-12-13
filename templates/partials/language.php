<?php
/** @var string|null $locale */
/** @var string|null $currentPath */
$locale ??= 'de';
$back = rawurlencode($currentPath ?? '/');
?>
<span class="lang-switch" aria-label="<?= e(t('Sprache')) ?>">
    <?php foreach (\MarsBattle\I18n\Translator::LOCALES as $code => $name): ?>
        <a href="/language/<?= e($code) ?>?zurueck=<?= e($back) ?>" lang="<?= e($code) ?>" title="<?= e($name) ?>"<?= $code === $locale ? ' aria-current="true"' : '' ?>><?= e(strtoupper($code)) ?></a>
    <?php endforeach; ?>
</span>
