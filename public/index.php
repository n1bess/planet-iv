<?php

declare(strict_types=1);

use MarsBattle\Bootstrap;
use MarsBattle\Core\RequestTimer;
use MarsBattle\Http\Request;
use MarsBattle\Http\Session;

// Front-Controller: Jede Anfrage läuft hier durch.

// Beim eingebauten PHP-Server statische Dateien direkt ausliefern.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url(is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    if (is_string($path) && $path !== '/' && is_file(__DIR__ . $path)) {
        return false;
    }
}

$scriptStart = microtime(true);
require dirname(__DIR__) . '/vendor/autoload.php';

// Zeitmessung: Anfragen ab einer Sekunde landen in storage/logs/requests-slow.log.
$timer = new RequestTimer(dirname(__DIR__) . '/storage/logs', $scriptStart);
$timer->mark('autoload');

$config = Bootstrap::config();
ini_set('display_errors', $config->isDebug() ? '1' : '0');
error_reporting(E_ALL);
$timer->mark('config');

$request = Request::fromGlobals();
$session = new Session();
$session->start($request->isSecure());
$timer->mark('session');

// Wartungsmodus vor allem anderen prüfen – ohne Datenbank, damit er auch während Migrationen greift.
$maintenance = Bootstrap::maintenanceGate($config, $session)->handle($request, time());
if ($maintenance !== null) {
    $maintenance->send();

    return;
}
$timer->mark('maintenance');

$app = Bootstrap::app($config, $session);
$timer->mark('db_connect');
$kernel = Bootstrap::kernel($app);
$timer->mark('routes');
$response = $kernel->handle($request);
$timer->mark('handle');
$response->send();
$timer->mark('send');

if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request(); // Antwort ist beim Browser, das Protokoll kostet ihn keine Zeit mehr
}
$timer->finish($request->method, $request->path, $response->status, $session->getInt('user_id'));
