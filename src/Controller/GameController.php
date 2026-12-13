<?php

declare(strict_types=1);

namespace MarsBattle\Controller;

use MarsBattle\Http\Context;
use MarsBattle\Http\Request;
use MarsBattle\Http\Response;

/** Startseite im Spiel, Sektoren, Gebäude, Einheiten, Forschung und Aufträge. */
final class GameController extends Controller
{
    public function dashboard(Request $request, Context $context): Response
    {
        $userId = $context->userId();
        $editSector = $request->queryInt('umbenennen');
        $this->app->achievements()->check($userId);

        return $this->game($context, 'game/dashboard', 'Start', [
            'sectors' => $this->app->sectors()->sectorsOf($userId),
            'editSector' => $editSector,
            'movements' => $this->app->movements()->forUser($userId),
            'latestPosts' => $this->app->forum()->latestPosts(),
            'expansionCost' => $this->app->sectors()->expansionCost($userId),
            'playerCount' => $this->app->db->fetchInt('SELECT COUNT(*) FROM users WHERE activated_at IS NOT NULL'),
            'quest' => $this->app->quests()->current($userId),
        ]);
    }

    /** Alle Erfolge mit Abzeichen, Datum bzw. Fortschritt. */
    public function achievements(Request $request, Context $context): Response
    {
        $userId = $context->userId();
        $this->app->achievements()->check($userId);

        return $this->game($context, 'game/achievements', 'Erfolge', [
            'earned' => $this->app->achievements()->earned($userId),
            'progress' => $this->app->achievements()->progress($userId),
        ]);
    }

    public function claimQuest(Request $request, Context $context): Response
    {
        $title = $this->app->quests()->claim($context->userId(), $context->sectorId());

        return $this->redirect('/game', 'Aufgabe „{title}“ erledigt – die Belohnung liegt im aktiven Sektor.', ['title' => $title]);
    }

    public function switchSector(Request $request, Context $context): Response
    {
        $sector = $this->app->sectors()->requireOwned($context->userId(), $request->inputInt('sector'));
        $this->app->session->set('sector_id', (int) $sector['id']);

        return Response::redirect('/game/sector-view');
    }

    public function renameSector(Request $request, Context $context): Response
    {
        $this->app->sectors()->rename($context->userId(), $request->inputInt('sector'), $request->input('name'));

        return $this->redirect('/game', 'Der Sektorname wurde erfolgreich umbenannt.');
    }

    public function sectorView(Request $request, Context $context): Response
    {
        $sectorId = $context->sectorId();
        $sectors = $this->app->sectors();
        $mode = $request->query('ansicht', (string) ($context->user['sector_view'] ?? 'grafik'));

        return $this->game($context, 'game/sector', 'Sektoransicht', [
            'fields' => $sectors->fields($sectorId),
            'fieldCount' => $this->app->catalog()->worldInt('fields_per_sector'),
            'upgradeOrder' => $sectors->currentOrder($sectorId, 'upgrade'),
            'buildOrder' => $sectors->currentOrder($sectorId, 'build'),
            'mode' => $mode === 'tabelle' ? 'tabelle' : 'grafik',
        ]);
    }

    public function buildForm(Request $request, Context $context): Response
    {
        $sectorId = $context->sectorId();
        $field = $request->queryInt('feld');
        $innerFields = $this->app->catalog()->world('inner_fields');

        return $this->game($context, 'game/build', 'Gebäude errichten', [
            'field' => $field,
            'innerField' => is_array($innerFields) && in_array($field, $innerFields, true),
            'buildable' => $this->app->sectors()->buildable($sectorId),
            'buildOrder' => $this->app->sectors()->currentOrder($sectorId, 'build'),
            'fieldTaken' => isset($this->app->sectors()->fields($sectorId)[$field]),
        ]);
    }

    public function build(Request $request, Context $context): Response
    {
        $type = $request->input('type');
        $this->app->sectors()->build($context->userId(), $context->sectorId(), $type, $request->inputInt('field'));

        return $this->redirect('/game/sector-view', $this->app->catalog()->buildingLabel($type) . ' wird gebaut.');
    }

    public function building(Request $request, Context $context): Response
    {
        $type = $request->param('type');
        $catalog = $this->app->catalog();
        if (!$catalog->isBuilding($type)) {
            return $this->notFound();
        }
        $sectorId = $context->sectorId();
        $userId = $context->userId();
        $sectors = $this->app->sectors();
        $level = $sectors->level($sectorId, $type);
        $tab = $request->query('tab');

        $data = [
            'type' => $type,
            'building' => $catalog->building($type),
            'level' => $level,
            'nextCost' => $catalog->buildingCost($type, $level + 1),
            'upgradeOrder' => $sectors->currentOrder($sectorId, 'upgrade'),
            'tab' => $tab,
        ];

        if ($level > 0) {
            $units = $this->app->units();
            $data['unitTypes'] = $catalog->unitsBuiltIn($type);
            $data['availableUnits'] = $units->available($type, $level);
            $data['busySlots'] = $units->busySlots($sectorId, $type);
            $data['inTraining'] = $units->inTraining($sectorId, $type);
            $data['sectorUnits'] = $units->inSector($sectorId);

            switch ($type) {
                case 'habitatring':
                case 'zentrale':
                    $data['expansionPoints'] = (float) ($context->user['expansion_points'] ?? 0);
                    $data['expansionCost'] = $sectors->expansionCost($userId);
                    $data['expansionPerDay'] = $this->app->economy()->expansionPerDay($userId);
                    break;
                case 'forschungskuppel':
                    $research = $this->app->research();
                    $data['researchLevels'] = $research->levels($userId);
                    $data['researchOrder'] = $research->current($userId);
                    $data['research'] = $research;
                    break;
                case 'datenkern':
                    $finance = $this->app->finance();
                    $data['investments'] = $finance->investments($userId);
                    $data['hackReports'] = $finance->hackReports($userId);
                    break;
                case 'raumhafen':
                    $market = $this->app->market();
                    $data['spaceports'] = $market->spaceports((int) ($context->sector['x'] ?? 0), (int) ($context->sector['y'] ?? 0));
                    $portId = $request->queryInt('hafen');
                    $data['spaceport'] = $portId > 0 ? $market->spaceport($portId) : null;
                    $data['offers'] = $portId > 0 ? $market->offers($portId, $request->query('ware')) : [];
                    break;
            }
        }

        return $this->game($context, 'game/building', $catalog->buildingLabel($type), $data);
    }

    public function upgrade(Request $request, Context $context): Response
    {
        $type = $request->param('type');
        $this->app->sectors()->upgrade($context->userId(), $context->sectorId(), $type);

        return $this->redirect('/game/buildings/' . $type, 'Das Upgrade wurde in Auftrag gegeben.');
    }

    public function demolishForm(Request $request, Context $context): Response
    {
        $type = $request->param('type');
        if (!$this->app->catalog()->isBuilding($type)) {
            return $this->notFound();
        }

        return $this->game($context, 'game/demolish', 'Abriss', ['type' => $type]);
    }

    public function demolish(Request $request, Context $context): Response
    {
        $type = $request->param('type');
        $this->app->sectors()->demolish($context->userId(), $context->sectorId(), $type);

        return $this->redirect('/game/sector-view', $this->app->catalog()->buildingLabel($type) . ' wurde abgerissen.');
    }

    public function orderUnits(Request $request, Context $context): Response
    {
        $type = $request->input('type');
        $count = $this->app->units()->order($context->userId(), $context->sectorId(), $type, $request->inputInt('quantity', 1));
        $building = $this->app->catalog()->unit($type)['building'];

        return $this->redirect('/game/buildings/' . $building, '{n} × {unit} in Auftrag gegeben.', [
            'n' => $count,
            'unit' => $this->app->catalog()->unitLabel($type),
        ]);
    }

    public function research(Request $request, Context $context): Response
    {
        $type = $request->input('type');
        $this->app->research()->start($context->userId(), $context->sectorId(), $type);

        return $this->redirect('/game/buildings/forschungskuppel', '{tech} wird erforscht.', ['tech' => $this->app->catalog()->research($type)['label']]);
    }

    public function foundSector(Request $request, Context $context): Response
    {
        $this->app->sectors()->found($context->userId(), $request->inputInt('x'), $request->inputInt('y'), $request->input('name'));

        return $this->redirect('/game', 'Der neue Sektor wurde gegründet.');
    }

    public function orders(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/orders', 'Aufträge', [
            'orders' => $this->app->orders()->forUser($context->userId()),
        ]);
    }

    public function cancelOrder(Request $request, Context $context): Response
    {
        $order = $this->app->orders()->cancel($context->userId(), $request->paramInt('id'));
        if ($order['kind'] === 'unit') {
            // Der frei gewordene Ausbildungsplatz geht an die nächste wartende Einheit.
            $this->app->units()->reschedule((int) $order['sector_id'], (string) $order['category'], $this->app->clock->now());
        }

        return $this->redirect('/game/orders', 'Der Auftrag wurde abgebrochen.');
    }

    public function cancelQueue(Request $request, Context $context): Response
    {
        $count = $this->app->units()->cancelQueue($context->userId(), $request->inputInt('sector'), $request->input('type'));

        return $this->redirect('/game/orders', 'Aus der Warteschlange entfernt: {n} × {unit}. Die Kosten wurden erstattet.', [
            'n' => $count,
            'unit' => $this->app->catalog()->unitLabel($request->input('type')),
        ]);
    }

    public function buildings(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/buildings', 'Gebäudeübersicht', [
            'levels' => $this->app->economy()->buildingLevels($context->sectorId()),
        ]);
    }

    public function wiki(Request $request, Context $context): Response
    {
        // Englische Kapitelnamen in der Adresse, intern weiter die bisherigen Kennungen.
        $page = array_flip(\MarsBattle\Http\LegacyPaths::WIKI)[$request->param('page')] ?? $request->param('page');
        $catalog = $this->app->catalog();
        $known = ['', 'rohstoffe', 'gebaeude', 'einheiten', 'forschung', 'wetter', 'operationen', 'seitenaufbau', 'vertraege', 'erfolge', 'faq'];
        if (!in_array($page, $known, true) && !$catalog->isBuilding($page) && !$catalog->isUnit($page) && !$catalog->isResearch($page)) {
            return $this->notFound();
        }

        return $this->game($context, 'game/wiki', 'Wiki', ['page' => $page]);
    }

    public function info(string $template, string $title): callable
    {
        return fn(Request $request, Context $context): Response => $this->game($context, 'game/' . $template, $title);
    }
}
