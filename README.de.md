# Planet IV

**Deutsch** · [English](README.md)

Kostenloses Strategie-Browserspiel um die Besiedlung des Mars – live unter **[planetiv.de](https://planetiv.de)**.
Spieler bauen Sektoren aus, fördern Rohstoffe, forschen, handeln, schließen Allianzen und führen Operationen
gegeneinander. Komplett auf Deutsch und Englisch, ohne Werbung, ohne Tracking, ohne Fremdskripte.

![Startseite des Spiels mit Rohstoffen, Aufgaben und Sektoren](public/image/screenshots/de/start.jpg)

## Voraussetzungen

- PHP ≥ 8.3 mit den Erweiterungen `pdo_sqlite` (Entwicklung) bzw. `pdo_mysql` (Produktion), `gd`, `mbstring`
- MySQL ≥ 8 / MariaDB ≥ 10.6 für den Produktivbetrieb (SQLite reicht für Entwicklung und Tests)
- [Composer](https://getcomposer.org/)

Weitere Laufzeit-Abhängigkeiten gibt es nicht – kein Node.js, kein Build-Schritt für CSS oder JavaScript.

## Schnellstart (lokal)

```bash
composer install
cp .env.development.example .env   # SQLite, Mails ins Log, Debug an – läuft ohne Anpassungen
php bin/console migrate            # Datenbank anlegen, inkl. Spielwelt
php bin/console create-admin Admin admin@example.org   # fragt das Passwort ab
composer serve                     # http://localhost:8080
```

Danach mit dem Admin-Konto anmelden oder auf der Startseite weitere Spieler registrieren. Mails (Freischaltung,
Passwort-Reset) landen in `storage/logs/mail.log`; den Freischaltlink von dort im Browser öffnen.

Nützliche Konsolenbefehle (`php bin/console …`):

| Befehl | Zweck |
|---|---|
| `migrate` | Datenbankschema anlegen bzw. auf den neuesten Stand bringen |
| `tick` | fällige Ereignisse verarbeiten (im Betrieb als minütlicher Cronjob) |
| `create-admin NAME EMAIL` | Administrator anlegen |
| `maintenance on\|off\|announce\|status` | Wartungsmodus für Updates |

## Produktivbetrieb

Schritt-für-Schritt-Anleitung für Uberspace (Datenbank, Webroot, Domain, Mail, Cronjob, Updates): [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).
Allgemein gilt:

1. Document Root des Webservers auf `public/` setzen – alles andere liegt außerhalb des Webroots.
2. `.env` mit den Zugangsdaten und den Impressum-Angaben (`IMPRINT_*`) anlegen (wird **nie** eingecheckt).
3. `composer install --no-dev --optimize-autoloader` und `php bin/console migrate`.
4. Cronjob für fällige Ereignisse und Aufräumarbeiten (Spieler lösen sie zusätzlich beim Seitenaufruf aus):
   ```
   * * * * * php /pfad/zu/planet-iv/bin/console tick
   ```
5. `storage/` und `public/uploads/` müssen für den Webserver beschreibbar sein.
6. HTTPS verwenden – Session-Cookies werden dann automatisch als `Secure` markiert.
7. Für Updates den Wartungsmodus nutzen: `php bin/console maintenance on|off|announce|status` (Details in der Anleitung).

## Qualitätssicherung

```bash
composer check      # Code-Style (PHP-CS-Fixer), statische Analyse (PHPStan Level 8 + Strict Rules), Tests
composer test       # nur PHPUnit
composer sbom       # Software-Stückliste neu erzeugen (nach Änderungen an composer.lock)
```

Die Software-Stückliste (SBOM, CycloneDX) liegt unter [`sbom/planet-iv.cdx.json`](sbom/planet-iv.cdx.json),
Erläuterungen in [docs/SBOM.md](docs/SBOM.md).

Die GitHub-Action [`.github/workflows/ci.yml`](.github/workflows/ci.yml) führt dieselben Prüfungen bei jedem Push
und Pull Request aus, mit PHP 8.3 und 8.4.

## Architektur

```
public/index.php        Front-Controller (einziger öffentlicher PHP-Einstieg)
config/routes.php       alle Routen; zustandsändernde Aktionen nur per POST
config/game.php         Spielbalance (Kosten, Produktion, Einheiten, Forschung) – versioniert statt in der DB
src/Http                Request/Response, Router, Kernel (CSRF, Auth, Sicherheits-Header), Session
src/Controller          dünne Controller: Eingaben lesen → Service → Antwort
src/Game                Spielmechanik: Wirtschaft, Ereignis-Engine, Sektoren, Einheiten, Forschung, Handel …
src/Service             Accounts, Allianzen, Verträge, Forum, Support, Bild-Uploads
templates/              PHP-Templates, Ausgabe ausschließlich über e() bzw. BbCode::render()
public/css/app.css      gesamtes Design (responsiv, dunkles Mars-Theme); Farben/Abstände als CSS-Variablen im :root
database/migrations     SQL-Schema (MySQL und SQLite) – `php bin/console migrate`
lang/en.php             englische Übersetzungen (Schlüssel = deutscher Originaltext)
src/I18n                Übersetzer, Sprachwahl, Zahlen- und Datumsformate je Sprache
tests/                  Unit- und Integrationstests (SQLite in-memory, feste Zeit)
tools/icons             Generatoren aller SVG-Grafiken (Gebäude, Einheiten, Rohstoffe, Oberfläche, Gelände, Hintergründe)
tools/screenshots       erzeugt die Screenshots (DE/EN) für die öffentliche Screenshot-Seite per Headless-Edge
```

Bewusst ohne Framework und ohne Laufzeit-Abhängigkeiten: Das Spiel läuft auf jedem einfachen PHP-Webspace.

**Spielzeit:** Produktion wird „lazy“ abgerechnet. Fertige Aufträge und ankommende Truppen sind Ereignisse,
die die `GameEngine` in zeitlicher Reihenfolge anwendet. Vorher rechnet sie die Produktion bis zum
jeweiligen Zeitpunkt ab. So ist das Ergebnis unabhängig davon, wann jemand die Seite aufruft.

## Mehrsprachigkeit (Deutsch/Englisch)

Alle Texte stehen im Code auf Deutsch und laufen durch `t()` – z. B. `t('Stufe {level}', ['level' => 3])`.
`lang/en.php` ordnet jedem deutschen Text die englische Fassung zu; Platzhalter in `{geschweiften Klammern}` bleiben erhalten,
Zahlen und Datumsangaben werden je Sprache formatiert (`fmt()`, `datetime()`, `date_only()`).

- **Sprachwahl:** Umschalter DE | EN in der Kopfzeile, ohne Wahl gilt die Browsersprache. Die Sprache wird im Konto gespeichert.
- **Spieldaten** (Gebäude, Einheiten, Forschung, Wetter, Aufgaben) aus `config/game.php` werden im `Catalog` übersetzt.
- **Längere Texte** wie Regeln und Impressum gibt es als eigene Vorlage `….en.php` (z. B. `templates/public/imprint.en.php`); die deutsche Rechtsfassung bleibt verbindlich.
- **Systemnachrichten und E-Mails** werden in der Sprache des Empfängers geschrieben (`Messenger::system()`, `Translator::inLocale()`);
  bereits zugestellte Berichte behalten ihre Sprache. Das Allianz-Logbuch speichert Textvorlagen und übersetzt bei der Anzeige.
- **Forum:** Beiträge werden nicht übersetzt. Rubriken und Foren haben deutsche und englische Namen, jedes Thema trägt seine Sprache
  (Filter „nur meine Sprache“), dazu das Forum „International“.
- **Tests:** `TranslationCoverageTest` findet jeden Text ohne englische Übersetzung (auch Seitentitel, Systemnachrichten und Spieldaten),
  `EnglishPagesTest` rendert alle Seiten auf Englisch und sucht nach deutschen Textresten.

Neue Texte also immer in `t()` schreiben und die Übersetzung in `lang/en.php` ergänzen – sonst schlägt der Test fehl.

## Sicherheit

Sicherheitslücken bitte vertraulich melden, nicht als öffentliches Issue – siehe [SECURITY.md](SECURITY.md).

| Gefahr | Maßnahme |
|---|---|
| SQL-Injection | PDO mit Prepared Statements, keine dynamischen Spaltennamen aus Eingaben |
| XSS (Namen, Betreffs, Profile, Forenbeiträge) | durchgängiges Escaping, sicherer BBCode-Parser, Content-Security-Policy |
| Gestohlene Passwort-Hashes | `password_hash()` mit dem aktuellen Standardverfahren von PHP, bei Änderung automatisch neu gehasht |
| Zugangsdaten im Repository | `.env` außerhalb des Repos |
| Cross-Site Request Forgery | CSRF-Token für jedes Formular, Änderungen nur per POST |
| Übernahme oder Unterschieben von Sessions | gehärtete PHP-Session (HttpOnly, SameSite, Strict Mode, neue ID beim Login), 30-min-Timeout |
| Zugriff auf fremde Nachrichten oder Sektoren per ID | Besitzprüfung bei jeder Aktion |
| Schadhafte Bild-Uploads | Bild wird dekodiert und neu als PNG gespeichert, kein Skriptausführen im Upload-Ordner |
| Passwort-Raten | Login-Sperre nach 5 Fehlversuchen in 15 Minuten |
| Spam über das Kontaktformular | ohne CAPTCHA: Honeypot-Feld, Mindestzeit, höchstens 3 Nachrichten je Anschluss und Stunde (IP nur als HMAC), Link-Prüfung |
| Race Conditions (z. B. doppelt ausgegebene Rohstoffe durch parallele Anfragen) | atomare Abbuchung (`UPDATE … WHERE geld >= …`) in Transaktionen |

## Funktionsumfang

Registrierung mit E-Mail-Freischaltung, Login, Passwort vergessen · Aufgabenkette mit Belohnungen für den Einstieg ·
Sektoren (13 Bauplätze, isometrische und tabellarische Ansicht, Umbenennen, Wechseln, Neugründung über Expansionspunkte) · 16 Gebäude im Mars-Thema mit
eigenen Icons, Kategorien, Upgrade und Abriss · Produktion mit Energiebilanz, Lagerkapazität, endlichen Vorkommen und täglichem Mars-Wetter · 18 Einheiten und Anlagen
im Mars-Thema mit eigenen Icons (Garnison, Rover-Werk, Raumhafen, Waffenwerk) · 9 Technologien mit dauerhaften Effekten · Datenkern (Credit-Anlagen, Überweisungen,
Hackangriffe mit Berichten) · Raumhafen-Handel · Operationen (Transport, Stationieren, Angriff, Drohnen-Aufklärung, Rückruf) ·
Kampfsystem mit Sektorübernahme, Kampfberichten, Anfängerschutz und Frühwarnung per Orbital-Relais · Kachelkarte mit Gelände, Marsregionen, Zoom und
Koordinaten-Merkliste · Rangliste (Spieler/Allianzen) · Suche · Aufträge mit Abbruch · Nachrichten
(Ein-/Ausgang, Berichte, Mehrfachempfänger) · Forum (Rubriken, Rechte, Ungelesen, Bearbeiten, Melden,
Moderation) · Allianzen (Gründen, Beitreten, Board, Logbuch, Ränge, Rechte, Bild, öffentliches Profil) ·
Verträge · Kontrollzentrum (E-Mail, Passwort, Netzwerke, Vertretung, Startsektor, Tipps, Urlaubsmodus,
Account-Löschung nach 10 Tagen, Profil, Avatar, Signatur) · Support-Tickets · Wiki · Adminkonsole
(Statistik, Spielersuche, Verwarnen, befristete und dauerhafte Sperren, Rollen, Umbenennen, Multi-Account-Hinweise,
Tickets, Forenmeldungen, Rundmail, Protokoll aller Admin-Aktionen) · Wartungsmodus · komplette Oberfläche auf Deutsch und Englisch.

## Lizenz

Copyright © 2008–2026 [n1bess](https://github.com/n1bess)

Planet IV ist freie Software unter der **[GNU Affero General Public License v3.0](LICENSE)** oder (nach deiner Wahl)
jeder späteren Version (`AGPL-3.0-or-later`). Das gilt für den Code und alle Grafiken im Repository; die Grafiken
sind eigene Werke des Projekts und werden mit `tools/icons` erzeugt.

Du darfst das Spiel nutzen, verändern, weitergeben und selbst betreiben. Wer eine **veränderte Fassung öffentlich
betreibt**, muss ihren Spielern den Quellcode dieser Fassung unter derselben Lizenz anbieten (§ 13 AGPL) – am
einfachsten über `SOURCE_URL` in der `.env`, dann verlinkt die Fußzeile jeder Seite darauf.

Der Name **„Planet IV“** und das Logo sind nicht Teil der Lizenz. Eigene Server mit verändertem Spiel bitte unter
einem anderen Namen betreiben, damit Spieler sie nicht mit planetiv.de verwechseln.
