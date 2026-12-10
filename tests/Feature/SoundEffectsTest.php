<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T5.2 : effets sonores. Le son lui-même se vérifie à l'oreille ; on contrôle ici ce que le serveur fournit.
 */
class SoundEffectsTest extends TestCase
{
    use RefreshDatabase;

    /** Sons appelés par resources/js/audio-manager.js (Kenney en OGG, combat synthétisé en WAV). */
    private const SOUND_FILES = [
        'wheel-tick.ogg', 'ring-lock.ogg',
        'reveal-common.ogg', 'reveal-rare.ogg', 'reveal-epic.ogg', 'reveal-legendary.ogg',
        'sword-hit-1.wav', 'sword-hit-2.wav', 'sword-hit-3.wav', 'sword-crit.wav', 'dodge.wav', 'ko.wav',
        'coin-drop-1.ogg', 'coin-drop-2.ogg', 'ui-toggle.ogg',
    ];

    public function test_navigation_offers_a_sound_toggle_and_the_sound_folder(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('x-data="sfxToggle"', false)
            ->assertSee('Activer les effets sonores')
            ->assertSee('<meta name="sfx-base" content="'.asset('audio/sfx').'">', false);
    }

    public function test_every_sound_file_exists_and_stays_light(): void
    {
        foreach (self::SOUND_FILES as $sound) {
            $path = public_path("audio/sfx/{$sound}");

            $this->assertFileExists($path, "Son manquant : {$sound}");
            $this->assertLessThan(50 * 1024, filesize($path), "{$sound} dépasse 50 Ko");
        }
    }
}
