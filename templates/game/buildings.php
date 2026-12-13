<?php
/** @var array<string, int> $levels */
/** @var \MarsBattle\Game\Catalog $catalog */
?>
<h1 class="page-title"><?= e(t('Gebäudeübersicht')) ?></h1>
<table class="list">
    <?php foreach ($catalog->buildingsByCategory() as $category => $types): ?>
        <tr><th colspan="3" class="small left"><?= e($category) ?></th></tr>
        <?php foreach ($types as $type): ?>
            <?php $building = $catalog->building($type); ?>
            <tr>
                <td><a href="/game/buildings/<?= e($type) ?>"><img class="avatar building-thumb" src="<?= e($building['image']) ?>" alt=""></a></td>
                <td><a class="link" href="/game/buildings/<?= e($type) ?>"><strong><?= e($building['label']) ?></strong></a><br>
                    <span class="small muted"><?= e($building['description']) ?></span></td>
                <td class="nowrap"><?= isset($levels[$type]) ? e(t('Stufe {level}', ['level' => $levels[$type]])) : '<span class="muted">' . e(t('nicht gebaut')) . '</span>' ?></td>
            </tr>
        <?php endforeach; ?>
    <?php endforeach; ?>
</table>
