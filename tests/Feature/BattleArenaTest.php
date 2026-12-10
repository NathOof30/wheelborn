<?php

namespace Tests\Feature;

use App\Enums\PowerTier;
use App\Enums\Rarity;
use App\Livewire\BattleArena;
use App\Models\Character;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BattleArenaTest extends TestCase
{
    use RefreshDatabase;

    public function test_arena_page_is_accessible_when_authenticated(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/arena');
        $response->assertStatus(200);
        $response->assertSee('Arène de Duel');
    }

    public function test_arena_shows_empty_state_when_user_has_no_characters(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(BattleArena::class)
            ->assertSee('Aucun combattant disponible');
    }

    public function test_arena_loads_fighters_and_generates_opponent(): void
    {
        $user = User::factory()->create();
        $char = Character::create([
            'user_id' => $user->id,
            'name' => 'Conan',
            'race_id' => 'human',
            'weapon_id' => 'sword',
            'power_id' => 'fire',
            'power_tier' => PowerTier::Common,
            'hp' => 100,
            'max_hp' => 100,
            'strength' => 50,
            'speed' => 50,
            'defense' => 50,
            'power_score' => 250,
            'rarity' => Rarity::Common,
            'is_lucky_spin' => false,
            'is_unstable' => false,
            'synergies_data' => [],
            'recycle_value' => 50,
            'is_active_fighter' => false,
            'pending_reveal' => false,
        ]);

        Livewire::actingAs($user)
            ->test(BattleArena::class)
            ->assertSee('Conan')
            ->assertSee("Bot d'arène")
            ->assertSee('Combattre !')
            ->call('fight')
            ->assertDispatched('battle-started');
    }

    public function test_seeded_admin_can_use_battle_arena(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@wheelborn.test')->first();

        Livewire::actingAs($admin)
            ->test(BattleArena::class)
            ->assertSee('Malakor le Dévoreur')
            ->call('openFighterModal')
            ->assertSee('Valérian Brise-Fer')
            ->assertSee("Bot d'arène")
            ->call('fight')
            ->assertDispatched('battle-started');
    }

    public function test_user_with_zero_tickets_cannot_fight_and_sees_error(): void
    {
        $user = User::factory()->create([
            'arena_tickets' => 0,
            'last_arena_regen_at' => now(),
            'is_admin' => false,
        ]);

        Character::create([
            'user_id' => $user->id,
            'name' => 'Gladiateur',
            'race_id' => 'human',
            'weapon_id' => 'sword',
            'power_id' => 'fire',
            'power_tier' => PowerTier::Common,
            'hp' => 100,
            'max_hp' => 100,
            'strength' => 50,
            'speed' => 50,
            'defense' => 50,
            'power_score' => 250,
            'rarity' => Rarity::Common,
            'is_lucky_spin' => false,
            'is_unstable' => false,
            'synergies_data' => [],
            'recycle_value' => 50,
            'is_active_fighter' => false,
            'pending_reveal' => false,
        ]);

        Livewire::actingAs($user)
            ->test(BattleArena::class)
            ->assertSet('arenaTickets', 0)
            ->call('fight')
            ->assertNotDispatched('battle-started')
            ->assertSee("Plus de ticket d'arène");
    }

    public function test_can_switch_to_another_opponent(): void
    {
        $user = User::factory()->create();
        Character::create([
            'user_id' => $user->id,
            'name' => 'Gladiateur',
            'race_id' => 'human',
            'weapon_id' => 'sword',
            'power_id' => 'fire',
            'power_tier' => PowerTier::Common,
            'hp' => 100,
            'max_hp' => 100,
            'strength' => 50,
            'speed' => 50,
            'defense' => 50,
            'power_score' => 250,
            'rarity' => Rarity::Common,
            'is_lucky_spin' => false,
            'is_unstable' => false,
            'synergies_data' => [],
            'recycle_value' => 50,
            'is_active_fighter' => false,
            'pending_reveal' => false,
        ]);

        $test = Livewire::actingAs($user)->test(BattleArena::class);
        $firstBotId = $test->get('opponent')['id'];

        $test->call('newOpponent');
        $secondBotId = $test->get('opponent')['id'];

        $this->assertNotEmpty($firstBotId);
        $this->assertNotEmpty($secondBotId);
        $this->assertNotEquals($firstBotId, $secondBotId);
    }

    public function test_comparative_duel_bars_are_calculated_and_rematch_resets_battle(): void
    {
        $user = User::factory()->create();
        Character::create([
            'user_id' => $user->id,
            'name' => 'Kaelen',
            'race_id' => 'human',
            'weapon_id' => 'sword',
            'power_id' => 'fire',
            'power_tier' => PowerTier::Common,
            'hp' => 120,
            'max_hp' => 120,
            'strength' => 60,
            'speed' => 70,
            'defense' => 45,
            'power_score' => 75,
            'rarity' => Rarity::Common,
            'is_lucky_spin' => false,
            'is_unstable' => false,
            'synergies_data' => [],
            'recycle_value' => 50,
            'is_active_fighter' => false,
            'pending_reveal' => false,
        ]);

        $test = Livewire::actingAs($user)
            ->test(BattleArena::class)
            ->assertSee('Comparatif des Forces')
            ->assertSee('Points de Vie')
            ->assertSee('Force d\'Attaque');

        $comparison = $test->get('comparison');
        $this->assertNotNull($comparison);
        $this->assertArrayHasKey('stats', $comparison);
        $this->assertArrayHasKey('hp', $comparison['stats']);
        $this->assertGreaterThan(0, $comparison['stats']['hp']['ratio_c']);

        // Fight then Rematch
        $test->call('fight')
            ->assertDispatched('battle-started')
            ->assertSee('Revanche')
            ->call('rematch')
            ->assertSee('Comparatif des Forces');
    }

    public function test_first_reroll_is_free_and_subsequent_rerolls_cost_gold(): void
    {
        $user = User::factory()->create(['coins' => 50, 'has_free_arena_reroll' => true]);
        Character::create([
            'user_id' => $user->id,
            'name' => 'Fighter',
            'race_id' => 'human',
            'weapon_id' => 'sword',
            'power_id' => 'fire',
            'power_tier' => PowerTier::Common,
            'hp' => 100,
            'max_hp' => 100,
            'strength' => 50,
            'speed' => 50,
            'defense' => 50,
            'power_score' => 200,
            'rarity' => Rarity::Common,
            'is_lucky_spin' => false,
            'is_unstable' => false,
            'synergies_data' => [],
            'recycle_value' => 50,
            'is_active_fighter' => false,
            'pending_reveal' => false,
        ]);

        $test = Livewire::actingAs($user)->test(BattleArena::class);

        // Au départ : a droit à son reroll gratuit
        $this->assertSame(0, $test->get('rerollCost'));
        $test->assertSee('Gratuit');

        // 1er reroll : gratuit
        $test->call('rerollOpponent')
            ->assertDispatched('stats-updated');
        $this->assertSame(50, $user->fresh()->coins);
        $this->assertFalse($user->fresh()->has_free_arena_reroll);
        $this->assertSame(10, $test->get('rerollCost'));
        $test->assertSee('10 <svg class="glyph"', false);

        // Test Anti-Triche F5 : recharger la page ne redonne PAS le reroll gratuit
        $reloaded = Livewire::actingAs($user)->test(BattleArena::class);
        $this->assertSame(10, $reloaded->get('rerollCost'));
        $reloaded->assertSee('10 <svg class="glyph"', false);

        // 2e reroll : payant (coûte 10 pièces)
        $test->call('rerollOpponent')
            ->assertDispatched('stats-updated');
        $this->assertSame(40, $user->fresh()->coins);
    }

    public function test_combat_completion_restores_the_free_reroll_for_next_match(): void
    {
        $user = User::factory()->create(['coins' => 50, 'has_free_arena_reroll' => false]);
        Character::create([
            'user_id' => $user->id,
            'name' => 'Fighter',
            'race_id' => 'human',
            'weapon_id' => 'sword',
            'power_id' => 'fire',
            'power_tier' => PowerTier::Common,
            'hp' => 100,
            'max_hp' => 100,
            'strength' => 50,
            'speed' => 50,
            'defense' => 50,
            'power_score' => 200,
            'rarity' => Rarity::Common,
            'is_lucky_spin' => false,
            'is_unstable' => false,
            'synergies_data' => [],
            'recycle_value' => 50,
            'is_active_fighter' => false,
            'pending_reveal' => false,
        ]);

        $test = Livewire::actingAs($user)->test(BattleArena::class);
        $this->assertSame(10, $test->get('rerollCost'));

        // Le joueur fait un combat
        $test->call('fight');

        // À l'issue du combat, le reroll gratuit est restauré en BDD pour le duel suivant
        $this->assertTrue($user->fresh()->has_free_arena_reroll);
    }

    public function test_reroll_fails_if_user_has_insufficient_gold(): void
    {
        $user = User::factory()->create(['coins' => 5, 'has_free_arena_reroll' => true]);
        Character::create([
            'user_id' => $user->id,
            'name' => 'Fighter',
            'race_id' => 'human',
            'weapon_id' => 'sword',
            'power_id' => 'fire',
            'power_tier' => PowerTier::Common,
            'hp' => 100,
            'max_hp' => 100,
            'strength' => 50,
            'speed' => 50,
            'defense' => 50,
            'power_score' => 200,
            'rarity' => Rarity::Common,
            'is_lucky_spin' => false,
            'is_unstable' => false,
            'synergies_data' => [],
            'recycle_value' => 50,
            'is_active_fighter' => false,
            'pending_reveal' => false,
        ]);

        $test = Livewire::actingAs($user)->test(BattleArena::class);

        // 1er reroll : gratuit
        $test->call('rerollOpponent');
        $this->assertSame(5, $user->fresh()->coins);
        $this->assertFalse($user->fresh()->has_free_arena_reroll);

        // 2e reroll : doit échouer car seulement 5 pièces
        $test->call('rerollOpponent');
        $this->assertSame(5, $user->fresh()->coins); // Aucune pièce déduite
        $test->assertSee('Pas assez de pièces (10 requises)');
    }

    public function test_fighter_modal_paginates_by_twelve_filters_sorts_and_pauses_polling(): void
    {
        $user = User::factory()->create([
            'arena_tickets' => 2,
            'last_arena_regen_at' => now(),
            'is_admin' => false,
        ]);

        $rarities = [
            Rarity::Common,
            Rarity::Rare,
            Rarity::Epic,
            Rarity::Legendary,
        ];

        $characters = [];
        for ($i = 1; $i <= 25; $i++) {
            $char = Character::create([
                'user_id' => $user->id,
                'name' => sprintf('Combattant %02d', $i),
                'race_id' => $i === 7 ? 'vampire' : 'human',
                'weapon_id' => $i === 7 ? 'dagger' : 'sword',
                'power_id' => $i === 7 ? 'ice' : 'fire',
                'power_tier' => PowerTier::Common,
                'hp' => 100,
                'max_hp' => 100,
                'strength' => 50,
                'speed' => 50,
                'defense' => 50,
                'power_score' => 100 + $i,
                'wins' => $i === 3 ? 42 : $i,
                'rarity' => $rarities[($i - 1) % 4],
                'is_lucky_spin' => false,
                'is_unstable' => false,
                'synergies_data' => [],
                'recycle_value' => 50,
                'is_active_fighter' => false,
                'pending_reveal' => false,
            ]);
            $char->forceFill(['created_at' => now()->subMinutes(30 - $i)])->saveQuietly();
            $characters[$i] = $char;
        }

        // Modale fermée : polling actif pour un joueur non-admin sous le max de tickets
        $component = Livewire::actingAs($user)
            ->test(BattleArena::class)
            ->assertSee('wire:poll.15s="refreshTickets"', false);

        // Ouverture modale : polling suspendu + 12 vraies cartes en page 1 sur 25
        $component->call('openFighterModal')
            ->assertSet('showFighterModal', true)
            ->assertDontSee('wire:poll.15s="refreshTickets"', false)
            ->assertSee('Combattant 25')
            ->assertSee('Combattant 14')
            ->assertDontSee('Combattant 13');

        $page1 = $component->get('modalFighters');
        $this->assertSame(12, $page1->count());
        $this->assertSame(25, $page1->total());
        $this->assertSame(3, $page1->lastPage());
        $this->assertSame('fighterPage', $page1->getPageName());

        // Passage page 2 via le paginator nommé 'fighterPage'
        $component->call('nextPage', 'fighterPage')
            ->assertSee('Combattant 13')
            ->assertSee('Combattant 02')
            ->assertDontSee('Combattant 24');
        $this->assertNotContains('Combattant 25', $component->get('modalFighters')->pluck('name')->all());

        // Passage page 3 (1 carte restante : Combattant 01)
        $component->call('nextPage', 'fighterPage')
            ->assertSee('Combattant 01');
        $this->assertSame(1, $component->get('modalFighters')->count());

        // Tri power_asc remet en page 1 et place le plus faible en tête
        $component->set('sortBy', 'power_asc');
        $this->assertSame('Combattant 01', $component->get('modalFighters')->first()->name);

        // Tri wins_desc place Combattant 03 (42 victoires) en tête
        $component->set('sortBy', 'wins_desc');
        $this->assertSame('Combattant 03', $component->get('modalFighters')->first()->name);

        // Tri date_desc place le plus récent (Combattant 25) en tête
        $component->set('sortBy', 'date_desc');
        $this->assertSame('Combattant 25', $component->get('modalFighters')->first()->name);

        // Tri power_desc place le plus fort (Combattant 25) en tête
        $component->set('sortBy', 'power_desc');
        $this->assertSame('Combattant 25', $component->get('modalFighters')->first()->name);

        // Recherche par race/arme/pouvoir (Combattant 07 : vampire / dagger / ice)
        $component->set('search', 'vampire')
            ->assertSee('Combattant 07')
            ->assertDontSee('Combattant 24');
        $this->assertSame(1, $component->get('modalFighters')->total());

        // Filtre rareté après reset
        $component->call('resetModalFilters')
            ->set('rarityFilter', 'legendary');
        $this->assertSame(6, $component->get('modalFighters')->total());

        // Sélection d'un combattant ferme la modale et rétablit le polling
        $component->call('selectFighter', $characters[4]->id)
            ->assertSet('fighterId', $characters[4]->id)
            ->assertSet('showFighterModal', false)
            ->assertSee('wire:poll.15s="refreshTickets"', false);
    }

    public function test_has_fighters_reflects_external_recycling_of_current_fighter(): void
    {
        $user = User::factory()->create();

        $first = Character::create([
            'user_id' => $user->id,
            'name' => 'Alpha',
            'race_id' => 'human',
            'weapon_id' => 'sword',
            'power_id' => 'fire',
            'power_tier' => PowerTier::Common,
            'hp' => 100,
            'max_hp' => 100,
            'strength' => 50,
            'speed' => 50,
            'defense' => 50,
            'power_score' => 250,
            'rarity' => Rarity::Common,
            'is_lucky_spin' => false,
            'is_unstable' => false,
            'synergies_data' => [],
            'recycle_value' => 50,
            'is_active_fighter' => true,
            'pending_reveal' => false,
        ]);

        $second = Character::create([
            'user_id' => $user->id,
            'name' => 'Beta',
            'race_id' => 'elf',
            'weapon_id' => 'bow',
            'power_id' => 'ice',
            'power_tier' => PowerTier::Common,
            'hp' => 95,
            'max_hp' => 95,
            'strength' => 45,
            'speed' => 60,
            'defense' => 40,
            'power_score' => 200,
            'rarity' => Rarity::Common,
            'is_lucky_spin' => false,
            'is_unstable' => false,
            'synergies_data' => [],
            'recycle_value' => 50,
            'is_active_fighter' => false,
            'pending_reveal' => false,
        ]);

        $component = Livewire::actingAs($user)->test(BattleArena::class);
        $this->assertSame($first->id, $component->get('fighterId'));
        $this->assertTrue($component->get('hasFighters'));

        // Recyclage externe du combattant courant : il reste Beta -> hasFighters reste vrai
        // Le joueur voit le bouton de secours pour choisir un autre combattant (pas de blocage)
        $first->update(['recycled_at' => now()]);
        $component->call('refreshTickets')
            ->assertSee('Choisir un combattant')
            ->assertSee('wire:click="openFighterModal"', false);
        $this->assertNull($component->get('fighter'));
        $this->assertTrue($component->get('hasFighters'));

        // Appeler newOpponent() sans combattant actif ne doit pas provoquer de TypeError
        $component->call('newOpponent');

        // Le joueur peut rouvrir la modale et sélectionner Beta sans recharger la page
        $component->call('openFighterModal')
            ->assertSee('Beta')
            ->call('selectFighter', $second->id)
            ->assertSet('fighterId', $second->id)
            ->assertDontSee('Choisir un combattant');

        // Recyclage du dernier combattant restant -> hasFighters devient faux et affiche l'état vide
        $second->update(['recycled_at' => now()]);
        $component->call('refreshTickets')
            ->assertSee('Aucun combattant disponible');
        $this->assertFalse($component->get('hasFighters'));
    }
}
