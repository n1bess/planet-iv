<?php

declare(strict_types=1);

namespace MarsBattle\Http;

/**
 * Minimaler Router: ordnet Methode + Pfadmuster einem Handler zu.
 * Platzhalter: {name} für Text, {id:\d+} mit eigenem Regex.
 */
final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /** @param list<string> $middleware */
    public function get(string $pattern, callable $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    /** @param list<string> $middleware */
    public function post(string $pattern, callable $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    /** @param list<string> $middleware */
    public function add(string $method, string $pattern, callable $handler, array $middleware = []): void
    {
        $this->routes[] = new Route($method, $pattern, self::compile($pattern), $handler(...), $middleware);
    }

    /**
     * @return array{0: Route, 1: array<string, string>}|null
     *         null, wenn kein Pfad passt; Route mit Methode "405", wenn nur die Methode falsch ist
     */
    public function match(string $method, string $path): ?array
    {
        $methodMismatch = null;
        foreach ($this->routes as $route) {
            if (preg_match($route->regex, $path, $matches) !== 1) {
                continue;
            }
            $params = array_filter($matches, static fn($key): bool => is_string($key), ARRAY_FILTER_USE_KEY);
            if ($route->method === $method || ($method === 'HEAD' && $route->method === 'GET')) {
                return [$route, $params];
            }
            $methodMismatch = $route;
        }

        if ($methodMismatch !== null) {
            return [new Route('405', $methodMismatch->pattern, $methodMismatch->regex, $methodMismatch->handler, []), []];
        }

        return null;
    }

    private static function compile(string $pattern): string
    {
        // Der eigene Regex darf Quantoren mit geschweiften Klammern enthalten,
        // z. B. {token:[a-f0-9]{64}} – daher eine Ebene verschachtelter Klammern zulassen.
        $regex = preg_replace_callback(
            '/\{([a-z_]+)(?::((?:[^{}]|\{[^{}]*\})+))?\}/',
            static fn(array $m): string => '(?P<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')',
            $pattern,
        );

        return '#^' . $regex . '$#u';
    }
}
