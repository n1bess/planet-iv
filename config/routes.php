<?php

declare(strict_types=1);

use MarsBattle\App;
use MarsBattle\Controller\AccountController;
use MarsBattle\Controller\AdminController;
use MarsBattle\Controller\AllianceController;
use MarsBattle\Controller\CommunicationController;
use MarsBattle\Controller\EconomyController;
use MarsBattle\Controller\GameController;
use MarsBattle\Controller\MilitaryController;
use MarsBattle\Controller\PublicController;
use MarsBattle\Http\Router;

/*
 * Alle Routen der Anwendung. Zustandsändernde Aktionen sind ausschließlich
 * POST-Routen und damit durch das CSRF-Token geschützt.
 */
return static function (Router $r, App $app): void {
    $public = new PublicController($app);
    $game = new GameController($app);
    $economy = new EconomyController($app);
    $military = new MilitaryController($app);
    $com = new CommunicationController($app);
    $alliance = new AllianceController($app);
    $account = new AccountController($app);
    $admin = new AdminController($app);
    $auth = ['auth'];

    // ---------------------------------------------------------------- Öffentlich
    $r->get('/', $public->home(...));
    $r->get('/register', $public->registerForm(...));
    $r->post('/register', $public->register(...));
    $r->get('/activate/{token:[a-f0-9]{64}}', $public->activate(...));
    $r->post('/login', $public->login(...));
    $r->get('/language/{code:de|en}', $public->language(...));
    $r->post('/logout', $public->logout(...));
    $r->get('/forgot-password', $public->forgotForm(...));
    $r->post('/forgot-password', $public->forgot(...));
    $r->get('/reset-password/{token:[a-f0-9]{64}}', $public->resetForm(...));
    $r->post('/reset-password/{token:[a-f0-9]{64}}', $public->reset(...));
    $r->get('/rules', $public->staticPage('rules'));
    $r->get('/screenshots', $public->staticPage('screenshots'));
    $r->get('/tea', $public->teapot(...));
    $r->get('/imprint', $public->staticPage('imprint'));
    $r->get('/\.well-known/security\.txt', $public->securityTxt(...));
    $r->get('/contact', $public->contactForm(...));
    $r->post('/contact', $public->contact(...));
    $r->get('/player/{name}', $public->player(...));
    $r->get('/alliance/{tag}', $public->alliance(...));

    // ----------------------------------------------------------- Urlaubsmodus
    $r->get('/vacation', $account->vacation(...), $auth);
    $r->post('/vacation/end', $account->disableVacation(...), $auth);

    // ---------------------------------------------------------- Übersicht
    $r->get('/game', $game->dashboard(...), $auth);
    $r->post('/game/sector/switch', $game->switchSector(...), $auth);
    $r->post('/game/sector/rename', $game->renameSector(...), $auth);
    $r->post('/game/sector/found', $game->foundSector(...), $auth);
    $r->get('/game/sector-view', $game->sectorView(...), $auth);
    $r->get('/game/buildings', $game->buildings(...), $auth);
    $r->get('/game/build', $game->buildForm(...), $auth);
    $r->post('/game/build', $game->build(...), $auth);
    $r->get('/game/buildings/{type:[a-z]+}', $game->building(...), $auth);
    $r->post('/game/buildings/{type:[a-z]+}/upgrade', $game->upgrade(...), $auth);
    $r->get('/game/buildings/{type:[a-z]+}/demolish', $game->demolishForm(...), $auth);
    $r->post('/game/buildings/{type:[a-z]+}/demolish', $game->demolish(...), $auth);
    $r->post('/game/units', $game->orderUnits(...), $auth);
    $r->post('/game/research', $game->research(...), $auth);
    $r->post('/game/quest', $game->claimQuest(...), $auth);
    $r->get('/game/orders', $game->orders(...), $auth);
    $r->post('/game/orders/{id:\d+}/cancel', $game->cancelOrder(...), $auth);
    $r->post('/game/orders/queue/cancel', $game->cancelQueue(...), $auth);
    $r->get('/game/wiki', $game->wiki(...), $auth);
    $r->get('/game/wiki/{page:[a-z]+}', $game->wiki(...), $auth);
    $r->get('/game/syntax', $game->info('syntax', 'Syntax'), $auth);

    // ----------------------------------------------------- Finanzen & Handel
    $r->post('/game/finance/investment', $economy->invest(...), $auth);
    $r->post('/game/finance/investment/{id:\d+}/payout', $economy->payout(...), $auth);
    $r->post('/game/finance/transfer', $economy->transfer(...), $auth);
    $r->post('/game/finance/hack', $economy->hack(...), $auth);
    $r->get('/game/hack-report/{id:\d+}', $economy->hackReport(...), $auth);
    $r->post('/game/spaceport/offer', $economy->createOffer(...), $auth);
    $r->post('/game/spaceport/offer/{id:\d+}/withdraw', $economy->withdrawOffer(...), $auth);
    $r->post('/game/spaceport/offer/{id:\d+}/buy', $economy->buy(...), $auth);

    // ---------------------------------------------------- Militär & Karte
    $r->get('/game/troops', $military->troops(...), $auth);
    $r->get('/game/calculator', $military->calculator(...), $auth);
    $r->get('/game/achievements', $game->achievements(...), $auth);
    $r->get('/game/operations', $military->operations(...), $auth);
    $r->post('/game/operations/plan', $military->planOperation(...), $auth);
    $r->post('/game/operations', $military->dispatch(...), $auth);
    $r->post('/game/operations/{id:\d+}/recall', $military->recall(...), $auth);
    $r->get('/game/map', $military->map(...), $auth);
    $r->post('/game/map/bookmarks', $military->addBookmark(...), $auth);
    $r->post('/game/map/bookmarks/{id:\d+}/delete', $military->deleteBookmark(...), $auth);
    $r->get('/game/ranking', $military->ranking(...), $auth);
    $r->get('/game/ranking/{type:alliances}', $military->ranking(...), $auth);
    $r->get('/game/search', $military->search(...), $auth);

    // ------------------------------------------------------------ Nachrichten
    $r->get('/game/messages/new', $com->compose(...), $auth);
    $r->post('/game/messages', $com->send(...), $auth);
    $r->get('/game/messages/inbox', $com->box('eingang', 'Posteingang'), $auth);
    $r->get('/game/messages/outbox', $com->box('ausgang', 'Postausgang'), $auth);
    $r->get('/game/messages/reports', $com->box('berichte', 'Berichte'), $auth);
    $r->get('/game/messages/{id:\d+}', $com->show(...), $auth);
    $r->post('/game/messages/delete', $com->delete(...), $auth);

    // ------------------------------------------------------------------ Forum
    $r->get('/game/forum', $com->forum(...), $auth);
    $r->get('/game/forum/{id:\d+}', $com->board(...), $auth);
    $r->get('/game/forum/{id:\d+}/new', $com->newThreadForm(...), $auth);
    $r->post('/game/forum/{id:\d+}/new', $com->createThread(...), $auth);
    $r->get('/game/forum/thread/{id:\d+}', $com->thread(...), $auth);
    $r->post('/game/forum/thread/{id:\d+}/reply', $com->reply(...), $auth);
    $r->post('/game/forum/thread/{id:\d+}/moderate', $com->moderate(...), $auth);
    $r->post('/game/forum/thread/{id:\d+}/language', $com->threadLanguage(...), $auth);
    $r->get('/game/forum/post/{id:\d+}/edit', $com->editForm(...), $auth);
    $r->post('/game/forum/post/{id:\d+}/edit', $com->edit(...), $auth);
    $r->post('/game/forum/post/{id:\d+}/delete', $com->deletePost(...), $auth);
    $r->post('/game/forum/post/{id:\d+}/report', $com->report(...), $auth);

    // ---------------------------------------------------------------- Allianz
    $r->get('/game/alliance', $alliance->index(...), $auth);
    $r->get('/game/alliance/members', $alliance->section('members', 'Mitglieder'), $auth);
    $r->get('/game/alliance/log', $alliance->section('log', 'Logbuch'), $auth);
    $r->get('/game/alliance/manage', $alliance->section('admin', 'Allianzverwaltung'), $auth);
    $r->post('/game/alliance/found', $alliance->found(...), $auth);
    $r->post('/game/alliance/join', $alliance->join(...), $auth);
    $r->post('/game/alliance/leave', $alliance->leave(...), $auth);
    $r->post('/game/alliance/dissolve', $alliance->dissolve(...), $auth);
    $r->post('/game/alliance/board', $alliance->post(...), $auth);
    $r->post('/game/alliance/settings', $alliance->settings(...), $auth);
    $r->post('/game/alliance/password', $alliance->password(...), $auth);
    $r->post('/game/alliance/image', $alliance->avatar(...), $auth);
    $r->post('/game/alliance/members/{id:\d+}', $alliance->member(...), $auth);
    $r->post('/game/alliance/log/{id:\d+}/delete', $alliance->deleteLog(...), $auth);

    // --------------------------------------------------------------- Verträge
    $r->get('/game/contracts', $alliance->contracts(...), $auth);
    $r->post('/game/contracts', $alliance->requestContract(...), $auth);
    $r->post('/game/contracts/{id:\d+}/{action:accept|decline|withdraw|terminate}', $alliance->contractAction(...), $auth);

    // ------------------------------------------------------- Kontrollzentrum
    $r->get('/game/control-center', $account->controlCenter(...), $auth);
    $r->get('/game/control-center/account', $account->accountForm(...), $auth);
    $r->post('/game/control-center/account', $account->updateAccount(...), $auth);
    $r->post('/game/control-center/network', $account->addNetwork(...), $auth);
    $r->post('/game/control-center/network/{id:\d+}/end', $account->removeNetwork(...), $auth);
    $r->post('/game/control-center/deputy', $account->setDeputy(...), $auth);
    $r->post('/game/control-center/deputy/remove', $account->removeDeputy(...), $auth);
    $r->get('/game/control-center/profile', $account->profileForm(...), $auth);
    $r->post('/game/control-center/profile', $account->updateProfile(...), $auth);
    $r->post('/game/control-center/avatar', $account->uploadAvatar(...), $auth);
    $r->post('/game/control-center/avatar/delete', $account->deleteAvatar(...), $auth);
    $r->get('/game/control-center/delete', $account->deleteForm(...), $auth);
    $r->post('/game/control-center/delete', $account->requestDeletion(...), $auth);
    $r->post('/game/control-center/delete/cancel', $account->cancelDeletion(...), $auth);
    $r->post('/game/control-center/vacation', $account->enableVacation(...), $auth);
    $r->get('/game/support', $account->supportForm(...), $auth);
    $r->post('/game/support', $account->createTicket(...), $auth);

    // ------------------------------------------------------- Administration
    $adm = ['auth', 'admin'];
    $r->get('/game/admin', $admin->overview(...), $adm);
    $r->get('/game/admin/players', $admin->players(...), $adm);
    $r->get('/game/admin/players/{id:\d+}', $admin->player(...), $adm);
    $r->post('/game/admin/players/{id:\d+}/warn', $admin->warn(...), $adm);
    $r->post('/game/admin/players/{id:\d+}/ban', $admin->ban(...), $adm);
    $r->post('/game/admin/players/{id:\d+}/unban', $admin->unban(...), $adm);
    $r->post('/game/admin/players/{id:\d+}/role', $admin->role(...), $adm);
    $r->post('/game/admin/players/{id:\d+}/password', $admin->passwordReset(...), $adm);
    $r->post('/game/admin/players/{id:\d+}/rename', $admin->renamePlayer(...), $adm);
    $r->post('/game/admin/sectors/{id:\d+}/rename', $admin->renameSector(...), $adm);
    $r->post('/game/admin/alliances/{id:\d+}/rename', $admin->renameAlliance(...), $adm);
    $r->get('/game/admin/multi-accounts', $admin->multiAccounts(...), $adm);
    $r->get('/game/admin/moderation', $admin->moderation(...), $adm);
    $r->get('/game/admin/log', $admin->log(...), $adm);
    $r->get('/game/admin/server', $admin->server(...), $adm);
    $r->post('/game/admin/broadcast', $admin->broadcast(...), $adm);
    $r->post('/game/admin/tickets/{id:\d+}/close', $admin->closeTicket(...), $adm);
    $r->post('/game/admin/reports/{id:\d+}/resolve', $admin->resolveReport(...), $adm);
};
