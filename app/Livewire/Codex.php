<?php

namespace App\Livewire;

use App\Services\CodexService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * T5.4 : le Codex, encyclopédie des races, armes, pouvoirs et synergies, avec ce que le joueur a déjà découvert.
 */
class Codex extends Component
{
    public const TABS = [
        'races' => 'Races',
        'weapons' => 'Armes',
        'powers' => 'Pouvoirs',
        'synergies' => 'Synergies & instabilités',
    ];

    // Onglet ouvert, gardé dans l'URL pour pouvoir partager le lien d'un onglet
    #[Url]
    public string $tab = 'races';

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    /** Onglet réellement affiché (un ?tab= inconnu dans l'URL retombe sur les races). */
    #[Computed]
    public function activeTab(): string
    {
        return array_key_exists($this->tab, self::TABS) ? $this->tab : 'races';
    }

    #[Computed]
    public function catalog(): array
    {
        return app(CodexService::class)->catalog(auth()->user());
    }

    /** Fiches de l'onglet races, armes ou pouvoirs. */
    #[Computed]
    public function entries(): array
    {
        return $this->activeTab === 'synergies' ? [] : $this->catalog[$this->activeTab];
    }

    public function render(): View
    {
        return view('livewire.codex', ['tabs' => self::TABS]);
    }
}
