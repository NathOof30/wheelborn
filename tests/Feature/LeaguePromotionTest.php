<?php

namespace Tests\Feature;

use App\Enums\PowerTier;
use App\Enums\Rarity;
use App\Models\Character;
use App\Models\User;
use App\Services\ArenaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaguePromotionTest extends TestCase
{
    use RefreshDatabase;

    private function strongFighter(User $user): Character
    {
        return Character::create([
            'user_id' => $user->id, 'name' => 'Titan', 'race_id' => 'human', 'weapon_id' => 'sword', 'power_id' => 'fire',
            'power_tier' => PowerTier::Common, 'hp' => 130, 'max_hp' => 130, 'strength' => 100, 'speed' => 100, 'defense' => 100,
            'power_score' => 98, 'rarity' => Rarity::Legendary, 'synergies_data' => [], 'recycle_value' => 50, 'pending_reveal' => false,
        ]);
    }

    private function weakBot(int $elo): array
    {
        return ['id' => 'bot-1', 'name' => 'Bot', 'race_id' => 'robot', 'weapon_id' => 'bow', 'power_id' => 'ice',
            'hp' => 1, 'max_hp' => 1, 'strength' => 15, 'speed' => 10, 'defense' => 10, 'power_score' => 20, 'elo' => $elo, 'kind' => 'ghost'];
    }

    public function test_crossing_a_tier_returns_a_promotion(): void
    {
        // 999 Élo (Bronze) + victoire contre un adversaire de même niveau (+16) = Argent
        $user = User::factory()->create(['elo' => 999]);

        $result = app(ArenaService::class)->fight($user, $this->strongFighter($user), $this->weakBot(999));

        $this->assertTrue($result['won']);
        $this->assertSame('promotion', $result['league_change']['type']);
        $this->assertSame('Argent', $result['league_change']['label']);
        $this->assertSame('medal', $result['league_change']['icon']);
    }

    public function test_no_promotion_when_staying_in_the_same_league(): void
    {
        $user = User::factory()->create(['elo' => 1100]);

        $result = app(ArenaService::class)->fight($user, $this->strongFighter($user), $this->weakBot(1100));

        $this->assertNull($result['league_change']);
    }

    public function test_dropping_below_a_tier_returns_a_relegation(): void
    {
        // 1000 Élo (Argent) + défaite contre un adversaire de même niveau (-16) = Bronze
        $user = User::factory()->create(['elo' => 1000]);
        $weakFighter = $this->strongFighter($user);
        $weakFighter->update(['hp' => 1, 'max_hp' => 1, 'strength' => 15, 'speed' => 10, 'defense' => 10]);
        $strongBot = array_merge($this->weakBot(1000), ['hp' => 130, 'max_hp' => 130, 'strength' => 100, 'speed' => 100, 'defense' => 100]);

        $result = app(ArenaService::class)->fight($user, $weakFighter, $strongBot);

        $this->assertFalse($result['won']);
        $this->assertSame('relegation', $result['league_change']['type']);
        $this->assertSame('Bronze', $result['league_change']['label']);
    }
}
