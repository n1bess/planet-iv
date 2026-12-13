<?php

declare(strict_types=1);

namespace MarsBattle\Controller;

use MarsBattle\Game\MovementService;
use MarsBattle\Game\WorldService;
use MarsBattle\Http\Context;
use MarsBattle\Http\Request;
use MarsBattle\Http\Response;

/** Truppenübersicht, Operationen und Karte. */
final class MilitaryController extends Controller
{
    public function troops(Request $request, Context $context): Response
    {
        $userId = $context->userId();
        $sectors = $this->app->db->fetchAll('SELECT id, name, x, y FROM sectors WHERE user_id = ? ORDER BY id', [$userId]);
        $units = [];
        foreach ($sectors as $sector) {
            $units[(int) $sector['id']] = $this->app->units()->inSector((int) $sector['id']);
        }

        return $this->game($context, 'game/troops', 'Truppenübersicht', [
            'sectorList' => $sectors,
            'units' => $units,
            'movements' => $this->app->movements()->forUser($userId),
        ]);
    }

    /** Formular für eine neue Operation; Ziel und Auftrag können von der Karte aus vorbelegt werden (?x=&y=&art=). */
    public function operations(Request $request, Context $context): Response
    {
        $x = $request->queryInt('x');
        $y = $request->queryInt('y');
        $kind = $request->query('art');
        $target = $x > 0 && $y > 0
            ? $this->app->db->fetch(
                'SELECT s.name, s.x, s.y, s.user_id, u.name AS owner_name FROM sectors s JOIN users u ON u.id = s.user_id WHERE s.x = ? AND s.y = ?',
                [$x, $y],
            )
            : null;

        return $this->game($context, 'game/operations', 'Operationen', [
            'sectorUnits' => $this->app->units()->inSector($context->sectorId()),
            'plan' => null,
            'target' => $target,
            'input' => [
                'x' => $x,
                'y' => $y,
                'kind' => array_key_exists($kind, MovementService::KINDS) ? $kind : 'transport',
                'units' => [],
                'cargo' => [],
            ],
        ]);
    }

    /**
     * Kampfrechner (nur lesend, daher GET): Angreifer a_<typ>, Verteidiger d_<typ>, Forschungsstufen waffen/panzer.
     * Ohne Angaben werden die eigenen Kampfeinheiten des aktiven Sektors als Angreifer vorbelegt;
     * ?eigene=verteidigung prüft stattdessen die Verteidigung des eigenen Sektors.
     */
    public function calculator(Request $request, Context $context): Response
    {
        $catalog = $this->app->catalog();
        $attackTypes = array_values(array_filter($catalog->unitTypes(), static fn(string $t): bool => ($catalog->unit($t)['attack'] > 0 || $catalog->unit($t)['cargo'] > 0) && $catalog->unit($t)['speed'] > 0));
        $defenseTypes = array_values(array_filter($catalog->unitTypes(), static fn(string $t): bool => $catalog->unit($t)['defense'] > 0));
        $own = $this->app->units()->inSector($context->sectorId());
        $levels = $this->app->economy()->researchLevels($context->userId());
        $ownDefense = $request->query('eigene') === 'verteidigung';
        $submitted = $request->query('rechnen') !== '';

        $fromQuery = static function (string $prefix, array $types) use ($request): array {
            $units = [];
            foreach ($types as $type) {
                $units[$type] = max(0, min(1_000_000, $request->queryInt($prefix . $type)));
            }

            return $units;
        };
        $attackers = $fromQuery('a_', $attackTypes);
        if (!$submitted && !$ownDefense && array_sum($attackers) === 0) {
            // Vorbelegt werden nur Kampfeinheiten; Transporter für die Beute trägt man selbst ein.
            foreach ($attackTypes as $type) {
                $attackers[$type] = $catalog->unit($type)['attack'] > 0 ? ($own[$type] ?? 0) : 0;
            }
        }
        $defenders = $fromQuery('d_', $defenseTypes);
        if ($ownDefense) {
            foreach ($defenseTypes as $type) {
                $defenders[$type] = $own[$type] ?? 0;
            }
        }
        $weapons = $submitted || $request->query('waffen') !== '' ? $request->queryInt('waffen') : ($levels['waffentechnik'] ?? 0);
        $armour = $submitted || $request->query('panzer') !== '' ? $request->queryInt('panzer') : ($ownDefense ? ($levels['verbundpanzerung'] ?? 0) : 0);
        $max = $catalog->researchMaxLevel();
        $weapons = min(max(0, $weapons), $max);
        $armour = min(max(0, $armour), $max);

        return $this->game($context, 'game/calculator', 'Kampfrechner', [
            'attackTypes' => $attackTypes,
            'defenseTypes' => $defenseTypes,
            'attackers' => $attackers,
            'defenders' => $defenders,
            'weapons' => $weapons,
            'armour' => $armour,
            'maxLevel' => $max,
            'plunderPercent' => (int) $catalog->combatFloat('plunder_percent'),
            'result' => array_sum($attackers) + array_sum($defenders) > 0
                ? $this->app->combat()->simulate($attackers, $defenders, $weapons, $armour)
                : null,
        ]);
    }

    /** Erster Schritt: Operation berechnen und zur Bestätigung anzeigen. */
    public function planOperation(Request $request, Context $context): Response
    {
        $units = $this->unitInput($request);
        $kind = $request->input('kind');
        $plan = $this->app->movements()->plan($context->userId(), $context->sectorId(), $request->inputInt('x'), $request->inputInt('y'), $kind, $units);

        return $this->game($context, 'game/operations', 'Operationen', [
            'sectorUnits' => $this->app->units()->inSector($context->sectorId()),
            'plan' => $plan,
            'input' => [
                'x' => $request->inputInt('x'),
                'y' => $request->inputInt('y'),
                'kind' => $kind,
                'units' => $units,
                'cargo' => $this->cargoInput($request),
            ],
        ]);
    }

    public function dispatch(Request $request, Context $context): Response
    {
        $this->app->movements()->dispatch(
            $context->userId(),
            $context->sectorId(),
            $request->inputInt('x'),
            $request->inputInt('y'),
            $request->input('kind'),
            $this->unitInput($request),
            $this->cargoInput($request),
        );

        return $this->redirect('/game/troops', 'Die Operation wurde gestartet.');
    }

    public function recall(Request $request, Context $context): Response
    {
        $this->app->movements()->recall($context->userId(), $request->paramInt('id'));

        return $this->redirect('/game/troops', 'Die Einheiten kehren um.');
    }

    /** @return array<string, int> */
    private function unitInput(Request $request): array
    {
        $units = [];
        foreach ($this->app->catalog()->mobileUnitTypes() as $type) {
            $quantity = $request->inputInt('unit_' . $type);
            if ($quantity > 0) {
                $units[$type] = $quantity;
            }
        }

        return $units;
    }

    /** @return array{stahl: int, wasser: int, uran: int} */
    private function cargoInput(Request $request): array
    {
        return [
            'stahl' => max(0, $request->inputInt('stahl')),
            'wasser' => max(0, $request->inputInt('wasser')),
            'uran' => max(0, $request->inputInt('uran')),
        ];
    }

    public function map(Request $request, Context $context): Response
    {
        $x = $request->queryInt('x', (int) ($context->sector['x'] ?? 25));
        $y = $request->queryInt('y', (int) ($context->sector['y'] ?? 25));

        $zoom = $request->query('zoom');
        $zoom = array_key_exists($zoom, WorldService::MAP_ZOOM) ? $zoom : 'normal';

        return $this->game($context, 'game/map', 'Karte', [
            'map' => $this->app->world()->mapWindow($x, $y, WorldService::MAP_ZOOM[$zoom]),
            'zoom' => $zoom,
            'bookmarks' => $this->app->world()->bookmarks($context->userId()),
        ]);
    }

    public function addBookmark(Request $request, Context $context): Response
    {
        $x = $request->inputInt('x');
        $y = $request->inputInt('y');
        $this->app->world()->addBookmark($context->userId(), $x, $y, $request->input('note'));

        return $this->redirect(sprintf('/game/map?x=%d&y=%d', $x, $y), 'Die Koordinaten wurden vorgemerkt.');
    }

    public function deleteBookmark(Request $request, Context $context): Response
    {
        $this->app->world()->deleteBookmark($context->userId(), $request->paramInt('id'));

        return $this->redirect('/game/map');
    }

    public function ranking(Request $request, Context $context): Response
    {
        $alliances = $request->param('type') === 'alliances';
        $sort = in_array($request->query('sortierung'), ['militaer', 'wirtschaft'], true) ? $request->query('sortierung') : 'punkte';

        return $this->game($context, 'game/ranking', 'Rangliste', [
            'alliances' => $alliances,
            'sort' => $sort,
            'ranking' => $alliances
                ? $this->app->world()->allianceRanking($request->queryInt('seite', 1))
                : $this->app->world()->playerRanking($request->queryInt('seite', 1), $sort),
        ]);
    }

    public function search(Request $request, Context $context): Response
    {
        $term = $request->query('begriff');
        $kind = $request->query('art', 'spieler') === 'allianzen' ? 'allianzen' : 'spieler';

        return $this->game($context, 'game/search', 'Suche', [
            'term' => $term,
            'kind' => $kind,
            'results' => $term === '' ? [] : ($kind === 'allianzen'
                ? $this->app->world()->searchAlliances($term)
                : $this->app->world()->searchPlayers($term)),
        ]);
    }
}
