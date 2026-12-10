<?php

namespace Tests\Feature;

use App\Livewire\Codex;
use App\Models\User;
use App\Services\CharacterGeneratorService;
use App\Services\CodexService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * T5.4 : le Codex liste races, armes, pouvoirs et synergies, et marque ce que le joueur a déjà découvert.
 */
class CodexTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_requires_authentication(): void
    {
        $this->get('/codex')->assertRedirect('/login');
    }

    public function test_page_is_reachable_from_the_main_navigation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/codex')
            ->assertOk()
            ->assertSee('Le Codex des Sceaux')
            ->assertSee(route('codex'))
            ->assertSeeInOrder(['Races', 'Armes', 'Pouvoirs', 'Synergies &amp; instabilités'], false);
    }

    public function test_each_tab_lists_its_eight_entries(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Codex::class)
            ->assertSee(['Humain', 'Elfe', 'Démon', 'Robot', 'Mutant', 'Golem', 'Vampire', 'Alien'])
            ->call('setTab', 'weapons')
            ->assertSee(['Épée', 'Arc', 'Marteau', 'Lance', 'Dague', 'Bâton', 'Pistolet', 'Grimoire'])
            ->call('setTab', 'powers')
            ->assertSee(['Feu', 'Poison', 'Glace', 'Foudre', 'Régénération', 'Gravité', 'Téléportation', 'Invisibilité'])
            ->call('setTab', 'synergies')
            ->assertSee(['Alliances harmonieuses', 'Instabilités', 'Affinité Démoniaque', 'Singularité Vivante']);
    }

    public function test_entries_show_the_cropped_artwork_of_each_race_weapon_and_power(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Codex::class)
            ->assertSee('images/codex/plates/races/vampire.webp')
            ->call('setTab', 'weapons')
            ->assertSee('images/codex/plates/weapons/grimoire.webp')
            ->call('setTab', 'powers')
            ->assertSee('images/codex/plates/powers/teleportation.webp');
    }

    public function test_an_unknown_tab_in_the_url_falls_back_to_races(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::withQueryParams(['tab' => 'inexistant'])
            ->test(Codex::class)
            ->assertSee('Humain')
            ->assertDontSee('Alliances harmonieuses');
    }

    public function test_discoveries_come_from_the_players_own_cards_including_recycled_ones(): void
    {
        $player = User::factory()->create();
        $rival = User::factory()->create();
        $generator = app(CharacterGeneratorService::class);

        // Démon + Épée + Feu : race, arme, pouvoir et la synergie « Affinité Démoniaque », puis la carte est recyclée
        $generator->generateCustom($player, 'demon', 'sword', 'fire')->update(['recycled_at' => now()]);
        $generator->generateCustom($player, 'demon', 'bow', 'poison');
        // Les cartes d'un autre joueur ne comptent pas
        $generator->generateCustom($rival, 'golem', 'hammer', 'gravity');

        $catalog = app(CodexService::class)->catalog($player);

        $this->assertSame(2, collect($catalog['races'])->firstWhere('id', 'demon')['count']);
        $this->assertSame(0, collect($catalog['races'])->firstWhere('id', 'golem')['count']);
        $this->assertSame(1, collect($catalog['weapons'])->firstWhere('id', 'sword')['count']);

        $synergies = collect([...$catalog['synergies']['harmonious'], ...$catalog['synergies']['unstable']])->keyBy('id');
        $this->assertTrue($synergies['demon_fire']['is_found']);
        $this->assertFalse($synergies['golem_hammer']['is_found']);

        $progress = collect($catalog['progress'])->keyBy('label');
        $this->assertSame(['label' => 'Races rencontrées', 'found' => 1, 'total' => 8], $progress['Races rencontrées']);
        $this->assertSame(['label' => 'Synergies découvertes', 'found' => 1, 'total' => 16], $progress['Synergies découvertes']);
    }

    public function test_synergies_are_split_between_twelve_harmonious_and_four_unstable(): void
    {
        $catalog = app(CodexService::class)->catalog(User::factory()->create());

        $this->assertCount(12, $catalog['synergies']['harmonious']);
        $this->assertCount(4, $catalog['synergies']['unstable']);
        $this->assertTrue(collect($catalog['synergies']['unstable'])->every('is_unstable'));
    }

    public function test_codex_static_cache_is_isolated_per_origin_host_and_keeps_user_discoveries_separate(): void
    {
        Cache::flush();

        $playerA = User::factory()->create();
        $playerB = User::factory()->create();
        app(CharacterGeneratorService::class)->generateCustom($playerA, 'vampire', 'grimoire', 'teleportation');

        $service = app(CodexService::class);

        try {
            URL::forceRootUrl('http://localhost:8000');
            URL::forceScheme('http');
            $localCatalog = $service->catalog($playerA);

            URL::forceRootUrl('https://demo.trycloudflare.com');
            URL::forceScheme('https');
            $tunnelCatalog = $service->catalog($playerB);
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }

        $localVampire = collect($localCatalog['races'])->firstWhere('id', 'vampire');
        $tunnelVampire = collect($tunnelCatalog['races'])->firstWhere('id', 'vampire');

        $this->assertStringStartsWith('http://localhost:8000/', (string) $localVampire['plate']);
        $this->assertStringStartsWith('https://demo.trycloudflare.com/', (string) $tunnelVampire['plate']);
        $this->assertSame(1, $localVampire['count']);
        $this->assertSame(0, $tunnelVampire['count']);
    }
}
