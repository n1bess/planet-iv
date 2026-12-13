<?php

declare(strict_types=1);

namespace MarsBattle\Controller;

use MarsBattle\Game\GameException;
use MarsBattle\Http\Context;
use MarsBattle\Http\Request;
use MarsBattle\Http\Response;
use MarsBattle\Service\SupportService;

/** Öffentliche Seiten: Startseite, Registrierung, Login, Infoseiten, Profile. */
final class PublicController extends Controller
{
    public function home(Request $request, Context $context): Response
    {
        if ($this->app->session->getInt('user_id') > 0) {
            return Response::redirect('/game');
        }

        return $this->page('public/home', ['fullWidth' => true]);
    }

    public function registerForm(Request $request, Context $context): Response
    {
        return $this->page('public/register');
    }

    public function register(Request $request, Context $context): Response
    {
        try {
            $this->app->auth()->register(
                $request->input('name'),
                $request->input('email'),
                $request->raw('password'),
                $request->raw('password_repeat'),
                $request->bool('rules'),
            );
        } catch (GameException $exception) {
            $this->app->session->flashInput(['name' => $request->input('name'), 'email' => $request->input('email')]);

            return $this->error('/register', $exception->template(), $exception->params());
        }

        return $this->redirect('/', 'Fast geschafft! Wir haben dir eine E-Mail mit einem Freischaltungslink geschickt.');
    }

    public function activate(Request $request, Context $context): Response
    {
        $this->app->auth()->activate($request->param('token'));

        return $this->redirect('/', 'Dein Konto ist freigeschaltet. Du kannst dich jetzt anmelden.');
    }

    public function login(Request $request, Context $context): Response
    {
        $user = $this->app->auth()->login($request->input('name'), $request->raw('password'), $request->ip(), $request->userAgent());

        $session = $this->app->session;
        $session->regenerate();
        $session->set('user_id', (int) $user['id']);
        $session->set('session_epoch', (int) $user['session_epoch']);
        $session->set('last_seen', $this->app->clock->now());
        $session->remove('sector_id');
        // Hat der Besucher vor der Anmeldung selbst eine Sprache gewählt, gilt sie und wird im Konto
        // gespeichert; sonst gilt die Sprache des Kontos.
        $chosen = $session->get('locale_chosen') === '1' ? (string) $session->get('locale') : '';
        if (\MarsBattle\I18n\Translator::isSupported($chosen)) {
            $this->app->db->execute('UPDATE users SET language = ? WHERE id = ?', [$chosen, (int) $user['id']]);
        } else {
            $session->set('locale', (string) ($user['language'] ?? 'de'));
        }
        $session->remove('locale_chosen');

        return Response::redirect('/game');
    }

    /** Wechselt die Sprache (Sitzung und – falls angemeldet – Konto) und kehrt zur Seite zurück. */
    public function language(Request $request, Context $context): Response
    {
        $locale = $request->param('code');
        if (\MarsBattle\I18n\Translator::isSupported($locale)) {
            $this->app->session->set('locale', $locale);
            $userId = $this->app->session->getInt('user_id');
            if ($userId > 0) {
                $this->app->db->execute('UPDATE users SET language = ? WHERE id = ?', [$locale, $userId]);
            } else {
                $this->app->session->set('locale_chosen', '1');
            }
        }
        $back = $request->query('zurueck', '/');

        return Response::redirect(Response::isLocalPath($back) ? $back : '/');
    }

    public function logout(Request $request, Context $context): Response
    {
        $userId = $this->app->session->getInt('user_id');
        if ($userId > 0) {
            $this->app->auth()->logout($userId);
        }
        $this->app->session->destroy();

        return $this->redirect('/', 'Du wurdest abgemeldet. Bis bald auf dem Mars!');
    }

    public function forgotForm(Request $request, Context $context): Response
    {
        return $this->page('public/forgot');
    }

    public function forgot(Request $request, Context $context): Response
    {
        $this->app->auth()->requestPasswordReset($request->input('email'));

        return $this->redirect('/', 'Falls ein Konto mit dieser Adresse existiert, haben wir dir einen Link geschickt.');
    }

    public function resetForm(Request $request, Context $context): Response
    {
        $token = $request->param('token');
        if (!$this->app->auth()->isValidResetToken($token)) {
            return $this->error('/forgot-password', 'Der Link ist ungültig oder abgelaufen.');
        }

        return $this->page('public/reset', ['token' => $token]);
    }

    public function reset(Request $request, Context $context): Response
    {
        $token = $request->param('token');
        try {
            $this->app->auth()->resetPassword($token, $request->raw('password'), $request->raw('password_repeat'));
        } catch (GameException $exception) {
            return $this->error('/reset-password/' . $token, $exception->template(), $exception->params());
        }

        return $this->redirect('/', 'Dein Passwort wurde geändert. Du kannst dich jetzt anmelden.');
    }

    public function staticPage(string $template): callable
    {
        return fn(Request $request, Context $context): Response => $this->page('public/' . $template);
    }

    /** Easter Egg: HTTP 418 „I'm a teapot“ – wer eingeloggt ist, bekommt das versteckte Abzeichen „Teekenner“. */
    public function teapot(Request $request, Context $context): Response
    {
        $userId = $this->app->session->getInt('user_id');
        $found = false;
        if ($userId > 0 && $this->app->db->fetchInt('SELECT COUNT(*) FROM users WHERE id = ?', [$userId]) === 1) {
            $found = $this->app->achievements()->award($userId, 'teekenner');
        }
        $page = $this->page('public/tea', ['found' => $found, 'loggedIn' => $userId > 0]);

        return new Response($page->body, 418, $page->headers);
    }

    /**
     * security.txt nach RFC 9116: Wohin Sicherheitsforscher Lücken melden. Erzeugt statt als Datei abgelegt,
     * damit Adresse und Ablaufdatum („Expires“, höchstens ein Jahr) nie veralten. Kontakt ist das
     * Kontaktformular; eine eigene Adresse lässt sich per SECURITY_CONTACT (z. B. mailto:…) davorsetzen.
     */
    public function securityTxt(Request $request, Context $context): Response
    {
        $base = rtrim($this->app->config->get('APP_URL', 'https://planetiv.de'), '/');
        $lines = [
            '# Planet IV – Sicherheitslücken bitte vertraulich melden, gern mit Betreff „Sicherheit“.',
            '# Please report security vulnerabilities confidentially, ideally with the subject "Security".',
        ];
        $extra = trim($this->app->config->get('SECURITY_CONTACT'));
        if (preg_match('~^(mailto:[^\s@]+@[^\s@]+\.[^\s@]+|https://\S+)$~i', $extra) === 1) {
            $lines[] = 'Contact: ' . $extra;
        }
        $lines[] = 'Contact: ' . $base . '/contact';
        $lines[] = 'Expires: ' . gmdate('Y-m-d\T00:00:00\Z', $this->app->clock->now() + 180 * 86400);
        $lines[] = 'Preferred-Languages: de, en';
        $lines[] = 'Canonical: ' . $base . '/.well-known/security.txt';

        return new Response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /** Kontaktformular: frühestens so viele Sekunden nach dem Aufruf absendbar (Bots sind schneller). */
    public const int CONTACT_MIN_SECONDS = 3;

    public function contactForm(Request $request, Context $context): Response
    {
        $this->markContactFormShown();

        return $this->page('public/contact');
    }

    /**
     * Schutz vor Spam ohne CAPTCHA: Honeypot-Feld, Mindestzeit seit dem Aufruf, Bremse je Sitzung und je
     * Anschluss (nur als HMAC gespeichert) sowie eine Prüfung auf typische Werbeinhalte im SupportService.
     */
    public function contact(Request $request, Context $context): Response
    {
        $session = $this->app->session;
        $now = $this->app->clock->now();

        // Das Feld „website“ ist für Menschen unsichtbar. Ist es gefüllt, war es ein Bot: Er bekommt
        // dieselbe Bestätigung wie ein Mensch, die Nachricht wird aber nicht verschickt.
        if ($request->input('website') !== '') {
            return $this->redirect('/contact', 'Danke für deine Nachricht!');
        }

        $shownAt = $session->getInt('contact_form_at');
        if ($shownAt === 0 || $now - $shownAt < self::CONTACT_MIN_SECONDS) {
            $this->markContactFormShown();

            return $this->contactError($request, 'Das ging sehr schnell – bitte prüfe deine Angaben und sende sie noch einmal ab.');
        }
        if ($now - $session->getInt('contact_sent_at') < 120) {
            return $this->contactError($request, 'Bitte warte kurz, bevor du eine weitere Nachricht sendest.');
        }

        $ip = $request->ip();
        $ipKey = SupportService::isPublicIp($ip) ? hash_hmac('sha256', $ip, $this->app->secret()) : '';
        try {
            $this->app->support()->contact($request->input('name'), $request->input('email'), $request->input('subject'), $request->input('message'), $ipKey);
        } catch (GameException $exception) {
            return $this->contactError($request, $exception->template(), $exception->params());
        }
        $session->set('contact_sent_at', $now);
        $session->remove('contact_form_at');

        return $this->redirect('/contact', 'Danke für deine Nachricht!');
    }

    /** Merkt sich, seit wann das Formular offen ist – der erste Aufruf zählt, ein neuer nach 6 Stunden. */
    private function markContactFormShown(): void
    {
        $now = $this->app->clock->now();
        $shownAt = $this->app->session->getInt('contact_form_at');
        if ($shownAt === 0 || $now - $shownAt > 6 * 3600) {
            $this->app->session->set('contact_form_at', $now);
        }
    }

    /** @param array<string, string|int|float> $params */
    private function contactError(Request $request, string $message, array $params = []): Response
    {
        $this->app->session->flashInput([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'subject' => $request->input('subject'),
            'message' => $request->input('message'),
        ]);

        return $this->error('/contact', $message, $params);
    }

    public function player(Request $request, Context $context): Response
    {
        $player = $this->app->world()->publicPlayer($request->param('name'));
        if ($player === null) {
            return $this->notFound();
        }

        $this->app->achievements()->check((int) $player['id']);

        return $this->page('public/player', [
            'player' => $player,
            'achievements' => $this->app->achievements()->earned((int) $player['id']),
        ]);
    }

    public function alliance(Request $request, Context $context): Response
    {
        $alliance = $this->app->alliances()->findByTag($request->param('tag'));
        if ($alliance === null) {
            return $this->notFound();
        }

        return $this->page('public/alliance', [
            'alliance' => $alliance,
            'members' => $this->app->alliances()->members((int) $alliance['id']),
            'world' => $this->app->world(),
        ]);
    }
}
