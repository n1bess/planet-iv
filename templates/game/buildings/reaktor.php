<?php
/** @var array<string, float|int> $rates */
?>
<h2 class="section"><?= e(t('Energiebilanz')) ?></h2>
<table class="list">
    <tr><td><?= e(t('Erzeugung')) ?></td><td><?= e(fmt((int) $rates['energy_production'])) ?> E<?php if ((int) $rates['energy_solar'] > 0): ?> <span class="small muted">(<?= e(t('Kernreaktor {reactor} E + Solarpark {solar} E', ['reactor' => fmt((int) $rates['energy_reactor']), 'solar' => fmt((int) $rates['energy_solar'])])) ?>)</span><?php endif; ?></td></tr>
    <tr><td><?= e(t('Verbrauch aller Gebäude')) ?></td><td><?= e(fmt((int) $rates['energy_demand'])) ?> E</td></tr>
    <tr><td><?= e(t('Versorgung')) ?></td><td><strong><?= e(fmt((float) $rates['energy_percent'])) ?> %</strong>
        <?php if ((float) $rates['energy_percent'] < 100): ?><span class="warn">– <?= e(t('Energiemangel senkt die Produktion aller Gebäude!')) ?></span><?php endif; ?></td></tr>
</table>
