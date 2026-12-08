<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\PowerData;
use App\Data\RaceData;
use App\Data\SynergyData;
use App\Data\WeaponData;
use App\Enums\PowerTier;
use App\Enums\Rarity;
use App\Livewire\Codex;
use App\Livewire\PublicPlayerProfile;
use App\Models\Character;
use App\Models\User;
use App\Services\CodexDiscoveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class CodexTest extends TestCase
{
    use RefreshDatabase;

    private function createHero(User $user, array $overrides = []): Character
    {
        return Character::create(array_merge([
            'user_id' => $user->id,
            'name' => 'Combattant Codex',
            'race_id' => 'human',
            'weapon_id' => 'bow',
            'power_id' => 'fire',
            'power_tier' => PowerTier::Common,
            'hp' => 90,
            'max_hp' => 90,
            'strength' => 60,
            'speed' => 60,
            'defense' => 55,
            'power_score' => 66,
            'rarity' => Rarity::Common,
            'recycle_value' => 80,
            'pending_reveal' => false,
            'recycled_at' => null,
            'synergies_data' => [],
        ], $overrides));
    }

    public function test_guest_is_redirected_and_authenticated_user_renders_codex_with_navbar_and_single_hud(): void
    {
        $this->get('/codex')->assertRedirect('/login');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/codex');
        $response->assertOk()
            ->assertSeeLivewire(Codex::class)
            ->assertSee('Le Codex des Arcanes')
            ->assertSee('Codex');

        $html = (string) $response->getContent();
        $this->assertSame(1, substr_count($html, 'aria-label="Ressources du joueur"'));
    }

    public function test_four_tabs_navigation_and_invalid_url_tab_sanitization(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/codex?tab=invalide')
            ->assertOk()
            ->assertSee("Les 8 Lignées d'Invocation", false);

        Livewire::actingAs($user)
            ->withQueryParams(['tab' => 'invalide'])
            ->test(Codex::class)
            ->assertSet('tab', 'races')
            ->call('setTab', 'weapons')
            ->assertSet('tab', 'weapons')
            ->assertSee("L'Arsenal des 8 Armes Officielles", false)
            ->call('setTab', 'powers')
            ->assertSet('tab', 'powers')
            ->assertSee('Les 8 Pouvoirs Élémentaires')
            ->call('setTab', 'synergies')
            ->assertSet('tab', 'synergies')
            ->assertSee('Matrice Interactive des 16 Synergies')
            ->call('setTab', 'bogus_tab')
            ->assertSet('tab', 'races');
    }

    public function test_components_display_exact_roster_probabilities_rules_and_harmonized_descriptions(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        // Races (8) + dynamic generation rules
        $component = Livewire::actingAs($admin)->test(Codex::class);
        foreach (RaceData::all() as $race) {
            $component->assertSee($race['name'])
                ->assertSee($race['archetype'])
                ->assertSee($race['lore']);
        }
        $component->assertSee('512 archétypes')
            ->assertSee('10 / 10')
            ->assertSee('×1.35')
            ->assertSee('Toutes ≥ 65 · Top 2 ≥ 80')
            ->assertSee('PV 30–160');

        // Weapons (8) — probabilities based on actual weight sum 102, strict roster (no axe/shield)
        $component->call('setTab', 'weapons');
        foreach (WeaponData::all() as $weapon) {
            $component->assertSee($weapon['name']);
        }
        $component->assertSee('14,7%') // 15 / 102
            ->assertSee('13,7%') // 14 / 102
            ->assertSee('11,8%') // 12 / 102
            ->assertSee('10,8%') // 11 / 102
            ->assertSee('Feu, Glace, Poison).')
            ->assertDontSee('Feu, Glace, Poison, Foudre');

        // Powers (8) — Normal vs Super Spin rates on total 40, WCAG AA pigments (no dark-mode neon colors)
        $component->call('setTab', 'powers');
        foreach (PowerData::all() as $power) {
            $component->assertSee($power['name'])
                ->assertSee($power['effect']['label']);
        }
        $component->assertSee('30%')
            ->assertSee('25%')
            ->assertSee('20%')
            ->assertSee('10%')
            ->assertDontSee('#38bdf8')
            ->assertDontSee('#f43f5e')
            ->assertDontSee('#94a3b8');

        // Synergies harmonized descriptions (via admin Jury Preview)
        $component->call('toggleJuryPreview')
            ->call('setTab', 'synergies')
            ->assertSee('réduisant de 10% les dégâts reçus.')
            ->assertSee('-10 à +20 force/vitesse')
            ->assertSee('+25% de chance de coup critique électrique à dégâts x2.0.')
            ->assertSee('Annule les coups critiques de Foudre reçus et restaure +6 PV.');
    }

    public function test_exhaustive_512_combinations_match_synergy_axis_requirements_and_detect_strips_metadata(): void
    {
        $allSynergies = SynergyData::all();
        $this->assertCount(16, $allSynergies);

        $races = array_column(RaceData::all(), 'id');
        $weapons = array_column(WeaponData::all(), 'id');
        $powers = array_column(PowerData::all(), 'id');

        $this->assertCount(8, $races);
        $this->assertCount(8, $weapons);
        $this->assertCount(8, $powers);

        $checkedCount = 0;

        foreach ($races as $r) {
            foreach ($weapons as $w) {
                foreach ($powers as $p) {
                    $checkedCount++;
                    $detected = SynergyData::detect($r, $w, $p);

                    foreach ($detected as $syn) {
                        $this->assertArrayNotHasKey('check', $syn);
                        $this->assertArrayNotHasKey('axis', $syn);
                        $this->assertArrayNotHasKey('requirements', $syn);
                    }

                    $detectedIds = array_column($detected, 'id');

                    $expectedIds = [];
                    foreach ($allSynergies as $syn) {
                        $req = $syn['requirements'];
                        $raceOk = $req['races'] === [] || in_array($r, $req['races'], true);
                        $weaponOk = $req['weapons'] === [] || in_array($w, $req['weapons'], true);
                        $powerOk = $req['powers'] === [] || in_array($p, $req['powers'], true);

                        if ($raceOk && $weaponOk && $powerOk) {
                            $expectedIds[] = $syn['id'];
                        }
                    }

                    $this->assertSame(
                        $expectedIds,
                        $detectedIds,
                        "Désaccord entre requirements et detect() pour ({$r}, {$w}, {$p})."
                    );
                }
            }
        }

        $this->assertSame(512, $checkedCount);
    }

    public function test_beginner_with_empty_collection_sees_zero_of_sixteen_cta_and_option_a_mystery_masking(): void
    {
        $beginner = User::factory()->create();

        $component = Livewire::actingAs($beginner)
            ->test(Codex::class)
            ->assertSee('0 / 16')
            ->assertSee('0/12 harmonieuses · 0/4 instables')
            ->assertSee('Lancer la Roue')
            ->assertSee(route('dashboard'))
            // Races tab does not leak secret synergy names
            ->assertDontSee('Affinité Démoniaque')
            ->assertDontSee('Combustion Glacée')
            ->call('setTab', 'synergies')
            ->assertSee('Mystère ❓')
            ->assertSee('Accord scellé ❓')
            ->assertSee('Anomalie scellée ❓')
            // Option A: component pairs are visible even when mystery, while secret names & exact effects stay hidden
            ->assertSee('Démon')
            ->assertSee('Feu')
            ->assertDontSee('Affinité Démoniaque')
            ->assertDontSee('+18% Dégâts globaux')
            ->assertDontSee('Combustion Glacée')
            // Tooltip portal safety: data-tooltip-hex present, no data-no-flip on matrix cells
            ->assertSee('data-tooltip-hex="#74520A"', false)
            ->assertSee('data-tooltip-hex="#8A1A14"', false)
            ->assertDontSee('data-no-flip', false);

        // Filtering by 'discovered' shows graceful empty state
        $component->call('setSynergyFilter', 'discovered')
            ->assertSee('Aucune synergie ne correspond à ce filtre');
    }

    public function test_dynamic_discovery_handles_harmonic_unstable_double_pending_reveal_recycling_and_user_isolation(): void
    {
        $playerA = User::factory()->create();
        $playerB = User::factory()->create();

        // 1. Harmonic synergy (demon_fire), already RECYCLED -> must still count!
        $this->createHero($playerA, [
            'race_id' => 'demon',
            'weapon_id' => 'bow',
            'power_id' => 'fire',
            'pending_reveal' => false,
            'recycled_at' => now(),
        ]);

        // 2. Double synergy on 1 active hero: grimoire_elemental (harmonic) + demon_ice (unstable)
        $this->createHero($playerA, [
            'race_id' => 'demon',
            'weapon_id' => 'grimoire',
            'power_id' => 'ice',
            'pending_reveal' => false,
            'recycled_at' => null,
        ]);

        // 3. Anti-spoiler: pending_reveal = true (elf_bow) -> must NOT be discovered yet!
        $this->createHero($playerA, [
            'race_id' => 'elf',
            'weapon_id' => 'bow',
            'power_id' => 'poison',
            'pending_reveal' => true,
            'recycled_at' => null,
        ]);

        // 4. Another player's synergy (human_sword) -> isolated from playerA
        $this->createHero($playerB, [
            'race_id' => 'human',
            'weapon_id' => 'sword',
            'power_id' => 'fire',
            'pending_reveal' => false,
        ]);

        $summaryA = app(CodexDiscoveryService::class)->summaryForUser($playerA->id);
        $this->assertSame(3, $summaryA['discovered_count']);
        $this->assertSame(2, $summaryA['harmonic_discovered']);
        $this->assertSame(1, $summaryA['unstable_discovered']);
        $this->assertArrayHasKey('demon_fire', $summaryA['synergy_ids']);
        $this->assertArrayHasKey('grimoire_elemental', $summaryA['synergy_ids']);
        $this->assertArrayHasKey('demon_ice', $summaryA['synergy_ids']);
        $this->assertArrayNotHasKey('elf_bow', $summaryA['synergy_ids']);
        $this->assertArrayNotHasKey('human_sword', $summaryA['synergy_ids']);

        $summaryB = app(CodexDiscoveryService::class)->summaryForUser($playerB->id);
        $this->assertSame(1, $summaryB['discovered_count']);
        $this->assertArrayHasKey('human_sword', $summaryB['synergy_ids']);
        $this->assertArrayNotHasKey('demon_fire', $summaryB['synergy_ids']);

        Livewire::actingAs($playerA)
            ->test(Codex::class)
            ->assertSee('3 / 16')
            ->assertSee('2/12 harmonieuses · 1/4 instables')
            ->call('setTab', 'synergies')
            ->assertSee('Affinité Démoniaque')
            ->assertSee('Incantation Arcanique')
            ->assertSee('Combustion Glacée')
            ->assertDontSee('Archer Naturel')
            ->assertDontSee('Maître d\'Armes')
            ->call('setSynergyAxis', 'weapon_power')
            ->assertSet('synergyAxis', 'weapon_power')
            ->call('selectSynergy', 'grimoire_elemental')
            ->assertSet('selectedSynergyId', 'grimoire_elemental')
            ->assertSee("Fermer l'aperçu", false)
            ->call('jumpToSynergy', 'demon_ice')
            ->assertSet('synergyAxis', 'race_power')
            ->assertSet('selectedSynergyId', 'demon_ice');
    }

    public function test_public_player_profile_synergy_count_aligns_with_codex_after_recycling(): void
    {
        $viewer = User::factory()->create();
        $player = User::factory()->create(['name' => 'Archiviste']);

        // Active synergy (demon_fire)
        $this->createHero($player, [
            'race_id' => 'demon',
            'weapon_id' => 'bow',
            'power_id' => 'fire',
            'pending_reveal' => false,
            'recycled_at' => null,
        ]);

        // Recycled synergy (golem_hammer) -> must still count on both Codex & PublicPlayerProfile
        $this->createHero($player, [
            'race_id' => 'golem',
            'weapon_id' => 'hammer',
            'power_id' => 'poison',
            'pending_reveal' => false,
            'recycled_at' => now(),
        ]);

        // Pending reveal synergy (elf_bow) -> excluded on both
        $this->createHero($player, [
            'race_id' => 'elf',
            'weapon_id' => 'bow',
            'power_id' => 'fire',
            'pending_reveal' => true,
            'recycled_at' => null,
        ]);

        Livewire::actingAs($player)
            ->test(Codex::class)
            ->assertSee('2 / 16');

        Livewire::actingAs($viewer)
            ->test(PublicPlayerProfile::class, ['user' => $player])
            ->assertSee('2 / 16');
    }

    public function test_jury_preview_is_restricted_to_admins_without_altering_database(): void
    {
        $regularUser = User::factory()->create(['is_admin' => false]);
        $adminUser = User::factory()->create(['is_admin' => true]);

        // Non-admin cannot toggle via action and never sees the button
        Livewire::actingAs($regularUser)
            ->test(Codex::class)
            ->assertDontSee('Aperçu Jury')
            ->call('toggleJuryPreview')
            ->assertSet('juryPreview', false)
            ->call('setTab', 'synergies')
            ->assertDontSee('Affinité Démoniaque');

        // Admin can toggle preview on & off without modifying the database
        Livewire::actingAs($adminUser)
            ->test(Codex::class)
            ->assertSee('Aperçu Jury : Tout révéler')
            ->assertSee('0 / 16')
            ->call('toggleJuryPreview')
            ->assertSet('juryPreview', true)
            ->assertSee('16 / 16')
            ->assertSee('Aperçu Jury actif')
            ->call('setTab', 'synergies')
            ->assertSee('Affinité Démoniaque')
            ->assertSee('Singularité Vivante')
            ->call('toggleJuryPreview')
            ->assertSet('juryPreview', false)
            ->assertSee('0 / 16')
            ->assertDontSee('Affinité Démoniaque');

        $this->assertSame(0, Character::where('user_id', $adminUser->id)->count());
    }

    public function test_locked_jury_preview_property_cannot_be_mutated_from_client(): void
    {
        $regularUser = User::factory()->create(['is_admin' => false]);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($regularUser)
            ->test(Codex::class)
            ->set('juryPreview', true);
    }

    public function test_codex_discovery_executes_single_distinct_sql_query_even_with_many_characters(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 35; $i++) {
            $this->createHero($user, [
                'race_id' => $i % 2 === 0 ? 'demon' : 'elf',
                'weapon_id' => $i % 3 === 0 ? 'bow' : 'sword',
                'power_id' => $i % 5 === 0 ? 'fire' : 'ice',
                'pending_reveal' => false,
                'recycled_at' => $i % 4 === 0 ? now() : null,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $summary = app(CodexDiscoveryService::class)->summaryForUser($user->id);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $characterQueries = array_values(array_filter(
            $queries,
            static fn (array $q): bool => str_contains(strtolower((string) $q['query']), 'characters')
        ));

        $this->assertCount(1, $characterQueries);
        $this->assertStringContainsString('distinct', strtolower((string) $characterQueries[0]['query']));
        $this->assertGreaterThanOrEqual(2, $summary['discovered_count']);
    }

    public function test_direct_livewire_property_mutations_are_sanitized_and_matrix_axis_metadata_is_rendered(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Codex::class)
            ->set('tab', 'bogus_client_tab')
            ->assertSet('tab', 'races')
            ->assertSee("Les 8 Lignées d'Invocation", false)
            ->call('setTab', 'synergies')
            ->set('synergyAxis', 'invalid_axis')
            ->assertSet('synergyAxis', 'race_power')
            ->assertSee('8 accords dont 4 instables')
            ->assertSee('data-tooltip-hex="#74520A"', false)
            ->assertSee('data-tooltip-hex="#8A1A14"', false)
            ->set('synergyFilter', 'invalid_filter')
            ->assertSet('synergyFilter', 'all')
            ->set('selectedSynergyId', 'nonexistent_synergy')
            ->assertSet('selectedSynergyId', null)
            ->call('setSynergyAxis', 'weapon_power')
            ->assertSet('synergyAxis', 'weapon_power')
            ->assertSee('5 accords · 8 cases actives')
            ->call('setSynergyAxis', 'race_weapon')
            ->assertSet('synergyAxis', 'race_weapon')
            ->assertSee('3 accords martiaux');
    }
}
