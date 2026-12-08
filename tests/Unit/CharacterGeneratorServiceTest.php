<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\GameConfig;
use App\Enums\PowerTier;
use App\Enums\Rarity;
use App\Models\User;
use App\Models\WorkshopUpgrade;
use App\Services\CharacterGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CharacterGeneratorServiceTest extends TestCase
{
    use RefreshDatabase;

    private function generator(): CharacterGeneratorService
    {
        return app(CharacterGeneratorService::class);
    }

    public function test_rarity_scaling_hierarchy_and_stat_floors_across_four_thousand_draws(): void
    {
        $generator = $this->generator();
        $bounds = GameConfig::statBounds();
        $floors = GameConfig::rarityStatFloors();
        $samplesPerRarity = 1000;

        $scoresByRarity = [];

        mt_srand(20260501);
        try {
            foreach (Rarity::cases() as $rarity) {
                $scores = [];
                $floor = $floors[$rarity->value];

                for ($i = 0; $i < $samplesPerRarity; $i++) {
                    $draft = $generator->generateDraft($rarity);
                    $scores[] = $draft['power_score'];

                    $stats = [
                        'hp' => $draft['hp'],
                        'strength' => $draft['strength'],
                        'speed' => $draft['speed'],
                        'defense' => $draft['defense'],
                    ];

                    foreach ($stats as $key => $value) {
                        $this->assertGreaterThanOrEqual($bounds[$key]['min'], $value);
                        $this->assertLessThanOrEqual($bounds[$key]['max'], $value);
                    }

                    if ($floor['all_min'] > 0) {
                        foreach ($stats as $key => $value) {
                            $this->assertGreaterThanOrEqual(
                                $floor['all_min'],
                                $value,
                                "La stat {$key} d'une carte {$rarity->value} ne doit pas descendre sous {$floor['all_min']}."
                            );
                        }
                    }

                    if ($floor['top_count'] > 0 && $floor['top_min'] > 0) {
                        $aboveTopMin = count(array_filter($stats, fn (int $v): bool => $v >= $floor['top_min']));
                        $this->assertGreaterThanOrEqual(
                            $floor['top_count'],
                            $aboveTopMin,
                            "Une carte {$rarity->value} doit posséder au moins {$floor['top_count']} stats >= {$floor['top_min']}."
                        );
                    }
                }

                $scoresByRarity[$rarity->value] = $scores;
            }
        } finally {
            mt_srand();
        }

        $means = array_map(
            fn (array $scores): float => array_sum($scores) / count($scores),
            $scoresByRarity
        );

        $this->assertGreaterThan($means['common'], $means['rare']);
        $this->assertGreaterThan($means['rare'], $means['epic']);
        $this->assertGreaterThan($means['epic'], $means['legendary']);

        $commonSorted = $scoresByRarity['common'];
        sort($commonSorted);
        $mid = intdiv(count($commonSorted), 2);
        $commonMedian = ($commonSorted[$mid - 1] + $commonSorted[$mid]) / 2;
        $legendaryMin = min($scoresByRarity['legendary']);

        $this->assertGreaterThan(
            $commonMedian,
            $legendaryMin,
            "Le Power Score minimal Légendaire ({$legendaryMin}) doit dépasser la médiane Commune ({$commonMedian})."
        );
    }

    public function test_generate_custom_persists_legendary_stat_floors_and_scaling(): void
    {
        $user = User::factory()->create();
        $generator = $this->generator();

        mt_srand(777);
        try {
            $character = $generator->generateCustom($user, 'mutant', 'dagger', 'fire', Rarity::Legendary)->fresh();
        } finally {
            mt_srand();
        }

        $stats = [
            'hp' => $character->hp,
            'strength' => $character->strength,
            'speed' => $character->speed,
            'defense' => $character->defense,
        ];

        $this->assertSame(Rarity::Legendary, $character->rarity);
        foreach ($stats as $value) {
            $this->assertGreaterThanOrEqual(65, $value);
        }
        $this->assertGreaterThanOrEqual(2, count(array_filter($stats, fn (int $v): bool => $v >= 80)));

        $expectedPower = $generator->calculatePowerScore($stats, $character->synergies_data ?? [], (bool) $character->is_unstable);
        $this->assertSame($expectedPower, $character->power_score);
    }

    public function test_super_spin_never_draws_common_rarity_or_common_power(): void
    {
        $generator = $this->generator();
        $user = User::factory()->create();

        mt_srand(20260802);
        try {
            for ($i = 0; $i < 1000; $i++) {
                $this->assertNotSame(Rarity::Common, $generator->rollRarity(true));
            }

            foreach ([0, 5] as $magnetLevel) {
                WorkshopUpgrade::updateOrCreate(['user_id' => $user->id], ['rare_magnet_level' => $magnetLevel]);
                $pool = $generator->powerPool($user, true);

                $this->assertNotEmpty($pool);
                foreach ($pool as $power) {
                    $this->assertNotSame('common', $power['tier']);
                }
            }

            for ($i = 0; $i < 30; $i++) {
                $character = $generator->generate($user, true);
                $this->assertTrue((bool) $character->is_lucky_spin);
                $this->assertNotSame(Rarity::Common, $character->rarity);
                $this->assertNotSame(PowerTier::Common, $character->power_tier);
            }
        } finally {
            mt_srand();
        }
    }

    public function test_calculate_power_score_matches_official_game_config_formula(): void
    {
        $generator = $this->generator();
        $weights = GameConfig::powerWeights();

        $nominalStats = ['hp' => 80, 'strength' => 70, 'defense' => 60, 'speed' => 50];
        $expectedNominal = ($nominalStats['hp'] * $weights['hp'])
            + ($nominalStats['strength'] * $weights['strength'])
            + ($nominalStats['defense'] * $weights['defense'])
            + ($nominalStats['speed'] * $weights['speed']);
        $this->assertEqualsWithDelta(66.0, $expectedNominal, 0.01);
        $this->assertSame((int) round($expectedNominal), $generator->calculatePowerScore($nominalStats, [], false));

        $oneSynergy = [['id' => 'human_sword']];
        $this->assertSame(69, $generator->calculatePowerScore($nominalStats, $oneSynergy, false));

        $twoSynergies = [['id' => 'spear_gravity'], ['id' => 'mutant_gravity', 'is_unstable' => true]];
        $this->assertSame(74, $generator->calculatePowerScore($nominalStats, $twoSynergies, true));

        $halfUpStats = ['hp' => 65, 'strength' => 60, 'defense' => 55, 'speed' => 55];
        $this->assertSame(59, $generator->calculatePowerScore($halfUpStats, [], false));

        $floorStats = ['hp' => 10, 'strength' => 10, 'defense' => 10, 'speed' => 10];
        $this->assertSame(20, $generator->calculatePowerScore($floorStats, [], false));

        $maxBoundsStats = ['hp' => 160, 'strength' => 120, 'defense' => 120, 'speed' => 120];
        $this->assertSame(130, $generator->calculatePowerScore($maxBoundsStats, [], false));
        $this->assertSame(138, $generator->calculatePowerScore($maxBoundsStats, $twoSynergies, true));

        $user = User::factory()->create();
        $persisted = $generator->generateCustom($user, 'golem', 'hammer', 'fire', Rarity::Legendary)->fresh();
        $recomputed = $generator->calculatePowerScore(
            [
                'hp' => $persisted->hp,
                'strength' => $persisted->strength,
                'defense' => $persisted->defense,
                'speed' => $persisted->speed,
            ],
            $persisted->synergies_data ?? [],
            (bool) $persisted->is_unstable
        );
        $this->assertSame($recomputed, $persisted->power_score);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: string, 4: bool}>
     */
    public static function synergyMatrixProvider(): array
    {
        return [
            '1. Affinité Démoniaque (demon + fire)' => ['demon', 'bow', 'fire', 'demon_fire', false],
            '2. Archer Naturel (elf + bow)' => ['elf', 'bow', 'fire', 'elf_bow', false],
            '3. Supraconducteur (robot + lightning)' => ['robot', 'sword', 'lightning', 'robot_lightning', false],
            '4. Sangsue Immortelle (vampire + regeneration)' => ['vampire', 'sword', 'regeneration', 'vampire_regen', false],
            '5. Impact Tellurique (golem + hammer)' => ['golem', 'hammer', 'fire', 'golem_hammer', false],
            '6a. Incantation Arcanique (grimoire + fire)' => ['human', 'grimoire', 'fire', 'grimoire_elemental', false],
            '6b. Incantation Arcanique (grimoire + ice)' => ['human', 'grimoire', 'ice', 'grimoire_elemental', false],
            '6c. Incantation Arcanique (grimoire + lightning)' => ['human', 'grimoire', 'lightning', 'grimoire_elemental', false],
            '6d. Incantation Arcanique (grimoire + poison)' => ['human', 'grimoire', 'poison', 'grimoire_elemental', false],
            '7. Maître d\'Armes (human + sword)' => ['human', 'sword', 'fire', 'human_sword', false],
            '8. Distorsion Spatiale (alien + teleportation)' => ['alien', 'sword', 'teleportation', 'alien_teleport', false],
            '9. Assassin Fantôme (dagger + invisibility)' => ['human', 'dagger', 'invisibility', 'dagger_invis', false],
            '10. Harmonie Sylvestre (staff + regeneration)' => ['human', 'staff', 'regeneration', 'staff_regen', false],
            '11. Tir Électro-Magnétique (gun + lightning)' => ['human', 'gun', 'lightning', 'gun_lightning', false],
            '12. Pointe Gravitationnelle (spear + gravity)' => ['human', 'spear', 'gravity', 'spear_gravity', false],
            '13. Combustion Glacée (demon + ice, instable)' => ['demon', 'sword', 'ice', 'demon_ice', true],
            '14. Infection Artificielle (robot + poison, instable)' => ['robot', 'sword', 'poison', 'robot_poison', true],
            '15. Masse Déplacée (golem + teleportation, instable)' => ['golem', 'sword', 'teleportation', 'golem_teleport', true],
            '16. Singularité Vivante (mutant + gravity, instable)' => ['mutant', 'sword', 'gravity', 'mutant_gravity', true],
        ];
    }

    #[DataProvider('synergyMatrixProvider')]
    public function test_all_sixteen_synergies_are_detected_and_persisted(
        string $raceId,
        string $weaponId,
        string $powerId,
        string $expectedSynergyId,
        bool $expectedUnstable
    ): void {
        $user = User::factory()->create();
        $character = $this->generator()->generateCustom($user, $raceId, $weaponId, $powerId, Rarity::Common)->fresh();

        $synergyIds = array_column($character->synergies_data ?? [], 'id');

        $this->assertSame([$expectedSynergyId], $synergyIds);
        $this->assertSame($expectedUnstable, (bool) $character->is_unstable);
    }

    public function test_synergy_edge_cases_none_negative_grimoire_and_double_unstable(): void
    {
        $user = User::factory()->create();
        $generator = $this->generator();

        $neutral = $generator->generateCustom($user, 'human', 'bow', 'fire', Rarity::Common)->fresh();
        $this->assertSame([], $neutral->synergies_data);
        $this->assertFalse((bool) $neutral->is_unstable);

        $grimoireGravity = $generator->generateCustom($user, 'human', 'grimoire', 'gravity', Rarity::Common)->fresh();
        $this->assertSame([], $grimoireGravity->synergies_data);
        $this->assertFalse((bool) $grimoireGravity->is_unstable);

        $demonGrimoireIce = $generator->generateCustom($user, 'demon', 'grimoire', 'ice', Rarity::Rare)->fresh();
        $this->assertEqualsCanonicalizing(
            ['grimoire_elemental', 'demon_ice'],
            array_column($demonGrimoireIce->synergies_data ?? [], 'id')
        );
        $this->assertTrue((bool) $demonGrimoireIce->is_unstable);

        $mutantSpearGravity = $generator->generateCustom($user, 'mutant', 'spear', 'gravity', Rarity::Legendary)->fresh();
        $this->assertEqualsCanonicalizing(
            ['spear_gravity', 'mutant_gravity'],
            array_column($mutantSpearGravity->synergies_data ?? [], 'id')
        );
        $this->assertTrue((bool) $mutantSpearGravity->is_unstable);
    }

    public function test_rarity_distribution_matches_game_config_over_ten_thousand_draws(): void
    {
        $generator = $this->generator();
        $draws = 10000;

        $standardCounts = array_fill_keys(array_column(Rarity::cases(), 'value'), 0);
        $luckyCounts = array_fill_keys(array_column(Rarity::cases(), 'value'), 0);

        mt_srand(20261208);
        try {
            for ($i = 0; $i < $draws; $i++) {
                $standardCounts[$generator->rollRarity(false)->value]++;
            }

            for ($i = 0; $i < $draws; $i++) {
                $luckyCounts[$generator->rollRarity(true)->value]++;
            }
        } finally {
            mt_srand();
        }

        $standardWeights = GameConfig::rarityWeights(false);
        $standardTotal = array_sum($standardWeights);
        foreach ($standardWeights as $rarity => $weight) {
            $expected = $weight / $standardTotal;
            $observed = $standardCounts[$rarity] / $draws;
            $margin = 4 * sqrt($expected * (1 - $expected) / $draws);

            $this->assertEqualsWithDelta(
                $expected,
                $observed,
                $margin,
                "Distribution standard hors intervalle pour {$rarity} : observé {$observed}, attendu {$expected}."
            );
        }

        $this->assertSame(0, $luckyCounts['common']);

        $luckyWeights = GameConfig::rarityWeights(true);
        $luckyTotal = array_sum($luckyWeights);
        foreach ($luckyWeights as $rarity => $weight) {
            if ($weight === 0) {
                continue;
            }
            $expected = $weight / $luckyTotal;
            $observed = $luckyCounts[$rarity] / $draws;
            $margin = 4 * sqrt($expected * (1 - $expected) / $draws);

            $this->assertEqualsWithDelta(
                $expected,
                $observed,
                $margin,
                "Distribution Super Spin hors intervalle pour {$rarity} : observé {$observed}, attendu {$expected}."
            );
        }
    }
}
