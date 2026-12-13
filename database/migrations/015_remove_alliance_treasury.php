<?php

declare(strict_types=1);

use MarsBattle\Core\Database;

/*
 * Die Allianzkasse entfällt – Credits lassen sich ohnehin direkt an jeden Spieler überweisen.
 * Ein verbliebenes Guthaben geht an den Startsektor eines Allianz-Administrators (sonst eines Mitglieds),
 * damit keine Credits verloren gehen. Danach verschwinden die Kassen-Einträge im Logbuch und die Spalte.
 */
return static function (Database $db): void {
    foreach ($db->fetchAll('SELECT id, treasury FROM alliances WHERE treasury > 0') as $alliance) {
        $sectorId = $db->fetchInt(
            'SELECT s.id FROM users u JOIN sectors s ON s.id = u.home_sector_id
             WHERE u.alliance_id = ? ORDER BY u.alliance_admin DESC, u.id LIMIT 1',
            [(int) $alliance['id']],
        );
        if ($sectorId > 0) {
            $db->execute('UPDATE sectors SET geld = geld + ? WHERE id = ?', [(float) $alliance['treasury'], $sectorId]);
        }
    }
    $db->execute("DELETE FROM alliance_log WHERE category = 'finanzen'");
    $db->execute('ALTER TABLE alliances DROP COLUMN treasury');
};
