<?php

namespace Tests\Feature;

use App\Enums\League;
use App\Enums\Rarity;
use App\Models\User;
use App\Services\LeaderboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T7.1 : la commande game:demo-setup prépare la démo de soutenance en une seule exécution.
 */
class GameDemoSetupCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_three_calibrated_demo_accounts(): void
    {
        $this->artisan('game:demo-setup')->assertSuccessful();

        $bronze = User::where('email', 'bronze@wheelborn.test')->firstOrFail();
        $this->assertSame(950, $bronze->elo);
        $this->assertSame(League::Bronze, $bronze->getLeague());
        $this->assertSame(250, $bronze->coins);
        $this->assertSame(10, $bronze->spin_charges);
        $this->assertSame([Rarity::Common, Rarity::Common], $bronze->characters->pluck('rarity')->all());

        $silver = User::where('email', 'argent@wheelborn.test')->firstOrFail();
        $this->assertSame(League::Silver, $silver->getLeague());
        $this->assertCount(8, $silver->characters);
        $this->assertEqualsCanonicalizing(
            [Rarity::Common, Rarity::Rare, Rarity::Epic],
            $silver->characters->pluck('rarity')->unique()->values()->all(),
        );
        $this->assertSame(3, $silver->characters->where('is_favorite', true)->count());
        $this->assertGreaterThan(0, $silver->workshopUpgrades->hero_forge_level);

        $admin = User::where('email', 'admin@wheelborn.test')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertSame(2300, $admin->elo);
        $this->assertSame(999999, $admin->coins);
        $this->assertSame(5, $admin->workshopUpgrades->rare_magnet_level);
        $this->assertSame(5, $admin->workshopUpgrades->hero_forge_level);
        $this->assertSame(3, $admin->workshopUpgrades->arena_bonus_level);

        foreach ([$bronze, $silver, $admin] as $account) {
            $this->assertTrue(password_verify('password', $account->password));
            $this->assertSame(0, $account->characters->where('pending_reveal', true)->count());
            $this->assertSame(1, $account->characters->where('is_active_fighter', true)->count());
        }
    }

    public function test_it_populates_every_league_of_the_leaderboard(): void
    {
        $this->artisan('game:demo-setup')->assertSuccessful();

        $population = User::where('email', 'like', 'arena-%@wheelborn.test')->get();
        $this->assertCount(40, $population);

        $leaderboard = app(LeaderboardService::class);
        foreach (League::cases() as $league) {
            $this->assertGreaterThanOrEqual(8, count($leaderboard->top($league)), "Ligue {$league->label()} vide");
        }

        foreach ($population as $player) {
            $this->assertSame(1, $player->characters()->where('is_active_fighter', true)->where('pending_reveal', false)->count());
        }
    }

    public function test_running_it_again_resets_the_demo_without_touching_other_players(): void
    {
        $otherPlayer = User::factory()->create(['elo' => 1234]);

        $this->artisan('game:demo-setup')->assertSuccessful();
        User::where('email', 'bronze@wheelborn.test')->update(['coins' => 5]);

        $this->artisan('game:demo-setup')->assertSuccessful();

        $this->assertSame(250, User::where('email', 'bronze@wheelborn.test')->value('coins'));
        $this->assertSame(1, User::where('email', 'bronze@wheelborn.test')->count());
        $this->assertSame(40, User::where('email', 'like', 'arena-%@wheelborn.test')->count());
        $this->assertSame(1234, $otherPlayer->fresh()->elo);
    }
}
