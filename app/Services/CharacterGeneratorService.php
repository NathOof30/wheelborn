<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\GameConfig;
use App\Data\NameGenerator;
use App\Data\PowerData;
use App\Data\RaceData;
use App\Data\SynergyData;
use App\Data\WeaponData;
use App\Enums\PowerTier;
use App\Enums\Rarity;
use App\Events\CharacterGenerated;
use App\Models\Character;
use App\Models\User;
use Illuminate\Support\Str;

class CharacterGeneratorService
{
    private const STAT_TIEBREAKER_PRIORITY = [
        'strength' => 4,
        'hp' => 3,
        'defense' => 2,
        'speed' => 1,
    ];

    public function __construct(private WorkshopService $workshop) {}

    public function generate(User $user, bool $isLuckySpin = false): Character
    {
        $draft = $this->generateDraft(null, $isLuckySpin, $user);

        $character = Character::create([
            'user_id' => $user->id,
            'name' => NameGenerator::generate($draft['race_id']),
            'race_id' => $draft['race_id'],
            'weapon_id' => $draft['weapon_id'],
            'power_id' => $draft['power_id'],
            'power_tier' => $draft['power_tier'],
            'hp' => $draft['hp'],
            'max_hp' => $draft['max_hp'],
            'strength' => $draft['strength'],
            'speed' => $draft['speed'],
            'defense' => $draft['defense'],
            'power_score' => $draft['power_score'],
            'rarity' => $draft['rarity'],
            'is_lucky_spin' => $draft['is_lucky_spin'],
            'is_unstable' => $draft['is_unstable'],
            'synergies_data' => $draft['synergies_data'],
            'recycle_value' => $draft['recycle_value'],
            'is_active_fighter' => false,
            'pending_reveal' => true,
        ]);

        CharacterGenerated::dispatch($user, $character);

        return $character;
    }

    public function generateDraft(?Rarity $forcedRarity = null, bool $isLuckySpin = false, ?User $user = null): array
    {
        $rarity = $forcedRarity ?? $this->rollRarity($isLuckySpin);
        $race = $this->weightedChoice(RaceData::all());
        $weapon = $this->weightedChoice(WeaponData::all());
        $power = $user !== null
            ? $this->selectPower($user, $isLuckySpin)
            : $this->weightedChoice($this->rawPowerPool($isLuckySpin));

        $synergies = SynergyData::detect($race['id'], $weapon['id'], $power['id']);
        $stats = $this->rollStats($race, $weapon, $synergies, $rarity, $user);

        $isUnstable = collect($synergies)->contains('is_unstable', true);
        $powerScore = $this->calculatePowerScore($stats, $synergies, $isUnstable);
        $recycleValue = $this->calculateRecycleValue($powerScore, count($synergies), $rarity);

        return [
            'race_id' => $race['id'],
            'weapon_id' => $weapon['id'],
            'power_id' => $power['id'],
            'power_tier' => PowerTier::from($power['tier']),
            'hp' => $stats['hp'],
            'max_hp' => $stats['hp'],
            'strength' => $stats['strength'],
            'speed' => $stats['speed'],
            'defense' => $stats['defense'],
            'power_score' => $powerScore,
            'rarity' => $rarity,
            'is_lucky_spin' => $isLuckySpin,
            'is_unstable' => $isUnstable,
            'synergies_data' => $synergies,
            'recycle_value' => $recycleValue,
        ];
    }

    public function generateCustom(
        User $user,
        string $raceId,
        string $weaponId,
        string $powerId,
        ?Rarity $rarity = null
    ): Character {
        $resolvedRarity = $rarity ?? $this->rollRarity(false);
        $race = RaceData::find($raceId) ?? RaceData::all()[0];
        $weapon = WeaponData::find($weaponId) ?? WeaponData::all()[0];
        $power = PowerData::find($powerId) ?? PowerData::all()[0];

        $synergies = SynergyData::detect($race['id'], $weapon['id'], $power['id']);
        $stats = $this->rollStats($race, $weapon, $synergies, $resolvedRarity, $user);

        $isUnstable = collect($synergies)->contains('is_unstable', true);
        $powerScore = $this->calculatePowerScore($stats, $synergies, $isUnstable);
        $recycleValue = $this->calculateRecycleValue($powerScore, count($synergies), $resolvedRarity);

        $character = Character::create([
            'user_id' => $user->id,
            'name' => NameGenerator::generate($race['id']),
            'race_id' => $race['id'],
            'weapon_id' => $weapon['id'],
            'power_id' => $power['id'],
            'power_tier' => PowerTier::from($power['tier']),
            'hp' => $stats['hp'],
            'max_hp' => $stats['hp'],
            'strength' => $stats['strength'],
            'speed' => $stats['speed'],
            'defense' => $stats['defense'],
            'power_score' => $powerScore,
            'rarity' => $resolvedRarity,
            'is_lucky_spin' => false,
            'is_unstable' => $isUnstable,
            'synergies_data' => $synergies,
            'recycle_value' => $recycleValue,
            'is_active_fighter' => false,
            'pending_reveal' => true,
        ]);

        CharacterGenerated::dispatch($user, $character);

        return $character;
    }

    public function generateBot(int $statBonus = 0, ?Rarity $rarity = null): array
    {
        $resolvedRarity = $rarity ?? $this->rollRarity(false);
        $race = $this->weightedChoice(RaceData::all());
        $weapon = $this->weightedChoice(WeaponData::all());
        $power = $this->weightedChoice(PowerData::all());

        $synergies = SynergyData::detect($race['id'], $weapon['id'], $power['id']);
        $stats = $this->rollStats($race, $weapon, $synergies, $resolvedRarity, null, $statBonus);

        $isUnstable = collect($synergies)->contains('is_unstable', true);
        $powerScore = $this->calculatePowerScore($stats, $synergies, $isUnstable);

        return [
            'id' => (string) Str::uuid(),
            'name' => NameGenerator::generate($race['id']),
            'race_id' => $race['id'],
            'weapon_id' => $weapon['id'],
            'power_id' => $power['id'],
            'hp' => $stats['hp'],
            'max_hp' => $stats['hp'],
            'strength' => $stats['strength'],
            'speed' => $stats['speed'],
            'defense' => $stats['defense'],
            'power_score' => $powerScore,
            'rarity' => $resolvedRarity->value,
            'is_unstable' => $isUnstable,
            'synergies' => array_column($synergies, 'name'),
            'synergies_data' => $synergies,
        ];
    }

    public function rollRarity(bool $isLuckySpin = false): Rarity
    {
        $weights = GameConfig::rarityWeights($isLuckySpin);
        $pool = [
            ['rarity' => Rarity::Common, 'weight' => $weights['common']],
            ['rarity' => Rarity::Rare, 'weight' => $weights['rare']],
            ['rarity' => Rarity::Epic, 'weight' => $weights['epic']],
            ['rarity' => Rarity::Legendary, 'weight' => $weights['legendary']],
        ];

        $totalWeight = array_sum(array_column($pool, 'weight'));
        $rand = mt_rand(1, $totalWeight);

        $current = 0;
        foreach ($pool as $entry) {
            $current += $entry['weight'];
            if ($rand <= $current) {
                return $entry['rarity'];
            }
        }

        return Rarity::Common;
    }

    public function previewStats(
        array $race,
        array $weapon,
        array $synergies,
        Rarity $rarity,
        array $forgeBonus = ['hp' => 0, 'strength' => 0]
    ): array {
        $cfg = GameConfig::baseStats();

        $raw = [
            'hp' => (int) round(($cfg['hp_min'] + $cfg['hp_max']) / 2) + ($race['mods']['hp'] ?? 0) + ($weapon['mods']['hp'] ?? 0),
            'strength' => (int) round(($cfg['strength_min'] + $cfg['strength_max']) / 2) + ($race['mods']['strength'] ?? 0) + ($weapon['mods']['strength'] ?? 0),
            'speed' => (int) round(($cfg['speed_min'] + $cfg['speed_max']) / 2) + ($race['mods']['speed'] ?? 0) + ($weapon['mods']['speed'] ?? 0),
            'defense' => (int) round(($cfg['defense_min'] + $cfg['defense_max']) / 2) + ($race['mods']['defense'] ?? 0) + ($weapon['mods']['defense'] ?? 0),
        ];

        $raw = $this->applySynergyStatBonuses($raw, $synergies);

        return $this->scaleAndClampStats($raw, $rarity, $forgeBonus, 0);
    }

    public function calculatePowerScore(array $stats, array $synergies, bool $isUnstable): int
    {
        $w = GameConfig::powerWeights();
        $raw = ($stats['hp'] * $w['hp'])
             + ($stats['strength'] * $w['strength'])
             + ($stats['defense'] * $w['defense'])
             + ($stats['speed'] * $w['speed'])
             + (count($synergies) * $w['synergy_bonus'])
             + ($isUnstable ? $w['unstable_bonus'] : 0);

        return max(20, (int) round($raw));
    }

    /**
     * Pouvoirs que ce joueur peut tirer, avec leurs poids ajustés par l'Aimant à Pouvoirs Rares :
     * chaque niveau fait passer 3 points de pourcentage des pouvoirs communs (puis rares, au Super Spin
     * où les communs sont exclus) vers les pouvoirs mythiques. La répartition interne de chaque tier est conservée.
     * Les poids sont multipliés par 100 pour rester entiers (weightedChoice tire un entier).
     */
    public function powerPool(User $user, bool $isLuckySpin = false): array
    {
        $powers = $this->rawPowerPool($isLuckySpin);

        $tierTotals = [];
        foreach ($powers as $power) {
            $tierTotals[$power['tier']] = ($tierTotals[$power['tier']] ?? 0) + $power['weight'];
        }

        $bonus = $this->workshop->rareMagnetBonus($user);
        $toMove = empty($tierTotals['mythic']) ? 0 : array_sum($tierTotals) * $bonus / 100;

        $scale = array_fill_keys(array_keys($tierTotals), 1.0);
        $moved = 0;
        foreach (['common', 'rare'] as $tier) {
            if (empty($tierTotals[$tier]) || $moved >= $toMove) {
                continue;
            }
            $taken = min($tierTotals[$tier], $toMove - $moved);
            $scale[$tier] = ($tierTotals[$tier] - $taken) / $tierTotals[$tier];
            $moved += $taken;
        }
        if ($moved > 0) {
            $scale['mythic'] = ($tierTotals['mythic'] + $moved) / $tierTotals['mythic'];
        }

        return array_map(
            fn ($power) => ['weight' => (int) round($power['weight'] * $scale[$power['tier']] * 100)] + $power,
            $powers,
        );
    }

    private function rawPowerPool(bool $isLuckySpin): array
    {
        $powers = PowerData::all();

        if ($isLuckySpin) {
            return array_values(array_filter($powers, fn ($p) => $p['tier'] !== 'common'));
        }

        return $powers;
    }

    private function weightedChoice(array $items): array
    {
        $totalWeight = array_sum(array_column($items, 'weight'));
        $rand = mt_rand(1, $totalWeight);

        $current = 0;
        foreach ($items as $item) {
            $current += $item['weight'];
            if ($rand <= $current) {
                return $item;
            }
        }

        return $items[0];
    }

    private function selectPower(User $user, bool $isLuckySpin): array
    {
        return $this->weightedChoice($this->powerPool($user, $isLuckySpin));
    }

    private function rollStats(
        array $race,
        array $weapon,
        array $synergies,
        Rarity $rarity,
        ?User $user = null,
        int $flatBonus = 0
    ): array {
        $cfg = GameConfig::baseStats();

        $raw = [
            'hp' => mt_rand($cfg['hp_min'], $cfg['hp_max']) + ($race['mods']['hp'] ?? 0) + ($weapon['mods']['hp'] ?? 0),
            'strength' => mt_rand($cfg['strength_min'], $cfg['strength_max']) + ($race['mods']['strength'] ?? 0) + ($weapon['mods']['strength'] ?? 0),
            'speed' => mt_rand($cfg['speed_min'], $cfg['speed_max']) + ($race['mods']['speed'] ?? 0) + ($weapon['mods']['speed'] ?? 0),
            'defense' => mt_rand($cfg['defense_min'], $cfg['defense_max']) + ($race['mods']['defense'] ?? 0) + ($weapon['mods']['defense'] ?? 0),
        ];

        if (! empty($race['is_mutant'])) {
            $raw['hp'] += mt_rand(-10, 20);
            $raw['strength'] += mt_rand(-10, 20);
            $raw['speed'] += mt_rand(-12, 18);
            $raw['defense'] += mt_rand(-10, 18);
        }

        $raw = $this->applySynergyStatBonuses($raw, $synergies);
        $forgeBonus = $user !== null ? $this->workshop->heroForgeBonus($user) : ['hp' => 0, 'strength' => 0];

        return $this->scaleAndClampStats($raw, $rarity, $forgeBonus, $flatBonus);
    }

    private function applySynergyStatBonuses(array $stats, array $synergies): array
    {
        foreach ($synergies as $syn) {
            if (! empty($syn['effects']['strength_bonus'])) {
                $stats['strength'] += $syn['effects']['strength_bonus'];
            }
            if (! empty($syn['effects']['defense_bonus'])) {
                $stats['defense'] += $syn['effects']['defense_bonus'];
            }
            if (! empty($syn['effects']['speed_bonus'])) {
                $stats['speed'] += $syn['effects']['speed_bonus'];
            }
            if (! empty($syn['effects']['regen_bonus'])) {
                $stats['hp'] += (int) round($syn['effects']['regen_bonus'] * 0.5);
            }
        }

        return $stats;
    }

    private function scaleAndClampStats(array $rawStats, Rarity $rarity, array $forgeBonus, int $flatBonus): array
    {
        $multiplier = $rarity->statMultiplier();
        $scaled = [];
        foreach (['hp', 'strength', 'speed', 'defense'] as $key) {
            $scaled[$key] = (int) round($rawStats[$key] * $multiplier);
        }

        $floor = GameConfig::rarityStatFloors()[$rarity->value] ?? ['all_min' => 0, 'top_count' => 0, 'top_min' => 0];
        if ($floor['all_min'] > 0) {
            foreach ($scaled as $key => $value) {
                $scaled[$key] = max($floor['all_min'], $value);
            }
        }

        if ($floor['top_count'] > 0 && $floor['top_min'] > 0) {
            $rankedKeys = array_keys($scaled);
            usort(
                $rankedKeys,
                fn (string $a, string $b): int => ($scaled[$b] <=> $scaled[$a])
                    ?: (self::STAT_TIEBREAKER_PRIORITY[$b] <=> self::STAT_TIEBREAKER_PRIORITY[$a])
            );

            foreach (array_slice($rankedKeys, 0, $floor['top_count']) as $key) {
                $scaled[$key] = max($floor['top_min'], $scaled[$key]);
            }
        }

        $scaled['hp'] += ($forgeBonus['hp'] ?? 0) + $flatBonus;
        $scaled['strength'] += ($forgeBonus['strength'] ?? 0) + $flatBonus;
        $scaled['speed'] += $flatBonus;
        $scaled['defense'] += $flatBonus;

        $bounds = GameConfig::statBounds();

        return [
            'hp' => max($bounds['hp']['min'], min($bounds['hp']['max'], $scaled['hp'])),
            'strength' => max($bounds['strength']['min'], min($bounds['strength']['max'], $scaled['strength'])),
            'speed' => max($bounds['speed']['min'], min($bounds['speed']['max'], $scaled['speed'])),
            'defense' => max($bounds['defense']['min'], min($bounds['defense']['max'], $scaled['defense'])),
        ];
    }

    private function calculateRecycleValue(int $powerScore, int $synergyCount, Rarity $rarity): int
    {
        $raw = ($powerScore * 1.2) + ($synergyCount * 25);

        return max(35, (int) round($raw * $rarity->recycleMultiplier()));
    }
}
