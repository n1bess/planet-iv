<?php

declare(strict_types=1);

use MarsBattle\Core\Database;
use MarsBattle\Game\WorldService;

/*
 * Neues Vorkommen-Modell: Bestehende Sektoren erhalten Vorkommen nach Grundmenge je
 * Rohstoff × Geländefaktor ihres Standorts (wie neu gegründete Sektoren). Vorkommen
 * werden dabei nie verringert – wer noch mehr übrig hat, behält es.
 */
return static function (Database $db): void {
    $config = require dirname(__DIR__, 2) . '/config/game.php';
    $deposits = $config['deposits'];

    foreach ($db->fetchAll('SELECT id, x, y, deposit_stahl, deposit_wasser, deposit_uran FROM sectors') as $sector) {
        $terrain = WorldService::terrain((int) $sector['x'], (int) $sector['y']);
        $values = [];
        foreach (['stahl', 'wasser', 'uran'] as $resource) {
            [$min, $max] = $deposits['base'][$resource];
            $factor = (float) ($deposits['terrain'][$terrain][$resource] ?? 1.0);
            $values[$resource] = max((float) $sector['deposit_' . $resource], round(random_int($min, $max) * $factor));
        }
        $db->execute(
            'UPDATE sectors SET deposit_stahl = ?, deposit_wasser = ?, deposit_uran = ? WHERE id = ?',
            [$values['stahl'], $values['wasser'], $values['uran'], (int) $sector['id']],
        );
    }
};
