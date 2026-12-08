<?php

namespace App\Console\Commands;

use App\Services\DemoSetupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

#[Signature('game:demo-setup
    {--fresh : Repart d\'une base vide (migrate:fresh) avant de préparer la démo}
    {--force : Exécute la commande même en production}')]
#[Description('Prépare la démo de soutenance : 3 comptes calibrés et une arène peuplée dans toutes les ligues')]
class GameDemoSetupCommand extends Command
{
    use ConfirmableTrait;

    public function handle(DemoSetupService $demo): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $startedAt = microtime(true);

        if ($this->option('fresh')) {
            $this->call('migrate:fresh', ['--force' => true]);
        }

        $result = $demo->setup();

        $this->newLine();
        $this->info('🎡 Démo WHEELBORN prête !');
        $this->table(
            ['Email', 'Mot de passe', 'Ligue', 'Élo', 'Pièces', 'Combattants', 'Profil'],
            $result['accounts'],
        );
        $this->line("⚔️  Arène peuplée : {$result['population']} combattants répartis dans les 5 ligues.");
        $this->line(sprintf('⏱️  Terminé en %.2f s.', microtime(true) - $startedAt));

        return self::SUCCESS;
    }
}
