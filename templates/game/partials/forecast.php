<?php
/** Wettervorhersage der Wetterstation (Liste der nächsten Tage). */
/** @var list<array{day: int, weather: array{key: string, label: string, icon: string, travel_modifier: int, production_modifier: int, grounds_air: bool, blinds_relay: bool, solar: int, description: string}}> $forecast */
?>
<ul class="forecast">
    <?php foreach ($forecast as $i => $entry): ?>
        <?php $w = $entry['weather']; ?>
        <li class="forecast-day weather-<?= e($w['key']) ?>">
            <img src="/image/weather/<?= e($w['icon']) ?>" alt="">
            <div>
                <strong><?= e($i === 0 ? t('Morgen') : date_only($entry['day'])) ?>: <?= e($w['label']) ?></strong>
                <div class="small muted">
                    <?= e(t('Reisezeit +{travel} % · Förderung {production} % · Solarpark {solar} %', [
                        'travel' => $w['travel_modifier'],
                        'production' => $w['production_modifier'] === 0 ? '±0' : (string) $w['production_modifier'],
                        'solar' => $w['solar'],
                    ])) ?>
                    <?php if ($w['grounds_air']): ?><br><span class="warn"><?= e(t('Flugeinheiten können nicht starten.')) ?></span><?php endif; ?>
                    <?php if ($w['blinds_relay']): ?><br><span class="warn"><?= e(t('Orbital-Relais gestört.')) ?></span><?php endif; ?>
                </div>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
