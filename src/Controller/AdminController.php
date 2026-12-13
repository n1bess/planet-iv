<?php

declare(strict_types=1);

namespace MarsBattle\Controller;

use MarsBattle\Http\Context;
use MarsBattle\Http\Request;
use MarsBattle\Http\Response;

/** Adminkonsole: Übersicht mit Statistik, Spielerverwaltung, Multi-Accounts, Moderation, Protokoll. */
final class AdminController extends Controller
{
    public function overview(Request $request, Context $context): Response
    {
        $threshold = $this->app->clock->now() - $this->app->catalog()->worldInt('online_threshold');

        return $this->game($context, 'game/admin/overview', 'Administration', [
            'stats' => $this->app->admin()->statistics(),
            'registrations' => $this->app->admin()->registrationsPerDay(),
            'online' => $this->app->db->fetchAll('SELECT id, name, last_active_at, last_ip FROM users WHERE last_active_at >= ? ORDER BY name', [$threshold]),
            'maintenance' => $this->app->maintenance()->state(),
        ]);
    }

    /** Serverlast: Kontingent des Accounts, Verlauf der letzten Stunde, Server, Speicher, Datenbank, PHP, Cronjob. */
    public function server(Request $request, Context $context): Response
    {
        $start = hrtime(true);
        $status = $this->app->serverStatus();
        $now = $this->app->clock->now();

        return $this->game($context, 'game/admin/server', 'Administration', [
            'account' => $status->account(),
            'system' => $status->system(),
            'storage' => $status->storage(),
            'database' => $status->database(),
            'php' => $status->php(),
            'gameStatus' => $status->game($now),
            'history' => $status->history(),
            'now' => $now,
            'renderMs' => (hrtime(true) - $start) / 1e6,
        ]);
    }

    public function players(Request $request, Context $context): Response
    {
        $term = $request->query('suche');

        return $this->game($context, 'game/admin/players', 'Administration', [
            'term' => $term,
            'players' => $this->app->admin()->search($term),
            'now' => $this->app->clock->now(),
        ]);
    }

    public function player(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/admin/player', 'Administration', [
            'player' => $this->app->admin()->player($request->paramInt('id')),
            'now' => $this->app->clock->now(),
        ]);
    }

    public function warn(Request $request, Context $context): Response
    {
        $id = $request->paramInt('id');
        $this->app->admin()->warn($context->userId(), $id, $request->input('text'));

        return $this->redirect('/game/admin/players/' . $id, 'Die Verwarnung wurde verschickt.');
    }

    public function ban(Request $request, Context $context): Response
    {
        $id = $request->paramInt('id');
        $days = $request->input('duration') === 'dauerhaft' ? null : $request->inputInt('days');
        $this->app->admin()->ban($context->userId(), $id, $days, $request->input('reason'));

        return $this->redirect('/game/admin/players/' . $id, 'Der Spieler wurde gesperrt.');
    }

    public function unban(Request $request, Context $context): Response
    {
        $id = $request->paramInt('id');
        $this->app->admin()->unban($context->userId(), $id);

        return $this->redirect('/game/admin/players/' . $id, 'Die Sperre wurde aufgehoben.');
    }

    public function role(Request $request, Context $context): Response
    {
        $id = $request->paramInt('id');
        $this->app->admin()->setRole($context->userId(), $id, $request->inputInt('role'));

        return $this->redirect('/game/admin/players/' . $id, 'Die Rolle wurde geändert.');
    }

    public function passwordReset(Request $request, Context $context): Response
    {
        $id = $request->paramInt('id');
        $this->app->admin()->sendPasswordReset($context->userId(), $id);

        return $this->redirect('/game/admin/players/' . $id, 'Der Link zum Zurücksetzen des Passworts wurde verschickt.');
    }

    public function renamePlayer(Request $request, Context $context): Response
    {
        $id = $request->paramInt('id');
        $this->app->admin()->renamePlayer($context->userId(), $id, $request->input('name'));

        return $this->redirect('/game/admin/players/' . $id, 'Der Name wurde geändert.');
    }

    public function renameSector(Request $request, Context $context): Response
    {
        $this->app->admin()->renameSector($context->userId(), $request->paramInt('id'), $request->input('name'));

        return $this->redirect('/game/admin/players/' . $request->inputInt('player'), 'Der Name wurde geändert.');
    }

    public function renameAlliance(Request $request, Context $context): Response
    {
        $this->app->admin()->renameAlliance($context->userId(), $request->paramInt('id'), $request->input('tag'), $request->input('name'));

        return $this->redirect('/game/admin/players/' . $request->inputInt('player'), 'Der Name wurde geändert.');
    }

    public function multiAccounts(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/admin/multis', 'Administration', ['result' => $this->app->admin()->multiAccounts()]);
    }

    public function moderation(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/admin/moderation', 'Administration', [
            'tickets' => $this->app->support()->tickets(),
            'reports' => $this->app->forum()->openReports(),
        ]);
    }

    public function log(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/admin/log', 'Administration', ['entries' => $this->app->admin()->log()]);
    }

    public function broadcast(Request $request, Context $context): Response
    {
        $subject = $request->input('subject');
        $body = $request->input('body');
        if ($subject === '' || $body === '') {
            return $this->error('/game/admin/moderation', 'Betreff und Text dürfen nicht leer sein.');
        }
        $count = $this->app->messenger()->broadcast($subject, $body);
        $this->app->admin()->record($context->userId(), 'broadcast', null, $subject);

        return $this->redirect('/game/admin/moderation', 'Die Rundmail wurde an {count} Spieler verschickt.', ['count' => $count]);
    }

    public function closeTicket(Request $request, Context $context): Response
    {
        $this->app->support()->closeTicket($request->paramInt('id'));

        return $this->redirect('/game/admin/moderation', 'Das Ticket wurde geschlossen.');
    }

    public function resolveReport(Request $request, Context $context): Response
    {
        $this->app->forum()->resolveReport($request->paramInt('id'));

        return $this->redirect('/game/admin/moderation', 'Die Meldung wurde erledigt.');
    }
}
