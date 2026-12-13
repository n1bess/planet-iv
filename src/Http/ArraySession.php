<?php

declare(strict_types=1);

namespace MarsBattle\Http;

/** Session ohne PHP-Session-Handling – für Tests und die Kommandozeile. */
final class ArraySession extends Session
{
    public function start(bool $secure): void {}

    public function regenerate(): void {}

    public function destroy(): void
    {
        $this->data = [];
    }
}
