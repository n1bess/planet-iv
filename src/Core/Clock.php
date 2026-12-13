<?php

declare(strict_types=1);

namespace MarsBattle\Core;

/** Zeitquelle – in Tests durch eine feste Zeit ersetzbar. */
class Clock
{
    private ?int $fixed = null;

    public function now(): int
    {
        return $this->fixed ?? time();
    }

    public function freeze(int $timestamp): void
    {
        $this->fixed = $timestamp;
    }

    public function advance(int $seconds): void
    {
        $this->fixed = $this->now() + $seconds;
    }
}
