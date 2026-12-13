<?php

declare(strict_types=1);

use MarsBattle\Core\Database;
use MarsBattle\Game\Catalog;
use MarsBattle\Game\PointsService;

/*
 * Stufe 1 einiger Gebäude ist günstiger geworden (alle Gebäude in den ersten Tagen erreichbar). Punkte richten
 * sich nach den Kosten des Besitzes – deshalb einmal für alle Spieler neu berechnen.
 */
return static function (Database $db): void {
    $catalog = Catalog::load(dirname(__DIR__, 2) . '/config/game.php');
    (new PointsService($db, $catalog))->recalculateAll();
};
