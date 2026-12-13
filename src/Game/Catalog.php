<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use InvalidArgumentException;

/**
 * Typisierter Zugriff auf die Spielbalance aus config/game.php.
 */
final class Catalog
{
    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config) {}

    /**
     * Englischer Dateiname einer Grafik zum internen (deutschen) Schlüssel, siehe config/images.php.
     *
     * @param 'buildings'|'units'|'research'|'resources'|'terrain'|'achievements' $group
     */
    public static function imageName(string $group, string $key): string
    {
        /** @var array<string, array<string, string>>|null $names */
        static $names = null;
        $names ??= require dirname(__DIR__, 2) . '/config/images.php';

        return $names[$group][$key] ?? $key;
    }

    /** Pfad zum Symbol einer Technologie. */
    public function researchImage(string $tech): string
    {
        return '/image/research/' . self::imageName('research', $tech) . '.svg';
    }

    /** Pfad zum Symbol eines Rohstoffs (geld, stahl, wasser, uran, energie, zeit). */
    public function resourceImage(string $resource): string
    {
        return '/image/resources/' . self::imageName('resources', $resource) . '.svg';
    }

    public static function load(string $file): self
    {
        /** @var array<string, mixed> $config */
        $config = require $file;

        return new self($config);
    }

    /** @return array<string, mixed> */
    private function section(string $name): array
    {
        $section = $this->config[$name] ?? [];
        if (!is_array($section)) {
            throw new InvalidArgumentException('Ungültiger Konfigurationsabschnitt ' . $name);
        }

        /** @var array<string, mixed> $section */
        return $section;
    }

    public function world(string $key): mixed
    {
        return $this->section('world')[$key] ?? null;
    }

    public function worldInt(string $key): int
    {
        $value = $this->world($key);

        return is_numeric($value) ? (int) $value : 0;
    }

    public function worldFloat(string $key): float
    {
        $value = $this->world($key);

        return is_numeric($value) ? (float) $value : 0.0;
    }

    // ---------------------------------------------------------------- Gebäude

    /** @return list<string> */
    public function buildingTypes(): array
    {
        return array_keys($this->section('buildings'));
    }

    public function isBuilding(string $type): bool
    {
        return array_key_exists($type, $this->section('buildings'));
    }

    /** @return array{label: string, category: string, description: string, produces: string|null, image: string, levels: array<int, array{int, int, int, int}>} */
    public function building(string $type): array
    {
        $building = $this->section('buildings')[$type] ?? null;
        if (!is_array($building)) {
            throw new InvalidArgumentException('Unbekanntes Gebäude: ' . $type);
        }

        /** @var array<int, array{int, int, int, int}> $levels */
        $levels = $building['levels'];

        return [
            'label' => t((string) $building['label']),
            'category' => (string) ($building['category'] ?? ''),
            'description' => t((string) ($building['description'] ?? '')),
            'produces' => isset($building['produces']) ? (string) $building['produces'] : null,
            'image' => '/image/buildings/' . self::imageName('buildings', $type) . '.svg',
            'levels' => $levels,
        ];
    }

    public function buildingLabel(string $type): string
    {
        return $this->isBuilding($type) ? $this->building($type)['label'] : ucfirst($type);
    }

    public function buildingImage(string $type): string
    {
        return $this->isBuilding($type) ? $this->building($type)['image'] : '/image/buildings/building-slot.svg';
    }

    /**
     * Gebäudekategorien in Anzeigereihenfolge.
     *
     * @return array<string, array{label: string, color: string}>
     */
    public function buildingCategories(): array
    {
        $categories = [];
        foreach ($this->section('building_categories') as $key => $category) {
            if (is_array($category)) {
                $categories[(string) $key] = ['label' => t((string) $category['label']), 'color' => (string) $category['color']];
            }
        }

        return $categories;
    }

    /**
     * Gebäudetypen gruppiert nach Kategorie.
     *
     * @param list<string>|null $types Teilmenge, sonst alle Gebäude
     * @return array<string, list<string>> Kategorie-Bezeichnung => Gebäudetypen
     */
    public function buildingsByCategory(?array $types = null): array
    {
        $groups = [];
        $categories = $this->buildingCategories();
        foreach ($types ?? $this->buildingTypes() as $type) {
            $key = $this->building($type)['category'];
            $groups[$categories[$key]['label'] ?? t('Sonstige')][] = $type;
        }

        return $groups;
    }

    public function maxLevel(string $type): int
    {
        $levels = array_keys($this->building($type)['levels']);

        return $levels === [] ? 0 : max($levels);
    }

    /** Kosten für das Erreichen von $level, null wenn die Stufe nicht existiert. */
    public function buildingCost(string $type, int $level): ?Cost
    {
        $row = $this->building($type)['levels'][$level] ?? null;
        if ($row === null) {
            return null;
        }

        return new Cost(geld: $row[0], stahl: $row[1], seconds: $row[3]);
    }

    /** Energiebedarf eines Gebäudes auf $level (0 = nicht gebaut). */
    public function energyDemand(string $type, int $level): int
    {
        if ($level <= 0) {
            return 0;
        }

        return $this->building($type)['levels'][$level][2] ?? 0;
    }

    // ------------------------------------------------------------ Produktion

    /** @return array{geld: float, stahl: float, wasser: float, uran: float, energie: int, lagerkapa: int} */
    public function productionRow(int $level): array
    {
        $production = $this->section('production');
        $levels = array_map('intval', array_keys($production));
        $maxLevel = $levels === [] ? 0 : max($levels);
        $row = $production[min(max($level, 0), $maxLevel)] ?? null;
        if (!is_array($row)) {
            throw new InvalidArgumentException('Keine Produktionswerte für Stufe ' . $level);
        }

        return [
            'geld' => (float) $row['geld'],
            'stahl' => (float) $row['stahl'],
            'wasser' => (float) $row['wasser'],
            'uran' => (float) $row['uran'],
            'energie' => (int) $row['energie'],
            'lagerkapa' => (int) $row['lagerkapa'],
        ];
    }

    // --------------------------------------------------------------- Einheiten

    /** @return list<string> */
    public function unitTypes(): array
    {
        return array_keys($this->section('units'));
    }

    public function isUnit(string $type): bool
    {
        return array_key_exists($type, $this->section('units'));
    }

    /**
     * @return array{label: string, category: string, building: string, min_level: int, cost: Cost,
     *               mp: int, wp: int, fuel: int, cargo: int, attack: int, defense: int, speed: int, single_use: bool,
     *               traits: list<string>, description: string, image: string}
     */
    public function unit(string $type): array
    {
        $unit = $this->section('units')[$type] ?? null;
        if (!is_array($unit)) {
            throw new InvalidArgumentException('Unbekannte Einheit: ' . $type);
        }
        /** @var array{0: int, 1: int, 2: int, 3?: int} $cost */
        $cost = $unit['cost'];
        /** @var list<string> $traits */
        $traits = $unit['traits'] ?? [];

        return [
            'label' => t((string) $unit['label']),
            'category' => (string) $unit['category'],
            'building' => (string) $unit['building'],
            'min_level' => (int) $unit['min_level'],
            'cost' => new Cost(geld: $cost[0], stahl: $cost[1], uran: $cost[3] ?? 0, seconds: $cost[2]),
            'mp' => (int) $unit['mp'],
            'wp' => (int) $unit['wp'],
            'fuel' => (int) $unit['fuel'],
            'cargo' => (int) $unit['cargo'],
            'attack' => (int) $unit['attack'],
            'defense' => (int) $unit['defense'],
            'speed' => (int) $unit['speed'],
            'single_use' => (bool) ($unit['single_use'] ?? false),
            'traits' => $traits,
            'description' => t((string) ($unit['description'] ?? '')),
            'image' => '/image/units/' . self::imageName('units', $type) . '.svg',
        ];
    }

    public function unitHasTrait(string $type, string $trait): bool
    {
        return $this->isUnit($type) && in_array($trait, $this->unit($type)['traits'], true);
    }

    public function unitLabel(string $type): string
    {
        return $this->isUnit($type) ? $this->unit($type)['label'] : ucfirst($type);
    }

    /** @return list<string> Einheiten, die von $building produziert werden */
    public function unitsBuiltIn(string $building): array
    {
        return array_values(array_filter(
            $this->unitTypes(),
            fn(string $type): bool => $this->unit($type)['building'] === $building,
        ));
    }

    /** @return list<string> Einheiten, die sich bewegen können (Geschwindigkeit > 0) */
    public function mobileUnitTypes(): array
    {
        return array_values(array_filter($this->unitTypes(), fn(string $t): bool => $this->unit($t)['speed'] > 0));
    }

    // --------------------------------------------------------------- Forschung

    /** @return list<string> */
    public function researchTypes(): array
    {
        $technologies = $this->section('research')['technologies'] ?? [];

        return is_array($technologies) ? array_keys($technologies) : [];
    }

    public function isResearch(string $type): bool
    {
        return in_array($type, $this->researchTypes(), true);
    }

    /**
     * @return array{label: string, requires: int, base: array{int, int, int}, description: string,
     *               effects: array<string, int|array<string, int>>, storm_flight_level: int|null}
     */
    public function research(string $type): array
    {
        $technologies = $this->section('research')['technologies'] ?? [];
        $tech = is_array($technologies) ? ($technologies[$type] ?? null) : null;
        if (!is_array($tech)) {
            throw new InvalidArgumentException('Unbekannte Forschung: ' . $type);
        }
        /** @var array{int, int, int} $base */
        $base = $tech['cost'];
        /** @var array<string, int|array<string, int>> $effects */
        $effects = is_array($tech['effects'] ?? null) ? $tech['effects'] : [];

        return [
            'label' => t((string) $tech['label']),
            'requires' => (int) $tech['requires'],
            'base' => $base,
            'description' => t((string) ($tech['description'] ?? '')),
            'effects' => $effects,
            'storm_flight_level' => isset($tech['storm_flight_level']) ? (int) $tech['storm_flight_level'] : null,
        ];
    }

    /**
     * Summe eines Forschungseffekts über alle Technologien (Wert je Stufe × Stufe).
     *
     * @param array<string, int> $levels Technologie => Stufe
     * @param string|null $key z. B. Rohstoff bei "production"
     */
    public function researchEffect(array $levels, string $effect, ?string $key = null): float
    {
        $sum = 0.0;
        foreach ($levels as $type => $level) {
            if ($level <= 0 || !$this->isResearch($type)) {
                continue;
            }
            $value = $this->research($type)['effects'][$effect] ?? 0;
            if (is_array($value)) {
                $value = $key === null ? 0 : ($value[$key] ?? 0);
            }
            $sum += $value * $level;
        }

        return $sum;
    }

    /**
     * Ob Flugeinheiten dank Forschung auch im Staubsturm starten dürfen.
     *
     * @param array<string, int> $levels Technologie => Stufe
     */
    public function canFlyInStorm(array $levels): bool
    {
        foreach ($levels as $type => $level) {
            if (!$this->isResearch($type)) {
                continue;
            }
            $required = $this->research($type)['storm_flight_level'];
            if ($required !== null && $level >= $required) {
                return true;
            }
        }

        return false;
    }

    public function researchMaxLevel(): int
    {
        $max = $this->section('research')['max_level'] ?? 10;

        return is_numeric($max) ? (int) $max : 10;
    }

    public function researchCost(string $type, int $level): ?Cost
    {
        if ($level < 1 || $level > $this->researchMaxLevel()) {
            return null;
        }
        $growthValue = $this->section('research')['growth'] ?? 1.3;
        $growth = is_numeric($growthValue) ? (float) $growthValue : 1.3;
        $factor = $growth ** $level;
        [$geld, $wasser, $seconds] = $this->research($type)['base'];

        return new Cost(
            geld: (int) round($geld * $factor),
            wasser: (int) round($wasser * $factor),
            seconds: (int) round($seconds * $factor),
        );
    }

    // ----------------------------------------------------------------- Sonstiges

    /** Ab welcher Stufe des Orbital-Relais eine Fähigkeit wirkt (bzw. ein anderer Wert aus "relay"). */
    public function relayLevel(string $ability): int
    {
        $value = $this->section('relay')[$ability] ?? 99;

        return is_numeric($value) ? (int) $value : 99;
    }

    public function combatFloat(string $key): float
    {
        $value = $this->section('combat')[$key] ?? 0;

        return is_numeric($value) ? (float) $value : 0.0;
    }

    /** @return array<string, mixed> */
    public function finance(): array
    {
        return $this->section('finance');
    }

    public function financeInt(string $key): int
    {
        $value = $this->finance()[$key] ?? 0;

        return is_numeric($value) ? (int) $value : 0;
    }

    /** @return array<int, array{days: int, rate: int}> */
    public function investmentOptions(): array
    {
        /** @var array<int, array{days: int, rate: int}> $options */
        $options = $this->finance()['investments'] ?? [];

        return $options;
    }

    /** @return array<string, array{label: string, icon: string, weight: int, travel_modifier: int, production_modifier: int, grounds_air: bool, blinds_relay: bool, solar: int, description: string}> */
    public function weatherTypes(): array
    {
        /** @var array<string, array{label: string, icon: string, weight: int, travel_modifier: int, production_modifier: int, grounds_air: bool, blinds_relay: bool, solar: int, description: string}> $weather */
        $weather = $this->section('weather');
        foreach ($weather as $key => $type) {
            $weather[$key]['label'] = t($type['label']);
            $weather[$key]['description'] = t($type['description']);
        }

        return $weather;
    }

    /**
     * Das Wetter wechselt täglich (UTC) und ist für alle Spieler gleich.
     *
     * @return array{key: string, label: string, icon: string, weight: int, travel_modifier: int, production_modifier: int, grounds_air: bool, blinds_relay: bool, solar: int, description: string}
     */
    public function weatherAt(int $timestamp): array
    {
        $roll = crc32('mars-weather-' . gmdate('Y-m-d', $timestamp)) % 100;
        $types = $this->weatherTypes();
        $sum = 0;
        foreach ($types as $key => $type) {
            $sum += $type['weight'];
            if ($roll < $sum) {
                return ['key' => $key, ...$type];
            }
        }
        $key = (string) array_key_first($types);

        return ['key' => $key, ...$types[$key]];
    }

    /**
     * Erfolge in Anzeigereihenfolge, Texte in der aktuellen Sprache.
     *
     * Versteckte Erfolge (hidden) erscheinen erst nach dem Fund und zählen nicht zur Gesamtzahl.
     *
     * @return array<string, array{label: string, description: string, tier: string, image: string, condition: array{string, int}, hidden: bool}>
     */
    public function achievements(): array
    {
        $result = [];
        foreach ($this->section('achievements') as $key => $achievement) {
            if (!is_array($achievement) || !is_array($achievement['condition'] ?? null)) {
                continue;
            }
            $result[(string) $key] = [
                'label' => t((string) $achievement['label']),
                'description' => t((string) $achievement['description']),
                'tier' => (string) $achievement['tier'],
                'image' => '/image/achievements/' . self::imageName('achievements', (string) $key) . '.svg',
                'condition' => [(string) $achievement['condition'][0], (int) $achievement['condition'][1]],
                'hidden' => (bool) ($achievement['hidden'] ?? false),
            ];
        }
        // Von Bronze über Silber zu Gold; innerhalb einer Stufe gilt die Reihenfolge der Konfiguration (uasort ist stabil).
        $rank = ['bronze' => 0, 'silber' => 1, 'gold' => 2];
        uasort($result, static fn(array $a, array $b): int => ($rank[$a['tier']] ?? 3) <=> ($rank[$b['tier']] ?? 3));

        return $result;
    }

    /** @return list<array{title: string, text: string, condition: array{string, string, int}, reward: array<string, int>}> */
    public function quests(): array
    {
        $quests = [];
        foreach ($this->section('quests') as $quest) {
            if (!is_array($quest) || !is_array($quest['condition'] ?? null) || !is_array($quest['reward'] ?? null)) {
                continue;
            }
            [$kind, $type, $target] = $quest['condition'];
            $reward = [];
            foreach ($quest['reward'] as $resource => $amount) {
                $reward[(string) $resource] = (int) $amount;
            }
            $quests[] = [
                'title' => t((string) $quest['title']),
                'text' => t((string) $quest['text']),
                'condition' => [(string) $kind, (string) $type, (int) $target],
                'reward' => $reward,
            ];
        }

        return $quests;
    }

    /** @return array{int, int} Grundmenge eines Vorkommens [min, max] */
    public function depositRange(string $resource): array
    {
        $range = $this->section('deposits')['base'][$resource] ?? [0, 0];

        return [(int) $range[0], (int) $range[1]];
    }

    /** Faktor des Geländes auf die Vorkommen eines Rohstoffs. */
    public function terrainDepositFactor(string $terrain, string $resource): float
    {
        $factor = $this->section('deposits')['terrain'][$terrain][$resource] ?? 1.0;

        return is_numeric($factor) ? (float) $factor : 1.0;
    }

    /** @return array<string, array<string, float>> Gelände => Rohstoff => Faktor */
    public function terrainDepositFactors(): array
    {
        $factors = [];
        foreach ($this->section('deposits')['terrain'] ?? [] as $terrain => $values) {
            foreach ((array) $values as $resource => $factor) {
                $factors[(string) $terrain][(string) $resource] = (float) $factor;
            }
        }

        return $factors;
    }

    /** Anteil der Förderung, der nach Erschöpfen eines Vorkommens bleibt (0–1). */
    public function residualMiningFactor(): float
    {
        $percent = $this->section('deposits')['residual_percent'] ?? 0;

        return is_numeric($percent) ? (float) $percent / 100 : 0.0;
    }

    /** @return array<string, string> */
    public function contractTypes(): array
    {
        /** @var array<string, string> $types */
        $types = $this->section('contracts')['types'] ?? [];

        return array_map(static fn(string $label): string => t($label), $types);
    }

    public function contractValidityDays(): int
    {
        $days = $this->section('contracts')['validity_days'] ?? 14;

        return is_numeric($days) ? (int) $days : 14;
    }

    /** @return array<string, string> */
    public function allianceLogCategories(): array
    {
        /** @var array<string, string> $categories */
        $categories = $this->section('alliance')['log_categories'] ?? [];

        return array_map(static fn(string $label): string => t($label), $categories);
    }

    public function allianceBoardLimit(): int
    {
        $limit = $this->section('alliance')['board_limit'] ?? 30;

        return is_numeric($limit) ? (int) $limit : 30;
    }

    /** @return array<string, array{label: string, unit: string}> */
    public function resources(): array
    {
        /** @var array<string, array{label: string, unit: string}> $resources */
        $resources = $this->section('resources');
        foreach ($resources as $key => $resource) {
            $resources[$key]['label'] = t($resource['label']);
        }

        return $resources;
    }

    /** Punkte für eine Investition gemäß Original-Formel (Kosten / 100). */
    public function pointsFor(Cost $cost): int
    {
        $divisor = max(1, $this->worldInt('points_divisor'));

        return intdiv($cost->geld + $cost->stahl + $cost->wasser + $cost->uran, $divisor);
    }
}
