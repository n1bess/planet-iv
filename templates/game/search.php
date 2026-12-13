<?php
/** @var string $term */
/** @var string $kind */
/** @var list<array<string, mixed>> $results */
?>
<h1 class="page-title"><?= e(t('Suche')) ?></h1>
<form method="get" action="/game/search" class="center">
    <input type="text" name="begriff" value="<?= e($term) ?>" minlength="2" required aria-label="<?= e(t('Suchbegriff')) ?>">
    <select name="art" aria-label="<?= e(t('Suchen nach')) ?>">
        <option value="spieler" <?= $kind === 'spieler' ? 'selected' : '' ?>><?= e(t('Spieler')) ?></option>
        <option value="allianzen" <?= $kind === 'allianzen' ? 'selected' : '' ?>><?= e(t('Allianzen')) ?></option>
    </select>
    <button type="submit"><?= e(t('Suchen')) ?></button>
</form>

<?php if ($term !== ''): ?>
    <table class="row">
        <?php if ($results === []): ?>
            <tr><td><?= e($kind === 'allianzen' ? t('Es wurden keine Allianzen unter dem Suchbegriff „{term}“ gefunden.', ['term' => $term]) : t('Es wurden keine Spieler unter dem Suchbegriff „{term}“ gefunden.', ['term' => $term])) ?></td></tr>
        <?php elseif ($kind === 'allianzen'): ?>
            <tr class="tbl-head"><th><?= e(t('Tag')) ?></th><th><?= e(t('Name')) ?></th><th><?= e(t('Mitglieder')) ?></th></tr>
            <?php foreach ($results as $row): ?>
                <tr><td><a class="link" href="/alliance/<?= e(rawurlencode((string) $row['tag'])) ?>"><?= e($row['tag']) ?></a></td><td><?= e($row['name']) ?></td><td><?= e($row['members']) ?></td></tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr class="tbl-head"><th><?= e(t('Spieler')) ?></th><th><?= e(t('Allianz')) ?></th><th><?= e(t('Punkte')) ?></th><th></th></tr>
            <?php foreach ($results as $row): ?>
                <tr>
                    <td><a class="link" href="/player/<?= e(rawurlencode((string) $row['name'])) ?>"><?= e($row['name']) ?></a></td>
                    <td><?= e($row['alliance_tag'] ?? '') ?></td>
                    <td><?= e(fmt((int) $row['points'])) ?></td>
                    <td><a class="link" href="/game/messages/new?an=<?= e(rawurlencode((string) $row['name'])) ?>"><?= e(t('Nachricht')) ?></a></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
<?php endif; ?>
