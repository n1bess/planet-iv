<?php

declare(strict_types=1);

namespace MarsBattle\Controller;

use MarsBattle\App;
use MarsBattle\Game\Economy;
use MarsBattle\Http\Context;
use MarsBattle\Http\Response;

/**
 * Gemeinsame Helfer der Controller. Controller sind bewusst dünn: Sie lesen
 * Eingaben, rufen einen Service auf und rendern bzw. leiten weiter.
 */
abstract class Controller
{
    public function __construct(protected readonly App $app) {}

    /** @param array<string, mixed> $data */
    protected function page(string $template, array $data = []): Response
    {
        return Response::html($this->app->view()->render($template, [...$this->baseData(), ...$data], 'public'));
    }

    /** @param array<string, mixed> $data */
    protected function game(Context $context, string $template, string $title, array $data = []): Response
    {
        $html = $this->app->view()->render(
            $template,
            [...$this->baseData(), ...$this->gameData($context), 'title' => t($title), ...$data],
            'game',
        );

        return Response::html($html);
    }

    /** @return array<string, mixed> */
    private function baseData(): array
    {
        return [
            'csrf' => $this->app->session->csrfToken(),
            'flashes' => $this->app->session->takeFlashes(),
            'old' => $this->app->session->takeOldInput(),
            'catalog' => $this->app->catalog(),
            'loggedIn' => $this->app->session->getInt('user_id') > 0,
        ];
    }

    /** @return array<string, mixed> Daten für Kopfzeile und Navigation */
    private function gameData(Context $context): array
    {
        $sectorId = $context->sectorId();
        $economy = $this->app->economy();
        $levels = $economy->buildingLevels($sectorId);
        $weather = $this->app->world()->weather();
        $rates = $economy->rates($levels, (int) ($context->user['vacation_mode'] ?? 0) === 1, $economy->researchLevels($context->userId()), $weather['production_modifier'], $weather['solar']);
        foreach (Economy::STORABLE as $resource) {
            if ((float) ($context->sector['deposit_' . $resource] ?? 1) <= 0) {
                $rates[$resource] *= $this->app->catalog()->residualMiningFactor();
            }
        }

        return [
            'user' => $context->user,
            'sector' => $context->sector,
            'stock' => $economy->stock($sectorId),
            'rates' => $rates,
            'cavernLevel' => $levels['kaverne'] ?? 0,
            'weather' => $weather,
            // Wettervorhersage – so viele Tage, wie die beste Wetterstation des Spielers hergibt.
            'forecast' => $this->app->world()->forecast($this->app->world()->forecastDays($context->userId())),
            'rank' => $this->app->world()->playerRank($context->userId()),
            'unread' => $this->app->messenger()->unreadCount($context->userId()),
            'unreadByKind' => $this->app->messenger()->unreadCounts($context->userId()),
            'openOrders' => $this->app->db->fetchInt('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$context->userId()]),
            'userSectors' => $this->app->db->fetchAll('SELECT id, name, x, y FROM sectors WHERE user_id = ? ORDER BY id', [$context->userId()]),
            'currentPath' => $context->path,
            'serverTime' => $this->app->clock->now(),
            'isAdmin' => $context->role() >= 3,
            'isModerator' => $context->role() >= 2,
        ];
    }

    /**
     * Weiterleitung mit Erfolgsmeldung. Die Meldung ist der deutsche Text mit
     * Platzhaltern ({name}); sie wird in die Sprache des Spielers übersetzt.
     *
     * @param array<string, string|int|float> $params
     */
    protected function redirect(string $path, ?string $success = null, array $params = []): Response
    {
        if ($success !== null) {
            $this->app->session->flash('success', t($success, $params));
        }

        return Response::redirect($path);
    }

    /** @param array<string, string|int|float> $params */
    protected function error(string $path, string $message, array $params = []): Response
    {
        $this->app->session->flash('error', t($message, $params));

        return Response::redirect($path);
    }

    protected function notFound(): Response
    {
        return Response::html($this->app->view()->render('errors/404', $this->baseData(), 'public'), 404);
    }
}
