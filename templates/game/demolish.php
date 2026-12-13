<?php
/** @var string $csrf */
/** @var string $type */
/** @var \MarsBattle\Game\Catalog $catalog */
?>
<h1 class="page-title"><?= e(t('Abriss: {building}', ['building' => $catalog->buildingLabel($type)])) ?></h1>
<div class="center">
    <img src="/image/buildings/demolish-confirm.svg" alt="">
    <p><?= t('Möchtest du das Gebäude <strong>{building}</strong> wirklich abreißen? Das Feld wird frei, alle Stufen gehen verloren und investierte Rohstoffe werden <strong>nicht</strong> erstattet.', ['building' => e($catalog->buildingLabel($type))]) ?></p>
    <form method="post" action="/game/buildings/<?= e($type) ?>/demolish">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <button type="submit"><?= e(t('Ja, abreißen')) ?></button>
    </form>
    <p><a class="link" href="/game/buildings/<?= e($type) ?>"><?= e(t('Nein, zurück')) ?></a></p>
</div>
