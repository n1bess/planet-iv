<?php

declare(strict_types=1);

namespace MarsBattle\Controller;

use MarsBattle\Http\Context;
use MarsBattle\Http\Request;
use MarsBattle\Http\Response;

/** Allianzverwaltung und Verträge zwischen Spielern. */
final class AllianceController extends Controller
{
    private function allianceId(Context $context): int
    {
        return (int) ($context->user['alliance_id'] ?? 0);
    }

    public function index(Request $request, Context $context): Response
    {
        $allianceId = $this->allianceId($context);
        if ($allianceId === 0) {
            return $this->game($context, 'game/alliance/none', 'Allianz', ['alliances' => $this->app->alliances()->all()]);
        }
        $alliances = $this->app->alliances();

        return $this->game($context, 'game/alliance/index', 'Allianz', [
            'alliance' => $alliances->find($allianceId),
            'posts' => $alliances->posts($allianceId),
            'isAllianceAdmin' => (int) ($context->user['alliance_admin'] ?? 0) === 1,
        ]);
    }

    public function section(string $template, string $title): callable
    {
        return function (Request $request, Context $context) use ($template, $title): Response {
            $allianceId = $this->allianceId($context);
            if ($allianceId === 0) {
                return $this->error('/game/alliance', 'Du bist in keiner Allianz.');
            }
            $alliances = $this->app->alliances();
            $category = $request->query('kategorie');

            return $this->game($context, 'game/alliance/' . $template, $title, [
                'alliance' => $alliances->find($allianceId),
                'members' => $template === 'members' ? $alliances->members($allianceId) : [],
                'log' => $template === 'log' ? $alliances->logEntries($allianceId, $category) : [],
                'category' => $category,
                'world' => $this->app->world(),
                'isAllianceAdmin' => (int) ($context->user['alliance_admin'] ?? 0) === 1,
            ]);
        };
    }

    public function found(Request $request, Context $context): Response
    {
        $this->app->alliances()->found($context->userId(), $request->input('tag'), $request->input('name'), $request->raw('password'));

        return $this->redirect('/game/alliance', 'Die Allianz wurde erfolgreich gegründet.');
    }

    public function join(Request $request, Context $context): Response
    {
        $this->app->alliances()->join($context->userId(), $request->inputInt('alliance'), $request->raw('password'));

        return $this->redirect('/game/alliance', 'Willkommen in deiner neuen Allianz!');
    }

    public function leave(Request $request, Context $context): Response
    {
        $this->app->alliances()->leave($context->userId());

        return $this->redirect('/game/alliance', 'Du hast die Allianz verlassen.');
    }

    public function dissolve(Request $request, Context $context): Response
    {
        if (!$request->bool('confirm')) {
            return $this->error('/game/alliance/manage', 'Bitte bestätige die Auflösung.');
        }
        $this->app->alliances()->dissolve($context->userId());

        return $this->redirect('/game/alliance', 'Die Allianz wurde aufgelöst.');
    }

    public function post(Request $request, Context $context): Response
    {
        $this->app->alliances()->post($context->userId(), $request->input('body'));

        return Response::redirect('/game/alliance');
    }

    public function settings(Request $request, Context $context): Response
    {
        $this->app->alliances()->updateSettings(
            $context->userId(),
            $request->input('name'),
            $request->input('description'),
            $request->input('website'),
            $request->bool('board_enabled'),
        );

        return $this->redirect('/game/alliance/manage', 'Die Einstellungen wurden gespeichert.');
    }

    public function password(Request $request, Context $context): Response
    {
        $this->app->alliances()->changePassword($context->userId(), $request->raw('password'));

        return $this->redirect('/game/alliance/manage', 'Das Allianzpasswort wurde geändert.');
    }

    public function avatar(Request $request, Context $context): Response
    {
        $this->app->alliances()->uploadAvatar($context->userId(), $request->file('avatar'));

        return $this->redirect('/game/alliance/manage', 'Das Allianzbild wurde hochgeladen.');
    }

    public function member(Request $request, Context $context): Response
    {
        $action = $request->input('action');
        if (!in_array($action, ['rang', 'befoerdern', 'degradieren', 'kick'], true)) {
            return $this->notFound();
        }
        $this->app->alliances()->manageMember($context->userId(), $request->paramInt('id'), $action, $request->input('rank'));

        return $this->redirect('/game/alliance/members', 'Gespeichert.');
    }

    public function deleteLog(Request $request, Context $context): Response
    {
        $this->app->alliances()->deleteLogEntry($context->userId(), $request->paramInt('id'));

        return Response::redirect('/game/alliance/log');
    }

    // ------------------------------------------------------------- Verträge

    public function contracts(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/contracts', 'Verträge', [
            'contracts' => $this->app->contracts()->overview($context->userId()),
        ]);
    }

    public function requestContract(Request $request, Context $context): Response
    {
        $this->app->contracts()->request($context->userId(), $request->input('partner'), $request->input('type'));

        return $this->redirect('/game/contracts', 'Die Vertragsanfrage wurde verschickt.');
    }

    public function contractAction(Request $request, Context $context): Response
    {
        $id = $request->paramInt('id');
        $contracts = $this->app->contracts();
        $message = match ($request->param('action')) {
            'accept' => (function () use ($contracts, $context, $id): string {
                $contracts->accept($context->userId(), $id);

                return 'Der Vertrag wurde geschlossen.';
            })(),
            'decline' => (function () use ($contracts, $context, $id): string {
                $contracts->reject($context->userId(), $id);

                return 'Die Anfrage wurde abgelehnt.';
            })(),
            'withdraw' => (function () use ($contracts, $context, $id): string {
                $contracts->withdraw($context->userId(), $id);

                return 'Die Anfrage wurde zurückgezogen.';
            })(),
            'terminate' => (function () use ($contracts, $context, $id): string {
                $contracts->terminate($context->userId(), $id);

                return 'Der Vertrag wurde gekündigt.';
            })(),
            default => null,
        };

        return $message === null ? $this->notFound() : $this->redirect('/game/contracts', $message);
    }
}
