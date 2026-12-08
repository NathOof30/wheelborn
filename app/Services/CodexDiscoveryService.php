<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\SynergyData;
use App\Models\Character;

final class CodexDiscoveryService
{
    /**
     * @return array{
     *     synergy_ids: array<string, true>,
     *     race_ids: array<string, true>,
     *     weapon_ids: array<string, true>,
     *     power_ids: array<string, true>,
     *     total_synergies: int,
     *     total_harmonic: int,
     *     total_unstable: int,
     *     discovered_count: int,
     *     harmonic_discovered: int,
     *     unstable_discovered: int,
     * }
     */
    public function summaryForUser(int $userId): array
    {
        $triplets = Character::query()
            ->toBase()
            ->where('user_id', $userId)
            ->where('pending_reveal', false)
            ->select('race_id', 'weapon_id', 'power_id')
            ->distinct()
            ->get();

        $synergyIds = [];
        $raceIds = [];
        $weaponIds = [];
        $powerIds = [];
        $harmonicDiscovered = 0;
        $unstableDiscovered = 0;

        foreach ($triplets as $triplet) {
            $raceId = (string) ($triplet->race_id ?? '');
            $weaponId = (string) ($triplet->weapon_id ?? '');
            $powerId = (string) ($triplet->power_id ?? '');

            if ($raceId !== '') {
                $raceIds[$raceId] = true;
            }
            if ($weaponId !== '') {
                $weaponIds[$weaponId] = true;
            }
            if ($powerId !== '') {
                $powerIds[$powerId] = true;
            }

            if ($raceId === '' || $weaponId === '' || $powerId === '') {
                continue;
            }

            foreach (SynergyData::detect($raceId, $weaponId, $powerId) as $synergy) {
                $id = (string) $synergy['id'];
                if (isset($synergyIds[$id])) {
                    continue;
                }

                $synergyIds[$id] = true;

                if (! empty($synergy['is_unstable'])) {
                    $unstableDiscovered++;
                } else {
                    $harmonicDiscovered++;
                }
            }
        }

        $allSynergies = SynergyData::all();
        $totalHarmonic = 0;
        $totalUnstable = 0;

        foreach ($allSynergies as $synergy) {
            if (! empty($synergy['is_unstable'])) {
                $totalUnstable++;
            } else {
                $totalHarmonic++;
            }
        }

        return [
            'synergy_ids' => $synergyIds,
            'race_ids' => $raceIds,
            'weapon_ids' => $weaponIds,
            'power_ids' => $powerIds,
            'total_synergies' => count($allSynergies),
            'total_harmonic' => $totalHarmonic,
            'total_unstable' => $totalUnstable,
            'discovered_count' => count($synergyIds),
            'harmonic_discovered' => $harmonicDiscovered,
            'unstable_discovered' => $unstableDiscovered,
        ];
    }
}
