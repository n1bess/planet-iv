<?php

declare(strict_types=1);

/*
 * Screenshots der lokalen Spielinstanz per Headless-Edge (Chrome DevTools Protocol über WebSocket).
 * Voraussetzungen: lokaler Server (php -S localhost:8080 -t public public/index.php), Microsoft Edge und der
 * Testzugang in storage/TESTZUGAENGE.txt (Zeile „Spieler: Name / Passwort“).
 * Aufruf: php tools/screenshots/capture.php [zielordner]   (Standard: public/image/screenshots)
 */

$base = 'http://localhost:8080';
$root = dirname(__DIR__, 2);
$target = $argv[1] ?? $root . '/public/image/screenshots';
$scratch = sys_get_temp_dir() . '/mars-battle-screenshots';
@mkdir($scratch);
$edge = getenv('EDGE_PATH') ?: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
$port = 9333;

// Zugangsdaten des lokalen Testspielers (nicht ausgeben).
$access = (string) file_get_contents($root . '/storage/TESTZUGAENGE.txt');
preg_match('#Spieler:\s*(\S+)\s*/\s*(\S+)#', $access, $m) || die("Testzugang nicht gefunden\n");
[$user, $password] = [$m[1], $m[2]];

$profile = $scratch . '/edge-profile';
@mkdir($profile);
$cmd = sprintf('"%s" --headless=new --disable-gpu --hide-scrollbars --no-first-run --remote-debugging-port=%d --user-data-dir="%s" about:blank', $edge, $port, $profile);
$proc = proc_open($cmd, [['pipe', 'r'], ['file', $scratch . '/edge.log', 'w'], ['file', $scratch . '/edge.err', 'w']], $pipes);

$wsUrl = null;
for ($i = 0; $i < 50 && $wsUrl === null; ++$i) {
    usleep(200_000);
    $list = @file_get_contents("http://127.0.0.1:$port/json/list");
    foreach (json_decode((string) $list, true) ?: [] as $t) {
        if (($t['type'] ?? '') === 'page') {
            $wsUrl = $t['webSocketDebuggerUrl'];
        }
    }
}
$wsUrl ?? die("Edge nicht erreichbar\n");

// --- minimaler WebSocket-Client
$parts = parse_url($wsUrl);
$sock = stream_socket_client('tcp://' . $parts['host'] . ':' . $parts['port'], $errno, $err, 5) ?: die("$err\n");
$key = base64_encode(random_bytes(16));
fwrite($sock, "GET {$parts['path']} HTTP/1.1\r\nHost: {$parts['host']}:{$parts['port']}\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Key: $key\r\nSec-WebSocket-Version: 13\r\n\r\n");
while (($line = fgets($sock)) !== false && trim($line) !== '') {
}

function ws_send($sock, string $text): void
{
    $len = strlen($text);
    $head = chr(0x81);
    if ($len < 126) {
        $head .= chr(0x80 | $len);
    } elseif ($len < 65536) {
        $head .= chr(0x80 | 126) . pack('n', $len);
    } else {
        $head .= chr(0x80 | 127) . pack('J', $len);
    }
    $mask = random_bytes(4);
    $masked = '';
    for ($i = 0; $i < $len; ++$i) {
        $masked .= $text[$i] ^ $mask[$i % 4];
    }
    fwrite($sock, $head . $mask . $masked);
}

function read_exact($sock, int $n): string
{
    $buf = '';
    while (strlen($buf) < $n) {
        $chunk = fread($sock, $n - strlen($buf));
        if ($chunk === false || $chunk === '') {
            if (feof($sock)) {
                die("Verbindung beendet\n");
            }
            continue;
        }
        $buf .= $chunk;
    }

    return $buf;
}

function ws_read($sock): string
{
    $message = '';
    do {
        $h = read_exact($sock, 2);
        $fin = (ord($h[0]) & 0x80) !== 0;
        $len = ord($h[1]) & 0x7F;
        if ($len === 126) {
            $len = unpack('n', read_exact($sock, 2))[1];
        } elseif ($len === 127) {
            $len = unpack('J', read_exact($sock, 8))[1];
        }
        $message .= $len > 0 ? read_exact($sock, $len) : '';
    } while (!$fin);

    return $message;
}

$nextId = 0;
function cdp($sock, string $method, array $params = []): array
{
    global $nextId;
    $id = ++$nextId;
    ws_send($sock, json_encode(['id' => $id, 'method' => $method, 'params' => (object) $params]));
    while (true) {
        $msg = json_decode(ws_read($sock), true);
        if (($msg['id'] ?? null) === $id) {
            if (isset($msg['error'])) {
                die($method . ': ' . json_encode($msg['error']) . "\n");
            }

            return $msg['result'] ?? [];
        }
    }
}

function evaluate($sock, string $js): mixed
{
    return cdp($sock, 'Runtime.evaluate', ['expression' => $js, 'returnByValue' => true, 'awaitPromise' => true])['result']['value'] ?? null;
}

function open($sock, string $url): void
{
    cdp($sock, 'Page.navigate', ['url' => $url]);
    usleep(300_000);
    for ($i = 0; $i < 50 && evaluate($sock, 'document.readyState') !== 'complete'; ++$i) {
        usleep(100_000);
    }
    usleep(700_000); // Bilder und Schriften
}

function viewport($sock, int $w, int $h, bool $mobile, float $scale): void
{
    cdp($sock, 'Emulation.setDeviceMetricsOverride', ['width' => $w, 'height' => $h, 'deviceScaleFactor' => $scale, 'mobile' => $mobile]);
}

function shot($sock, string $file): void
{
    $data = cdp($sock, 'Page.captureScreenshot', ['format' => 'jpeg', 'quality' => 82])['data'];
    file_put_contents($file, base64_decode($data));
    echo 'gespeichert: ' . basename(dirname($file)) . '/' . basename($file) . "\n";
}

cdp($sock, 'Page.enable');
viewport($sock, 1280, 800, false, 1);

// Anmelden
open($sock, $base . '/');
evaluate($sock, sprintf(
    "document.querySelector('#login-name').value = %s; document.querySelector('#login-password').value = %s; document.querySelector('.login-card form').submit(); true",
    json_encode($user),
    json_encode($password),
));
usleep(1_500_000);

$pages = [
    'start' => '/game',
    'sector' => '/game/sector-view?ansicht=grafik',
    'map' => '/game/map',
    'buildings' => '/game/buildings/zentrale',
    'units' => '/game/wiki/units',
    'troops' => '/game/troops',
];

foreach (['de', 'en'] as $locale) {
    @mkdir("$target/$locale", 0777, true);
    open($sock, "$base/sprache/$locale?zurueck=/game");
    viewport($sock, 1280, 800, false, 1);
    foreach ($pages as $name => $path) {
        open($sock, $base . $path);
        shot($sock, "$target/$locale/$name.jpg");
    }
    viewport($sock, 390, 844, true, 2);
    open($sock, $base . '/game');
    shot($sock, "$target/$locale/mobile.jpg");
}

// Testspieler wieder auf Deutsch stellen.
viewport($sock, 1280, 800, false, 1);
open($sock, "$base/sprache/de?zurueck=/game");

cdp($sock, 'Browser.close');
fclose($sock);
proc_close($proc);
echo "fertig\n";
