<?php
/** @var \MarsBattle\Core\Imprint $imprint */
/** @var string $country Zusatzzeile für die englische Fassung, sonst leer */
use MarsBattle\Core\Imprint;

?>
<?php if ($imprint->isComplete()): ?>
<p><?= e($imprint->name) ?><br><span class="reversed"><?= e(Imprint::reversed($imprint->street)) ?></span><br><span class="reversed"><?= e(Imprint::reversed($imprint->city)) ?></span><?= $country !== '' ? '<br>' . e($country) : '' ?></p>
<?php else: ?>
<p class="warn"><?= e(t('Die Anbieterangaben fehlen: IMPRINT_NAME, IMPRINT_STREET und IMPRINT_CITY in der .env eintragen.')) ?></p>
<?php endif; ?>
