<?php
/** @var int $page */
/** @var int $pages */
/** @var string $url Basis-URL; die Seite wird als "seite" angehängt */
$separator = str_contains($url, '?') ? '&' : '?';
?>
<?php if ($pages > 1): ?>
<div class="pagination">
    <?= e(t('Seiten:')) ?>
    <?php for ($i = 1; $i <= $pages; ++$i): ?>
        <?php if ($i === $page): ?>
            <strong><?= $i ?></strong>
        <?php else: ?>
            <a class="link" href="<?= e($url . $separator . 'seite=' . $i) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</div>
<?php endif; ?>
