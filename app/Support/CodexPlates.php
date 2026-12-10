<?php

namespace App\Support;

use App\Data\PowerData;
use App\Data\RaceData;
use App\Data\WeaponData;
use RuntimeException;

/**
 * Planches illustrées du Codex : les calques du paper doll (toiles 512×512 où l'objet n'occupe qu'un coin)
 * recadrés au plus près de leur dessin, pour être affichés seuls sur une fiche.
 * Les fichiers sont générés par `php artisan codex:plates` dans public/images/codex/plates.
 */
class CodexPlates
{
    public const DIRECTORY = 'images/codex/plates';

    /** Côté maximal d'une planche générée (en pixels), assez pour un affichage net sur écran haute densité. */
    private const MAX_SIDE = 320;

    /** Marge transparente ajoutée autour du dessin recadré. */
    private const PADDING = 6;

    /**
     * Les pouvoirs n'ont pas d'illustration propre : on reprend l'aura dessinée pour le Marteau,
     * qui représente l'élément seul. L'Invisibilité n'est qu'un contour d'arme fantôme : on prend celui de l'Épée.
     */
    private const POWER_SOURCES = [
        'invisibility' => 'characters/weapons/sword_auras/sword_invisibility.webp',
    ];

    private const POWER_DEFAULT_WEAPON = 'hammer';

    /** @var array<string, bool> */
    private array $existsCache = [];

    /**
     * Toutes les planches à produire : catégorie/id => image source (relative à public/images).
     *
     * @return array<string, string>
     */
    public function sources(): array
    {
        $sources = [];

        foreach (RaceData::all() as $race) {
            $sources["races/{$race['id']}"] = "characters/races/{$race['id']}.webp";
        }

        foreach (WeaponData::all() as $weapon) {
            $sources["weapons/{$weapon['id']}"] = "characters/weapons/{$weapon['id']}.webp";
        }

        foreach (PowerData::all() as $power) {
            $weapon = self::POWER_DEFAULT_WEAPON;
            $sources["powers/{$power['id']}"] = self::POWER_SOURCES[$power['id']]
                ?? "characters/weapons/{$weapon}_auras/{$weapon}_{$power['id']}.webp";
        }

        return $sources;
    }

    /** URL publique de la planche, ou null si elle n'a pas encore été générée. */
    public function url(string $category, string $id): ?string
    {
        $relative = self::DIRECTORY."/{$category}/{$id}.webp";

        if (! array_key_exists($relative, $this->existsCache)) {
            $this->existsCache[$relative] = is_file(public_path($relative));
        }

        return $this->existsCache[$relative] ? asset($relative) : null;
    }

    /**
     * Recadre l'image source autour de ses pixels visibles et l'enregistre en WebP.
     *
     * @return array{width: int, height: int}
     */
    public function build(string $sourcePath, string $targetPath): array
    {
        $source = @imagecreatefromwebp($sourcePath);
        if ($source === false) {
            throw new RuntimeException("Image illisible : {$sourcePath}");
        }

        [$left, $top, $right, $bottom] = $this->visibleBounds($source);
        $drawingWidth = $right - $left + 1;
        $drawingHeight = $bottom - $top + 1;
        $scale = min(1, self::MAX_SIDE / (max($drawingWidth, $drawingHeight) + self::PADDING * 2));
        $padding = (int) round(self::PADDING * $scale);
        $scaledWidth = max(1, (int) round($drawingWidth * $scale));
        $scaledHeight = max(1, (int) round($drawingHeight * $scale));
        $targetWidth = $scaledWidth + $padding * 2;
        $targetHeight = $scaledHeight + $padding * 2;

        $plate = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($plate, false);
        imagesavealpha($plate, true);
        imagefill($plate, 0, 0, imagecolorallocatealpha($plate, 0, 0, 0, 127));

        // On ne lit que le dessin lui-même : la marge transparente est ajoutée côté planche
        imagecopyresampled(
            $plate, $source,
            $padding, $padding,
            $left, $top,
            $scaledWidth, $scaledHeight,
            $drawingWidth, $drawingHeight,
        );

        if (! is_dir(dirname($targetPath))) {
            mkdir(dirname($targetPath), 0755, true);
        }
        imagewebp($plate, $targetPath, 90);
        $this->existsCache = [];

        return ['width' => $targetWidth, 'height' => $targetHeight];
    }

    /**
     * Plus petit rectangle contenant tous les pixels non transparents.
     *
     * @return array{0: int, 1: int, 2: int, 3: int} gauche, haut, droite, bas
     */
    private function visibleBounds(\GdImage $image): array
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $left = $width;
        $top = $height;
        $right = -1;
        $bottom = -1;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7F;
                if ($alpha < 120) {
                    $left = min($left, $x);
                    $right = max($right, $x);
                    $top = min($top, $y);
                    $bottom = max($bottom, $y);
                }
            }
        }

        if ($right < 0) {
            return [0, 0, $width - 1, $height - 1];
        }

        return [$left, $top, $right, $bottom];
    }
}
