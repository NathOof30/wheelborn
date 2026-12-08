<?php

namespace Tests\Unit;

use App\Data\PowerData;
use App\Data\RaceData;
use App\Data\SynergyData;
use App\Data\WeaponData;
use PHPUnit\Framework\TestCase;

class SynergyDataTest extends TestCase
{
    /**
     * Le Codex affiche la recette (« requires ») de chaque synergie : sur les 512 combinaisons
     * race × arme × pouvoir, elle doit déclencher exactement les mêmes synergies que la vraie règle de détection.
     */
    public function test_displayed_recipes_match_the_detection_rules(): void
    {
        foreach (RaceData::all() as $race) {
            foreach (WeaponData::all() as $weapon) {
                foreach (PowerData::all() as $power) {
                    $picked = ['race' => $race['id'], 'weapon' => $weapon['id'], 'power' => $power['id']];

                    $detected = array_column(SynergyData::detect($race['id'], $weapon['id'], $power['id']), 'id');
                    $byRecipe = array_column(array_filter(
                        SynergyData::catalog(),
                        fn (array $synergy): bool => $this->recipeMatches($synergy['requires'], $picked),
                    ), 'id');

                    $this->assertSame($byRecipe, $detected, implode(' + ', $picked));
                }
            }
        }
    }

    public function test_detected_synergies_do_not_store_the_recipe(): void
    {
        $synergy = SynergyData::detect('demon', 'sword', 'fire')[0];

        $this->assertSame('demon_fire', $synergy['id']);
        $this->assertArrayNotHasKey('requires', $synergy);
        $this->assertArrayNotHasKey('check', $synergy);
    }

    /**
     * @param  array<string, list<string>>  $requires
     * @param  array<string, string>  $picked
     */
    private function recipeMatches(array $requires, array $picked): bool
    {
        foreach ($requires as $category => $ids) {
            if (! in_array($picked[$category], $ids, true)) {
                return false;
            }
        }

        return true;
    }
}
