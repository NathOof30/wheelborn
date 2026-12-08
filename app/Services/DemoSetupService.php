<?php

namespace App\Services;

use App\Data\GameConfig;
use App\Data\NameGenerator;
use App\Data\PowerData;
use App\Data\RaceData;
use App\Data\WeaponData;
use App\Enums\League;
use App\Enums\Rarity;
use App\Models\Character;
use App\Models\User;
use App\Models\WorkshopUpgrade;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * T7.1 : prépare l'application pour une démonstration devant le jury.
 * Recrée 3 comptes de démo calibrés (Bronze, Argent, Admin) et peuple l'arène de combattants
 * dans toutes les ligues. Relancer la démo remet ces comptes à zéro sans toucher aux autres joueurs.
 */
class DemoSetupService
{
    public const PASSWORD = 'password';

    public const BRONZE_EMAIL = 'bronze@wheelborn.test';

    public const SILVER_EMAIL = 'argent@wheelborn.test';

    public const ADMIN_EMAIL = 'admin@wheelborn.test';

    /** Nombre de combattants de l'arène créés dans chaque ligue (5 ligues × 8 = 40). */
    public const POPULATION_PER_LEAGUE = 8;

    /** Les comptes de l'arène sont reconnaissables à leur email : arena-01@wheelborn.test, arena-02@… */
    private const POPULATION_EMAIL_PREFIX = 'arena-';

    private const DEMO_DOMAIN = '@wheelborn.test';

    /** Plage d'Élo tirée pour chaque ligue (la ligue Maître n'a pas de plafond, on le fixe pour la démo). */
    private const POPULATION_ELO_RANGES = [
        'bronze' => [700, 990],
        'silver' => [1000, 1390],
        'gold' => [1400, 1790],
        'platinum' => [1800, 2190],
        'master' => [2200, 2600],
    ];

    /** Raretés des 2 combattants de chaque compte de l'arène : plus la ligue est haute, plus la collection est rare. */
    private const POPULATION_RARITIES = [
        'bronze' => [Rarity::Common, Rarity::Common],
        'silver' => [Rarity::Common, Rarity::Rare],
        'gold' => [Rarity::Rare, Rarity::Epic],
        'platinum' => [Rarity::Epic, Rarity::Epic],
        'master' => [Rarity::Epic, Rarity::Legendary],
    ];

    /** Niveau de joueur des comptes de l'arène selon leur ligue. */
    private const POPULATION_LEVELS = [
        'bronze' => 2,
        'silver' => 4,
        'gold' => 7,
        'platinum' => 11,
        'master' => 16,
    ];

    private string $passwordHash;

    /** @var array<string, true> */
    private array $takenNames = [];

    public function __construct(
        private CharacterGeneratorService $characterGenerator,
        private LeaderboardService $leaderboard,
    ) {}

    /**
     * Supprime puis recrée les comptes de démo et la population de l'arène.
     *
     * @return array{accounts: array<int, array{email: string, password: string, league: string, elo: int, coins: int, fighters: int, profile: string}>, population: int}
     */
    public function setup(): array
    {
        // Un seul hachage pour les 43 comptes : bcrypt est volontairement lent (~60 ms par appel)
        $this->passwordHash = Hash::make(self::PASSWORD);

        $result = DB::transaction(function (): array {
            $this->deleteDemoUsers();
            $this->takenNames = User::pluck('name')->flip()->map(fn () => true)->all();

            $accounts = [
                $this->createBronzeAccount(),
                $this->createSilverAccount(),
                $this->createAdminAccount(),
            ];

            return [
                'accounts' => array_map(fn (User $user): array => $this->describeAccount($user), $accounts),
                'population' => $this->createArenaPopulation(),
            ];
        });

        $this->leaderboard->forgetCache();

        return $result;
    }

    /** Supprime les comptes de démo existants (leurs cartes, duels et atelier partent en cascade). */
    private function deleteDemoUsers(): void
    {
        User::query()
            ->whereIn('email', [self::BRONZE_EMAIL, self::SILVER_EMAIL, self::ADMIN_EMAIL])
            ->orWhere('email', 'like', self::POPULATION_EMAIL_PREFIX.'%'.self::DEMO_DOMAIN)
            ->delete();
    }

    /** Débutant : idéal pour montrer l'onboarding et le premier tirage. */
    private function createBronzeAccount(): User
    {
        $user = $this->createUser(self::BRONZE_EMAIL, 'Novice de Bronze', [
            'elo' => 950,
            'coins' => 250,
            'spin_charges' => 3,
            'level' => 1,
        ]);

        $this->giveFighters($user, [Rarity::Common, Rarity::Common]);

        return $user;
    }

    /** Joueur régulier : collection variée, atelier entamé et 3 favoris pour la vitrine du profil. */
    private function createSilverAccount(): User
    {
        $user = $this->createUser(self::SILVER_EMAIL, "Duelliste d'Argent", [
            'elo' => 1250,
            'coins' => 1800,
            'spin_charges' => 3,
            'level' => 6,
        ]);

        WorkshopUpgrade::updateOrCreate(['user_id' => $user->id], [
            'rare_magnet_level' => 2,
            'hero_forge_level' => 2,
            'arena_bonus_level' => 1,
        ]);

        $fighters = $this->giveFighters($user, [
            Rarity::Common, Rarity::Common, Rarity::Common,
            Rarity::Rare, Rarity::Rare, Rarity::Rare,
            Rarity::Epic, Rarity::Epic,
        ]);

        $fighters->sortByDesc('power_score')->take(3)->each->update(['is_favorite' => true]);

        return $user;
    }

    /** Maître : atelier au maximum, ressources illimitées, God Mode et Forge personnalisée. */
    private function createAdminAccount(): User
    {
        $user = $this->createUser(self::ADMIN_EMAIL, 'Maître du Destin', [
            'elo' => 2300,
            'coins' => 999999,
            'spin_charges' => 999,
            'arena_tickets' => 999,
            'level' => 20,
            'is_admin' => true,
        ]);

        $workshop = GameConfig::workshop();
        WorkshopUpgrade::updateOrCreate(['user_id' => $user->id], [
            'rare_magnet_level' => $workshop['rare_magnet']['max_level'],
            'hero_forge_level' => $workshop['hero_forge']['max_level'],
            'arena_bonus_level' => $workshop['arena_bonus']['max_level'],
        ]);

        $this->giveFighters($user, [Rarity::Rare, Rarity::Epic, Rarity::Legendary]);

        return $user;
    }

    /** Combattants répartis dans toutes les ligues, pour un classement et un matchmaking vivants dès la première seconde. */
    private function createArenaPopulation(): int
    {
        $created = 0;

        foreach (League::cases() as $league) {
            [$minElo, $maxElo] = self::POPULATION_ELO_RANGES[$league->value];

            for ($i = 0; $i < self::POPULATION_PER_LEAGUE; $i++) {
                $created++;
                $email = self::POPULATION_EMAIL_PREFIX.str_pad((string) $created, 2, '0', STR_PAD_LEFT).self::DEMO_DOMAIN;

                $user = $this->createUser($email, $this->uniqueName(), [
                    'elo' => random_int($minElo, $maxElo),
                    'coins' => random_int(100, 900),
                    'level' => self::POPULATION_LEVELS[$league->value],
                ]);

                $this->giveFighters($user, self::POPULATION_RARITIES[$league->value]);
            }
        }

        return $created;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(string $email, string $name, array $attributes): User
    {
        $this->takenNames[$name] = true;
        $level = $attributes['level'] ?? 1;

        return User::forceCreate(array_merge([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => $this->passwordHash,
            'pity_counter' => 0,
            'xp' => User::totalXpRequiredForLevel($level),
            'spin_charges' => 3,
            'arena_tickets' => 5,
            'is_admin' => false,
        ], $attributes));
    }

    /**
     * Génère un combattant révélé par rareté demandée. Le plus puissant devient le combattant actif.
     *
     * @param  array<int, Rarity>  $rarities
     * @return Collection<int, Character>
     */
    private function giveFighters(User $user, array $rarities): Collection
    {
        // Les succès débloqués par la génération (Légendaire, synergie instable) créditent de l'or :
        // on rétablit ensuite les ressources calibrées du compte.
        $calibratedResources = $user->only(['coins', 'xp', 'level']);

        $fighters = collect($rarities)->map(function (Rarity $rarity) use ($user): Character {
            $character = $this->characterGenerator->generateCustom(
                $user,
                $this->randomId(RaceData::all()),
                $this->randomId(WeaponData::all()),
                $this->randomId(PowerData::all()),
                $rarity,
            );
            $character->update(['pending_reveal' => false]);

            return $character;
        });

        $fighters->sortByDesc('power_score')->first()->update(['is_active_fighter' => true]);
        $user->forceFill($calibratedResources)->save();

        return $fighters;
    }

    /**
     * @param  array<int, array{id: string}>  $entries
     */
    private function randomId(array $entries): string
    {
        return $entries[array_rand($entries)]['id'];
    }

    /** Nom procédural libre (la colonne users.name est unique). */
    private function uniqueName(): string
    {
        do {
            $name = NameGenerator::generate('human').' '.NameGenerator::generate('elf');
        } while (isset($this->takenNames[$name]));

        return $name;
    }

    /**
     * @return array{email: string, password: string, league: string, elo: int, coins: int, fighters: int, profile: string}
     */
    private function describeAccount(User $user): array
    {
        $league = $user->getLeague();

        return [
            'email' => $user->email,
            'password' => self::PASSWORD,
            'league' => $league->icon().' '.$league->label(),
            'elo' => $user->elo,
            'coins' => $user->coins,
            'fighters' => $user->characters()->count(),
            'profile' => $user->isAdmin() ? 'Admin · God Mode & Forge' : 'Joueur',
        ];
    }
}
