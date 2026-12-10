<?php

declare(strict_types=1);

namespace App\View\Presenters;

use App\Data\GameConfig;
use App\Data\PowerData;
use App\Data\RaceData;
use App\Data\SynergyData;
use App\Data\WeaponData;
use App\Enums\League;
use App\Enums\Rarity;
use App\Services\CharacterGeneratorService;
use App\Services\PaperDollService;
use App\Support\CodexIconRegistry;
use App\Support\CodexPlates;
use Illuminate\Support\Facades\Cache;

final readonly class WelcomePagePresenter
{
    /** @var array<string, string> */
    private const RACE_ARCHETYPES = [
        'human' => 'Équilibré',
        'elf' => 'Vélocité',
        'demon' => 'Brutal',
        'robot' => 'Blindé',
        'mutant' => 'Chaotique',
        'golem' => 'Colosse',
        'vampire' => 'Vol de vie',
        'alien' => 'Esquive',
    ];

    /** @var list<string> */
    private const FEATURED_SYNERGY_IDS = [
        'human_sword',
        'dagger_invis',
        'demon_ice',
        'golem_teleport',
    ];

    public function __construct(
        private CharacterGeneratorService $generator,
        private FolioCardPresenter $folioPresenter,
        private CodexIconRegistry $iconRegistry,
        private CodexPlates $plates,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(): array
    {
        return Cache::remember(
            'welcome:present:v1:'.md5(url('/')),
            3600,
            fn (): array => $this->buildPresentation(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPresentation(): array
    {
        $heroCard = $this->buildShowcaseCard(
            id: 'welcome-vaelor',
            name: 'Vaelor Cendre-Givre',
            raceId: 'demon',
            weaponId: 'grimoire',
            powerId: 'ice',
            rarity: Rarity::Legendary,
            isLuckySpin: true,
            stats: ['hp' => 102, 'strength' => 120, 'speed' => 98, 'defense' => 72],
            wins: 19,
            losses: 3,
        );

        $galleryCards = [
            $this->buildShowcaseCard(
                id: 'welcome-valerian',
                name: 'Valérian Brise-Fer',
                raceId: 'human',
                weaponId: 'sword',
                powerId: 'fire',
                rarity: Rarity::Legendary,
                isLuckySpin: false,
                stats: ['hp' => 112, 'strength' => 114, 'speed' => 88, 'defense' => 108],
                wins: 14,
                losses: 3,
            ),
            $this->buildShowcaseCard(
                id: 'welcome-sylvaelle',
                name: 'Sylvaëlle Foudre-Arc',
                raceId: 'elf',
                weaponId: 'bow',
                powerId: 'lightning',
                rarity: Rarity::Epic,
                isLuckySpin: false,
                stats: ['hp' => 82, 'strength' => 86, 'speed' => 116, 'defense' => 58],
                wins: 11,
                losses: 4,
            ),
            $this->buildShowcaseCard(
                id: 'welcome-kaelgor',
                name: 'Kaelgor le Tellurique',
                raceId: 'golem',
                weaponId: 'hammer',
                powerId: 'teleportation',
                rarity: Rarity::Legendary,
                isLuckySpin: true,
                stats: ['hp' => 138, 'strength' => 120, 'speed' => 65, 'defense' => 120],
                wins: 16,
                losses: 2,
            ),
        ];

        return [
            'heroCard' => $heroCard,
            'galleryCards' => $galleryCards,
            'metrics' => $this->buildMetrics(),
            'volvelleDemo' => $this->buildVolvelleDemo(),
            'arenaShowcase' => $this->buildArenaShowcase($heroCard, $galleryCards[1]),
            'compendiumPreview' => $this->buildCompendiumPreview(),
        ];
    }

    /**
     * @param  array{hp: int, strength: int, speed: int, defense: int}  $stats
     * @return array<string, mixed>
     */
    private function buildShowcaseCard(
        string $id,
        string $name,
        string $raceId,
        string $weaponId,
        string $powerId,
        Rarity $rarity,
        bool $isLuckySpin,
        array $stats,
        int $wins,
        int $losses,
    ): array {
        $power = PowerData::find($powerId);
        $powerTier = (string) ($power['tier'] ?? 'common');
        $synergies = SynergyData::detect($raceId, $weaponId, $powerId);
        $isUnstable = collect($synergies)->contains('is_unstable', true);
        $powerScore = $this->generator->calculatePowerScore($stats, $synergies, $isUnstable);
        $recycleValue = max(
            35,
            (int) round((($powerScore * 1.2) + (count($synergies) * 25)) * $rarity->recycleMultiplier())
        );

        return $this->folioPresenter->present([
            'id' => $id,
            'name' => $name,
            'race_id' => $raceId,
            'weapon_id' => $weaponId,
            'power_id' => $powerId,
            'power_tier' => $powerTier,
            'hp' => $stats['hp'],
            'max_hp' => $stats['hp'],
            'strength' => $stats['strength'],
            'speed' => $stats['speed'],
            'defense' => $stats['defense'],
            'power_score' => $powerScore,
            'rarity' => $rarity->value,
            'is_lucky_spin' => $isLuckySpin,
            'is_unstable' => $isUnstable,
            'synergies_data' => $synergies,
            'recycle_value' => $recycleValue,
            'wins' => $wins,
            'losses' => $losses,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildMetrics(): array
    {
        $races = RaceData::all();
        $weapons = WeaponData::all();
        $powers = PowerData::all();
        $synergies = SynergyData::all();
        $unstableCount = count(array_filter($synergies, static fn (array $s): bool => ! empty($s['is_unstable'])));

        return [
            'combinations' => count($races) * count($weapons) * count($powers),
            'races_count' => count($races),
            'weapons_count' => count($weapons),
            'powers_count' => count($powers),
            'synergies_count' => count($synergies),
            'unstable_synergies_count' => $unstableCount,
            'pity_threshold' => GameConfig::pityThreshold(),
            'leagues_count' => count(League::cases()),
            'starter' => [
                'spin_charges' => (int) GameConfig::spinEnergy()['starter_charges'],
                'arena_tickets' => (int) GameConfig::arenaEnergy()['starter_tickets'],
                'coins' => 250,
                'elo' => League::Silver->minElo(),
                'league_label' => League::Silver->label(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildVolvelleDemo(): array
    {
        $races = RaceData::all();
        $weapons = WeaponData::all();
        $powers = PowerData::all();

        $wheels = [
            'race' => [
                'label' => 'Races',
                'segments' => $this->buildWheelSegments($races, 'race'),
            ],
            'weapon' => [
                'label' => 'Armes',
                'segments' => $this->buildWheelSegments($weapons, 'weapon'),
            ],
            'power' => [
                'label' => 'Pouvoirs',
                'segments' => $this->buildWheelSegments($powers, 'power'),
            ],
        ];

        $raceAssets = [];
        foreach ($races as $race) {
            $path = PaperDollService::getRaceAsset($race['id']);
            $raceAssets[$race['id']] = $path !== null ? asset($path) : null;
        }

        $weaponAssets = [];
        $auraAssets = [];
        foreach ($weapons as $weapon) {
            $wId = $weapon['id'];
            $path = PaperDollService::getWeaponAsset($wId);
            $weaponAssets[$wId] = $path !== null ? asset($path) : null;
            $auraAssets[$wId] = [];

            foreach ($powers as $power) {
                $pId = $power['id'];
                $auraPath = PaperDollService::getAuraAsset($wId, $pId);
                $auraAssets[$wId][$pId] = $auraPath !== null ? asset($auraPath) : null;
            }
        }

        $rarityWeights = GameConfig::rarityWeights(false);
        $rarities = [];
        foreach (Rarity::cases() as $rarity) {
            $seal = FolioCardPresenter::raritySeal($rarity->value);
            $rarities[$rarity->value] = [
                'key' => $rarity->value,
                'label' => $rarity->label(),
                'weight' => (int) ($rarityWeights[$rarity->value] ?? 1),
                'seal_hex' => $seal['seal_hex'],
                'seal_name' => $seal['seal_name'],
            ];
        }

        $synergies = array_map(static function (array $syn): array {
            $requires = $syn['requires'] ?? [];
            $axes = [];
            if (! empty($requires['race'])) {
                $axes[] = 'Race';
            }
            if (! empty($requires['weapon'])) {
                $axes[] = 'Arme';
            }
            if (! empty($requires['power'])) {
                $axes[] = 'Pouvoir';
            }

            return [
                'id' => (string) $syn['id'],
                'name' => (string) $syn['name'],
                'is_unstable' => ! empty($syn['is_unstable']),
                'description' => (string) $syn['description'],
                'axis' => implode(' + ', $axes),
                'requires' => $requires,
            ];
        }, SynergyData::catalog());

        $presetRace = 'robot';
        $presetWeapon = 'gun';
        $presetPower = 'lightning';
        $presetRarity = Rarity::Epic;
        $presetSynergies = SynergyData::detect($presetRace, $presetWeapon, $presetPower);
        $presetLayers = PaperDollService::resolveLayers($presetRace, $presetWeapon, $presetPower, $presetRarity->value);
        $presetPigment = FolioCardPresenter::powerPigment($presetPower);

        return [
            'wheels' => $wheels,
            'icons' => $this->iconRegistry->allByCategory(),
            'pigments' => FolioCardPresenter::POWER_PIGMENTS,
            'powerSigils' => $this->iconRegistry->powerSigils(),
            'rarities' => $rarities,
            'assets' => [
                'races' => $raceAssets,
                'weapons' => $weaponAssets,
                'auras' => $auraAssets,
            ],
            'synergies' => $synergies,
            'preset' => [
                'race_id' => $presetRace,
                'race_name' => (string) (RaceData::find($presetRace)['name'] ?? 'Robot'),
                'weapon_id' => $presetWeapon,
                'weapon_name' => (string) (WeaponData::find($presetWeapon)['name'] ?? 'Pistolet'),
                'power_id' => $presetPower,
                'power_name' => (string) (PowerData::find($presetPower)['name'] ?? 'Foudre'),
                'power_tier_label' => (string) (PowerData::find($presetPower)['tier_label'] ?? 'Rare'),
                'power_pigment_hex' => $presetPigment['pigment_hex'],
                'power_pigment_soft' => $presetPigment['pigment_soft'],
                'rarity' => $rarities[$presetRarity->value],
                'synergies' => array_map(static fn (array $s): array => [
                    'id' => (string) $s['id'],
                    'name' => (string) $s['name'],
                    'is_unstable' => ! empty($s['is_unstable']),
                    'description' => (string) $s['description'],
                ], $presetSynergies),
                'layers' => [
                    'race' => $presetLayers['race'] !== null ? asset((string) $presetLayers['race']) : null,
                    'weapon' => $presetLayers['weapon'] !== null ? asset((string) $presetLayers['weapon']) : null,
                    'aura' => $presetLayers['aura'] !== null ? asset((string) $presetLayers['aura']) : null,
                    'is_invisibility' => false,
                    'is_pale_aura' => true,
                    'is_teleportation_aura' => false,
                ],
                'rotations' => [
                    'race' => $this->initialAngleForSegment($wheels['race']['segments'], $presetRace),
                    'weapon' => $this->initialAngleForSegment($wheels['weapon']['segments'], $presetWeapon),
                    'power' => $this->initialAngleForSegment($wheels['power']['segments'], $presetPower),
                ],
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function buildWheelSegments(array $items, string $wheel): array
    {
        $totalWeight = array_sum(array_column($items, 'weight'));
        $start = 0.0;
        $segments = [];

        foreach ($items as $idx => $item) {
            $weight = (int) ($item['weight'] ?? 1);
            $width = $totalWeight > 0 ? ($weight / $totalWeight) * 360.0 : 45.0;
            $pigment = $wheel === 'power' ? FolioCardPresenter::powerPigment((string) $item['id']) : null;
            $color = match ($wheel) {
                'power' => $pigment['pigment_hex'] ?? '#6B4A2A',
                'weapon' => $idx % 2 === 0 ? '#F3E8D0' : '#E0D0AE',
                default => $idx % 2 === 0 ? '#E9DBBE' : '#D9C8A2',
            };

            $segment = [
                'id' => (string) $item['id'],
                'name' => (string) $item['name'],
                'icon' => (string) ($item['icon'] ?? ''),
                'weight' => $weight,
                'start' => round($start, 3),
                'end' => round($start + $width, 3),
                'center' => round($start + $width / 2, 3),
                'chance' => $totalWeight > 0 ? round(($weight / $totalWeight) * 100, 1) : 0.0,
                'color' => $color,
            ];

            if ($wheel === 'power') {
                $segment['tier'] = (string) ($item['tier'] ?? 'common');
                $segment['tier_label'] = (string) ($item['tier_label'] ?? 'Commun');
                $segment['pigment_hex'] = $pigment['pigment_hex'] ?? '#6B4A2A';
                $segment['pigment_soft'] = $pigment['pigment_soft'] ?? 'rgba(107, 74, 42, 0.16)';
            }

            $segments[] = $segment;
            $start += $width;
        }

        return $segments;
    }

    /**
     * @param  list<array<string, mixed>>  $segments
     */
    private function initialAngleForSegment(array $segments, string $id): float
    {
        foreach ($segments as $segment) {
            if ($segment['id'] === $id) {
                return round(fmod(360.0 - (float) $segment['center'] + 360.0, 360.0), 2);
            }
        }

        return 0.0;
    }

    /**
     * @param  array<string, mixed>  $leftCard
     * @param  array<string, mixed>  $rightCard
     * @return array<string, mixed>
     */
    private function buildArenaShowcase(array $leftCard, array $rightCard): array
    {
        $leftMaxHp = (int) $leftCard['max_hp'];
        $leftCurrentHp = 38;
        $rightMaxHp = (int) $rightCard['max_hp'];

        $leagues = [];
        foreach (League::cases() as $league) {
            $maxElo = $league->maxElo();
            $leagues[] = [
                'key' => $league->value,
                'label' => $league->label(),
                'icon' => $league->icon(),
                'min_elo' => $league->minElo(),
                'max_elo' => $maxElo,
                'range_label' => $maxElo !== null
                    ? $league->minElo().'–'.$maxElo
                    : $league->minElo().'+',
                'ink_color' => FolioCardPresenter::leagueInkColor($league->value),
                'is_starter' => $league === League::Silver,
            ];
        }

        return [
            'left' => [
                'name' => $leftCard['name'],
                'race_name' => $leftCard['race_name'],
                'weapon_name' => $leftCard['weapon_name'],
                'power_name' => $leftCard['power_name'],
                'power_pigment_hex' => $leftCard['power_pigment_hex'],
                'power_pigment_soft' => $leftCard['power_pigment_soft'],
                'rarity' => $leftCard['rarity'],
                'rarity_label' => $leftCard['rarity_label'],
                'seal_hex' => $leftCard['seal_hex'],
                'power_score' => $leftCard['power_score'],
                'hp_current' => $leftCurrentHp,
                'hp_max' => $leftMaxHp,
                'hp_pct' => $leftMaxHp > 0 ? (int) round(($leftCurrentHp / $leftMaxHp) * 100) : 0,
                'is_winner' => true,
                'elo_delta' => '+18 Élo',
                'layers' => $leftCard['layers'],
            ],
            'right' => [
                'name' => $rightCard['name'],
                'race_name' => $rightCard['race_name'],
                'weapon_name' => $rightCard['weapon_name'],
                'power_name' => $rightCard['power_name'],
                'power_pigment_hex' => $rightCard['power_pigment_hex'],
                'power_pigment_soft' => $rightCard['power_pigment_soft'],
                'rarity' => $rightCard['rarity'],
                'rarity_label' => $rightCard['rarity_label'],
                'seal_hex' => $rightCard['seal_hex'],
                'power_score' => $rightCard['power_score'],
                'hp_current' => 0,
                'hp_max' => $rightMaxHp,
                'hp_pct' => 0,
                'is_winner' => false,
                'elo_delta' => '−14 Élo',
                'layers' => $rightCard['layers'],
            ],
            'logs' => [
                [
                    'class' => 'codex-log-dodge',
                    'turn' => 'Tour 2',
                    'badge' => 'Esquive',
                    'text' => 'Sylvaëlle Foudre-Arc devance l\'assaut grâce à sa Grâce Sylvestre et déclenche un arc électrique.',
                ],
                [
                    'class' => 'codex-log-crit',
                    'turn' => 'Tour 3',
                    'badge' => 'Critique',
                    'text' => 'Vaelor Cendre-Givre libère Combustion Glacée (×2.2) : 44 dégâts infligés, Brûlure et Gel appliqués !',
                ],
                [
                    'class' => 'codex-log-burn',
                    'turn' => 'Tour 4',
                    'badge' => 'Brûlure',
                    'text' => 'Les flammes glacées consument Sylvaëlle (−11 PV) tandis que le Gel réduit sa vitesse de 35 %.',
                ],
                [
                    'class' => 'codex-log-end',
                    'turn' => 'Tour 5',
                    'badge' => 'Victoire',
                    'text' => 'Vaelor Cendre-Givre triomphe par K.O. · +18 Élo · +65 pièces · +60 XP.',
                ],
            ],
            'leagues' => $leagues,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCompendiumPreview(): array
    {
        $synergiesById = collect(SynergyData::catalog())->keyBy('id');
        $racesById = collect(RaceData::all())->keyBy('id');
        $weaponsById = collect(WeaponData::all())->keyBy('id');
        $powersById = collect(PowerData::all())->keyBy('id');

        $recipes = [];
        foreach (self::FEATURED_SYNERGY_IDS as $synId) {
            $syn = $synergiesById->get($synId);
            if (! is_array($syn)) {
                continue;
            }

            $formula = [];
            foreach (($syn['requires'] ?? []) as $axis => $ids) {
                $category = match ($axis) {
                    'race' => 'races',
                    'weapon' => 'weapons',
                    default => 'powers',
                };
                $lookup = match ($axis) {
                    'race' => $racesById,
                    'weapon' => $weaponsById,
                    default => $powersById,
                };

                $ingredients = [];
                foreach ($ids as $itemId) {
                    $item = $lookup->get($itemId);
                    $name = (string) ($item['name'] ?? ucfirst((string) $itemId));
                    $ingredients[] = [
                        'id' => (string) $itemId,
                        'name' => $name,
                        'icon' => $this->iconRegistry->renderInlineIcon($category, (string) $itemId, 'compendium-chip-icon', $name),
                    ];
                }
                $formula[] = $ingredients;
            }

            $isUnstable = ! empty($syn['is_unstable']);
            $recipes[] = [
                'id' => (string) $syn['id'],
                'name' => (string) $syn['name'],
                'description' => (string) $syn['description'],
                'is_unstable' => $isUnstable,
                'stamp' => $isUnstable ? 'Instable' : 'Accord ✦',
                'formula' => $formula,
            ];
        }

        $races = array_map(function (array $race): array {
            $id = (string) $race['id'];
            $name = (string) $race['name'];

            return [
                'id' => $id,
                'name' => $name,
                'passive' => (string) ($race['passive'] ?? ''),
                'archetype' => self::RACE_ARCHETYPES[$id] ?? 'Combattant',
                'plate' => $this->plates->url('races', $id),
                'icon' => $this->iconRegistry->renderInlineIcon('races', $id, 'welcome-race-fallback-icon', $name),
            ];
        }, RaceData::all());

        $acts = [
            [
                'numeral' => 'I',
                'title' => 'Invoquer',
                'summary' => 'Faites tourner les 3 anneaux de la Volvelle. Un Super Spin 10/10 garantit Rare, Épique ou Légendaire.',
                'detail' => $this->spinEnergyDetail(),
            ],
            [
                'numeral' => 'II',
                'title' => 'Collectionner',
                'summary' => 'Exposez vos 3 héros favoris, verrouillez vos pièces rares et complétez le Codex des 16 synergies.',
                'detail' => '512 combinaisons uniques',
            ],
            [
                'numeral' => 'III',
                'title' => 'Combattre',
                'summary' => 'Engagez vos folios en duel 1v1 tactique, déchiffrez la chronique de combat et grimpez de Bronze à Maître.',
                'detail' => 'Classement Élo FIDE · 5 Ligues',
            ],
            [
                'numeral' => 'IV',
                'title' => 'Forger',
                'summary' => 'Recyclez vos doublons en or pour améliorer Aimant à Pouvoirs, Forge des Héros et Coffre de Guerre.',
                'detail' => 'Progression permanente en Atelier',
            ],
        ];

        return [
            'recipes' => $recipes,
            'races' => $races,
            'acts' => $acts,
        ];
    }

    /** « 10 charges offertes · +1 / 2 min », lu dans la config pour ne jamais se désynchroniser du jeu. */
    private function spinEnergyDetail(): string
    {
        $energy = GameConfig::spinEnergy();
        $minutes = intdiv((int) $energy['regen_interval_seconds'], 60);

        return "{$energy['starter_charges']} charges offertes · +1 / {$minutes} min";
    }
}
