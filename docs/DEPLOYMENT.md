# Planet IV auf Uberspace in Betrieb nehmen

Anleitung für den ersten Produktivstart und spätere Updates auf einem Uberspace („Asteroid“).
Grundlage ist das Uberspace-8-Handbuch (<https://u8manual.uberspace.de>); wo sich Uberspace 7 unterscheidet,
steht es dabei. Alle Befehle laufen per **SSH** auf dem Uberspace – FTP gibt es dort nicht, nur SFTP/SSH.

> **Zugangsdaten:** Passwörter gehören nicht in Chats, Tickets oder ins Repository. Das Datenbank-Passwort
> bleibt auf dem Server (`~/.my.cnf`) und landet nur in der dortigen `.env`.

## Überblick

```
GitHub (privates Repo) ──git pull──▶ /var/www/virtual/<user>/planet-iv   (Code, .env, storage/)
                                     /var/www/virtual/<user>/html ──▶ planet-iv/public   (einziger Webroot)
MariaDB: Datenbank <user>_planetiv · Cronjob: bin/console tick jede Minute · HTTPS: automatisch
```

- Der Code liegt **unter `/var/www/virtual/<user>`**, nicht im Home-Verzeichnis – Apache darf nicht in `/home` lesen.
- Nur `public/` ist von außen erreichbar; `.env`, `src/`, `storage/` usw. liegen außerhalb des Webroots.
- Uberspace empfiehlt **einen Account pro Projekt**. Für Planet IV also am besten einen eigenen Asteroiden nehmen.

## Datenbank: Empfehlung

- **MariaDB auf dem Uberspace**, eine eigene Datenbank `<user>_planetiv`. Nicht SQLite: MariaDB verkraftet
  viele gleichzeitige Spieler besser, und Uberspace sichert alle Datenbanken täglich.
- **Mit leerer Datenbank starten.** `php bin/console migrate` legt das komplette Schema samt Welt (Foren, Raumhäfen) an.
  Die lokale SQLite-Datenbank enthält nur Testdaten und wird nicht übernommen.
- Die Migrationen sind bisher nur mit SQLite getestet. Läuft `migrate` auf MariaDB nicht durch, die Fehlermeldung
  aufheben und beheben lassen, bevor das Spiel öffentlich geht (dafür ist Schritt 9 da).

## Erster Start

### 1. SSH und PHP

```bash
ssh <user>@<host>.uberspace.de
uberspace tool php version set 8.4        # Uberspace 7: uberspace tools version use php 8.4
php -v                                    # muss ≥ 8.3 sein
php -m | grep -Ei 'pdo_mysql|gd|mbstring' # alle drei müssen erscheinen
```

### 2. Code holen (privates Repo per Deploy-Key)

Ein eigener, nur lesender Schlüssel für dieses eine Repository:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/planet-iv-deploy -N "" -C "uberspace deploy planet-iv"
cat ~/.ssh/planet-iv-deploy.pub
```

Den ausgegebenen öffentlichen Schlüssel auf GitHub unter **Repository → Settings → Deploy keys → Add deploy key**
eintragen (**ohne** „Allow write access“). Dann auf dem Uberspace:

```bash
cat >> ~/.ssh/config <<'EOF'
Host github-planet-iv
    HostName github.com
    User git
    IdentityFile ~/.ssh/planet-iv-deploy
    IdentitiesOnly yes
EOF
chmod 600 ~/.ssh/config

cd /var/www/virtual/$USER
git clone git@github-planet-iv:<github-user>/<repository>.git planet-iv
cd planet-iv
composer install --no-dev --optimize-autoloader
```

### 3. Datenbank anlegen

```bash
mariadb -e "CREATE DATABASE ${USER}_planetiv CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
my_print_defaults client                  # zeigt Benutzer und Passwort für die .env
```

Uberspace 7: `mysql` statt `mariadb`; der Datenbankname muss ebenfalls mit `<user>_` beginnen.

### 4. `.env` anlegen

```bash
cp .env.example .env
chmod 600 .env
nano .env
```

| Schlüssel | Wert |
|---|---|
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_URL` | `https://planetiv.de` (bzw. die Testdomain aus Schritt 9) |
| `DB_DRIVER` | `mysql` |
| `DB_HOST` / `DB_PORT` | `localhost` / `3306` |
| `DB_NAME` | `<user>_planetiv` |
| `DB_USER` / `DB_PASSWORD` | aus `my_print_defaults client` |
| `MAIL_DRIVER` | `mail` |
| `MAIL_FROM` | Absender, eine Adresse deiner Domain (siehe Schritt 7) |
| `MAIL_CONTACT` | Empfänger des Kontaktformulars (leer = `IMPRINT_EMAIL`) |
| `IMPRINT_NAME` | Name des Anbieters für das Impressum (§ 5 DDG) |
| `IMPRINT_STREET` / `IMPRINT_CITY` | Ladungsfähige Anschrift: Straße mit Hausnummer / PLZ und Ort |
| `IMPRINT_EMAIL` | Kontaktadresse im Impressum |

Die Impressum-Angaben stehen bewusst nur in der `.env` und nicht im Repository. Fehlen sie, zeigt das Impressum
statt der Anschrift einen Hinweis – vor dem Livegang also unbedingt eintragen.

### 5. Schema und Administrator

```bash
php bin/console migrate
php bin/console create-admin <Name> <email@domain>     # fragt das Passwort ab
```

### 6. Webroot auf `public/` zeigen lassen

```bash
cd /var/www/virtual/$USER
rm -f html/nocontent.html && rmdir html
ln -s planet-iv/public html
chmod -R u=rwX,go=rX planet-iv
chmod 600 planet-iv/.env
```

Die mitgelieferte `public/.htaccess` leitet alle Anfragen an `index.php` und verbietet PHP im Upload-Ordner.
Wird der Code nicht per `git clone`, sondern per SFTP ins Home-Verzeichnis hochgeladen und dann verschoben:
`mv` benutzen (setzt den SELinux-Kontext) oder danach `restorecon -R /var/www/virtual/$USER/planet-iv`.

### 7. Domain, HTTPS und Mail

```bash
uberspace web domain add planetiv.de
uberspace web domain add www.planetiv.de
```

Die ausgegebenen DNS-Einträge (A/AAAA) beim Domain-Anbieter setzen. Das HTTPS-Zertifikat stellt Uberspace
automatisch aus; die App erkennt HTTPS hinter dem Uberspace-Proxy selbst (`X-Forwarded-Proto`) und setzt die
Session-Cookies dann als `Secure`.

Damit Freischaltungs- und Passwort-Mails ankommen, die Domain auch für Mail einrichten (Handbuch „Mail → Domains“)
und die dort angezeigten DNS-Einträge (MX, SPF, DKIM) setzen. `MAIL_FROM` muss eine Adresse dieser Domain sein.

### 8. Cronjob

Erst den PHP-Pfad ermitteln: `which php`. Dann `crontab -e` und einfügen:

```
PATH=/home/<user>/bin:/usr/bin:/bin
* * * * * cd /var/www/virtual/<user>/planet-iv && php bin/console tick >> /home/<user>/logs/planet-iv-tick.log 2>&1
```

Der Cronjob verarbeitet fällige Aufträge, Kämpfe und Aufräumarbeiten auch dann, wenn gerade niemand spielt.

### 9. Testlauf vor dem Umstellen der Domain

Jeder Uberspace ist sofort unter `https://<user>.uber.space` erreichbar. Dort einmal durchspielen, bevor die
Domain umzieht:

- Startseite, Sprachumschalter DE/EN, Regeln, Impressum, Screenshots
- Registrierung → Freischaltungs-Mail kommt an → Link funktioniert → Login
- Gebäude bauen, Einheit ausbilden, Nachricht schicken, Forum-Beitrag schreiben, Avatar hochladen
- Fehler nachsehen: `storage/logs/`, `journalctl --user --unit php-fpm` (Uberspace 7: `~/logs/`)

## Updates einspielen

Größere Updates ein paar Stunden vorher im Spiel ankündigen (Hinweis oben auf jeder Seite):

```bash
php bin/console maintenance announce --ab="22:00" --text="Update auf Version 1.1"
```

Das Update selbst läuft im **Wartungsmodus**: Alle Seiten zeigen dann eine Wartungsseite (HTTP 503, Deutsch/Englisch),
Impressum und Regeln bleiben erreichbar, der Cronjob pausiert. Der Befehl `maintenance on` gibt einen geheimen
Zugangslink aus – damit spielst du selbst trotz Wartung und prüfst das Update, bevor du wieder öffnest.

```bash
cd /var/www/virtual/$USER/planet-iv
php bin/console maintenance on --bis="+20 minutes" --text="Update auf Version 1.1"
mariadb-dump ${USER}_planetiv | xz > ~/backup-$(date +%F-%H%M).sql.xz   # Sicherung vor dem Update
git pull --ff-only
composer install --no-dev --optimize-autoloader
php bin/console migrate
# … über den Zugangslink im Spiel prüfen …
php bin/console maintenance off
```

Die Spielzeit läuft während der Wartung weiter: Produktion, Bauaufträge und Truppenbewegungen werden danach
nachgeholt. Für kurze Wartungen ist das richtig so; `php bin/console maintenance status` zeigt den aktuellen Zustand.

Läuft eine Migration schief, die Sicherung zurückspielen: `xzcat ~/backup-….sql.xz | mariadb ${USER}_planetiv`.

## Sicherung

- Uberspace sichert Dateien und Datenbanken täglich; zusätzlich vor jedem Update ein eigener Dump (siehe oben).
- Wichtig zu sichern sind nur die Datenbank, `.env` und `public/uploads/` (Avatare, Allianzbilder) – alles andere
  kommt aus dem Repository.

## Checkliste

- [ ] PHP ≥ 8.3 mit `pdo_mysql`, `gd`, `mbstring`
- [ ] Code unter `/var/www/virtual/<user>/planet-iv`, `html` → `planet-iv/public`
- [ ] `.env` mit `APP_DEBUG=false`, Rechte `600`
- [ ] `php bin/console migrate` ohne Fehler, Administrator angelegt
- [ ] Domain + DNS, HTTPS aktiv, Mail-Domain mit SPF/DKIM
- [ ] Cronjob läuft (`tail ~/logs/planet-iv-tick.log`)
- [ ] Testlauf unter `<user>.uber.space` bestanden
- [ ] Wartungsmodus einmal ein- und ausgeschaltet, Zugangslink ausprobiert
