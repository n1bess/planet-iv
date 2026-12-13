<?php

declare(strict_types=1);

namespace MarsBattle\Http;

use MarsBattle\Core\Maintenance;
use MarsBattle\I18n\Translator;
use MarsBattle\View\View;

/**
 * Läuft vor der eigentlichen Anwendung und braucht keine Datenbank. Während der Wartung beantwortet
 * er alle Anfragen selbst – außer für Besucher mit gültigem Zugangs-Cookie.
 */
final class MaintenanceGate
{
    /** Seiten, die auch während der Wartung erreichbar bleiben (rechtlich nötig bzw. hilfreich). */
    private const array OPEN_PAGES = ['/imprint' => 'public/imprint', '/rules' => 'public/rules'];

    public function __construct(
        private readonly Maintenance $maintenance,
        private readonly Session $session,
        private readonly View $view,
    ) {}

    /** @return Response|null null = normal weiterarbeiten */
    public function handle(Request $request, int $now): ?Response
    {
        if (!$this->maintenance->isActive()) {
            return null;
        }
        if ($this->maintenance->isValidToken($request->cookie(Maintenance::COOKIE))) {
            return null;
        }

        $locale = $this->selectLocale($request);

        // Geheimer Zugangslink aus "php bin/console maintenance on".
        if (preg_match('#^/maintenance/access/([a-f0-9]{64})$#', $request->path, $m) === 1 && $this->maintenance->isValidToken($m[1])) {
            $cookie = sprintf(
                '%s=%s; Path=/; HttpOnly; SameSite=Lax%s',
                Maintenance::COOKIE,
                $m[1],
                $request->isSecure() ? '; Secure' : '',
            );

            return Response::redirect('/game')->withHeader('Set-Cookie', $cookie)->withSecurityHeaders();
        }

        // Sprachumschalter funktioniert auch während der Wartung.
        if (preg_match('#^/language/(de|en)$#', $request->path, $m) === 1) {
            $this->session->set('locale', $m[1]);
            $back = $request->query('zurueck', '/');

            return Response::redirect(str_starts_with($back, '/') && !str_starts_with($back, '//') ? $back : '/')->withSecurityHeaders();
        }

        $state = $this->maintenance->state();
        $data = ['locale' => $locale, 'currentPath' => $request->path, 'state' => $state];
        if (isset(self::OPEN_PAGES[$request->path])) {
            return Response::html($this->view->render(self::OPEN_PAGES[$request->path], $data, 'maintenance'))->withSecurityHeaders();
        }

        return Response::html($this->view->render('errors/maintenance', $data, 'maintenance'), 503)
            ->withHeader('Retry-After', (string) $this->maintenance->retryAfter($now))
            ->withHeader('Cache-Control', 'no-store')
            ->withSecurityHeaders();
    }

    private function selectLocale(Request $request): string
    {
        $locale = $this->session->get('locale');
        if (!is_string($locale) || !Translator::isSupported($locale)) {
            $locale = Translator::negotiate($request->acceptLanguage());
        }
        Translator::setCurrent(new Translator(Translator::defaultDirectory(), $locale));

        return $locale;
    }
}
