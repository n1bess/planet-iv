<?php
/** @var \MarsBattle\Game\Cost $cost */
/** @var array{geld: float, stahl: float, wasser: float, uran: float}|null $stock */
$stock ??= null;
$icons = ['geld' => '₡', 'stahl' => 'kg', 'wasser' => 'l', 'uran' => 'kg'];
$names = ['geld' => t('Credits'), 'stahl' => t('Stahl'), 'wasser' => t('Wasser'), 'uran' => t('Uran')];
$parts = [];
foreach ($icons as $resource => $unit) {
    $amount = $cost->{$resource};
    if ($amount <= 0) {
        continue;
    }
    $missing = $stock !== null && $stock[$resource] < $amount;
    $parts[] = sprintf(
        '<span class="nowrap%s"><img src="/image/resources/%s.svg" width="16" height="16" alt="%s" title="%s"> %s %s</span>',
        $missing ? ' warn' : '',
        \MarsBattle\Game\Catalog::imageName('resources', $resource),
        e($names[$resource]),
        e($names[$resource]),
        e(fmt($amount)),
        $unit,
    );
}
$parts[] = '<span class="nowrap"><img src="/image/resources/time.svg" width="16" height="16" alt="' . e(t('Zeit')) . '" title="' . e(t('Zeit')) . '"> ' . e(duration($cost->seconds)) . '</span>';
?>
<?= implode(' | ', $parts) ?>
