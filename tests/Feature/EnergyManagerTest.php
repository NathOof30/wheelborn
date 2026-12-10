<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\EnergyManagerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnergyManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_energy_manager_recharges_spins_after_time_elapsed(): void
    {
        $user = User::factory()->create([
            'spin_charges' => 0,
            'last_spin_regen_at' => now()->subMinutes(10), // 600s passées (recharge de 2 charges de 240s)
            'is_admin' => false,
        ]);

        $service = app(EnergyManagerService::class);
        $service->regenSpins($user);

        $user->refresh();
        $this->assertEquals(2, $user->spin_charges);
        $this->assertNotNull($user->last_spin_regen_at);
    }

    public function test_energy_manager_caps_at_max_charges_and_clears_timer(): void
    {
        $user = User::factory()->create([
            'spin_charges' => 1,
            'last_spin_regen_at' => now()->subHours(2), // 2h passées
            'is_admin' => false,
        ]);

        $service = app(EnergyManagerService::class);
        $service->regenSpins($user);

        $user->refresh();
        $this->assertEquals(3, $user->spin_charges);
        $this->assertNull($user->last_spin_regen_at);
    }

    public function test_energy_manager_calculates_next_regen_seconds_accurately(): void
    {
        $user = User::factory()->create([
            'spin_charges' => 2,
            'last_spin_regen_at' => now()->subSeconds(60), // 60s écoulées sur 240s
            'is_admin' => false,
        ]);

        $service = app(EnergyManagerService::class);
        $remaining = $service->getNextSpinRegenSeconds($user);

        // Doit rester environ 180s (entre 178 et 180)
        $this->assertGreaterThanOrEqual(178, $remaining);
        $this->assertLessThanOrEqual(180, $remaining);
    }

    public function test_fast_path_executes_zero_queries_when_pool_is_full_or_timer_not_elapsed(): void
    {
        $fullUser = User::factory()->create([
            'spin_charges' => 3,
            'last_spin_regen_at' => null,
            'arena_tickets' => 5,
            'last_arena_regen_at' => null,
            'is_admin' => false,
        ]);

        $waitingUser = User::factory()->create([
            'spin_charges' => 1,
            'last_spin_regen_at' => now()->subSeconds(30),
            'arena_tickets' => 2,
            'last_arena_regen_at' => now()->subSeconds(45),
            'is_admin' => false,
        ]);

        $admin = User::factory()->create([
            'spin_charges' => 999,
            'arena_tickets' => 999,
            'is_admin' => true,
        ]);

        $service = app(EnergyManagerService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $service->regenSpins($fullUser);
            $service->regenArenaTickets($fullUser);
            $service->regenSpins($waitingUser);
            $service->regenArenaTickets($waitingUser);
            $service->regenSpins($admin);
            $service->regenArenaTickets($admin);
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
        }

        $this->assertCount(0, $queries, 'Le fast-path EnergyManagerService ne doit exécuter aucune requête SQL.');
    }

    public function test_consume_remains_atomic_and_recharges_when_interval_has_elapsed(): void
    {
        $user = User::factory()->create([
            'spin_charges' => 0,
            'last_spin_regen_at' => now()->subSeconds(250),
            'arena_tickets' => 1,
            'last_arena_regen_at' => now()->subSeconds(10),
            'is_admin' => false,
        ]);

        $service = app(EnergyManagerService::class);

        // consumeSpin régénère d'abord 1 charge écoulée puis la consomme atomiquement
        $this->assertTrue($service->consumeSpin($user));
        $this->assertSame(0, $user->fresh()->spin_charges);

        // Deuxième consommation immédiate : 0 charge -> refusée
        $this->assertFalse($service->consumeSpin($user));
        $this->assertSame(0, $user->fresh()->spin_charges);

        // Ticket d'arène : 1 consommé puis refusé à 0
        $this->assertTrue($service->consumeArenaTicket($user));
        $this->assertSame(0, $user->fresh()->arena_tickets);
        $this->assertFalse($service->consumeArenaTicket($user));
    }
}
