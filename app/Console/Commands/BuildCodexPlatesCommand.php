<?php

namespace App\Console\Commands;

use App\Support\CodexPlates;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('codex:plates')]
#[Description('Génère les planches illustrées du Codex (calques du paper doll recadrés autour de leur dessin)')]
class BuildCodexPlatesCommand extends Command
{
    public function handle(CodexPlates $plates): int
    {
        $rows = [];
        $failed = false;

        foreach ($plates->sources() as $plate => $source) {
            $sourcePath = public_path("images/{$source}");
            $targetPath = public_path(CodexPlates::DIRECTORY."/{$plate}.webp");

            if (! is_file($sourcePath)) {
                $rows[] = [$plate, $source, 'source absente'];
                $failed = true;

                continue;
            }

            try {
                $size = $plates->build($sourcePath, $targetPath);
                $rows[] = [$plate, $source, "{$size['width']}×{$size['height']}"];
            } catch (RuntimeException $e) {
                $rows[] = [$plate, $source, $e->getMessage()];
                $failed = true;
            }
        }

        $this->table(['Planche', 'Source', 'Résultat'], $rows);

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
