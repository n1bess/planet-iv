<?php

declare(strict_types=1);

namespace MarsBattle\Http;

use Closure;

final readonly class Route
{
    /** @param list<string> $middleware */
    public function __construct(
        public string $method,
        public string $pattern,
        public string $regex,
        public Closure $handler,
        public array $middleware,
    ) {}
}
