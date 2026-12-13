# Planet IV

[Deutsch](README.de.md) · **English**

A free browser strategy game about colonising Mars – play it at **[planetiv.de](https://planetiv.de)**.
Players expand their sectors, mine resources, research technologies, trade, form alliances and launch operations
against each other. Fully available in German and English, with no ads, no tracking and no third-party scripts.

![Game dashboard with resources, quests and sectors](public/image/screenshots/en/start.jpg)

> **Note on language:** the game itself is bilingual, but source code comments, commit messages and the detailed
> documentation in [`docs/`](docs) are written in German. This README is also available in [German](README.de.md).

## Requirements

- PHP ≥ 8.3 with the extensions `pdo_sqlite` (development) or `pdo_mysql` (production), `gd`, `mbstring`
- MySQL ≥ 8 / MariaDB ≥ 10.6 in production (SQLite is enough for development and tests)
- [Composer](https://getcomposer.org/)

There are no other runtime dependencies – no Node.js, no build step for CSS or JavaScript.

## Quick start (local)

```bash
composer install
cp .env.development.example .env   # SQLite, mails to a log file, debug on – works without changes
php bin/console migrate            # create the database, including the game world
php bin/console create-admin Admin admin@example.org   # asks for the password
composer serve                     # http://localhost:8080
```

Then log in with the admin account or register more players on the start page. Mails (account activation,
password reset) are written to `storage/logs/mail.log`; open the activation link from there in your browser.

Useful console commands (`php bin/console …`):

| Command | Purpose |
|---|---|
| `migrate` | create the database schema or bring it up to date |
| `tick` | process due events (run every minute via cron in production) |
| `create-admin NAME EMAIL` | create an administrator |
| `maintenance on\|off\|announce\|status` | maintenance mode for updates |

## Production

A step-by-step guide for Uberspace (database, web root, domain, mail, cron job, updates) is in
[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) (German). In general:

1. Point the web server's document root to `public/` – everything else stays outside the web root.
2. Create `.env` from [`.env.example`](.env.example) with credentials and the imprint details (`IMPRINT_*`);
   it is **never** committed.
3. Run `composer install --no-dev --optimize-autoloader` and `php bin/console migrate`.
4. Add a cron job for due events and cleanup (players also trigger them when loading pages):
   ```
   * * * * * php /path/to/planet-iv/bin/console tick
   ```
5. `storage/` and `public/uploads/` must be writable by the web server.
6. Use HTTPS – session cookies are then marked `Secure` automatically.
7. Use maintenance mode for updates: `php bin/console maintenance on|off|announce|status` (see the guide).

## Quality checks

```bash
composer check      # code style (PHP-CS-Fixer), static analysis (PHPStan level 8 + strict rules), tests
composer test       # PHPUnit only
composer sbom       # regenerate the software bill of materials (after changes to composer.lock)
```

The software bill of materials (SBOM, CycloneDX) is at [`sbom/planet-iv.cdx.json`](sbom/planet-iv.cdx.json),
explained in [docs/SBOM.md](docs/SBOM.md).

The GitHub Action [`.github/workflows/ci.yml`](.github/workflows/ci.yml) runs the same checks on every push and
pull request, with PHP 8.3 and 8.4.

## Architecture

```
public/index.php        front controller (the only public PHP entry point)
config/routes.php       all routes; state-changing actions are POST only
config/game.php         game balance (costs, production, units, research) – versioned instead of stored in the DB
src/Http                request/response, router, kernel (CSRF, auth, security headers), session
src/Controller          thin controllers: read input → service → response
src/Game                game mechanics: economy, event engine, sectors, units, research, trade …
src/Service             accounts, alliances, treaties, forum, support, image uploads
templates/              PHP templates; output only via e() or BbCode::render()
public/css/app.css      the whole design (responsive, dark Mars theme); colours/spacing as CSS variables in :root
database/migrations     SQL schema (MySQL and SQLite) – `php bin/console migrate`
lang/en.php             English translations (key = original German text)
src/I18n                translator, language selection, number and date formats per language
tests/                  unit and integration tests (in-memory SQLite, frozen time)
tools/icons             generators for all SVG graphics (buildings, units, resources, UI, terrain, backgrounds)
tools/screenshots       creates the screenshots (DE/EN) for the public screenshot page via headless Edge
```

Deliberately without a framework and without runtime dependencies: the game runs on any basic PHP web host.

**Game time:** production is settled lazily. Finished orders and arriving troops are events that the `GameEngine`
applies in chronological order, settling production up to each point in time first. The result is therefore
independent of when someone happens to load a page.

## Internationalisation (German/English)

All texts are written in German in the code and go through `t()` – e.g. `t('Stufe {level}', ['level' => 3])`.
`lang/en.php` maps each German text to its English version; placeholders in `{curly braces}` are kept, and numbers
and dates are formatted per language (`fmt()`, `datetime()`, `date_only()`).

- **Language selection:** DE | EN switch in the header; without a choice the browser language applies. The choice
  is stored in the account.
- **Game data** (buildings, units, research, weather, quests) from `config/game.php` is translated in the `Catalog`.
- **Longer texts** such as the rules and the imprint have their own English template (e.g. `templates/public/imprint.en.php`); the German legal
  version remains binding.
- **System messages and e-mails** are written in the recipient's language (`Messenger::system()`,
  `Translator::inLocale()`); reports already delivered keep their language. The alliance log stores text templates
  and translates them on display.
- **Forum:** posts are not translated. Categories and forums have German and English names, every topic carries its
  language (filter "only my language"), plus an "International" forum.
- **Tests:** `TranslationCoverageTest` finds every text without an English translation (including page titles,
  system messages and game data); `EnglishPagesTest` renders every page in English and looks for leftover German.

So always wrap new texts in `t()` and add the translation to `lang/en.php` – otherwise the tests fail.

## Security

Please report vulnerabilities privately, not as a public issue – see [SECURITY.md](SECURITY.md).

| Threat | Measure |
|---|---|
| SQL injection | PDO with prepared statements, no dynamic column names from input |
| XSS (names, subjects, profiles, forum posts) | consistent escaping, safe BBCode parser, Content Security Policy |
| Stolen password hashes | `password_hash()` with PHP's current default algorithm, rehashed automatically when it changes |
| Credentials leaking via the repository | `.env` outside the repository |
| Cross-site request forgery | CSRF token for every form, changes only via POST |
| Session hijacking and fixation | hardened PHP session (HttpOnly, SameSite, strict mode, new ID on login), 30-minute timeout |
| Accessing other players' messages or sectors by ID | ownership check on every action |
| Malicious image uploads | image is decoded and re-saved as PNG, no script execution in the upload folder |
| Password guessing | login lock after 5 failed attempts within 15 minutes |
| Spam via the contact form | no CAPTCHA: honeypot field, minimum time, at most 3 messages per connection and hour (IP stored only as HMAC), link check |
| Race conditions (e.g. spending resources twice with parallel requests) | atomic deduction (`UPDATE … WHERE geld >= …`) in transactions |

## Features

Registration with e-mail activation, login, password reset · quest chain with rewards for new players ·
sectors (13 building slots, isometric and table view, renaming, switching, founding new ones with expansion points) ·
16 Mars-themed buildings with their own icons, categories, upgrades and demolition · production with energy balance,
storage capacity, finite deposits and daily Mars weather · 18 Mars-themed units and installations with their own icons
(Garrison, Rover Works, Spaceport, Weapons Works) · 9 technologies with permanent effects · Data Core (credit
investments, transfers, hacking attacks with reports) · Spaceport trade · operations (transport, stationing, attack,
drone reconnaissance, recall) · combat system with sector capture, battle reports, newbie protection and early warning
via Orbital Relay · tile map with terrain, Mars regions, zoom and a coordinate bookmark list · rankings
(players/alliances) · search · order queue with cancellation · messages (inbox/outbox, reports, multiple recipients) ·
forum (categories, permissions, unread tracking, editing, reporting, moderation) · alliances (founding, joining, board,
log, ranks, permissions, image, public profile) · treaties · control centre (e-mail, password, networks, account
sitting, home sector, tips, vacation mode, account deletion after 10 days, profile, avatar, signature) · support
tickets · wiki · admin console (statistics, player search, warnings, temporary and permanent bans, roles, renaming,
multi-account hints, tickets, forum reports, mass mail, log of all admin actions) · maintenance mode · complete
interface in German and English.

## License

Copyright © 2008–2026 [n1bess](https://github.com/n1bess)

Planet IV is free software under the **[GNU Affero General Public License v3.0](LICENSE)** or (at your option) any
later version (`AGPL-3.0-or-later`). This covers the code and all graphics in the repository; the graphics are the
project's own work and are generated with `tools/icons`.

You may use, modify, share and host the game yourself. If you **run a modified version publicly**, you must offer
its source code to your players under the same license (section 13 of the AGPL) – the easiest way is to set
`SOURCE_URL` in `.env`, which adds a link to it in the footer of every page.

The name **"Planet IV"** and the logo are not covered by the license. Please run servers with a modified game under
a different name so players don't confuse them with planetiv.de.
