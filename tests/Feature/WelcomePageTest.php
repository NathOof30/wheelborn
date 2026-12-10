<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\GameConfig;
use App\Data\PowerData;
use App\Data\SynergyData;
use App\Enums\League;
use App\Enums\Rarity;
use App\Models\User;
use App\Services\CharacterGeneratorService;
use App\View\Presenters\WelcomePagePresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unified_hybrid_crest_favicon_and_fonts_across_welcome_login_and_dashboard(): void
    {
        $user = User::factory()->create();

        $faviconSvgPath = public_path('favicon.svg');
        $faviconIcoPath = public_path('favicon.ico');

        $this->assertFileExists($faviconSvgPath);
        $this->assertFileExists($faviconIcoPath);
        $this->assertGreaterThan(0, filesize($faviconIcoPath));
        $this->assertSame("\x00\x00\x01\x00", substr((string) file_get_contents($faviconIcoPath), 0, 4));
        $this->assertStringContainsString('#8A1A14', (string) file_get_contents($faviconSvgPath));

        $expectedFonts = 'Cinzel:wght@600;700;800&family=Crimson+Pro:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=UnifrakturCook:wght@700';

        $pages = [
            $this->get('/')->assertOk()->getContent(),
            $this->get('/login')->assertOk()->getContent(),
            $this->actingAs($user)->get('/dashboard')->assertOk()->getContent(),
        ];

        foreach ($pages as $html) {
            $content = (string) $html;
            $this->assertStringContainsString('codex-brand-wheel', $content);
            $this->assertStringContainsString('#8A1A14', $content);
            $this->assertStringContainsString('M18 1.2 L20.4 6.2 L15.6 6.2 Z', $content);
            $this->assertStringContainsString('favicon.svg', $content);
            $this->assertStringContainsString('favicon.ico', $content);
            $this->assertStringContainsString($expectedFonts, $content);
        }
    }

    public function test_all_four_showcase_cards_satisfy_game_math_and_t05_floors(): void
    {
        $presenter = app(WelcomePagePresenter::class);
        $generator = app(CharacterGeneratorService::class);

        $data = $presenter->present();
        $cards = array_merge([$data['heroCard']], $data['galleryCards']);

        $this->assertCount(4, $cards);

        $bounds = GameConfig::statBounds();
        $floors = GameConfig::rarityStatFloors();

        foreach ($cards as $card) {
            $power = PowerData::find((string) $card['power_id']);
            $this->assertNotNull($power, "Pouvoir introuvable pour {$card['name']}");

            if (! empty($card['is_lucky_spin'])) {
                $this->assertNotSame(
                    'common',
                    $power['tier'],
                    "{$card['name']} a is_lucky_spin=true avec un pouvoir commun ({$card['power_id']})."
                );
            }

            $stats = [
                'hp' => (int) $card['hp'],
                'strength' => (int) $card['strength'],
                'speed' => (int) $card['speed'],
                'defense' => (int) $card['defense'],
            ];

            foreach ($stats as $statKey => $value) {
                $this->assertGreaterThanOrEqual($bounds[$statKey]['min'], $value, "{$card['name']} {$statKey} sous le min");
                $this->assertLessThanOrEqual($bounds[$statKey]['max'], $value, "{$card['name']} {$statKey} au-dessus du max");
            }

            $rarityKey = (string) $card['rarity'];
            $floor = $floors[$rarityKey];
            if ($floor['all_min'] > 0) {
                foreach ($stats as $statKey => $value) {
                    $this->assertGreaterThanOrEqual(
                        $floor['all_min'],
                        $value,
                        "{$card['name']} ({$rarityKey}) viole le plancher all_min sur {$statKey}"
                    );
                }
            }

            if ($floor['top_count'] > 0 && $floor['top_min'] > 0) {
                $highStats = array_filter($stats, static fn (int $v): bool => $v >= $floor['top_min']);
                $this->assertGreaterThanOrEqual(
                    $floor['top_count'],
                    count($highStats),
                    "{$card['name']} ({$rarityKey}) n'a pas assez de stats >= {$floor['top_min']}"
                );
            }

            $synergies = SynergyData::detect(
                (string) $card['race_id'],
                (string) $card['weapon_id'],
                (string) $card['power_id'],
            );
            $isUnstable = collect($synergies)->contains('is_unstable', true);

            $expectedPowerScore = $generator->calculatePowerScore($stats, $synergies, $isUnstable);
            $this->assertSame($expectedPowerScore, (int) $card['power_score'], "power_score inexact pour {$card['name']}");

            $rarityEnum = Rarity::from($rarityKey);
            $expectedRecycle = max(
                35,
                (int) round((($expectedPowerScore * 1.2) + (count($synergies) * 25)) * $rarityEnum->recycleMultiplier())
            );
            $this->assertSame($expectedRecycle, (int) $card['recycle_value'], "recycle_value inexact pour {$card['name']}");
        }
    }

    public function test_welcome_route_executes_zero_sql_queries(): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $this->get('/')->assertOk();
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
        }

        $this->assertCount(0, $queries, 'GET / ne doit exécuter aucune requête SQL.');
    }

    public function test_welcome_page_renders_all_seven_sections_and_valid_volvelle_json_payload(): void
    {
        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('Créez votre')
            ->assertSee('un pouvoir arcanique')
            ->assertDontSee('un pouvoir élémentaire')
            ->assertSee('Vaelor Cendre-Givre')
            ->assertSee('Valérian Brise-Fer')
            ->assertSee('Sylvaëlle Foudre-Arc')
            ->assertSee('Kaelgor le Tellurique')
            ->assertSee('250 pièces')
            ->assertSee('512')
            ->assertSee('16')
            ->assertSee('10/10')
            ->assertSee('5 Ligues')
            ->assertSee('Tournez la Volvelle')
            ->assertSee('duel-workbench')
            ->assertSee('Départ · 1000 Élo')
            ->assertSee('compendium-recipe')
            ->assertSee('Invoquer')
            ->assertSee('Collectionner')
            ->assertSee('Combattre')
            ->assertSee('Forger')
            ->assertSee('Scellez votre Serment')
            ->assertSee('Forger mon destin')
            ->assertSee('codex-colophon')
            ->assertSee('codex-tooltip-portal')
            ->assertDontSee('codex-footer')
            ->assertDontSee('Laravel 11');

        $html = (string) $response->getContent();

        $this->assertStringContainsString('loading="eager"', $html);
        $this->assertStringContainsString('fetchpriority="high"', $html);
        $this->assertStringContainsString('<section class="welcome-ribbon" aria-label="Chiffres clés du Codex">', $html);
        $this->assertSame(5, substr_count($html, 'data-welcome-reveal'));
        $this->assertStringContainsString('<span class="welcome-dropcap">O</span>uvrez', $html);
        $this->assertSame(4, substr_count($html, '<span class="spine-band"></span>'));

        foreach (League::cases() as $league) {
            $this->assertStringContainsString($league->label(), $html);
        }

        $this->assertSame(
            1,
            preg_match('/<script type="application\/json" id="welcome-volvelle-data">(.*?)<\/script>/s', $html, $matches),
            'Payload JSON welcome-volvelle-data introuvable.'
        );

        $payload = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(8, $payload['wheels']['race']['segments']);
        $this->assertCount(8, $payload['wheels']['weapon']['segments']);
        $this->assertCount(8, $payload['wheels']['power']['segments']);
        $this->assertCount(16, $payload['synergies']);
        $this->assertCount(8, $payload['assets']['races']);
        $this->assertCount(8, $payload['assets']['weapons']);
        $this->assertCount(8, $payload['assets']['auras']);
    }

    public function test_authenticated_user_sees_open_game_cta_instead_of_register_cta(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Ouvrir le Jeu')
            ->assertSee('Vaelor Cendre-Givre')
            ->assertSee('Valérian Brise-Fer')
            ->assertSee('welcome-volvelle-data')
            ->assertDontSee('Forger mon destin');
    }

    public function test_welcome_presenter_cache_is_isolated_per_origin_host(): void
    {
        Cache::flush();
        $presenter = app(WelcomePagePresenter::class);

        try {
            URL::forceRootUrl('http://localhost:8000');
            URL::forceScheme('http');
            $localData = $presenter->present();

            URL::forceRootUrl('https://demo.trycloudflare.com');
            URL::forceScheme('https');
            $tunnelData = $presenter->present();
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }

        $this->assertStringStartsWith('http://localhost:8000/', (string) $localData['heroCard']['layers']['race']);
        $this->assertStringStartsWith('https://demo.trycloudflare.com/', (string) $tunnelData['heroCard']['layers']['race']);
        $this->assertNotSame($localData['heroCard']['layers']['race'], $tunnelData['heroCard']['layers']['race']);
    }
}
