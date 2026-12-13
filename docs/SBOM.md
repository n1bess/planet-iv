# Software-Stückliste (SBOM)

Planet IV führt eine Software Bill of Materials im Format **[CycloneDX](https://cyclonedx.org/) 1.6 (JSON)**:

**[`sbom/planet-iv.cdx.json`](../sbom/planet-iv.cdx.json)**

Sie listet alle Fremdkomponenten mit Version, Paket-URL (`purl`), Lizenz, Herkunft (Download- und Git-Referenz)
und ihren Abhängigkeiten untereinander. Damit lässt sich zum Beispiel prüfen, ob eine neu bekannt gewordene
Sicherheitslücke das Projekt betrifft, oder welche Lizenzen im Spiel sind.

## Was drinsteht

| Teil | Inhalt |
|---|---|
| `metadata.component` | Planet IV selbst (Composer-Paket `nikbes/planet-iv`, Anbieter, Lizenz aus `composer.json`) |
| `metadata.tools` | Womit das SBOM erzeugt wurde (Composer, CycloneDX-Plugin) |
| `components` | Jedes Paket aus `composer.lock` |
| `dependencies` | Wer wen benötigt |

Jede Komponente hat einen `scope`:

- **`required`** – wird mit dem Spiel ausgeliefert (`composer install --no-dev`).
  **Derzeit gibt es keine:** Das Spiel kommt zur Laufzeit ohne Fremdbibliotheken aus.
- **`excluded`** – nur Entwicklungswerkzeuge (PHPUnit, PHPStan, PHP-CS-Fixer, das CycloneDX-Plugin und deren
  Abhängigkeiten). Sie laufen nie auf dem Server, stehen aber der Vollständigkeit halber in der Liste.

Nicht in der Datei, weil sie vom Server und nicht vom Projekt kommen:

- **PHP ≥ 8.3** mit den Erweiterungen `gd`, `mbstring`, `pdo` und `pdo_mysql` bzw. `pdo_sqlite`
  (siehe `require` in [`composer.json`](../composer.json))
- **MariaDB ≥ 10.6 / MySQL ≥ 8** oder SQLite
- Webserver und PHP-FPM des Hosters

Eigene Grafiken (SVG), CSS und JavaScript stammen aus dem Projekt selbst; es werden keine Fremd-Bibliotheken,
Schriften oder CDNs eingebunden.

## Aktualisieren

Nach jeder Änderung an `composer.json` oder `composer.lock`:

```bash
composer sbom
```

Das erzeugt die Datei mit dem offiziellen Plugin
[`cyclonedx/cyclonedx-php-composer`](https://github.com/CycloneDX/cyclonedx-php-composer), prüft sie gegen das
CycloneDX-Schema und bereitet sie mit [`tools/sbom/finalize.php`](../tools/sbom/finalize.php) auf:

- Entwicklungswerkzeuge bekommen `scope: excluded`, ausgelieferte Pakete `scope: required`.
- Die Git-Referenzen der Hauptkomponente entfallen – im eingecheckten SBOM wären sie immer einen Commit alt.
  Welchen Stand das SBOM beschreibt, sagt der Commit, in dem es liegt.
- Der Anbieter (`supplier`) der Hauptkomponente wird ergänzt.

Die Ausgabe ist **reproduzierbar** (ohne Zeitstempel und Zufalls-Seriennummer): Gleiche Abhängigkeiten ergeben eine
identische Datei, und `git diff` zeigt nur echte Änderungen.

`composer.lock` und SBOM gehören in **denselben Commit**. Der Test
[`tests/Unit/SbomTest.php`](../tests/Unit/SbomTest.php) schlägt fehl, wenn die beiden auseinanderlaufen oder die
Datei nicht schemagültig ist – `composer test` erinnert also daran.

## Auswerten

Jedes Werkzeug, das CycloneDX liest, kann die Datei verarbeiten, zum Beispiel:

```bash
# Bekannte Sicherheitslücken in den Komponenten suchen
grype sbom:sbom/planet-iv.cdx.json
osv-scanner scan --sbom=sbom/planet-iv.cdx.json

# Für Composer-Pakete geht es auch direkt:
composer audit
```

Für Releases empfiehlt es sich, das SBOM zusätzlich als Anhang an das GitHub-Release zu hängen, damit es
zusammen mit dem ausgelieferten Stand archiviert ist.
