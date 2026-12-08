<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Data\GameConfig;
use App\Data\PowerData;
use App\Data\RaceData;
use App\Data\SynergyData;
use App\Data\WeaponData;
use App\Enums\Rarity;
use App\Services\CodexDiscoveryService;
use App\Services\PaperDollService;
use App\Support\CodexIconRegistry;
use App\View\Presenters\FolioCardPresenter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Codex extends Component
{
    /** @var list<string> */
    private const VALID_TABS = ['races', 'weapons', 'powers', 'synergies'];

    /** @var list<string> */
    private const VALID_AXES = ['race_power', 'weapon_power', 'race_weapon'];

    /** @var list<string> */
    private const VALID_FILTERS = ['all', 'harmonic', 'unstable', 'discovered', 'mystery'];

    /** @var array<string, string> */
    private const WEAPON_TYPE_LABELS = [
        'melee' => 'Mêlée',
        'ranged' => 'Distance',
        'heavy' => 'Lourde',
        'reach' => 'Allonge',
        'assassin' => 'Assassinat',
        'magic' => 'Arcanique',
        'spellbook' => 'Grimoire',
    ];

    /** @var array<string, string> */
    private const AXIS_LABELS = [
        'race_power' => 'Race × Pouvoir',
        'weapon_power' => 'Arme × Pouvoir',
        'race_weapon' => 'Race × Arme',
    ];

    #[Url(except: 'races')]
    public string $tab = 'races';

    public string $synergyAxis = 'race_power';

    public string $synergyFilter = 'all';

    public ?string $selectedSynergyId = null;

    #[Locked]
    public bool $juryPreview = false;

    public function mount(): void
    {
        if (! in_array($this->tab, self::VALID_TABS, true)) {
            $this->tab = 'races';
        }

        if (! in_array($this->synergyAxis, self::VALID_AXES, true)) {
            $this->synergyAxis = 'race_power';
        }

        if (! in_array($this->synergyFilter, self::VALID_FILTERS, true)) {
            $this->synergyFilter = 'all';
        }

        if (! $this->isAdmin()) {
            $this->juryPreview = false;
        }
    }

    public function updatedTab(string $value): void
    {
        if (! in_array($value, self::VALID_TABS, true)) {
            $this->tab = 'races';
        }
    }

    public function updatedSynergyAxis(string $value): void
    {
        if (! in_array($value, self::VALID_AXES, true)) {
            $this->synergyAxis = 'race_power';
        }

        $this->clearSelectedIfNotOnAxis($this->synergyAxis);
    }

    public function updatedSynergyFilter(string $value): void
    {
        if (! in_array($value, self::VALID_FILTERS, true)) {
            $this->synergyFilter = 'all';
        }
    }

    public function updatedSelectedSynergyId(?string $value): void
    {
        if ($value !== null && $this->findSynergyById($value) === null) {
            $this->selectedSynergyId = null;
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, self::VALID_TABS, true) ? $tab : 'races';
    }

    public function setSynergyAxis(string $axis): void
    {
        if (! in_array($axis, self::VALID_AXES, true)) {
            return;
        }

        $this->synergyAxis = $axis;
        $this->clearSelectedIfNotOnAxis($axis);
    }

    public function setSynergyFilter(string $filter): void
    {
        if (in_array($filter, self::VALID_FILTERS, true)) {
            $this->synergyFilter = $filter;
        }
    }

    public function selectSynergy(?string $synergyId): void
    {
        if ($synergyId === null || $this->selectedSynergyId === $synergyId) {
            $this->selectedSynergyId = null;

            return;
        }

        if ($this->findSynergyById($synergyId) !== null) {
            $this->selectedSynergyId = $synergyId;
        }
    }

    public function jumpToSynergy(string $synergyId): void
    {
        $synergy = $this->findSynergyById($synergyId);
        if ($synergy === null) {
            return;
        }

        $this->tab = 'synergies';
        $this->synergyAxis = $synergy['axis'];
        $this->synergyFilter = 'all';
        $this->selectedSynergyId = $synergyId;
    }

    public function toggleJuryPreview(): void
    {
        if (! $this->isAdmin()) {
            $this->juryPreview = false;

            return;
        }

        $this->juryPreview = ! $this->juryPreview;
    }

    #[Computed]
    public function isAdmin(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    /**
     * @return array{
     *     synergy_ids: array<string, true>,
     *     race_ids: array<string, true>,
     *     weapon_ids: array<string, true>,
     *     power_ids: array<string, true>,
     *     total_synergies: int,
     *     total_harmonic: int,
     *     total_unstable: int,
     *     discovered_count: int,
     *     harmonic_discovered: int,
     *     unstable_discovered: int,
     *     actual_discovered_count: int,
     *     is_jury_preview: bool,
     *     progress_percent: int,
     * }
     */
    #[Computed]
    public function discovery(): array
    {
        $authId = auth()->id();
        $summary = $authId !== null
            ? app(CodexDiscoveryService::class)->summaryForUser((int) $authId)
            : $this->emptyDiscoverySummary();
        $actualCount = $summary['discovered_count'];
        $isPreview = $this->juryPreview && $this->isAdmin();

        if ($isPreview) {
            $allSynergyIds = [];
            foreach (SynergyData::all() as $synergy) {
                $allSynergyIds[$synergy['id']] = true;
            }

            $allRaceIds = array_fill_keys(array_column(RaceData::all(), 'id'), true);
            $allWeaponIds = array_fill_keys(array_column(WeaponData::all(), 'id'), true);
            $allPowerIds = array_fill_keys(array_column(PowerData::all(), 'id'), true);

            $summary['synergy_ids'] = $allSynergyIds;
            $summary['race_ids'] = $allRaceIds;
            $summary['weapon_ids'] = $allWeaponIds;
            $summary['power_ids'] = $allPowerIds;
            $summary['discovered_count'] = $summary['total_synergies'];
            $summary['harmonic_discovered'] = $summary['total_harmonic'];
            $summary['unstable_discovered'] = $summary['total_unstable'];
        }

        $total = max(1, $summary['total_synergies']);

        return $summary + [
            'actual_discovered_count' => $actualCount,
            'is_jury_preview' => $isPreview,
            'progress_percent' => (int) round(($summary['discovered_count'] / $total) * 100),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function races(): array
    {
        $allRaces = RaceData::all();
        $totalWeight = max(1, array_sum(array_column($allRaces, 'weight')));
        $discovery = $this->discovery;
        $icons = app(CodexIconRegistry::class);

        $entries = [];
        foreach ($allRaces as $race) {
            $assetPath = PaperDollService::getRaceAsset($race['id']);
            $entries[] = [
                'id' => $race['id'],
                'name' => $race['name'],
                'archetype' => $race['archetype'] ?? '',
                'lore' => $race['lore'] ?? '',
                'mods' => $race['mods'],
                'passive' => $race['passive'],
                'passive_desc' => $race['passive_desc'],
                'is_mutant' => ! empty($race['is_mutant']),
                'weight' => $race['weight'],
                'chance' => $this->formatPercent(($race['weight'] / $totalWeight) * 100),
                'asset' => $assetPath !== null ? asset($assetPath) : null,
                'icon_svg' => $icons->renderInlineIcon('races', $race['id'], 'w-6 h-6', $race['name']),
                'discovered' => isset($discovery['race_ids'][$race['id']]),
                'synergies' => $this->linkedSynergiesFor('races', $race['id']),
            ];
        }

        return $entries;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function weapons(): array
    {
        $allWeapons = WeaponData::all();
        $totalWeight = max(1, array_sum(array_column($allWeapons, 'weight')));
        $discovery = $this->discovery;
        $icons = app(CodexIconRegistry::class);

        $entries = [];
        foreach ($allWeapons as $weapon) {
            $assetPath = PaperDollService::getWeaponAsset($weapon['id']);
            $entries[] = [
                'id' => $weapon['id'],
                'name' => $weapon['name'],
                'type' => $weapon['type'],
                'type_label' => self::WEAPON_TYPE_LABELS[$weapon['type']] ?? ucfirst($weapon['type']),
                'description' => $weapon['description'],
                'mods' => $weapon['mods'],
                'passive' => $weapon['passive'],
                'passive_desc' => $weapon['passive_desc'],
                'weight' => $weapon['weight'],
                'total_weight' => $totalWeight,
                'chance' => $this->formatPercent(($weapon['weight'] / $totalWeight) * 100),
                'asset' => $assetPath !== null ? asset($assetPath) : null,
                'icon_svg' => $icons->renderInlineIcon('weapons', $weapon['id'], 'w-6 h-6', $weapon['name']),
                'discovered' => isset($discovery['weapon_ids'][$weapon['id']]),
                'synergies' => $this->linkedSynergiesFor('weapons', $weapon['id']),
            ];
        }

        return $entries;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function powers(): array
    {
        $allPowers = PowerData::all();
        $normalTotal = max(1, array_sum(array_column($allPowers, 'weight')));
        $superPool = array_filter($allPowers, static fn (array $p): bool => $p['tier'] !== 'common');
        $superTotal = max(1, array_sum(array_column($superPool, 'weight')));
        $discovery = $this->discovery;
        $icons = app(CodexIconRegistry::class);

        $entries = [];
        foreach ($allPowers as $power) {
            $pigment = FolioCardPresenter::powerPigment($power['id']);
            $tierSealKey = match ($power['tier']) {
                'mythic' => 'epic',
                'rare' => 'rare',
                default => 'common',
            };
            $tierSeal = FolioCardPresenter::raritySeal($tierSealKey);

            $entries[] = [
                'id' => $power['id'],
                'name' => $power['name'],
                'tier' => $power['tier'],
                'tier_label' => $power['tier_label'],
                'tier_hex' => $tierSeal['seal_hex'],
                'tier_seal_name' => $tierSeal['seal_name'],
                'pigment_hex' => $pigment['pigment_hex'],
                'pigment_soft' => $pigment['pigment_soft'],
                'description' => $power['description'],
                'effect_label' => $power['effect']['label'] ?? $power['name'],
                'effect_summary' => $this->formatPowerEffectSummary($power['effect'] ?? []),
                'normal_chance' => $this->formatPercent(($power['weight'] / $normalTotal) * 100),
                'super_spin_chance' => $power['tier'] === 'common'
                    ? '0%'
                    : $this->formatPercent(($power['weight'] / $superTotal) * 100),
                'icon_svg' => $icons->renderInlineIcon('powers', $power['id'], 'w-6 h-6', $power['name']),
                'sigil_svg' => $icons->renderPowerSigil($power['id'], $pigment['pigment_hex'], 'codex-power-sigil'),
                'discovered' => isset($discovery['power_ids'][$power['id']]),
                'synergies' => $this->linkedSynergiesFor('powers', $power['id']),
            ];
        }

        return $entries;
    }

    /**
     * @return list<array{id: string, label: string, meta: string, count: int, unstable_count: int}>
     */
    #[Computed]
    public function synergyAxes(): array
    {
        $all = SynergyData::all();

        $axes = [];
        foreach (self::VALID_AXES as $axisId) {
            $matching = array_filter($all, static fn (array $s): bool => $s['axis'] === $axisId);
            $count = count($matching);
            $unstable = count(array_filter($matching, static fn (array $s): bool => ! empty($s['is_unstable'])));

            $meta = match ($axisId) {
                'race_power' => "{$count} accords dont {$unstable} instables",
                'weapon_power' => "{$count} accords · 8 cases actives",
                'race_weapon' => "{$count} accords martiaux",
                default => "{$count} accords",
            };

            $axes[] = [
                'id' => $axisId,
                'label' => self::AXIS_LABELS[$axisId],
                'meta' => $meta,
                'count' => $count,
                'unstable_count' => $unstable,
            ];
        }

        return $axes;
    }

    /**
     * @return array{
     *     axis: string,
     *     meta: string,
     *     row_header: string,
     *     col_header: string,
     *     rows: list<array{id: string, name: string, icon_svg: string}>,
     *     cols: list<array{id: string, name: string, icon_svg: string}>,
     *     cells: array<string, array<string, ?array<string, mixed>>>,
     * }
     */
    #[Computed]
    public function synergyMatrix(): array
    {
        $icons = app(CodexIconRegistry::class);
        $discovery = $this->discovery;
        $axis = in_array($this->synergyAxis, self::VALID_AXES, true)
            ? $this->synergyAxis
            : 'race_power';

        [$rowCategory, $rowReqKey, $rowSource, $rowHeader, $colCategory, $colReqKey, $colSource, $colHeader] = match ($axis) {
            'weapon_power' => ['weapons', 'weapons', WeaponData::all(), 'Arme', 'powers', 'powers', PowerData::all(), 'Pouvoir'],
            'race_weapon' => ['races', 'races', RaceData::all(), 'Race', 'weapons', 'weapons', WeaponData::all(), 'Arme'],
            default => ['races', 'races', RaceData::all(), 'Race', 'powers', 'powers', PowerData::all(), 'Pouvoir'],
        };

        $axisSynergies = array_values(array_filter(
            SynergyData::all(),
            static fn (array $s): bool => $s['axis'] === $axis
        ));

        $axisMeta = '';
        foreach ($this->synergyAxes as $axisItem) {
            if ($axisItem['id'] === $axis) {
                $axisMeta = $axisItem['meta'];
                break;
            }
        }

        $rows = array_map(
            static fn (array $item): array => [
                'id' => $item['id'],
                'name' => $item['name'],
                'icon_svg' => $icons->renderInlineIcon($rowCategory, $item['id'], 'w-4 h-4 shrink-0', $item['name']),
            ],
            $rowSource
        );

        $cols = array_map(
            static fn (array $item): array => [
                'id' => $item['id'],
                'name' => $item['name'],
                'icon_svg' => $icons->renderInlineIcon($colCategory, $item['id'], 'w-4 h-4 shrink-0', $item['name']),
            ],
            $colSource
        );

        $cells = [];
        foreach ($rows as $row) {
            $cells[$row['id']] = [];
            foreach ($cols as $col) {
                $matched = null;
                foreach ($axisSynergies as $synergy) {
                    $rowMatch = in_array($row['id'], $synergy['requirements'][$rowReqKey], true);
                    $colMatch = in_array($col['id'], $synergy['requirements'][$colReqKey], true);
                    if ($rowMatch && $colMatch) {
                        $matched = $synergy;
                        break;
                    }
                }

                if ($matched === null) {
                    $cells[$row['id']][$col['id']] = null;

                    continue;
                }

                $discovered = isset($discovery['synergy_ids'][$matched['id']]);
                $isUnstable = ! empty($matched['is_unstable']);

                $cells[$row['id']][$col['id']] = [
                    'id' => $matched['id'],
                    'discovered' => $discovered,
                    'is_unstable' => $isUnstable,
                    'selected' => $this->selectedSynergyId === $matched['id'],
                    'short_label' => $discovered
                        ? ($isUnstable ? '⚡' : '✦')
                        : ($isUnstable ? '⚡?' : '❓'),
                    'aria_label' => $discovered
                        ? "{$row['name']} + {$col['name']} : {$matched['name']}"
                        : "{$row['name']} + {$col['name']} : ".($isUnstable ? 'Anomalie scellée' : 'Accord scellé'),
                    'tooltip_hex' => $isUnstable ? '#8A1A14' : '#74520A',
                    'tooltip_tone' => $isUnstable ? 'unstable' : 'synergy',
                    'tooltip_eyebrow' => $discovered
                        ? ($isUnstable ? 'SYNERGIE · INSTABLE' : 'SYNERGIE · HARMONIEUSE')
                        : ($isUnstable ? 'MYSTÈRE · INSTABLE' : 'MYSTÈRE · HARMONIEUSE'),
                    'tooltip_title' => $discovered
                        ? $matched['name']
                        : ($isUnstable ? 'Anomalie scellée ❓' : 'Accord scellé ❓'),
                    'tooltip_desc' => $discovered
                        ? $matched['description']
                        : "{$row['name']} + {$col['name']} — Invoquez cette combinaison à la Roue pour révéler ses effets exacts.",
                ];
            }
        }

        return [
            'axis' => $axis,
            'meta' => $axisMeta,
            'row_header' => $rowHeader,
            'col_header' => $colHeader,
            'rows' => $rows,
            'cols' => $cols,
            'cells' => $cells,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function allSynergyCards(): array
    {
        $discovery = $this->discovery;
        $raceNames = array_column(RaceData::all(), 'name', 'id');
        $weaponNames = array_column(WeaponData::all(), 'name', 'id');
        $powerNames = array_column(PowerData::all(), 'name', 'id');

        $items = [];
        foreach (SynergyData::all() as $synergy) {
            $discovered = isset($discovery['synergy_ids'][$synergy['id']]);
            $isUnstable = ! empty($synergy['is_unstable']);

            $badges = [];
            foreach ($synergy['requirements']['races'] as $id) {
                $badges[] = ['category' => 'Race', 'label' => $raceNames[$id] ?? $id];
            }
            foreach ($synergy['requirements']['weapons'] as $id) {
                $badges[] = ['category' => 'Arme', 'label' => $weaponNames[$id] ?? $id];
            }
            if (count($synergy['requirements']['powers']) > 1) {
                $labels = array_map(static fn (string $id): string => $powerNames[$id] ?? $id, $synergy['requirements']['powers']);
                $badges[] = ['category' => 'Pouvoir', 'label' => implode(' / ', $labels)];
            } else {
                foreach ($synergy['requirements']['powers'] as $id) {
                    $badges[] = ['category' => 'Pouvoir', 'label' => $powerNames[$id] ?? $id];
                }
            }

            $items[] = [
                'id' => $synergy['id'],
                'name' => $synergy['name'],
                'description' => $synergy['description'],
                'is_unstable' => $isUnstable,
                'axis' => $synergy['axis'],
                'axis_label' => self::AXIS_LABELS[$synergy['axis']] ?? $synergy['axis'],
                'discovered' => $discovered,
                'selected' => $this->selectedSynergyId === $synergy['id'],
                'component_badges' => $badges,
                'display_name' => $discovered
                    ? $synergy['name']
                    : ($isUnstable ? 'Anomalie scellée ❓' : 'Accord scellé ❓'),
                'display_description' => $discovered
                    ? $synergy['description']
                    : 'Invoquez cette paire de composants à la Roue pour briser le sceau et découvrir ses effets exacts en arène.',
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function synergiesCatalog(): array
    {
        return array_values(array_filter(
            $this->allSynergyCards,
            fn (array $item): bool => match ($this->synergyFilter) {
                'harmonic' => ! $item['is_unstable'],
                'unstable' => $item['is_unstable'],
                'discovered' => $item['discovered'],
                'mystery' => ! $item['discovered'],
                default => true,
            }
        ));
    }

    /**
     * @return ?array<string, mixed>
     */
    #[Computed]
    public function selectedSynergy(): ?array
    {
        if ($this->selectedSynergyId === null) {
            return null;
        }

        foreach ($this->allSynergyCards as $item) {
            if ($item['id'] === $this->selectedSynergyId) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function generationRules(): array
    {
        $normalWeights = GameConfig::rarityWeights(false);
        $superWeights = GameConfig::rarityWeights(true);
        $floors = GameConfig::rarityStatFloors();

        $rarities = [];
        foreach (Rarity::cases() as $rarity) {
            $key = $rarity->value;
            $seal = FolioCardPresenter::raritySeal($key);
            $floor = $floors[$key] ?? ['all_min' => 0, 'top_count' => 0, 'top_min' => 0];

            $floorLabel = 'Aucun plancher';
            if ($floor['all_min'] > 0 && $floor['top_count'] > 0) {
                $floorLabel = "Toutes ≥ {$floor['all_min']} · Top {$floor['top_count']} ≥ {$floor['top_min']}";
            } elseif ($floor['all_min'] > 0) {
                $floorLabel = "Toutes ≥ {$floor['all_min']}";
            }

            $rarities[] = [
                'key' => $key,
                'label' => $rarity->label(),
                'stars' => $rarity->stars(),
                'seal_hex' => $seal['seal_hex'],
                'seal_name' => $seal['seal_name'],
                'normal_chance' => $normalWeights[$key] ?? 0,
                'super_spin_chance' => $superWeights[$key] ?? 0,
                'stat_multiplier' => number_format($rarity->statMultiplier(), 2, '.', ''),
                'recycle_multiplier' => number_format($rarity->recycleMultiplier(), 2, '.', ''),
                'floor_label' => $floorLabel,
            ];
        }

        $workshop = GameConfig::workshop();
        $arenaMultipliers = $workshop['arena_bonus']['multipliers'] ?? [1.0];

        return [
            'archetypes_count' => count(RaceData::all()) * count(WeaponData::all()) * count(PowerData::all()),
            'races_count' => count(RaceData::all()),
            'weapons_count' => count(WeaponData::all()),
            'weapons_total_weight' => max(1, array_sum(array_column(WeaponData::all(), 'weight'))),
            'powers_count' => count(PowerData::all()),
            'synergies_count' => count(SynergyData::all()),
            'pity_threshold' => GameConfig::pityThreshold(),
            'rarities' => $rarities,
            'base_stats' => GameConfig::baseStats(),
            'stat_bounds' => GameConfig::statBounds(),
            'power_weights' => GameConfig::powerWeights(),
            'spin_energy' => GameConfig::spinEnergy(),
            'arena_energy' => GameConfig::arenaEnergy(),
            'workshop' => $workshop,
            'arena_bonus_max_multiplier' => number_format((float) max($arenaMultipliers), 2, ',', ''),
        ];
    }

    /**
     * @return list<array{id: string, discovered: bool, is_unstable: bool, label: string, partner: string}>
     */
    private function linkedSynergiesFor(string $reqKey, string $componentId): array
    {
        $discovery = $this->discovery;
        $raceNames = array_column(RaceData::all(), 'name', 'id');
        $weaponNames = array_column(WeaponData::all(), 'name', 'id');
        $powerNames = array_column(PowerData::all(), 'name', 'id');

        $linked = [];
        foreach (SynergyData::all() as $synergy) {
            if (! in_array($componentId, $synergy['requirements'][$reqKey], true)) {
                continue;
            }

            $discovered = isset($discovery['synergy_ids'][$synergy['id']]);
            $isUnstable = ! empty($synergy['is_unstable']);

            $partnerParts = [];
            if ($reqKey !== 'races') {
                foreach ($synergy['requirements']['races'] as $id) {
                    $partnerParts[] = $raceNames[$id] ?? $id;
                }
            }
            if ($reqKey !== 'weapons') {
                foreach ($synergy['requirements']['weapons'] as $id) {
                    $partnerParts[] = $weaponNames[$id] ?? $id;
                }
            }
            if ($reqKey !== 'powers') {
                $powerLabels = array_map(static fn (string $id): string => $powerNames[$id] ?? $id, $synergy['requirements']['powers']);
                if ($powerLabels !== []) {
                    $partnerParts[] = implode(' / ', $powerLabels);
                }
            }

            $partner = implode(' + ', $partnerParts);

            $linked[] = [
                'id' => $synergy['id'],
                'discovered' => $discovered,
                'is_unstable' => $isUnstable,
                'partner' => $partner,
                'label' => $discovered
                    ? $synergy['name']
                    : ($isUnstable ? "+ {$partner} · Instable ❓" : "+ {$partner} · Scellée ❓"),
            ];
        }

        return $linked;
    }

    private function clearSelectedIfNotOnAxis(string $axis): void
    {
        if ($this->selectedSynergyId === null) {
            return;
        }

        $selected = $this->findSynergyById($this->selectedSynergyId);
        if ($selected === null || $selected['axis'] !== $axis) {
            $this->selectedSynergyId = null;
        }
    }

    /**
     * @return array{
     *     synergy_ids: array<string, true>,
     *     race_ids: array<string, true>,
     *     weapon_ids: array<string, true>,
     *     power_ids: array<string, true>,
     *     total_synergies: int,
     *     total_harmonic: int,
     *     total_unstable: int,
     *     discovered_count: int,
     *     harmonic_discovered: int,
     *     unstable_discovered: int,
     * }
     */
    private function emptyDiscoverySummary(): array
    {
        $all = SynergyData::all();
        $totalUnstable = count(array_filter($all, static fn (array $s): bool => ! empty($s['is_unstable'])));

        return [
            'synergy_ids' => [],
            'race_ids' => [],
            'weapon_ids' => [],
            'power_ids' => [],
            'total_synergies' => count($all),
            'total_harmonic' => count($all) - $totalUnstable,
            'total_unstable' => $totalUnstable,
            'discovered_count' => 0,
            'harmonic_discovered' => 0,
            'unstable_discovered' => 0,
        ];
    }

    /**
     * @return ?array<string, mixed>
     */
    private function findSynergyById(string $id): ?array
    {
        foreach (SynergyData::all() as $synergy) {
            if ($synergy['id'] === $id) {
                return $synergy;
            }
        }

        return null;
    }

    private function formatPercent(float $value): string
    {
        $rounded = round($value, 1);

        return (floor($rounded) === $rounded)
            ? ((int) $rounded).'%'
            : number_format($rounded, 1, ',', '').'%';
    }

    /**
     * @param  array<string, mixed>  $effect
     */
    private function formatPowerEffectSummary(array $effect): string
    {
        return match ($effect['type'] ?? null) {
            'burn' => "{$effect['damage_per_turn']} dégâts/tour pendant {$effect['duration']} tours",
            'poison' => "{$effect['base_damage']} dégâts (+{$effect['ramping']}/tour) · {$effect['duration']} tours",
            'slow' => "-{$effect['speed_reduction_percent']}% Vitesse · ".((int) round(($effect['freeze_chance'] ?? 0) * 100)).'% chance de Gel',
            'crit_boost' => '+'.((int) round(($effect['crit_chance'] ?? 0) * 100))."% critique (×{$effect['crit_multiplier']})",
            'heal' => "+{$effect['heal_per_turn']} PV soignés par tour",
            'gravity' => "-{$effect['speed_reduction_percent']}% Vitesse ennemie · -{$effect['damage_reduction_percent']}% dégâts reçus",
            'dodge' => '+'.((int) round(($effect['dodge_chance'] ?? 0) * 100))."% d'esquive globale",
            'stealth' => '1er coup esquivé · +'.((int) round(($effect['dodge_chance'] ?? 0) * 100))."% esquive · embuscade ×{$effect['ambush_crit_multiplier']}",
            default => '',
        };
    }

    public function render()
    {
        return view('livewire.codex');
    }
}
