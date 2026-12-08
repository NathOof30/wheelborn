<?php

namespace Tests\Unit;

use App\Services\BattleEngineService;
use PHPUnit\Framework\TestCase;

class BattleEngineRulesTest extends TestCase
{
    private function fighter(array $overrides = []): array
    {
        return array_merge([
            'id' => 'f-'.uniqid(),
            'name' => 'Combattant',
            'race_id' => 'human',
            'weapon_id' => 'bow',
            'power_id' => 'teleportation',
            'max_hp' => 80,
            'strength' => 60,
            'speed' => 50,
            'defense' => 50,
        ], $overrides);
    }

    private function types(array $result): array
    {
        return array_column($result['log'], 'type');
    }

    public function test_same_seed_produces_identical_battle(): void
    {
        $a = $this->fighter(['id' => 'a', 'race_id' => 'demon', 'weapon_id' => 'hammer', 'power_id' => 'ice']);
        $b = $this->fighter(['id' => 'b', 'race_id' => 'vampire', 'weapon_id' => 'gun', 'power_id' => 'lightning']);
        $engine = new BattleEngineService;

        $this->assertSame($engine->simulate($a, $b, 1234), $engine->simulate($a, $b, 1234));
        $this->assertNotSame($engine->simulate($a, $b, 1234)['log'], $engine->simulate($a, $b, 98765)['log']);
    }

    public function test_double_ko_is_a_draw(): void
    {
        // Robot + Poison : 4 dégâts de corrosion à chacun en début de tour → les deux tombent ensemble
        $robot = $this->fighter(['race_id' => 'robot', 'power_id' => 'poison', 'max_hp' => 4]);

        $result = (new BattleEngineService)->simulate($robot, $robot);

        $this->assertSame(BattleEngineService::DRAW, $result['winner']);
        $this->assertNull($result['winner_id']);
        $this->assertSame('double_ko', $result['reason']);
        $this->assertStringContainsString('Égalité sanglante', end($result['log'])['message']);
    }

    public function test_fastest_fighter_takes_initiative(): void
    {
        $fast = $this->fighter(['id' => 'fast', 'speed' => 90]);
        $slow = $this->fighter(['id' => 'slow', 'speed' => 20]);

        $result = (new BattleEngineService)->simulate($slow, $fast);
        $initiative = collect($result['log'])->firstWhere('type', 'initiative');

        $this->assertSame('opponent', $initiative['actor']);
    }

    public function test_speed_tie_is_decided_by_coin_flip(): void
    {
        $engine = new BattleEngineService;
        $firsts = [];

        foreach (range(1, 30) as $i) {
            $result = $engine->simulate($this->fighter(), $this->fighter());
            $firsts[] = collect($result['log'])->firstWhere('type', 'initiative')['actor'];
        }

        $this->assertEqualsCanonicalizing(['challenger', 'opponent'], array_values(array_unique($firsts)));
    }

    public function test_battle_stops_at_turn_limit(): void
    {
        $tank = $this->fighter([
            'race_id' => 'robot', 'weapon_id' => 'staff', 'power_id' => 'regeneration',
            'max_hp' => 130, 'strength' => 15, 'defense' => 100,
        ]);

        $result = (new BattleEngineService)->simulate($tank, $tank);

        $this->assertSame(BattleEngineService::MAX_TURNS, $result['turns']);
        $this->assertSame('turn_limit', $result['reason']);
    }

    public function test_ko_ends_battle_with_a_winner(): void
    {
        $brute = $this->fighter(['id' => 'brute', 'race_id' => 'demon', 'weapon_id' => 'hammer', 'power_id' => 'fire', 'strength' => 100]);
        $weak = $this->fighter(['id' => 'weak', 'power_id' => 'poison', 'max_hp' => 30, 'strength' => 15, 'defense' => 10]);

        $result = (new BattleEngineService)->simulate($brute, $weak);

        $this->assertSame('ko', $result['reason']);
        $this->assertSame('brute', $result['winner_id']);
        $this->assertSame(0, $result['fighters']['opponent']['hp']);
    }

    public function test_invisibility_always_dodges_first_hit(): void
    {
        $ghost = $this->fighter(['power_id' => 'invisibility', 'speed' => 10]);
        $attacker = $this->fighter(['weapon_id' => 'sword', 'speed' => 90]);

        $result = (new BattleEngineService)->simulate($attacker, $ghost);
        $firstAction = collect($result['log'])->first(fn ($e) => in_array($e['type'], ['hit', 'crit', 'dodge']));

        $this->assertSame('dodge', $firstAction['type']);
        $this->assertSame('opponent', $firstAction['actor']);
    }

    public function test_spear_gravity_target_can_never_dodge(): void
    {
        $spear = $this->fighter(['weapon_id' => 'spear', 'power_id' => 'gravity']);
        $dodger = $this->fighter(['race_id' => 'alien', 'power_id' => 'teleportation', 'max_hp' => 130, 'defense' => 100]);

        foreach (range(1, 10) as $i) {
            $result = (new BattleEngineService)->simulate($spear, $dodger);
            $dodges = collect($result['log'])->where('type', 'dodge')->where('actor', 'opponent');
            $this->assertCount(0, $dodges);
        }
    }

    public function test_combat_effects_are_triggered(): void
    {
        $engine = new BattleEngineService;
        $seen = [];

        foreach (range(1, 20) as $i) {
            $seen = array_merge($seen,
                $this->types($engine->simulate(
                    $this->fighter(['race_id' => 'golem', 'weapon_id' => 'hammer', 'power_id' => 'fire']),
                    $this->fighter(['race_id' => 'vampire', 'weapon_id' => 'gun', 'power_id' => 'regeneration']))),
                $this->types($engine->simulate(
                    $this->fighter(['weapon_id' => 'grimoire', 'power_id' => 'ice']),
                    $this->fighter(['weapon_id' => 'staff', 'power_id' => 'poison']))),
            );
        }

        foreach (['stun', 'skip', 'burn', 'poison', 'freeze', 'regen', 'lifesteal', 'crit'] as $type) {
            $this->assertContains($type, $seen, "L'effet « {$type} » n'a jamais été déclenché.");
        }
    }

    public function test_staff_regen_synergy_grants_shield(): void
    {
        $healer = $this->fighter(['weapon_id' => 'staff', 'power_id' => 'regeneration']);

        $result = (new BattleEngineService)->simulate($healer, $this->fighter());
        $shield = collect($result['log'])->firstWhere('type', 'shield');

        $this->assertSame(31, $shield['value']); // 25 PV × 1.25 (Bâton)
    }
}
