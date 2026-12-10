<?php

namespace App\Services;

use App\Data\PowerData;
use App\Data\RaceData;
use App\Data\SynergyData;
use App\Data\WeaponData;
use App\Models\User;
use App\Support\CodexIconRegistry;
use App\Support\CodexPlates;
use App\View\Presenters\FolioCardPresenter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * T5.4 : contenu du Codex (races, armes, pouvoirs, synergies) et ce que le joueur en a déjà découvert.
 * Une race, une arme, un pouvoir ou une synergie est « découvert » dès qu'une carte du joueur l'a porté,
 * même si cette carte a été recyclée depuis.
 */
class CodexService
{
    private const STAT_LABELS = [
        'hp' => 'Points de vie',
        'strength' => 'Force',
        'speed' => 'Vitesse',
        'defense' => 'Défense',
    ];

    private const WEAPON_STYLES = [
        'melee' => 'Corps à corps',
        'ranged' => 'Distance',
        'heavy' => 'Arme lourde',
        'reach' => 'Allonge',
        'assassin' => 'Arme furtive',
        'magic' => 'Focalisateur',
        'spellbook' => 'Tome',
    ];

    private const CATEGORY_LABELS = [
        'race' => 'races',
        'weapon' => 'weapons',
        'power' => 'powers',
    ];

    public function __construct(
        private CodexIconRegistry $icons,
        private CodexPlates $plates,
    ) {}

    /**
     * @return array{races: list<array<string, mixed>>, weapons: list<array<string, mixed>>, powers: list<array<string, mixed>>, synergies: array{harmonious: list<array<string, mixed>>, unstable: list<array<string, mixed>>}, progress: list<array{label: string, found: int, total: int}>}
     */
    public function catalog(User $user): array
    {
        $static = $this->staticCatalog();
        $discovered = $this->discoveries($user);

        $races = array_map(
            fn (array $entry): array => $entry + $this->seen($discovered['race'][$entry['id']] ?? 0),
            $static['races'],
        );
        $weapons = array_map(
            fn (array $entry): array => $entry + $this->seen($discovered['weapon'][$entry['id']] ?? 0),
            $static['weapons'],
        );
        $powers = array_map(
            fn (array $entry): array => $entry + $this->seen($discovered['power'][$entry['id']] ?? 0),
            $static['powers'],
        );
        $synergies = [
            'harmonious' => array_map(
                fn (array $entry): array => $entry + ['is_found' => isset($discovered['synergy'][$entry['id']])],
                $static['synergies']['harmonious'],
            ),
            'unstable' => array_map(
                fn (array $entry): array => $entry + ['is_found' => isset($discovered['synergy'][$entry['id']])],
                $static['synergies']['unstable'],
            ),
        ];
        $allSynergies = [...$synergies['harmonious'], ...$synergies['unstable']];

        return [
            'races' => $races,
            'weapons' => $weapons,
            'powers' => $powers,
            'synergies' => $synergies,
            'progress' => [
                $this->tally('Races rencontrées', $races),
                $this->tally('Armes maniées', $weapons),
                $this->tally('Pouvoirs éveillés', $powers),
                $this->tally('Synergies découvertes', $allSynergies),
            ],
        ];
    }

    /**
     * Partie statique du catalogue Codex (sans les compteurs propres au joueur), mise en cache par origine.
     *
     * @return array{races: list<array<string, mixed>>, weapons: list<array<string, mixed>>, powers: list<array<string, mixed>>, synergies: array{harmonious: list<array<string, mixed>>, unstable: list<array<string, mixed>>}}
     */
    private function staticCatalog(): array
    {
        return Cache::remember(
            'codex:static:v1:'.md5(url('/')),
            3600,
            fn (): array => [
                'races' => $this->races(),
                'weapons' => $this->weapons(),
                'powers' => $this->powers(),
                'synergies' => $this->synergies(),
            ],
        );
    }

    /**
     * Nombre de cartes obtenues par race, arme et pouvoir, et synergies déjà apparues (cartes recyclées comprises).
     *
     * @return array{race: array<string, int>, weapon: array<string, int>, power: array<string, int>, synergy: array<string, true>}
     */
    private function discoveries(User $user): array
    {
        $rows = DB::table('characters')
            ->where('user_id', $user->id)
            ->select(['race_id', 'weapon_id', 'power_id', 'synergies_data'])
            ->get();

        $raceCounts = [];
        $weaponCounts = [];
        $powerCounts = [];
        $synergies = [];

        foreach ($rows as $row) {
            if ($row->race_id !== null) {
                $raceCounts[$row->race_id] = ($raceCounts[$row->race_id] ?? 0) + 1;
            }
            if ($row->weapon_id !== null) {
                $weaponCounts[$row->weapon_id] = ($weaponCounts[$row->weapon_id] ?? 0) + 1;
            }
            if ($row->power_id !== null) {
                $powerCounts[$row->power_id] = ($powerCounts[$row->power_id] ?? 0) + 1;
            }

            if (is_string($row->synergies_data) && $row->synergies_data !== '' && $row->synergies_data !== '[]') {
                $decoded = json_decode($row->synergies_data, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $synergy) {
                        if (isset($synergy['id']) && $synergy['id'] !== '') {
                            $synergies[$synergy['id']] = true;
                        }
                    }
                }
            }
        }

        return [
            'race' => $raceCounts,
            'weapon' => $weaponCounts,
            'power' => $powerCounts,
            'synergy' => $synergies,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function races(): array
    {
        $totalWeight = array_sum(array_column(RaceData::all(), 'weight'));

        return array_map(fn (array $race): array => [
            'id' => $race['id'],
            'name' => $race['name'],
            'icon' => $this->icons->renderInlineIcon('races', $race['id'], 'compendium-seal-icon', $race['name']),
            'plate' => $this->plates->url('races', $race['id']),
            'subtitle' => $race['passive'],
            'text' => $race['passive_desc'],
            'lines' => ! empty($race['is_mutant'])
                ? $this->variableStatLines()
                : $this->statLines($race['mods']),
            'frequency' => $this->percent($race['weight'] / $totalWeight),
        ], RaceData::all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function weapons(): array
    {
        $totalWeight = array_sum(array_column(WeaponData::all(), 'weight'));

        return array_map(fn (array $weapon): array => [
            'id' => $weapon['id'],
            'name' => $weapon['name'],
            'icon' => $this->icons->renderInlineIcon('weapons', $weapon['id'], 'compendium-seal-icon', $weapon['name']),
            'plate' => $this->plates->url('weapons', $weapon['id']),
            'subtitle' => (self::WEAPON_STYLES[$weapon['type']] ?? ucfirst($weapon['type'])).' · '.$weapon['passive'],
            'text' => $weapon['passive_desc'],
            'lines' => $this->statLines($weapon['mods']),
            'frequency' => $this->percent($weapon['weight'] / $totalWeight),
        ], WeaponData::all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function powers(): array
    {
        return array_map(function (array $power): array {
            $pigment = FolioCardPresenter::powerPigment($power['id']);

            return [
                'id' => $power['id'],
                'name' => $power['name'],
                'icon' => $this->icons->renderInlineIcon('powers', $power['id'], 'compendium-seal-icon', $power['name']),
                'plate' => $this->plates->url('powers', $power['id']),
                'pigment' => $pigment['pigment_hex'],
                'tier' => $power['tier_label'],
                'subtitle' => $power['effect']['label'] ?? '',
                'text' => $power['description'],
                'lines' => $this->effectLines($power['effect']),
            ];
        }, PowerData::all());
    }

    /**
     * @return array{harmonious: list<array<string, mixed>>, unstable: list<array<string, mixed>>}
     */
    private function synergies(): array
    {
        $entries = array_map(fn (array $synergy): array => [
            'id' => $synergy['id'],
            'name' => $synergy['name'],
            'text' => preg_replace('/^INSTABLE\s*:\s*/u', '', $synergy['description']),
            'formula' => $this->formula($synergy['requires']),
            'is_unstable' => $synergy['is_unstable'],
        ], SynergyData::catalog());

        return [
            'harmonious' => array_values(array_filter($entries, fn (array $entry): bool => ! $entry['is_unstable'])),
            'unstable' => array_values(array_filter($entries, fn (array $entry): bool => $entry['is_unstable'])),
        ];
    }

    /**
     * Ingrédients d'une synergie, groupe par groupe (race, arme, pouvoir). Plusieurs choix dans un groupe se lisent « ou ».
     *
     * @param  array<string, list<string>>  $requires
     * @return list<list<array{name: string, icon: string}>>
     */
    private function formula(array $requires): array
    {
        $groups = [];

        foreach ($requires as $category => $ids) {
            $iconCategory = self::CATEGORY_LABELS[$category];
            $groups[] = array_map(function (string $id) use ($category, $iconCategory): array {
                $name = match ($category) {
                    'race' => RaceData::find($id)['name'],
                    'weapon' => WeaponData::find($id)['name'],
                    'power' => PowerData::find($id)['name'],
                };

                return [
                    'name' => $name,
                    'icon' => $this->icons->renderInlineIcon($iconCategory, $id, 'compendium-chip-icon', $name),
                ];
            }, $ids);
        }

        return $groups;
    }

    /**
     * @param  array<string, int>  $mods
     * @return list<array{label: string, value: string, tone: string}>
     */
    private function statLines(array $mods): array
    {
        $lines = [];

        foreach (self::STAT_LABELS as $key => $label) {
            $value = (int) ($mods[$key] ?? 0);
            $lines[] = [
                'label' => $label,
                'value' => match (true) {
                    $value > 0 => '+'.$value,
                    $value < 0 => '−'.abs($value),
                    default => '—',
                },
                'tone' => match (true) {
                    $value > 0 => 'up',
                    $value < 0 => 'down',
                    default => 'flat',
                },
            ];
        }

        return $lines;
    }

    /** Le Mutant tire chaque stat au hasard : on l'écrit plutôt que d'afficher des zéros trompeurs. */
    private function variableStatLines(): array
    {
        return array_map(fn (string $label): array => [
            'label' => $label,
            'value' => '−12 à +20',
            'tone' => 'flat',
        ], array_values(self::STAT_LABELS));
    }

    /**
     * Effet d'un pouvoir en arène, ligne par ligne.
     *
     * @param  array<string, mixed>  $effect
     * @return list<array{label: string, value: string, tone: string}>
     */
    private function effectLines(array $effect): array
    {
        $lines = [];
        $add = function (string $label, string $value) use (&$lines): void {
            $lines[] = ['label' => $label, 'value' => $value, 'tone' => 'flat'];
        };

        if (isset($effect['damage_per_turn'])) {
            $add('Dégâts par tour', (string) $effect['damage_per_turn']);
        }
        if (isset($effect['base_damage'])) {
            $add('Dégâts initiaux', (string) $effect['base_damage']);
        }
        if (isset($effect['ramping'])) {
            $add('Hausse à chaque tour', '+'.$effect['ramping']);
        }
        if (isset($effect['duration'])) {
            $add('Durée', $effect['duration'].' tours');
        }
        if (isset($effect['speed_reduction_percent'])) {
            $add('Vitesse adverse', '−'.$effect['speed_reduction_percent'].' %');
        }
        if (isset($effect['damage_reduction_percent'])) {
            $add('Dégâts adverses', '−'.$effect['damage_reduction_percent'].' %');
        }
        if (isset($effect['freeze_chance'])) {
            $add('Chance de gel', $this->percent($effect['freeze_chance']));
        }
        if (isset($effect['crit_chance'])) {
            $add('Chance de critique', $this->percent($effect['crit_chance']));
        }
        if (isset($effect['crit_multiplier'])) {
            $add('Dégâts critiques', $this->multiplier($effect['crit_multiplier']));
        }
        if (isset($effect['heal_per_turn'])) {
            $add('Soin par tour', '+'.$effect['heal_per_turn'].' PV');
        }
        if (! empty($effect['first_turn_dodge'])) {
            $add('Premier coup adverse', 'esquivé');
        }
        if (isset($effect['dodge_chance'])) {
            $add('Esquive', $this->percent($effect['dodge_chance']));
        }
        if (isset($effect['ambush_crit_multiplier'])) {
            $add('Riposte critique', $this->multiplier($effect['ambush_crit_multiplier']));
        }

        return $lines;
    }

    /**
     * @return array{count: int, seen_label: string}
     */
    private function seen(int $count): array
    {
        return [
            'count' => $count,
            'seen_label' => match ($count) {
                0 => 'Jamais invoqué',
                1 => 'Invoqué 1 fois',
                default => "Invoqué {$count} fois",
            },
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @return array{label: string, found: int, total: int}
     */
    private function tally(string $label, array $entries): array
    {
        $found = count(array_filter($entries, fn (array $entry): bool => ($entry['count'] ?? 0) > 0 || ($entry['is_found'] ?? false)));

        return ['label' => $label, 'found' => $found, 'total' => count($entries)];
    }

    private function percent(float $ratio): string
    {
        return str_replace('.', ',', (string) round($ratio * 100, 1)).' %';
    }

    private function multiplier(float $value): string
    {
        return '×'.str_replace('.', ',', (string) $value);
    }
}
