<?php

namespace Tests\Feature;

use App\Livewire\PlayerHud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PlayerHudTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_hud_displays_authenticated_user_stats(): void
    {
        $user = User::factory()->create([
            'coins' => 450,
            'elo' => 1200,
            'spin_charges' => 2,
            'is_admin' => false,
        ]);

        $this->actingAs($user);

        Livewire::test(PlayerHud::class)
            ->assertStatus(200)
            ->assertSee('450')
            ->assertSee('1200')
            ->assertSee('2/10');
    }

    public function test_player_hud_updates_when_stats_updated_event_is_dispatched(): void
    {
        $user = User::factory()->create([
            'coins' => 250,
            'spin_charges' => 3,
            'is_admin' => false,
        ]);

        $this->actingAs($user);

        $component = Livewire::test(PlayerHud::class)
            ->assertSee('250');

        // L'utilisateur gagne des pièces (ex: suite à un recyclage)
        $user->increment('coins', 150);

        // On émet l'événement stats-updated
        $component->dispatch('stats-updated')
            ->assertSee('400');
    }

    public function test_player_hud_regenerates_spins_on_mount(): void
    {
        $user = User::factory()->create([
            'spin_charges' => 1,
            'last_spin_regen_at' => now()->subMinutes(30), // Bien plus qu'il n'en faut pour remplir la jauge
            'is_admin' => false,
        ]);

        $this->actingAs($user);

        Livewire::test(PlayerHud::class)
            ->assertSet('spinCharges', 10)
            ->assertSee('10/10');

        $user->refresh();
        $this->assertEquals(10, $user->spin_charges);
    }

    public function test_player_hud_refreshes_user_before_regeneration_after_external_mutation(): void
    {
        $user = User::factory()->create([
            'coins' => 250,
            'elo' => 1000,
            'spin_charges' => 10,
            'last_spin_regen_at' => null,
            'arena_tickets' => 7,
            'last_arena_regen_at' => null,
            'is_admin' => false,
        ]);

        $this->actingAs($user);

        // Au mount sur des jauges pleines : fast-path sans écriture
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $component = Livewire::test(PlayerHud::class)
                ->assertSet('coins', 250)
                ->assertSet('elo', 1000)
                ->assertSet('spinCharges', 10)
                ->assertSet('arenaTickets', 7);
            $mountQueries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
        }
        $this->assertCount(0, $mountQueries, 'PlayerHud::mount ne doit exécuter aucune requête SQL quand les jauges sont pleines.');

        // Mutation externe en base sans rafraîchir l'instance $user en mémoire
        User::whereKey($user->id)->update([
            'coins' => 775,
            'elo' => 1450,
            'spin_charges' => 1,
            'last_spin_regen_at' => now()->subMinutes(30),
        ]);

        $component->dispatch('stats-updated')
            ->assertSet('coins', 775)
            ->assertSet('elo', 1450)
            ->assertSet('spinCharges', 10)
            ->assertSet('leagueLabel', 'Or');

        // Promotion vers Platine (changement d'icône medal -> shield) via appel direct refreshStats()
        User::whereKey($user->id)->update(['elo' => 1850]);

        $component->call('refreshStats')
            ->assertSet('elo', 1850)
            ->assertSet('leagueLabel', 'Platine')
            ->assertSet('leagueIcon', 'shield');
    }

    public function test_app_layout_exposes_hud_snapshot_and_spa_navigation_attributes(): void
    {
        $user = User::factory()->create([
            'coins' => 610,
            'elo' => 1120,
            'spin_charges' => 2,
            'last_spin_regen_at' => now(),
            'arena_tickets' => 4,
            'last_arena_regen_at' => now(),
            'is_admin' => false,
        ]);

        $html = (string) $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('data-hud-snapshot=', $html);
        $this->assertStringContainsString('wire:navigate', $html);
        $this->assertStringContainsString('x-persist="player-hud"', $html);
        $this->assertStringContainsString('syncFromSnapshot()', $html);
        $this->assertStringContainsString('this.$wire.refreshStats()', $html);
        $this->assertStringNotContainsString('this.$wire.$refresh()', $html);

        $this->assertSame(1, preg_match('/data-hud-snapshot="([^"]+)"/', $html, $matches));
        $snapshot = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(610, $snapshot['coins']);
        $this->assertSame(1120, $snapshot['elo']);
        $this->assertSame(2, $snapshot['spinCharges']);
        $this->assertSame(4, $snapshot['arenaTickets']);
        $this->assertSame('Argent', $snapshot['leagueLabel']);
    }
}
