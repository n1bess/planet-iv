<?php

declare(strict_types=1);

namespace MarsBattle\Http;

use MarsBattle\App;
use MarsBattle\Game\GameException;
use MarsBattle\I18n\Translator;
use Throwable;

/**
 * Verarbeitet eine Anfrage: Routing, CSRF-Schutz, Authentifizierung,
 * Spielzustand aktualisieren, Controller ausführen, Sicherheits-Header setzen.
 */
final class Kernel
{
    /** Routen, die auch im Urlaubsmodus bzw. bei beantragter Löschung erreichbar sind. */
    private const array VACATION_ALLOWED = ['/vacation', '/vacation/end', '/logout'];

    public function __construct(
        private readonly App $app,
        private readonly Router $router,
    ) {}

    public function handle(Request $request): Response
    {
        try {
            $response = $this->dispatch($request);
        } catch (Throwable $exception) {
            $response = $this->handleException($exception);
        }

        return $response->withSecurityHeaders();
    }

    /**
     * Sprache der Anfrage: gewählte Sprache der Sitzung, sonst die des Browsers.
     * Nach dem Login übernimmt die Sitzung die im Konto gespeicherte Sprache.
     */
    private function selectLocale(Request $request): void
    {
        $locale = $this->app->session->get('locale');
        if (!is_string($locale) || !Translator::isSupported($locale)) {
            $locale = Translator::negotiate($request->acceptLanguage());
        }
        Translator::setCurrent(new Translator(Translator::defaultDirectory(), $locale));
        $this->app->view()->share('locale', $locale);
        $this->app->view()->share('currentPath', $request->path);
        // Hinweis auf angekündigte oder (per Zugangslink umgangene) laufende Wartung.
        $this->app->view()->share('maintenanceNotice', $this->app->maintenance()->notice($this->app->clock->now()));
    }

    private function dispatch(Request $request): Response
    {
        $this->selectLocale($request);
        $match = $this->router->match($request->method, $request->path);
        if ($match === null) {
            return $this->legacyRedirect($request) ?? $this->notFound();
        }
        [$route, $params] = $match;
        if ($route->method === '405') {
            return Response::html(t('Methode nicht erlaubt'), 405)->withHeader('Allow', 'GET, POST');
        }
        $request = $request->withRouteParams($params);

        if ($request->isPost() && !$this->app->session->isValidCsrfToken($request->input('_token'))) {
            $this->app->session->flash('error', t('Deine Sitzung ist abgelaufen. Bitte versuche es erneut.'));

            return Response::redirect($this->safeBackUrl($request));
        }

        $context = new Context();
        $context->path = $request->path;
        if (in_array('auth', $route->middleware, true)) {
            $redirect = $this->authenticate($request, $context);
            if ($redirect !== null) {
                return $redirect;
            }
        }
        if (in_array('admin', $route->middleware, true) && $context->role() < 3) {
            return $this->notFound();
        }
        if (in_array('moderator', $route->middleware, true) && $context->role() < 2) {
            return $this->notFound();
        }

        try {
            $response = ($route->handler)($request, $context);
        } catch (GameException $exception) {
            // Fachliche Fehler: Meldung anzeigen und zur vorherigen Seite zurück.
            $this->app->session->flash('error', $exception->translated());

            return Response::redirect($this->safeBackUrl($request));
        }

        if (!$response instanceof Response) {
            throw new \UnexpectedValueException('Controller muss eine Response liefern.');
        }

        return $response;
    }

    /** Prüft die Sitzung und lädt Spieler und aktiven Sektor. */
    private function authenticate(Request $request, Context $context): ?Response
    {
        $session = $this->app->session;
        $userId = $session->getInt('user_id');
        if ($userId === 0) {
            $session->flash('error', t('Bitte melde dich zuerst an.'));

            return Response::redirect('/');
        }

        $now = $this->app->clock->now();
        $timeout = $this->app->catalog()->worldInt('session_idle_timeout');
        if ($now - $session->getInt('last_seen') > $timeout) {
            $this->app->auth()->logout($userId);
            $session->destroy();
            $session->flash('error', t('Du warst 30 Minuten inaktiv und wurdest automatisch abgemeldet.'));

            return Response::redirect('/');
        }
        $session->set('last_seen', $now);

        // Fällige Ereignisse (Bau, Forschung, Transporte …) verarbeiten. Eigene Transaktionen und bewusst
        // vorab: Sie berühren auch andere Spieler, und deren Zeilen sollen nicht unter unserer Sperre liegen.
        // Ohne fällige Ereignisse sind das nur zwei Abfragen.
        $this->app->engine()->catchUp($now);

        // Anfragenbremse, „zuletzt aktiv“ und Produktion in einer Transaktion: Jeder Commit wartet auf die
        // Platte, und die ist auf dem geteilten Server zeitweise stark ausgelastet. So kostet ein
        // Seitenaufruf einen Commit statt zwei.
        $limited = $this->app->db->transaction(function () use ($userId, $now): ?Response {
            $limited = $this->rateLimit($userId, $now);
            if ($limited === null) {
                $this->app->economy()->accrueUser($userId, $now);
            }

            return $limited;
        });
        if ($limited instanceof Response) {
            return $limited;
        }

        $user = $this->app->db->fetch('SELECT * FROM users WHERE id = ?', [$userId]);
        if ($user === null || \MarsBattle\Service\AdminService::isBanned($user, $now)) {
            $session->destroy();
            if ($user !== null) {
                $session->flash('error', t('Dein Konto wurde gesperrt.'));
            }

            return Response::redirect('/');
        }
        if ($session->getInt('session_epoch') !== (int) $user['session_epoch']) {
            // Passwort wurde inzwischen geändert (anderswo oder per Link): Diese Sitzung gilt nicht mehr.
            $session->destroy();
            $session->flash('error', t('Dein Passwort wurde geändert. Bitte melde dich neu an.'));

            return Response::redirect('/');
        }
        $context->user = $user;

        if ((int) $user['vacation_mode'] === 1 && !in_array($request->path, self::VACATION_ALLOWED, true)) {
            return Response::redirect('/vacation');
        }

        $sector = $this->resolveSector($userId, $session->getInt('sector_id'), $user['home_sector_id']);
        if ($sector === null && !in_array($request->path, self::VACATION_ALLOWED, true)) {
            // Spieler ohne Sektor (z. B. alle verloren): neuen Startsektor zuweisen.
            $sectorId = $this->app->sectors()->createStartSector($userId);
            $sector = $this->app->db->fetch('SELECT * FROM sectors WHERE id = ?', [$sectorId]);
        }
        if ($sector !== null) {
            $session->set('sector_id', (int) $sector['id']);
        }
        $context->sector = $sector;

        return null;
    }

    /**
     * Höchstens REQUESTS_PER_MINUTE Seitenaufrufe je Spieler und Kalenderminute (0 = keine Grenze).
     * Der Zähler steht in der Nutzerzeile, damit er auch über mehrere Sitzungen hinweg gilt.
     */
    private function rateLimit(int $userId, int $now): ?Response
    {
        $limit = $this->app->config->int('REQUESTS_PER_MINUTE', 100);
        // „Zuletzt aktiv“ steckt im selben UPDATE wie der Zähler: ein Schreibvorgang statt zwei.
        if ($limit <= 0) {
            $this->app->db->execute('UPDATE users SET last_active_at = ? WHERE id = ?', [$now, $userId]);

            return null;
        }
        $window = intdiv($now, 60);
        // rate_count wird zuerst gesetzt und sieht daher noch das alte rate_window (MariaDB wie SQLite).
        $this->app->db->execute(
            'UPDATE users SET rate_count = CASE WHEN rate_window = ? THEN rate_count + 1 ELSE 1 END, rate_window = ?, last_active_at = ? WHERE id = ?',
            [$window, $window, $now, $userId],
        );
        if ($this->app->db->fetchInt('SELECT rate_count FROM users WHERE id = ?', [$userId]) <= $limit) {
            return null;
        }
        $wait = 60 - $now % 60;

        return Response::html($this->app->view()->render('errors/429', ['limit' => $limit, 'wait' => $wait], 'public'), 429)
            ->withHeader('Retry-After', (string) $wait);
    }

    /** @return array<string, mixed>|null */
    private function resolveSector(int $userId, int $sessionSector, mixed $homeSector): ?array
    {
        foreach ([$sessionSector, is_numeric($homeSector) ? (int) $homeSector : 0] as $candidate) {
            if ($candidate > 0) {
                $sector = $this->app->db->fetch('SELECT * FROM sectors WHERE id = ? AND user_id = ?', [$candidate, $userId]);
                if ($sector !== null) {
                    return $sector;
                }
            }
        }

        return $this->app->db->fetch('SELECT * FROM sectors WHERE user_id = ? ORDER BY id LIMIT 1', [$userId]);
    }

    /** Zurück zur aufrufenden Seite – nur innerhalb dieser Anwendung. */
    private function safeBackUrl(Request $request): string
    {
        $back = $request->input('_back');
        if (Response::isLocalPath($back)) {
            return $back;
        }

        return $request->method === 'GET' ? '/' : (str_starts_with($request->path, '/game') ? '/game' : '/');
    }

    /**
     * Frühere deutsche Adressen (z. B. /spiel/rangliste) dauerhaft auf die englischen umleiten – für Lesezeichen
     * und bereits verschickte Links. GET mit 301, Formulare mit 308 (Methode und Daten bleiben erhalten).
     */
    private function legacyRedirect(Request $request): ?Response
    {
        $path = LegacyPaths::translate($request->path);
        if ($path === $request->path || $this->router->match($request->method, $path) === null) {
            return null;
        }
        $location = implode('/', array_map('rawurlencode', explode('/', $path)));
        $query = $request->queryString();

        return Response::redirect($location . ($query !== '' ? '?' . $query : ''), $request->isPost() ? 308 : 301);
    }

    private function notFound(): Response
    {
        return Response::html($this->app->view()->render('errors/404', [], 'public'), 404);
    }

    private function handleException(Throwable $exception): Response
    {
        error_log(sprintf('[Planet IV] %s: %s in %s:%d', $exception::class, $exception->getMessage(), $exception->getFile(), $exception->getLine()));
        if ($this->app->config->isDebug() || $this->app->config->isTesting()) {
            if ($this->app->config->isTesting()) {
                throw $exception;
            }

            return Response::html('<pre>' . e((string) $exception) . '</pre>', 500);
        }

        try {
            return Response::html($this->app->view()->render('errors/500', [], 'public'), 500);
        } catch (Throwable) {
            return Response::html('Ein interner Fehler ist aufgetreten.', 500);
        }
    }
}
