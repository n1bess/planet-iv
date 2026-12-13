<?php

declare(strict_types=1);

use MarsBattle\Core\Database;
use MarsBattle\Game\Catalog;
use MarsBattle\Game\PointsService;

/*
 * Punkte richten sich ab jetzt nach dem aktuellen Besitz (Gebäude und Forschung = Wirtschaft,
 * Einheiten = Militär) statt nach allem, was je ausgegeben wurde. Einmal für alle Spieler neu berechnen.
 */
return static function (Database $db): void {
    $catalog = Catalog::load(dirname(__DIR__, 2) . '/config/game.php');
    (new PointsService($db, $catalog))->recalculateAll();
};
