<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;

/**
 * Raumhafen-Handel: Spieler bieten Stahl, Wasser oder Uran an einem
 * Raumhafen an, andere kaufen Teilmengen. Die Ware wird per Fregatte geliefert.
 */
final class MarketService
{
    public const array RESOURCES = ['stahl', 'wasser', 'uran'];
    private const int FRIGATE_SECONDS_PER_FIELD = 60;

    public function __construct(
        private readonly Database $db,
        private readonly Economy $economy,
        private readonly SectorService $sectors,
        private readonly Messenger $messenger,
        private readonly Clock $clock,
        private readonly AchievementService $achievements,
    ) {}

    /** @return array<string, mixed> */
    private function requireSpaceport(int $userId, int $sectorId): array
    {
        $sector = $this->sectors->requireOwned($userId, $sectorId);
        if ($this->sectors->level($sectorId, 'raumhafen') < 1) {
            throw new GameException('Für den Raumhafen-Handel benötigst du einen Raumhafen in diesem Sektor.');
        }

        return $sector;
    }

    /** @return list<array<string, mixed>> Raumhäfen inkl. Entfernung zum Sektor */
    public function spaceports(int $x, int $y): array
    {
        $ports = $this->db->fetchAll('SELECT * FROM spaceports ORDER BY id');
        foreach ($ports as &$port) {
            $port['distance'] = WorldService::distance($x, $y, (int) $port['x'], (int) $port['y']);
            $port['offers'] = $this->db->fetchInt('SELECT COUNT(*) FROM market_offers WHERE spaceport_id = ?', [(int) $port['id']]);
        }

        return $ports;
    }

    /** @return array<string, mixed>|null */
    public function spaceport(int $id): ?array
    {
        return $this->db->fetch('SELECT * FROM spaceports WHERE id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> */
    public function offers(int $spaceportId, string $resource = ''): array
    {
        $sql = 'SELECT o.*, u.name AS seller_name FROM market_offers o JOIN users u ON u.id = o.seller_id WHERE o.spaceport_id = ?';
        $params = [$spaceportId];
        if (in_array($resource, self::RESOURCES, true)) {
            $sql .= ' AND o.resource = ?';
            $params[] = $resource;
        }

        return $this->db->fetchAll($sql . ' ORDER BY o.price_per_unit, o.id', $params);
    }

    public function createOffer(int $userId, int $sectorId, int $spaceportId, string $resource, int $quantity, float $price): void
    {
        if (!in_array($resource, self::RESOURCES, true)) {
            throw new GameException('Diese Ware kann nicht gehandelt werden.');
        }
        // Gespeichert wird auf zwei Stellen gerundet – ein Preis unter 0,01 wäre ein Angebot zum Nulltarif.
        $price = round($price, 2);
        if ($quantity < 1 || !is_finite($price) || $price < 0.01 || $price > 1000000) {
            throw new GameException('Bitte gib eine gültige Menge und einen Preis an.');
        }
        if ($this->spaceport($spaceportId) === null) {
            throw new GameException('Diesen Raumhafen gibt es nicht.');
        }

        $this->db->transaction(function () use ($userId, $sectorId, $spaceportId, $resource, $quantity, $price): void {
            $this->requireSpaceport($userId, $sectorId);
            $this->economy->accrue($sectorId, $this->clock->now());
            $this->economy->pay($sectorId, new Cost(...[$resource => $quantity]));
            $this->db->insert('market_offers', [
                'spaceport_id' => $spaceportId,
                'seller_id' => $userId,
                'sector_id' => $sectorId,
                'resource' => $resource,
                'quantity' => $quantity,
                'price_per_unit' => round($price, 2),
                'created_at' => $this->clock->now(),
            ]);
        });
    }

    public function withdraw(int $userId, int $offerId): void
    {
        $this->db->transaction(function () use ($userId, $offerId): void {
            $offer = $this->db->fetch('SELECT * FROM market_offers WHERE id = ? AND seller_id = ?', [$offerId, $userId]);
            if ($offer === null || $this->db->execute('DELETE FROM market_offers WHERE id = ?', [$offerId]) !== 1) {
                throw new GameException('Dieses Angebot existiert nicht mehr.');
            }
            $sectorId = (int) $offer['sector_id'];
            $this->economy->accrue($sectorId, $this->clock->now());
            $this->economy->credit($sectorId, 0, ...[(string) $offer['resource'] => (float) $offer['quantity']]);
        });
    }

    public function buy(int $userId, int $sectorId, int $offerId, int $quantity): void
    {
        if ($quantity < 1) {
            throw new GameException('Bitte gib eine Menge an.');
        }

        $this->db->transaction(function () use ($userId, $sectorId, $offerId, $quantity): void {
            $buyerSector = $this->requireSpaceport($userId, $sectorId);
            $offer = $this->db->fetch('SELECT * FROM market_offers WHERE id = ?', [$offerId]);
            if ($offer === null) {
                throw new GameException('Dieses Angebot existiert nicht mehr.');
            }
            if ((int) $offer['seller_id'] === $userId) {
                throw new GameException('Du kannst dein eigenes Angebot nicht kaufen.');
            }
            if ($quantity > (int) $offer['quantity']) {
                throw new GameException('So viel wird nicht angeboten.');
            }

            $price = (int) ceil($quantity * (float) $offer['price_per_unit']);
            $now = $this->clock->now();
            $this->economy->accrue($sectorId, $now);
            $this->economy->pay($sectorId, new Cost(geld: $price));

            $reduced = $this->db->execute(
                'UPDATE market_offers SET quantity = quantity - ? WHERE id = ? AND quantity >= ?',
                [$quantity, $offerId, $quantity],
            );
            if ($reduced !== 1) {
                throw new GameException('Das Angebot wurde inzwischen verändert.');
            }
            $this->db->execute('DELETE FROM market_offers WHERE id = ? AND quantity <= 0', [$offerId]);

            $sellerSector = (int) $offer['sector_id'];
            $this->economy->accrue($sellerSector, $now);
            $this->economy->credit($sellerSector, $price);

            $port = $this->spaceport((int) $offer['spaceport_id']) ?? throw new GameException('Raumhafen nicht gefunden.');
            $distance = WorldService::distance((int) $port['x'], (int) $port['y'], (int) $buyerSector['x'], (int) $buyerSector['y']);
            $resource = (string) $offer['resource'];
            $this->db->insert('movements', [
                'user_id' => $userId,
                'kind' => 'delivery',
                'origin_sector_id' => null,
                'target_sector_id' => $sectorId,
                'origin_x' => (int) $port['x'],
                'origin_y' => (int) $port['y'],
                'target_x' => (int) $buyerSector['x'],
                'target_y' => (int) $buyerSector['y'],
                'departed_at' => $now,
                'arrives_at' => $now + max(60, (int) ceil($distance * self::FRIGATE_SECONDS_PER_FIELD)),
                'stahl' => $resource === 'stahl' ? $quantity : 0,
                'wasser' => $resource === 'wasser' ? $quantity : 0,
                'uran' => $resource === 'uran' ? $quantity : 0,
            ]);

            $buyerName = (string) $this->db->fetchValue('SELECT name FROM users WHERE id = ?', [$userId]);
            $this->messenger->systemComposed((int) $offer['seller_id'], static fn(): array => [
                t('Raumhafen: Verkauf'),
                t('{player} hat {quantity} Einheiten {resource} für {price} ₡ gekauft.', [
                    'player' => $buyerName,
                    'quantity' => $quantity,
                    'resource' => ['stahl' => t('Stahl'), 'wasser' => t('Wasser'), 'uran' => t('Uran')][$resource] ?? ucfirst($resource),
                    'price' => $price,
                ]),
            ]);
            $this->achievements->award((int) $offer['seller_id'], 'haendler');
        });
    }
}
