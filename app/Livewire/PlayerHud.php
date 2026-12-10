<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Data\GameConfig;
use App\Services\EnergyManagerService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PlayerHud extends Component
{
    #[Locked]
    public int $coins = 250;

    #[Locked]
    public int $elo = 1000;

    #[Locked]
    public int $spinCharges = 3;

    #[Locked]
    public int $maxSpinCharges = 10;

    #[Locked]
    public int $arenaTickets = 7;

    #[Locked]
    public int $maxTickets = 7;

    #[Locked]
    public bool $isAdmin = false;

    #[Locked]
    public string $leagueIcon = 'medal';

    #[Locked]
    public string $leagueLabel = 'Argent';

    public function mount(): void
    {
        $this->syncFromUser(refreshUser: false);
    }

    #[On('stats-updated')]
    public function refreshStats($coins = null, $spinCharges = null, $elo = null, $arenaTickets = null): void
    {
        $this->syncFromUser(
            refreshUser: true,
            coins: $coins,
            spinCharges: $spinCharges,
            elo: $elo,
            arenaTickets: $arenaTickets,
        );
    }

    private function syncFromUser(
        bool $refreshUser,
        $coins = null,
        $spinCharges = null,
        $elo = null,
        $arenaTickets = null,
    ): void {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        if ($refreshUser) {
            $user->refresh();
        }

        if (! $user->isAdmin()) {
            $energy = app(EnergyManagerService::class);
            $energy->regenSpins($user);
            $energy->regenArenaTickets($user);
        }

        $league = $user->getLeague();

        $this->isAdmin = $user->isAdmin();
        $this->coins = $coins !== null ? (int) $coins : (int) $user->coins;
        $this->elo = $elo !== null ? (int) $elo : (int) $user->elo;
        $this->spinCharges = $spinCharges !== null ? (int) $spinCharges : (int) $user->spin_charges;
        $this->arenaTickets = $arenaTickets !== null ? (int) $arenaTickets : (int) $user->arena_tickets;
        $this->maxSpinCharges = (int) GameConfig::spinEnergy()['max'];
        $this->maxTickets = (int) GameConfig::arenaEnergy()['max'];
        $this->leagueIcon = $league->icon();
        $this->leagueLabel = $league->label();
    }

    public function render()
    {
        return view('livewire.player-hud');
    }
}
