<?php

declare(strict_types=1);

namespace App\Data;

class GameConfig
{
    public const GAME_TITLE = 'WHEELBORN';

    public const VERSION = '1.0.0';

    public static function spinEnergy(): array
    {
        return [
            'max' => 10,
            'regen_interval_seconds' => 120, // 2 minutes : pas de boutique, on ne fait pas attendre le joueur
            'starter_charges' => 10,
        ];
    }

    public static function arenaEnergy(): array
    {
        return [
            'max' => 7,
            'regen_interval_seconds' => 300, // 5 minutes
            'starter_tickets' => 7,
        ];
    }

    public static function matchmaking(): array
    {
        return [
            'min_pool_size' => 10, // Pool minimum de cibles éligibles (vrais joueurs + bots)
            'reroll_cost' => 10, // Coût en pièces d'or après le 1er reroll gratuit
            'recent_cooldown' => 3,  // Nombre de duels récents à déprioriser pour éviter les boucles
        ];
    }

    public static function pityThreshold(): int
    {
        return 10;
    }

    public static function baseStats(): array
    {
        return [
            'hp_min' => 55,
            'hp_max' => 75,
            'strength_min' => 45,
            'strength_max' => 70,
            'speed_min' => 40,
            'speed_max' => 68,
            'defense_min' => 42,
            'defense_max' => 68,
        ];
    }

    public static function statBounds(): array
    {
        return [
            'hp' => ['min' => 30, 'max' => 160],
            'strength' => ['min' => 15, 'max' => 120],
            'speed' => ['min' => 10, 'max' => 120],
            'defense' => ['min' => 10, 'max' => 120],
        ];
    }

    public static function rarityStatFloors(): array
    {
        return [
            'common' => ['all_min' => 0,  'top_count' => 0, 'top_min' => 0],
            'rare' => ['all_min' => 0,  'top_count' => 0, 'top_min' => 0],
            'epic' => ['all_min' => 45, 'top_count' => 0, 'top_min' => 0],
            'legendary' => ['all_min' => 65, 'top_count' => 2, 'top_min' => 80],
        ];
    }

    public static function powerWeights(): array
    {
        return [
            'strength' => 0.32,
            'hp' => 0.24,
            'defense' => 0.24,
            'speed' => 0.20,
            'synergy_bonus' => 3,
            'unstable_bonus' => 2,
        ];
    }

    public static function rarityWeights(bool $isLuckySpin = false): array
    {
        if ($isLuckySpin) {
            return [
                'common' => 0,
                'rare' => 60,
                'epic' => 30,
                'legendary' => 10,
            ];
        }

        return [
            'common' => 72,
            'rare' => 21,
            'epic' => 6,
            'legendary' => 1,
        ];
    }

    public static function rewards(): array
    {
        return [
            'win_coins_base' => 65,
            'loss_coins_base' => 20,
            'win_xp' => 60,
            'loss_xp' => 20,
            'draw_coins' => 20, // Match nul (double K.O.) : lot de consolation
            'draw_xp' => 20,
            'generate_xp' => 10,
            'lucky_spin_xp' => 100,
            'synergy_discover_xp' => 80,
            'legendary_discover_xp' => 150,
        ];
    }

    public static function workshop(): array
    {
        return [
            'rare_magnet' => [
                'name' => 'Aimant à Pouvoirs Rares',
                'icon' => 'magnet',
                'max_level' => 5,
                'costs' => [200, 450, 750, 1100, 1600],
                'bonus_per_level' => 3,
            ],
            'hero_forge' => [
                'name' => 'Forge des Héros',
                'icon' => 'bolt',
                'max_level' => 5,
                'costs' => [150, 350, 650, 950, 1400],
                'bonus_hp' => 3,
                'bonus_str' => 2,
            ],
            'arena_bonus' => [
                'name' => 'Coffre de Guerre',
                'icon' => 'shield',
                'max_level' => 3,
                'costs' => [300, 600, 1000],
                'multipliers' => [1.25, 1.50, 2.00],
            ],
            'emergency_spin' => [
                'name' => 'Jeton d\'Urgence',
                'icon' => 'ticket',
                'costs' => [120, 250], // Prix du 1er puis du 2e achat de la journée (2 achats max par jour)
            ],
        ];
    }

    public static function leveling(): array
    {
        return [
            'base_step_xp' => 100,
            'increment_xp' => 50,
            'titles' => [
                1 => 'Néophyte des Étoiles',
                3 => 'Voyageur Stellaire',
                5 => 'Adepte de la Roue',
                8 => 'Combattant Arcanique',
                10 => 'Vétéran de l\'Arène',
                15 => 'Seigneur de Guerre',
                20 => 'Maître du Destin',
                30 => 'Élu Cosmique',
                50 => 'Légende Immortelle',
            ],
        ];
    }
}
