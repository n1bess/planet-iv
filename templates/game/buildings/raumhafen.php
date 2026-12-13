<?php
/** @var string $csrf */
/** @var array<string, mixed> $user */
/** @var list<array<string, mixed>> $spaceports */
/** @var array<string, mixed>|null $spaceport */
/** @var list<array<string, mixed>> $offers */
$labels = ['stahl' => t('Stahl'), 'wasser' => t('Wasser'), 'uran' => t('Uran')];
?>
<h2 class="section"><?= e(t('Raumhafen-Handel')) ?></h2>
<table class="row">
    <tr class="tbl-head"><th><?= e(t('Raumhafen')) ?></th><th><?= e(t('Koordinaten')) ?></th><th><?= e(t('Entfernung')) ?></th><th><?= e(t('Angebote')) ?></th></tr>
    <?php foreach ($spaceports as $port): ?>
        <tr>
            <td><a class="link" href="/game/buildings/raumhafen?hafen=<?= (int) $port['id'] ?>"><?= e($port['name']) ?></a></td>
            <td>(<?= e($port['x']) ?>|<?= e($port['y']) ?>)</td>
            <td><?= e(t('{n} Felder', ['n' => fmt((float) $port['distance'], 1)])) ?></td>
            <td><?= e($port['offers']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<?php if ($spaceport !== null): ?>
    <h2 class="section"><?= e($spaceport['name']) ?> – <?= e(t('Angebote')) ?></h2>
    <div class="tabs">
        <a class="link" href="?hafen=<?= (int) $spaceport['id'] ?>"><?= e(t('Alle')) ?></a>
        <?php foreach ($labels as $resource => $label): ?>
            <a class="link" href="?hafen=<?= (int) $spaceport['id'] ?>&amp;ware=<?= $resource ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <?php if ($offers === []): ?>
        <p class="muted"><?= e(t('Derzeit gibt es hier keine Angebote.')) ?></p>
    <?php else: ?>
        <table class="row">
            <tr class="tbl-head"><th><?= e(t('Anbieter')) ?></th><th><?= e(t('Ware')) ?></th><th><?= e(t('Menge')) ?></th><th><?= e(t('Preis / Einheit')) ?></th><th></th></tr>
            <?php foreach ($offers as $offer): ?>
                <tr>
                    <td><?= e($offer['seller_name']) ?></td>
                    <td><?= e($labels[(string) $offer['resource']] ?? $offer['resource']) ?></td>
                    <td><?= e(fmt((int) $offer['quantity'])) ?></td>
                    <td><?= e(fmt((float) $offer['price_per_unit'], 2)) ?> ₡</td>
                    <td>
                        <?php if ((int) $offer['seller_id'] === (int) $user['id']): ?>
                            <form method="post" action="/game/spaceport/offer/<?= (int) $offer['id'] ?>/withdraw">
                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                <button type="submit" class="link-button"><?= e(t('Zurückziehen')) ?></button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="/game/spaceport/offer/<?= (int) $offer['id'] ?>/buy">
                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="spaceport" value="<?= (int) $spaceport['id'] ?>">
                                <input type="number" class="short" name="quantity" min="1" max="<?= (int) $offer['quantity'] ?>" required aria-label="<?= e(t('Menge')) ?>">
                                <button type="submit"><?= e(t('Kaufen')) ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h2 class="section"><?= e(t('Eigenes Angebot einstellen')) ?></h2>
    <form method="post" action="/game/spaceport/offer">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="spaceport" value="<?= (int) $spaceport['id'] ?>">
        <table class="form">
            <tr><td><?= e(t('Ware')) ?></td><td><select name="resource"><?php foreach ($labels as $resource => $label): ?><option value="<?= $resource ?>"><?= e($label) ?></option><?php endforeach; ?></select></td></tr>
            <tr><td><?= e(t('Menge')) ?></td><td><input type="number" name="quantity" min="1" required></td></tr>
            <tr><td><?= e(t('Preis pro Einheit')) ?></td><td><input type="text" name="price" inputmode="decimal" required> ₡</td></tr>
            <tr><td></td><td><button type="submit"><?= e(t('Anbieten')) ?></button></td></tr>
        </table>
    </form>
    <p class="small muted"><?= e(t('Die Ware wird sofort aus diesem Sektor reserviert. Käufer erhalten sie per Fregatte, du bekommst die Credits direkt.')) ?></p>
<?php endif; ?>
