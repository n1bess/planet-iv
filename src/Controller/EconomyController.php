<?php

declare(strict_types=1);

namespace MarsBattle\Controller;

use MarsBattle\Http\Context;
use MarsBattle\Http\Request;
use MarsBattle\Http\Response;

/** Datenkern (Anlagen, Überweisungen, Hacken) und Raumhafen-Handel. */
final class EconomyController extends Controller
{
    public function invest(Request $request, Context $context): Response
    {
        $this->app->finance()->invest($context->userId(), $context->sectorId(), $request->inputInt('option'), $request->inputInt('capital'));

        return $this->redirect('/game/buildings/datenkern?tab=anlagen', 'Die Credits wurden angelegt.');
    }

    public function payout(Request $request, Context $context): Response
    {
        $amount = $this->app->finance()->payout($context->userId(), $request->paramInt('id'), $context->sectorId());

        return $this->redirect('/game/buildings/datenkern?tab=anlagen', 'Es wurden {amount} ₡ ausgezahlt!', ['amount' => $amount]);
    }

    public function transfer(Request $request, Context $context): Response
    {
        $finance = $this->app->finance();
        $target = $request->input('target');
        if (str_starts_with($target, 'sektor:')) {
            // Eigener Sektor aus der Auswahlliste
            $sector = $this->app->sectors()->requireOwned($context->userId(), (int) substr($target, 7));
            $finance->transferToSector($context->userId(), $context->sectorId(), (int) $sector['x'], (int) $sector['y'], $request->inputInt('amount'));
        } elseif ($target === 'koordinaten') {
            $finance->transferToSector($context->userId(), $context->sectorId(), $request->inputInt('x'), $request->inputInt('y'), $request->inputInt('amount'));
        } else {
            $finance->transfer($context->userId(), $context->sectorId(), $request->input('recipient'), $request->inputInt('amount'));
        }

        return $this->redirect('/game/buildings/datenkern?tab=ueberweisung', 'Die Überweisung wurde ausgeführt.');
    }

    public function hack(Request $request, Context $context): Response
    {
        $kind = $request->input('kind');
        $kind = in_array($kind, ['gebaeude', 'lager', 'einheiten'], true) ? $kind : 'gebaeude';
        $result = $this->app->finance()->hack($context->userId(), $context->sectorId(), $request->inputInt('x'), $request->inputInt('y'), $kind);

        return match ($result['result']) {
            'erfolg' => $this->redirect('/game/hack-report/' . (int) $result['report_id'], 'Der Hackangriff war erfolgreich!'),
            'fehlschlag' => $this->error('/game/buildings/datenkern?tab=hacken', 'Der Hackangriff ist fehlgeschlagen. Der Gegner kennt die Herkunft nicht.'),
            default => $this->error('/game/buildings/datenkern?tab=hacken', 'Der Hackangriff ist fehlgeschlagen – und der Gegner hat dich enttarnt!'),
        };
    }

    public function hackReport(Request $request, Context $context): Response
    {
        $report = $this->app->finance()->hackReport($context->userId(), $request->paramInt('id'));
        if ($report === null) {
            return $this->notFound();
        }

        return $this->game($context, 'game/hack_report', 'Hackbericht', ['report' => $report]);
    }

    public function createOffer(Request $request, Context $context): Response
    {
        $port = $request->inputInt('spaceport');
        $this->app->market()->createOffer(
            $context->userId(),
            $context->sectorId(),
            $port,
            $request->input('resource'),
            $request->inputInt('quantity'),
            (float) str_replace(',', '.', $request->input('price')),
        );

        return $this->redirect('/game/buildings/raumhafen?hafen=' . $port, 'Dein Angebot wurde eingestellt.');
    }

    public function withdrawOffer(Request $request, Context $context): Response
    {
        $this->app->market()->withdraw($context->userId(), $request->paramInt('id'));

        return $this->redirect('/game/buildings/raumhafen', 'Dein Angebot wurde zurückgezogen.');
    }

    public function buy(Request $request, Context $context): Response
    {
        $this->app->market()->buy($context->userId(), $context->sectorId(), $request->paramInt('id'), $request->inputInt('quantity'));

        return $this->redirect('/game/buildings/raumhafen?hafen=' . $request->inputInt('spaceport'), 'Gekauft! Die Ware ist per Fregatte unterwegs.');
    }
}
