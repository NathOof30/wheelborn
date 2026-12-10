<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Data\GameConfig;
use App\Models\Character;
use App\Models\User;
use App\Services\ArenaService;
use App\Services\BattleHistoryService;
use App\Services\EnergyManagerService;
use App\View\Presenters\FolioCardPresenter;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class BattleArena extends Component
{
    use WithoutUrlPagination, WithPagination;

    #[Locked]
    public int $modalPerPage = 12;

    public ?string $fighterId = null;

    public ?string $error = null;

    // Verrouillés : le client ne doit pas pouvoir affaiblir l'adversaire ou falsifier le résultat
    #[Locked]
    public ?array $opponent = null;

    // Combattant du joueur dans le combat revu depuis l'historique (null hors replay)
    #[Locked]
    public ?array $replayFighter = null;

    #[Locked]
    public ?array $result = null;

    #[Locked]
    public int $arenaTickets = 0;

    #[Locked]
    public int $maxTickets = 0;

    #[Locked]
    public int $nextTicketSeconds = 0;

    #[Locked]
    public bool $isAdmin = false;

    public bool $showFighterModal = false;

    public string $search = '';

    public string $rarityFilter = '';

    public string $sortBy = 'power_desc';

    public bool $showOpponentModal = false;

    #[Locked]
    public ?array $inspectedRival = null;

    public function mount(): void
    {
        $this->refreshTickets();
        $initialFighterId = app(ArenaService::class)
            ->availableFightersQuery(auth()->user())
            ->orderByDesc('is_active_fighter')
            ->orderByDesc('power_score')
            ->value('id');

        $this->fighterId = $initialFighterId !== null ? (string) $initialFighterId : null;

        if ($this->fighterId) {
            // Anti-triche F5 : restaurer l'adversaire en cours depuis la session s'il existe
            $savedOpponent = session('arena_current_opponent');
            if ($savedOpponent && ! empty($savedOpponent['name'])) {
                $this->opponent = $savedOpponent;
            } else {
                $this->newOpponent();
            }
        }
    }

    #[Computed]
    public function hasFighters(): bool
    {
        return $this->fighter !== null
            || app(ArenaService::class)->availableFightersQuery(auth()->user())->exists();
    }

    #[Computed]
    public function modalFighters(): LengthAwarePaginator
    {
        $query = app(ArenaService::class)->availableFightersQuery(auth()->user());

        $term = trim($this->search);
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('race_id', 'like', $like)
                    ->orWhere('weapon_id', 'like', $like)
                    ->orWhere('power_id', 'like', $like);
            });
        }

        if ($this->rarityFilter !== '') {
            $query->where('rarity', $this->rarityFilter);
        }

        match ($this->sortBy) {
            'power_asc' => $query->orderBy('power_score', 'asc')->orderBy('id', 'asc'),
            'wins_desc' => $query->orderByDesc('wins')->orderByDesc('power_score')->orderBy('id', 'asc'),
            'date_desc' => $query->orderByDesc('created_at')->orderBy('id', 'asc'),
            default => $query->orderByDesc('power_score')->orderBy('id', 'asc'),
        };

        return $query->paginate($this->modalPerPage, ['*'], 'fighterPage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage('fighterPage');
    }

    public function updatedRarityFilter(): void
    {
        $this->resetPage('fighterPage');
    }

    public function updatedSortBy(): void
    {
        $this->resetPage('fighterPage');
    }

    public function openFighterModal(): void
    {
        $this->resetPage('fighterPage');
        $this->showFighterModal = true;
    }

    public function closeFighterModal(): void
    {
        $this->showFighterModal = false;
    }

    public function resetModalFilters(): void
    {
        $this->search = '';
        $this->rarityFilter = '';
        $this->sortBy = 'power_desc';
        $this->resetPage('fighterPage');
    }

    /**
     * Ouvre la modale d'inspection rapide du rival (vrai joueur ou bot).
     */
    public function inspectOpponent(): void
    {
        if (! $this->opponent) {
            return;
        }

        $presenter = app(FolioCardPresenter::class);

        if (($this->opponent['kind'] ?? '') === 'player') {
            $user = User::where('name', $this->opponent['owner'] ?? '')->first();
            if ($user) {
                $progress = $user->currentLevelProgress();
                $league = $user->getLeague();
                $stats = $user->battleStats();
                $battles = $stats['total'];
                $wins = $stats['wins'];
                $winrate = $stats['winrate'];
                $favorites = $user->favoriteCharacters()
                    ->where('pending_reveal', false)
                    ->get()
                    ->map(fn (Character $c): array => $presenter->present($c))
                    ->all();

                $this->inspectedRival = [
                    'kind' => 'player',
                    'name' => $user->name,
                    'elo' => $user->elo,
                    'league' => [
                        'name' => $league->label(),
                        'icon' => $league->icon(),
                        'color' => $league->color(),
                        'ink_color' => FolioCardPresenter::leagueInkColor($league->value),
                    ],
                    'level' => $progress['level'],
                    'title' => $progress['title'],
                    'battles' => $battles,
                    'wins' => $wins,
                    'winrate' => $winrate,
                    'favorites' => $favorites,
                    'profile_url' => route('player.profile', $user->name),
                ];
            } else {
                $this->inspectedRival = [
                    'kind' => 'player',
                    'name' => $this->opponent['owner'] ?? 'Inconnu',
                    'elo' => $this->opponent['elo'] ?? 1000,
                    'favorites' => [],
                ];
            }
        } else {
            $this->inspectedRival = [
                'kind' => 'ghost',
                'name' => $this->opponent['name'] ?? 'Fantôme Céleste',
                'elo' => $this->opponent['elo'] ?? 1000,
                'power_score' => $this->opponent['power_score'] ?? 50,
                'race_id' => $this->opponent['race_id'] ?? null,
                'weapon_id' => $this->opponent['weapon_id'] ?? null,
                'power_id' => $this->opponent['power_id'] ?? null,
                'card' => $presenter->present($this->opponent),
            ];
        }

        $this->showOpponentModal = true;
    }

    public function closeOpponentModal(): void
    {
        $this->showOpponentModal = false;
        $this->inspectedRival = null;
    }

    #[Computed]
    public function fighter(): ?Character
    {
        if (! $this->fighterId) {
            return null;
        }

        return app(ArenaService::class)
            ->availableFightersQuery(auth()->user())
            ->whereKey($this->fighterId)
            ->first();
    }

    #[Computed]
    public function cards(): array
    {
        $arena = app(ArenaService::class);

        return array_filter([
            'challenger' => match (true) {
                $this->replayFighter !== null => ['label' => 'Ton combattant (replay)'] + $arena->describeFighter($this->replayFighter),
                $this->fighter !== null => ['label' => 'Ton combattant'] + $arena->describeFighter($this->fighter),
                default => null,
            },
            'opponent' => $this->opponent ? ['label' => $this->opponentLabel()] + $arena->describeFighter($this->opponent) : null,
        ]);
    }

    /** Étiquette de la carte adverse : vrai joueur ou Fantôme d'Arène. */
    private function opponentLabel(): string
    {
        return $this->opponent['kind'] === 'player'
            ? "Joueur : {$this->opponent['owner']}"
            : "Bot d'arène · Fantôme";
    }

    #[Computed]
    public function comparison(): ?array
    {
        $challenger = $this->cards['challenger'] ?? null;
        $opponent = $this->cards['opponent'] ?? null;

        if (! $challenger || ! $opponent) {
            return null;
        }

        $stats = [
            'hp' => [
                'label' => 'Points de Vie',
                'short' => 'PV',
                'icon' => 'heart',
                'c_val' => (int) $challenger['hp'],
                'o_val' => (int) $opponent['hp'],
            ],
            'strength' => [
                'label' => 'Force d\'Attaque',
                'short' => 'Force',
                'icon' => 'swords',
                'c_val' => (int) $challenger['strength'],
                'o_val' => (int) $opponent['strength'],
            ],
            'speed' => [
                'label' => 'Vitesse & Initiative',
                'short' => 'Vitesse',
                'icon' => 'bolt',
                'c_val' => (int) $challenger['speed'],
                'o_val' => (int) $opponent['speed'],
            ],
            'defense' => [
                'label' => 'Défense & Armure',
                'short' => 'Défense',
                'icon' => 'shield',
                'c_val' => (int) $challenger['defense'],
                'o_val' => (int) $opponent['defense'],
            ],
        ];

        foreach ($stats as $key => &$stat) {
            $sum = $stat['c_val'] + $stat['o_val'];
            $stat['ratio_c'] = $sum > 0 ? (int) round(($stat['c_val'] / $sum) * 100) : 50;
            $stat['ratio_o'] = 100 - $stat['ratio_c'];
            $stat['diff'] = $stat['c_val'] - $stat['o_val'];
        }
        unset($stat);

        $powerDiff = (int) $challenger['power_score'] - (int) $opponent['power_score'];
        $speedDiff = (int) $challenger['speed'] - (int) $opponent['speed'];

        $initiative = match (true) {
            $speedDiff > 0 => [
                'label' => 'Tu frappes en 1er',
                'badge' => 'codex-init-badge codex-init-badge--player',
                'icon' => 'bolt',
            ],
            $speedDiff < 0 => [
                'label' => 'L\'adversaire frappe en 1er',
                'badge' => 'codex-init-badge codex-init-badge--opponent',
                'icon' => 'warning',
            ],
            default => [
                'label' => 'Égalité (Tirage 50/50)',
                'badge' => 'codex-init-badge codex-init-badge--draw',
                'icon' => 'coin',
            ],
        };

        return [
            'stats' => $stats,
            'power_diff' => $powerDiff,
            'initiative' => $initiative,
            'challenger' => $challenger,
            'opponent' => $opponent,
        ];
    }

    /** Temps avant le prochain ticket, au format "mm:ss". */
    #[Computed]
    public function nextTicketIn(): string
    {
        return gmdate('i:s', $this->nextTicketSeconds);
    }

    /** Recharge les tickets (rattrapage hors-ligne compris) et met à jour le compteur affiché. */
    public function refreshTickets(): void
    {
        $user = auth()->user();
        $energy = app(EnergyManagerService::class);

        $energy->regenArenaTickets($user);

        $this->isAdmin = $user->isAdmin();
        $this->arenaTickets = $user->arena_tickets;
        $this->maxTickets = GameConfig::arenaEnergy()['max'];
        $this->nextTicketSeconds = $energy->getNextArenaRegenSeconds($user);
    }

    /** Coût en or du changement d'adversaire (1er gratuit après un combat, puis 10 pièces). */
    #[Computed]
    public function rerollCost(): int
    {
        $user = auth()->user();

        return ($user && $user->has_free_arena_reroll) ? 0 : (GameConfig::matchmaking()['reroll_cost'] ?? 10);
    }

    public function selectFighter(string $characterId): void
    {
        $exists = app(ArenaService::class)
            ->availableFightersQuery(auth()->user())
            ->whereKey($characterId)
            ->exists();

        if (! $exists) {
            return;
        }

        $this->fighterId = $characterId;
        $this->showFighterModal = false;
        unset($this->fighter, $this->hasFighters, $this->cards, $this->comparison);

        // L'adversaire dépend de la puissance de la carte choisie : on en cherche un nouveau
        session()->forget('arena_current_opponent');
        $this->newOpponent();
    }

    public function newOpponent(): void
    {
        if (! $this->fighter) {
            return;
        }

        $currentId = $this->opponent['id'] ?? null;
        $this->opponent = app(ArenaService::class)->findOpponent(auth()->user(), $this->fighter, $currentId);
        session(['arena_current_opponent' => $this->opponent]);
        $this->resetBattle();
    }

    public function rerollOpponent(): void
    {
        if ($this->result !== null || ! $this->fighter) {
            return;
        }

        $user = auth()->user();
        $defaultCost = (int) (GameConfig::matchmaking()['reroll_cost'] ?? 10);

        $debit = DB::transaction(function () use ($user, $defaultCost): array {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->has_free_arena_reroll) {
                $lockedUser->update(['has_free_arena_reroll' => false]);

                return ['ok' => true, 'user' => $lockedUser];
            }

            if ($lockedUser->coins < $defaultCost) {
                return ['ok' => false, 'cost' => $defaultCost, 'user' => $lockedUser];
            }

            $lockedUser->decrement('coins', $defaultCost);
            $lockedUser->refresh();

            return ['ok' => true, 'user' => $lockedUser];
        });

        $user->refresh();

        if (! $debit['ok']) {
            $this->error = "Pas assez de pièces ({$debit['cost']} requises) pour chercher un autre adversaire.";

            return;
        }

        $this->dispatch('stats-updated', coins: $user->coins, elo: $user->elo, spinCharges: $user->spin_charges);

        unset($this->rerollCost);
        $currentId = $this->opponent['id'] ?? null;
        $this->opponent = app(ArenaService::class)->findOpponent($user, $this->fighter, $currentId);
        session(['arena_current_opponent' => $this->opponent]);
        $this->resetBattle();
    }

    public function fight(): void
    {
        if ($this->result !== null || $this->replayFighter !== null || ! $this->fighter || ! $this->opponent) {
            return;
        }

        $user = auth()->user();

        try {
            $outcome = app(ArenaService::class)->fightWithTicket($user, $this->fighter, $this->opponent);
        } catch (DomainException $e) {
            $this->error = $e->getMessage();
            unset($this->fighter, $this->hasFighters, $this->modalFighters, $this->cards, $this->comparison);

            return;
        }

        $this->refreshTickets();

        if ($outcome === null) {
            $this->error = "Plus de ticket d'arène. Un nouveau ticket arrive dans {$this->nextTicketIn}.";

            return;
        }

        // Combat terminé : l'adversaire en session est effacé pour le prochain duel
        session()->forget('arena_current_opponent');
        unset($this->rerollCost);

        // Le journal part directement à l'animation Alpine, inutile de le garder dans l'état du composant
        $this->result = collect($outcome)->except('log')->all();
        unset($this->fighter, $this->hasFighters, $this->modalFighters, $this->cards, $this->comparison);

        // Les nouvelles stats (Élo, pièces) partent avec l'animation : elle ne les affichera dans le HUD
        // qu'à la fin du combat, pour ne pas dévoiler le résultat avant
        $this->dispatch('battle-started',
            log: $outcome['log'],
            maxHp: $outcome['max_hp'],
            stats: [
                'coins' => $user->coins,
                'spinCharges' => $user->spin_charges,
                'elo' => $user->elo,
                'arenaTickets' => $user->arena_tickets,
            ],
        );
    }

    public function rematch(): void
    {
        $this->resetBattle();
    }

    /**
     * Revoir un combat depuis l'historique : on rejoue son journal enregistré, sans ticket ni recalcul.
     * L'Élo et les pièces ne bougent pas, le HUD n'est donc pas mis à jour.
     */
    #[On('replay-battle')]
    public function replayBattle(int $battleId): void
    {
        $replay = app(BattleHistoryService::class)->replayData(auth()->user(), $battleId);
        if (! $replay) {
            return;
        }

        $this->replayFighter = $replay['challenger'];
        $this->opponent = $replay['opponent'];
        $this->result = $replay['result'];
        $this->error = null;

        $this->dispatch('battle-started', log: $replay['log'], maxHp: $replay['max_hp'], stats: null, replay: true);
    }

    private function resetBattle(): void
    {
        $this->result = null;
        $this->replayFighter = null;
        $this->error = null;
        $this->dispatch('battle-reset');
    }

    public function render()
    {
        return view('livewire.battle-arena', [
            'cards' => $this->cards,
            'comparison' => $this->comparison,
        ]);
    }
}
