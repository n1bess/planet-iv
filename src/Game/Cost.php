<?php

declare(strict_types=1);

namespace MarsBattle\Game;

/** Kosten einer Aktion: Rohstoffe und Dauer. */
final readonly class Cost
{
    public function __construct(
        public int $geld = 0,
        public int $stahl = 0,
        public int $wasser = 0,
        public int $uran = 0,
        public int $seconds = 0,
    ) {}

    /** @param array{geld: float, stahl: float, wasser: float, uran: float} $stock */
    public function isCoveredBy(array $stock): bool
    {
        return $stock['geld'] >= $this->geld
            && $stock['stahl'] >= $this->stahl
            && $stock['wasser'] >= $this->wasser
            && $stock['uran'] >= $this->uran;
    }

    /**
     * @param array{geld: float, stahl: float, wasser: float, uran: float} $stock
     * @return list<string> Namen der fehlenden Rohstoffe
     */
    public function missing(array $stock): array
    {
        $missing = [];
        foreach (['geld' => $this->geld, 'stahl' => $this->stahl, 'wasser' => $this->wasser, 'uran' => $this->uran] as $resource => $amount) {
            if ($stock[$resource] < $amount) {
                $missing[] = $resource;
            }
        }

        return $missing;
    }
}
