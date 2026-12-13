<?php

declare(strict_types=1);

namespace MarsBattle;

use MarsBattle\Core\Config;
use MarsBattle\Core\Database;
use MarsBattle\Core\Imprint;
use MarsBattle\Core\Maintenance;
use MarsBattle\Http\Kernel;
use MarsBattle\Http\MaintenanceGate;
use MarsBattle\Http\Router;
use MarsBattle\Http\Session;
use MarsBattle\View\View;

/** Baut Anwendung und HTTP-Kernel zusammen. */
final class Bootstrap
{
    public static function config(): Config
    {
        $config = Config::load(dirname(__DIR__));
        date_default_timezone_set($config->get('APP_TIMEZONE', 'Europe/Berlin'));
        mb_internal_encoding('UTF-8');

        return $config;
    }

    public static function app(Config $config, ?Session $session = null): App
    {
        return new App($config, Database::fromConfig($config), $session ?? new Session());
    }

    public static function maintenanceGate(Config $config, Session $session): MaintenanceGate
    {
        $view = new View(dirname(__DIR__) . '/templates');
        $view->share('imprint', Imprint::fromConfig($config));
        $view->share('sourceUrl', $config->httpsUrl('SOURCE_URL'));

        return new MaintenanceGate(Maintenance::fromConfig($config), $session, $view);
    }

    public static function kernel(App $app): Kernel
    {
        $router = new Router();
        /** @var callable(Router, App): void $routes */
        $routes = require dirname(__DIR__) . '/config/routes.php';
        $routes($router, $app);

        return new Kernel($app, $router);
    }
}
