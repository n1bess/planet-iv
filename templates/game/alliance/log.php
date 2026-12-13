<?php
/** @var string $csrf */
/** @var array<string, mixed> $alliance */
/** @var list<array<string, mixed>> $log */
/** @var string $category */
/** @var bool $isAllianceAdmin */
/** @var \MarsBattle\Game\Catalog $catalog */
$categories = $catalog->allianceLogCategories();
?>
<?= $view->partial('game/alliance/nav', ['alliance' => $alliance, 'isAllianceAdmin' => $isAllianceAdmin]) ?>
<form method="get" action="/game/alliance/log">
    <?= e(t('Kategorie:')) ?> <select name="kategorie">
        <option value=""><?= e(t('Alle')) ?></option>
        <?php foreach ($categories as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit"><?= e(t('Filtern')) ?></button>
</form>
<table class="row">
    <tr class="tbl-head"><th><?= e(t('Datum')) ?></th><th><?= e(t('Kategorie')) ?></th><th><?= e(t('Eintrag')) ?></th><?php if ($isAllianceAdmin): ?><th></th><?php endif; ?></tr>
    <?php if ($log === []): ?><tr><td colspan="4"><?= e(t('Keine Einträge.')) ?></td></tr><?php endif; ?>
    <?php foreach ($log as $entry): ?>
        <tr>
            <td><?= e(datetime((int) $entry['created_at'])) ?></td>
            <td><?= e($categories[(string) $entry['category']] ?? $entry['category']) ?></td>
            <td><?= e($entry['message']) ?></td>
            <?php if ($isAllianceAdmin): ?>
                <td><form method="post" action="/game/alliance/log/<?= (int) $entry['id'] ?>/delete">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <button type="submit" class="link-button" title="<?= e(t('Löschen')) ?>"><img src="/image/ui/cancel.svg" alt="<?= e(t('Löschen')) ?>"></button></form></td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
</table>
