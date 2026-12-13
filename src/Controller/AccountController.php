<?php

declare(strict_types=1);

namespace MarsBattle\Controller;

use MarsBattle\Http\Context;
use MarsBattle\Http\Request;
use MarsBattle\Http\Response;
use MarsBattle\Service\SupportService;

/** Kontrollzentrum, Support, Urlaubsmodus und Administration. */
final class AccountController extends Controller
{
    public function controlCenter(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/account/index', 'Kontrollzentrum');
    }

    public function accountForm(Request $request, Context $context): Response
    {
        $userId = $context->userId();

        return $this->game($context, 'game/account/account', 'Accountverwaltung', [
            'networks' => $this->app->account()->networks($userId),
            'deputy' => $this->app->account()->deputyName($userId),
            'ownSectors' => $this->app->db->fetchAll('SELECT id, name, x, y FROM sectors WHERE user_id = ? ORDER BY id', [$userId]),
        ]);
    }

    public function updateAccount(Request $request, Context $context): Response
    {
        $userId = $context->userId();
        $account = $this->app->account();
        $messages = ['Deine Einstellungen wurden gespeichert.'];

        // Erst die E-Mail-Adresse: Sie wird mit dem bisherigen Passwort bestätigt.
        if ($account->changeEmail($userId, $request->input('email'), $request->raw('current_password'))) {
            $messages[] = 'Die E-Mail-Adresse wurde geändert.';
        }
        if ($request->raw('new_password') !== '') {
            $epoch = $this->app->auth()->changePassword($userId, $request->raw('current_password'), $request->raw('new_password'), $request->raw('new_password_repeat'));
            // Diese Sitzung bleibt angemeldet (mit neuer ID), alle anderen enden.
            $this->app->session->regenerate();
            $this->app->session->set('session_epoch', $epoch);
            $messages[] = 'Das Passwort wurde geändert.';
        }
        $account->updateSettings($userId, $request->bool('show_tips'), $request->input('sector_view'), $request->inputInt('home_sector'));

        return $this->redirect('/game/control-center/account', implode(' ', $messages));
    }

    public function addNetwork(Request $request, Context $context): Response
    {
        $this->app->account()->addNetwork($context->userId(), $request->input('name'), $request->ip());

        return $this->redirect('/game/control-center/account', 'Das Netzwerk wurde eingetragen.');
    }

    public function removeNetwork(Request $request, Context $context): Response
    {
        $this->app->account()->removeNetwork($context->userId(), $request->paramInt('id'));

        return $this->redirect('/game/control-center/account', 'Der Eintrag wurde beendet.');
    }

    public function setDeputy(Request $request, Context $context): Response
    {
        $this->app->account()->setDeputy($context->userId(), $request->input('name'));

        return $this->redirect('/game/control-center/account', 'Die Vertretung wurde eingetragen.');
    }

    public function removeDeputy(Request $request, Context $context): Response
    {
        $this->app->account()->removeDeputy($context->userId());

        return $this->redirect('/game/control-center/account', 'Die Vertretung wurde entfernt.');
    }

    public function profileForm(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/account/profile', 'Profil');
    }

    public function updateProfile(Request $request, Context $context): Response
    {
        $this->app->account()->updateProfile($context->userId(), $request->input('profile'), $request->input('signature'));

        return $this->redirect('/game/control-center/profile', 'Dein Profil wurde gespeichert.');
    }

    public function uploadAvatar(Request $request, Context $context): Response
    {
        $this->app->account()->uploadAvatar($context->userId(), $request->file('avatar'));

        return $this->redirect('/game/control-center/profile', 'Dein Benutzerbild wurde hochgeladen.');
    }

    public function deleteAvatar(Request $request, Context $context): Response
    {
        $this->app->account()->deleteAvatar($context->userId());

        return $this->redirect('/game/control-center/profile', 'Dein Benutzerbild wurde gelöscht.');
    }

    public function deleteForm(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/account/delete', 'Account löschen');
    }

    public function requestDeletion(Request $request, Context $context): Response
    {
        $this->app->account()->requestDeletion($context->userId(), $request->raw('password'), $request->input('reason'));

        return $this->redirect('/game/control-center/delete', 'Die Löschung wurde beantragt. Dein Account wird in 10 Tagen endgültig gelöscht.');
    }

    public function cancelDeletion(Request $request, Context $context): Response
    {
        $this->app->account()->cancelDeletion($context->userId());

        return $this->redirect('/game/control-center', 'Die Löschung wurde abgebrochen.');
    }

    public function enableVacation(Request $request, Context $context): Response
    {
        $this->app->account()->enableVacation($context->userId());

        return Response::redirect('/vacation');
    }

    public function vacation(Request $request, Context $context): Response
    {
        if ((int) ($context->user['vacation_mode'] ?? 0) !== 1) {
            return Response::redirect('/game');
        }

        return $this->page('public/vacation', ['user' => $context->user]);
    }

    public function disableVacation(Request $request, Context $context): Response
    {
        $this->app->account()->disableVacation($context->userId());

        return $this->redirect('/game', 'Willkommen zurück! Der Urlaubsmodus ist beendet.');
    }

    public function supportForm(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/account/support', 'Support', ['categories' => array_map(static fn(string $label): string => t($label), SupportService::CATEGORIES)]);
    }

    public function createTicket(Request $request, Context $context): Response
    {
        $this->app->support()->createTicket(
            $context->userId(),
            $request->input('category'),
            $request->input('body'),
            $request->bool('confirm'),
            $request->ip(),
        );

        return $this->redirect('/game/support', 'Dein Ticket wurde erstellt. Vielen Dank!');
    }
}
