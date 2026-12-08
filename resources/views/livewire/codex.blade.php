@php
    $discovery = $this->discovery;
    $rules = $this->generationRules;
    $statLabels = [
        'hp' => 'PV',
        'strength' => 'FOR',
        'speed' => 'VIT',
        'defense' => 'DEF',
    ];
@endphp

<div class="space-y-6" x-data="{ showRules: false }">
    {{-- 1. BANDEAU DE PROGRESSION & RÈGLES --}}
    <section class="codex-panel codex-panel--framed p-5 sm:p-6 space-y-4" aria-label="Progression du Codex">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2 flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h3 class="font-display text-base sm:text-lg font-bold text-ink">
                        Synergies découvertes :
                        <span class="tabular-nums text-brass-dark">{{ $discovery['discovered_count'] }} / {{ $discovery['total_synergies'] }}</span>
                    </h3>

                    <span class="px-2.5 py-0.5 rounded-full bg-parchment-bright border border-parchment-border font-display text-xs font-bold text-ink-sepia tabular-nums">
                        {{ $discovery['harmonic_discovered'] }}/{{ $discovery['total_harmonic'] }} harmonieuses · {{ $discovery['unstable_discovered'] }}/{{ $discovery['total_unstable'] }} instables
                    </span>

                    @if ($discovery['is_jury_preview'])
                        <span class="px-2.5 py-0.5 rounded-full bg-wax/15 border border-wax/45 font-display text-[11px] font-bold uppercase tracking-wider text-wax">
                            Aperçu Jury actif (réel : {{ $discovery['actual_discovered_count'] }}/{{ $discovery['total_synergies'] }})
                        </span>
                    @endif
                </div>

                <div class="w-full max-w-xl bg-parchment-shade h-2.5 rounded-full overflow-hidden border border-parchment-border" role="progressbar" aria-valuenow="{{ $discovery['progress_percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progression des synergies du Codex">
                    <div
                        class="h-full rounded-full transition-all duration-500"
                        style="width: {{ $discovery['progress_percent'] }}%; background: linear-gradient(90deg, var(--gold-dark), var(--gold-light));"
                    ></div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    @click="showRules = ! showRules"
                    :aria-expanded="showRules.toString()"
                    class="btn-cartouche btn-cartouche--sm"
                >
                    <svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 5 H19 V19 H5 Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                        <path d="M9 9 H15 M9 13 H15 M9 17 H12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                    </svg>
                    <span>Règles d'Invocation &amp; Équilibrage</span>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-180': showRules }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                @if ($this->isAdmin)
                    <button
                        type="button"
                        wire:click="toggleJuryPreview"
                        class="px-3 py-1.5 rounded border text-xs font-display font-bold uppercase tracking-wider transition {{ $juryPreview ? 'bg-wax text-[#FBF1DC] border-wax-dark' : 'bg-parchment-bright text-ink-sepia border-brass-dark/50 hover:border-wax hover:text-wax' }}"
                    >
                        {{ $juryPreview ? 'Aperçu Jury : Ma progression' : 'Aperçu Jury : Tout révéler' }}
                    </button>
                @endif
            </div>
        </div>

        {{-- Encart bienveillant débutant (0/16) --}}
        @if ($discovery['actual_discovered_count'] === 0 && ! $discovery['is_jury_preview'])
            <div class="codex-alert codex-alert--warning flex-col sm:flex-row items-start sm:items-center">
                <div class="space-y-0.5">
                    <p class="font-display text-sm font-bold text-ink">
                        Votre Compendium des Synergies est encore scellé.
                    </p>
                    <p class="font-body text-sm text-ink-sepia">
                        Invoquez vos premiers combattants à la Roue du Destin : chaque synergie déclenchée reste inscrite à jamais dans votre Codex, même après recyclage.
                    </p>
                </div>
                <a href="{{ route('dashboard') }}" class="btn-brass btn-brass--sm shrink-0">
                    <span>Lancer la Roue</span>
                </a>
            </div>
        @endif

        {{-- Panneau dépliable : Règles d'Invocation & Équilibrage (100 % dynamique depuis GameConfig & Rarity) --}}
        <div x-show="showRules" x-cloak class="pt-4 border-t border-parchment-border/80 space-y-5">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="codex-well p-3">
                    <span class="font-display text-[11px] font-bold uppercase tracking-wider text-ink-muted block">Combinaisons possibles</span>
                    <span class="font-display text-lg font-bold text-ink tabular-nums">{{ $rules['archetypes_count'] }} archétypes</span>
                    <span class="font-body text-xs text-ink-sepia block">{{ $rules['races_count'] }} races × {{ $rules['weapons_count'] }} armes × {{ $rules['powers_count'] }} pouvoirs</span>
                </div>

                <div class="codex-well p-3">
                    <span class="font-display text-[11px] font-bold uppercase tracking-wider text-ink-muted block">Super Spin (Pity)</span>
                    <span class="font-display text-lg font-bold text-brass-dark tabular-nums">{{ $rules['pity_threshold'] }} / {{ $rules['pity_threshold'] }}</span>
                    <span class="font-body text-xs text-ink-sepia block">0% Commun · Pouvoir Rare ou Mythique garanti</span>
                </div>

                <div class="codex-well p-3">
                    <span class="font-display text-[11px] font-bold uppercase tracking-wider text-ink-muted block">Charges de Roue</span>
                    <span class="font-display text-lg font-bold text-ink tabular-nums">{{ $rules['spin_energy']['max'] }} max</span>
                    <span class="font-body text-xs text-ink-sepia block">+1 charge toutes les {{ (int) ($rules['spin_energy']['regen_interval_seconds'] / 60) }} min</span>
                </div>

                <div class="codex-well p-3">
                    <span class="font-display text-[11px] font-bold uppercase tracking-wider text-ink-muted block">Tickets d'Arène</span>
                    <span class="font-display text-lg font-bold text-ink tabular-nums">{{ $rules['arena_energy']['max'] }} max</span>
                    <span class="font-body text-xs text-ink-sepia block">+1 ticket toutes les {{ (int) ($rules['arena_energy']['regen_interval_seconds'] / 60) }} min</span>
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-parchment-border bg-parchment-bright">
                <table class="w-full text-left border-collapse min-w-[600px]">
                    <thead>
                        <tr class="border-b border-parchment-border bg-parchment-shade/45 font-display text-[11px] uppercase tracking-wider text-ink-sepia">
                            <th class="py-2.5 px-3">Rareté</th>
                            <th class="py-2.5 px-3">Tirage Normal</th>
                            <th class="py-2.5 px-3">Super Spin ({{ $rules['pity_threshold'] }}/{{ $rules['pity_threshold'] }})</th>
                            <th class="py-2.5 px-3">Mult. Stats</th>
                            <th class="py-2.5 px-3">Planchers garantis</th>
                            <th class="py-2.5 px-3">Recyclage</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-parchment-border/60 font-body text-sm">
                        @foreach ($rules['rarities'] as $rarity)
                            <tr>
                                <td class="py-2.5 px-3 font-display font-bold">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $rarity['seal_hex'] }};"></span>
                                        <span style="color: {{ $rarity['seal_hex'] }};">{{ $rarity['label'] }}</span>
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 font-display font-bold text-ink tabular-nums">{{ $rarity['normal_chance'] }}%</td>
                                <td class="py-2.5 px-3 font-display font-bold text-brass-dark tabular-nums">{{ $rarity['super_spin_chance'] }}%</td>
                                <td class="py-2.5 px-3 font-display font-bold text-ink tabular-nums">×{{ $rarity['stat_multiplier'] }}</td>
                                <td class="py-2.5 px-3 text-ink-sepia tabular-nums">{{ $rarity['floor_label'] }}</td>
                                <td class="py-2.5 px-3 font-display font-bold text-forest tabular-nums">×{{ $rarity['recycle_multiplier'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div class="codex-well p-4 space-y-1.5">
                    <h4 class="font-display text-xs font-bold uppercase tracking-wider text-ink">Bornes &amp; Tirages de Base</h4>
                    <p class="font-body text-ink-sepia leading-snug">
                        Tirage initial : PV {{ $rules['base_stats']['hp_min'] }}–{{ $rules['base_stats']['hp_max'] }}, FOR {{ $rules['base_stats']['strength_min'] }}–{{ $rules['base_stats']['strength_max'] }}, VIT {{ $rules['base_stats']['speed_min'] }}–{{ $rules['base_stats']['speed_max'] }}, DEF {{ $rules['base_stats']['defense_min'] }}–{{ $rules['base_stats']['defense_max'] }}.
                    </p>
                    <p class="font-body text-ink-sepia leading-snug">
                        Bornes finales : PV {{ $rules['stat_bounds']['hp']['min'] }}–{{ $rules['stat_bounds']['hp']['max'] }} · FOR {{ $rules['stat_bounds']['strength']['min'] }}–{{ $rules['stat_bounds']['strength']['max'] }} · VIT {{ $rules['stat_bounds']['speed']['min'] }}–{{ $rules['stat_bounds']['speed']['max'] }} · DEF {{ $rules['stat_bounds']['defense']['min'] }}–{{ $rules['stat_bounds']['defense']['max'] }}.
                    </p>
                </div>

                <div class="codex-well p-4 space-y-1.5">
                    <h4 class="font-display text-xs font-bold uppercase tracking-wider text-ink">Power Score &amp; Recyclage</h4>
                    <p class="font-body text-ink-sepia leading-snug">
                        Score = {{ (int) ($rules['power_weights']['strength'] * 100) }}% FOR + {{ (int) ($rules['power_weights']['hp'] * 100) }}% PV + {{ (int) ($rules['power_weights']['defense'] * 100) }}% DEF + {{ (int) ($rules['power_weights']['speed'] * 100) }}% VIT + {{ $rules['power_weights']['synergy_bonus'] }}/synergie (+{{ $rules['power_weights']['unstable_bonus'] }} si instable), min. 20.
                    </p>
                    <p class="font-body text-ink-sepia leading-snug">
                        Recyclage = max(35, arrondi((Score × 1,2 + Synergies × 25) × Mult. Rareté)) pièces d'or.
                    </p>
                </div>

                <div class="codex-well p-4 space-y-1.5">
                    <h4 class="font-display text-xs font-bold uppercase tracking-wider text-ink">Atelier du Destin</h4>
                    <ul class="font-body text-ink-sepia space-y-1 leading-snug">
                        <li>• <strong>{{ $rules['workshop']['rare_magnet']['name'] }}</strong> (niv. {{ $rules['workshop']['rare_magnet']['max_level'] }}) : +{{ $rules['workshop']['rare_magnet']['bonus_per_level'] }}% pouvoirs mythiques/niv.</li>
                        <li>• <strong>{{ $rules['workshop']['hero_forge']['name'] }}</strong> (niv. {{ $rules['workshop']['hero_forge']['max_level'] }}) : +{{ $rules['workshop']['hero_forge']['bonus_hp'] }} PV &amp; +{{ $rules['workshop']['hero_forge']['bonus_str'] }} FOR/niv.</li>
                        <li>• <strong>{{ $rules['workshop']['arena_bonus']['name'] }}</strong> (niv. {{ $rules['workshop']['arena_bonus']['max_level'] }}) : gains d'arène jusqu'à ×{{ $rules['arena_bonus_max_multiplier'] }}.</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. BARRE DES 4 ONGLETS SYNCHRONISÉS PAR URL --}}
    <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Chapitres du Codex">
        <button
            type="button"
            role="tab"
            id="codex-tab-races"
            aria-selected="{{ $tab === 'races' ? 'true' : 'false' }}"
            aria-controls="codex-panel-races"
            wire:click="setTab('races')"
            class="filter-chip {{ $tab === 'races' ? 'is-active' : '' }}"
        >
            <span>Races</span>
            <span class="opacity-80 tabular-nums">({{ $rules['races_count'] }})</span>
        </button>

        <button
            type="button"
            role="tab"
            id="codex-tab-weapons"
            aria-selected="{{ $tab === 'weapons' ? 'true' : 'false' }}"
            aria-controls="codex-panel-weapons"
            wire:click="setTab('weapons')"
            class="filter-chip {{ $tab === 'weapons' ? 'is-active' : '' }}"
        >
            <span>Armes</span>
            <span class="opacity-80 tabular-nums">({{ $rules['weapons_count'] }})</span>
        </button>

        <button
            type="button"
            role="tab"
            id="codex-tab-powers"
            aria-selected="{{ $tab === 'powers' ? 'true' : 'false' }}"
            aria-controls="codex-panel-powers"
            wire:click="setTab('powers')"
            class="filter-chip {{ $tab === 'powers' ? 'is-active' : '' }}"
        >
            <span>Pouvoirs</span>
            <span class="opacity-80 tabular-nums">({{ $rules['powers_count'] }})</span>
        </button>

        <button
            type="button"
            role="tab"
            id="codex-tab-synergies"
            aria-selected="{{ $tab === 'synergies' ? 'true' : 'false' }}"
            aria-controls="codex-panel-synergies"
            wire:click="setTab('synergies')"
            class="filter-chip {{ $tab === 'synergies' ? 'is-active' : '' }}"
            style="--chip-hex: var(--wax);"
        >
            <span>Synergies &amp; Instabilités</span>
            <span class="opacity-80 tabular-nums">({{ $rules['synergies_count'] }})</span>
        </button>
    </div>

    {{-- 3. ONGLET RACES (8) --}}
    @if ($tab === 'races')
        <section id="codex-panel-races" role="tabpanel" aria-labelledby="codex-tab-races" class="space-y-4">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="font-display text-lg font-bold text-ink">Les 8 Lignées d'Invocation</h3>
                <p class="font-body text-sm italic text-ink-muted">Modificateurs de base, passifs innés et taux d'apparition sur la Roue.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
                @foreach ($this->races as $race)
                    <article wire:key="codex-race-{{ $race['id'] }}" class="codex-panel codex-panel--framed codex-entry-card p-4 flex flex-col justify-between gap-3.5">
                        <div class="space-y-3">
                            <div class="flex items-start gap-3">
                                <div class="w-16 h-16 rounded-lg bg-parchment-bright border border-parchment-border flex items-center justify-center shrink-0 overflow-hidden shadow-inner">
                                    @if ($race['asset'])
                                        <img src="{{ $race['asset'] }}" alt="{{ $race['name'] }}" class="w-full h-full object-contain p-1" loading="lazy">
                                    @else
                                        <span class="text-ink-sepia">{!! $race['icon_svg'] !!}</span>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex items-center justify-between gap-1.5">
                                        <h4 class="font-display text-base font-bold text-ink truncate">{{ $race['name'] }}</h4>
                                        <span class="px-2 py-0.5 rounded-full bg-brass/20 border border-brass-dark/40 font-display text-[11px] font-bold text-brass-dark tabular-nums shrink-0" title="Probabilité d'apparition">
                                            {{ $race['chance'] }}
                                        </span>
                                    </div>

                                    <p class="font-display text-[11px] font-bold uppercase tracking-wider text-ink-muted">
                                        {{ $race['archetype'] }}
                                    </p>

                                    @if ($race['discovered'])
                                        <span class="inline-flex items-center gap-1 font-display text-[10px] font-bold uppercase tracking-wider text-forest">
                                            ✓ Rencontrée
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <p class="font-body text-sm italic text-ink-sepia leading-snug">
                                « {{ $race['lore'] }} »
                            </p>

                            {{-- Modificateurs de statistiques --}}
                            <div class="grid grid-cols-2 gap-1.5">
                                @if ($race['is_mutant'])
                                    <div class="col-span-2 codex-stat-mod codex-stat-mod--neutral justify-center">
                                        <span>Variance chaotique</span>
                                        <strong class="tabular-nums">[-12, +20] / stat</strong>
                                    </div>
                                @else
                                    @foreach ($statLabels as $statKey => $statLabel)
                                        @php $val = (int) ($race['mods'][$statKey] ?? 0); @endphp
                                        <div class="codex-stat-mod {{ $val > 0 ? 'codex-stat-mod--pos' : ($val < 0 ? 'codex-stat-mod--neg' : 'codex-stat-mod--neutral') }}">
                                            <span>{{ $statLabel }}</span>
                                            <strong class="tabular-nums">{{ $val > 0 ? '+'.$val : $val }}</strong>
                                        </div>
                                    @endforeach
                                @endif
                            </div>

                            {{-- Passif inné --}}
                            <div class="codex-well p-2.5 space-y-0.5">
                                <span class="font-display text-[11px] font-bold uppercase tracking-wider text-brass-dark block">
                                    Passif · {{ $race['passive'] }}
                                </span>
                                <p class="font-body text-sm text-ink leading-snug">
                                    {{ $race['passive_desc'] }}
                                </p>
                            </div>
                        </div>

                        {{-- Synergies associées --}}
                        @if (count($race['synergies']) > 0)
                            <div class="pt-2.5 border-t border-parchment-border/70 space-y-1.5">
                                <span class="font-display text-[10px] font-bold uppercase tracking-wider text-ink-muted block">Synergies liées</span>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($race['synergies'] as $syn)
                                        <button
                                            type="button"
                                            wire:click="jumpToSynergy('{{ $syn['id'] }}')"
                                            class="px-2 py-0.5 rounded-full text-xs font-display font-bold border transition cursor-pointer {{ $syn['is_unstable'] ? 'bg-wax/10 border-wax/45 text-wax hover:bg-wax hover:text-[#FBF1DC]' : 'bg-brass/15 border-brass-dark/45 text-brass-dark hover:bg-brass-dark hover:text-[#FBF1DC]' }}"
                                        >
                                            @if ($syn['is_unstable'])
                                                ⚡
                                            @endif
                                            {{ $syn['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4. ONGLET ARMES (8) --}}
    @if ($tab === 'weapons')
        <section id="codex-panel-weapons" role="tabpanel" aria-labelledby="codex-tab-weapons" class="space-y-4">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="font-display text-lg font-bold text-ink">L'Arsenal des 8 Armes Officielles</h3>
                <p class="font-body text-sm italic text-ink-muted">Types martiaux, passifs de combat et taux exacts calculés sur la somme des poids ({{ $rules['weapons_total_weight'] }}).</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
                @foreach ($this->weapons as $weapon)
                    <article wire:key="codex-weapon-{{ $weapon['id'] }}" class="codex-panel codex-panel--framed codex-entry-card p-4 flex flex-col justify-between gap-3.5">
                        <div class="space-y-3">
                            <div class="flex items-start gap-3">
                                <div class="w-16 h-16 rounded-lg bg-parchment-bright border border-parchment-border flex items-center justify-center shrink-0 overflow-hidden shadow-inner">
                                    @if ($weapon['asset'])
                                        <img src="{{ $weapon['asset'] }}" alt="{{ $weapon['name'] }}" class="w-full h-full object-contain p-1.5" loading="lazy">
                                    @else
                                        <span class="text-ink-sepia">{!! $weapon['icon_svg'] !!}</span>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex items-center justify-between gap-1.5">
                                        <h4 class="font-display text-base font-bold text-ink truncate">{{ $weapon['name'] }}</h4>
                                        <span class="px-2 py-0.5 rounded-full bg-brass/20 border border-brass-dark/40 font-display text-[11px] font-bold text-brass-dark tabular-nums shrink-0" title="Poids {{ $weapon['weight'] }} / {{ $weapon['total_weight'] }}">
                                            {{ $weapon['chance'] }}
                                        </span>
                                    </div>

                                    <span class="inline-block px-2 py-0.5 rounded bg-parchment-shade/80 border border-parchment-border font-display text-[10px] font-bold uppercase tracking-wider text-ink-sepia">
                                        {{ $weapon['type_label'] }}
                                    </span>

                                    @if ($weapon['discovered'])
                                        <span class="inline-flex items-center gap-1 font-display text-[10px] font-bold uppercase tracking-wider text-forest ml-1">
                                            ✓ Manié
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <p class="font-body text-sm italic text-ink-sepia leading-snug">
                                {{ $weapon['description'] }}
                            </p>

                            {{-- Modificateurs de statistiques --}}
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach ($statLabels as $statKey => $statLabel)
                                    @php $val = (int) ($weapon['mods'][$statKey] ?? 0); @endphp
                                    <div class="codex-stat-mod {{ $val > 0 ? 'codex-stat-mod--pos' : ($val < 0 ? 'codex-stat-mod--neg' : 'codex-stat-mod--neutral') }}">
                                        <span>{{ $statLabel }}</span>
                                        <strong class="tabular-nums">{{ $val > 0 ? '+'.$val : $val }}</strong>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Passif de combat --}}
                            <div class="codex-well p-2.5 space-y-0.5">
                                <span class="font-display text-[11px] font-bold uppercase tracking-wider text-brass-dark block">
                                    Passif · {{ $weapon['passive'] }}
                                </span>
                                <p class="font-body text-sm text-ink leading-snug">
                                    {{ $weapon['passive_desc'] }}
                                </p>
                            </div>
                        </div>

                        @if (count($weapon['synergies']) > 0)
                            <div class="pt-2.5 border-t border-parchment-border/70 space-y-1.5">
                                <span class="font-display text-[10px] font-bold uppercase tracking-wider text-ink-muted block">Synergies liées</span>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($weapon['synergies'] as $syn)
                                        <button
                                            type="button"
                                            wire:click="jumpToSynergy('{{ $syn['id'] }}')"
                                            class="px-2 py-0.5 rounded-full text-xs font-display font-bold border transition cursor-pointer {{ $syn['is_unstable'] ? 'bg-wax/10 border-wax/45 text-wax hover:bg-wax hover:text-[#FBF1DC]' : 'bg-brass/15 border-brass-dark/45 text-brass-dark hover:bg-brass-dark hover:text-[#FBF1DC]' }}"
                                        >
                                            @if ($syn['is_unstable'])
                                                ⚡
                                            @endif
                                            {{ $syn['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 5. ONGLET POUVOIRS (8) --}}
    @if ($tab === 'powers')
        <section id="codex-panel-powers" role="tabpanel" aria-labelledby="codex-tab-powers" class="space-y-4">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="font-display text-lg font-bold text-ink">Les 8 Pouvoirs Élémentaires &amp; Arcaniques</h3>
                <p class="font-body text-sm italic text-ink-muted">Tiers de rareté, effets en arène et taux de tirage Normal vs Super Spin ({{ $rules['pity_threshold'] }}/{{ $rules['pity_threshold'] }}).</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
                @foreach ($this->powers as $power)
                    <article
                        wire:key="codex-power-{{ $power['id'] }}"
                        class="codex-panel codex-panel--framed codex-entry-card relative overflow-hidden p-4 flex flex-col justify-between gap-3.5"
                        style="border-top: 3px solid {{ $power['pigment_hex'] }};"
                    >
                        <div class="pointer-events-none select-none absolute -right-4 -top-4 opacity-[0.11]" aria-hidden="true">
                            {!! $power['sigil_svg'] !!}
                        </div>

                        <div class="relative z-10 space-y-3">
                            <div class="flex items-start gap-3">
                                <div
                                    class="w-12 h-12 rounded-lg border flex items-center justify-center shrink-0"
                                    style="background-color: {{ $power['pigment_soft'] }}; border-color: {{ $power['pigment_hex'] }}; color: {{ $power['pigment_hex'] }};"
                                >
                                    {!! $power['icon_svg'] !!}
                                </div>

                                <div class="min-w-0 flex-1 space-y-1">
                                    <h4 class="font-display text-base font-bold text-ink truncate">{{ $power['name'] }}</h4>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="px-2 py-0.5 rounded-full font-display text-[10px] font-bold uppercase tracking-wider text-[#FBF6EA]"
                                            style="background-color: {{ $power['tier_hex'] }};"
                                        >
                                            {{ $power['tier_label'] }}
                                        </span>

                                        @if ($power['discovered'])
                                            <span class="font-display text-[10px] font-bold uppercase tracking-wider text-forest">
                                                ✓ Maîtrisé
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Probabilités Normal vs Super Spin --}}
                            <div class="grid grid-cols-2 gap-1.5">
                                <div class="codex-well px-2.5 py-1.5 flex items-center justify-between text-xs">
                                    <span class="font-display font-bold text-ink-muted">Normal</span>
                                    <strong class="font-display font-bold text-ink tabular-nums">{{ $power['normal_chance'] }}</strong>
                                </div>
                                <div class="codex-well px-2.5 py-1.5 flex items-center justify-between text-xs">
                                    <span class="font-display font-bold text-ink-muted">Super Spin</span>
                                    <strong class="font-display font-bold tabular-nums {{ $power['super_spin_chance'] === '0%' ? 'text-ink-muted' : 'text-brass-dark' }}">{{ $power['super_spin_chance'] }}</strong>
                                </div>
                            </div>

                            {{-- Effet en arène --}}
                            <div class="codex-well p-2.5 space-y-1" style="border-left: 3px solid {{ $power['pigment_hex'] }};">
                                <span class="font-display text-[11px] font-bold uppercase tracking-wider block" style="color: {{ $power['pigment_hex'] }};">
                                    {{ $power['effect_label'] }}
                                </span>
                                @if ($power['effect_summary'] !== '')
                                    <p class="font-display text-xs font-bold text-ink leading-snug">
                                        {{ $power['effect_summary'] }}
                                    </p>
                                @endif
                                <p class="font-body text-sm text-ink-sepia leading-snug">
                                    {{ $power['description'] }}
                                </p>
                            </div>
                        </div>

                        @if (count($power['synergies']) > 0)
                            <div class="relative z-10 pt-2.5 border-t border-parchment-border/70 space-y-1.5">
                                <span class="font-display text-[10px] font-bold uppercase tracking-wider text-ink-muted block">Synergies liées</span>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($power['synergies'] as $syn)
                                        <button
                                            type="button"
                                            wire:click="jumpToSynergy('{{ $syn['id'] }}')"
                                            class="px-2 py-0.5 rounded-full text-xs font-display font-bold border transition cursor-pointer {{ $syn['is_unstable'] ? 'bg-wax/10 border-wax/45 text-wax hover:bg-wax hover:text-[#FBF1DC]' : 'bg-brass/15 border-brass-dark/45 text-brass-dark hover:bg-brass-dark hover:text-[#FBF1DC]' }}"
                                        >
                                            @if ($syn['is_unstable'])
                                                ⚡
                                            @endif
                                            {{ $syn['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 6. ONGLET SYNERGIES & INSTABILITÉS (16) --}}
    @if ($tab === 'synergies')
        @php
            $matrix = $this->synergyMatrix;
            $selected = $this->selectedSynergy;
            $catalog = $this->synergiesCatalog;
            $mysteryCount = $discovery['total_synergies'] - $discovery['discovered_count'];
        @endphp

        <section id="codex-panel-synergies" role="tabpanel" aria-labelledby="codex-tab-synergies" class="space-y-6">
            {{-- 6A. MATRICE INTERACTIVE SUR LES 3 AXES --}}
            <div id="codex-synergy-matrix" class="codex-panel codex-panel--framed scroll-mt-24 p-4 sm:p-5 space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-display text-lg font-bold text-ink">Matrice Interactive des 16 Synergies</h3>
                            @if ($matrix['meta'] !== '')
                                <span class="px-2.5 py-0.5 rounded-full bg-parchment-bright border border-parchment-border font-display text-[11px] font-bold text-ink-sepia">
                                    {{ $matrix['meta'] }}
                                </span>
                            @endif
                        </div>
                        <p class="font-body text-sm italic text-ink-muted">
                            Explorez les 3 axes d'accords réels du moteur de combat. Survolez ou cliquez une case scellée ou découverte pour consulter sa fiche.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Axe de la matrice des synergies">
                        @foreach ($this->synergyAxes as $axisItem)
                            <button
                                type="button"
                                wire:click="setSynergyAxis('{{ $axisItem['id'] }}')"
                                title="{{ $axisItem['meta'] }}"
                                class="filter-chip {{ $synergyAxis === $axisItem['id'] ? 'is-active' : '' }}"
                                aria-pressed="{{ $synergyAxis === $axisItem['id'] ? 'true' : 'false' }}"
                            >
                                <span>{{ $axisItem['label'] }}</span>
                                <span class="text-[11px] opacity-80">({{ $axisItem['count'] }})</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Tableau 8x8 scrollable horizontalement avec 1re colonne sticky --}}
                <div
                    class="codex-matrix-scroll"
                    x-on:scroll.passive="window.dispatchEvent(new Event('scroll'))"
                >
                    <table class="codex-matrix-table">
                        <thead>
                            <tr>
                                <th scope="col" class="codex-matrix-sticky codex-matrix-corner">
                                    <span class="font-display text-[11px] font-bold uppercase tracking-wider text-ink-sepia">
                                        {{ $matrix['row_header'] }} \ {{ $matrix['col_header'] }}
                                    </span>
                                </th>
                                @foreach ($matrix['cols'] as $col)
                                    <th scope="col" class="codex-matrix-colhead">
                                        <div class="flex flex-col items-center gap-1">
                                            <span class="text-ink-sepia">{!! $col['icon_svg'] !!}</span>
                                            <span class="font-display text-[11px] font-bold text-ink leading-tight">{{ $col['name'] }}</span>
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($matrix['rows'] as $row)
                                <tr wire:key="matrix-row-{{ $matrix['axis'] }}-{{ $row['id'] }}">
                                    <th scope="row" class="codex-matrix-sticky codex-matrix-rowhead">
                                        <div class="flex items-center gap-2">
                                            <span class="text-ink-sepia">{!! $row['icon_svg'] !!}</span>
                                            <span class="font-display text-xs font-bold text-ink whitespace-nowrap">{{ $row['name'] }}</span>
                                        </div>
                                    </th>

                                    @foreach ($matrix['cols'] as $col)
                                        @php $cell = $matrix['cells'][$row['id']][$col['id']] ?? null; @endphp
                                        <td class="codex-matrix-td">
                                            @if ($cell !== null)
                                                <button
                                                    type="button"
                                                    wire:click="selectSynergy('{{ $cell['id'] }}')"
                                                    aria-label="{{ $cell['aria_label'] }}"
                                                    aria-pressed="{{ $cell['selected'] ? 'true' : 'false' }}"
                                                    data-tooltip-eyebrow="{{ $cell['tooltip_eyebrow'] }}"
                                                    data-tooltip-title="{{ $cell['tooltip_title'] }}"
                                                    data-tooltip-desc="{{ $cell['tooltip_desc'] }}"
                                                    data-tooltip-tone="{{ $cell['tooltip_tone'] }}"
                                                    data-tooltip-hex="{{ $cell['tooltip_hex'] }}"
                                                    class="codex-matrix-cell {{ $cell['is_unstable'] ? 'codex-matrix-cell--unstable' : 'codex-matrix-cell--harmonic' }} {{ $cell['discovered'] ? '' : 'codex-matrix-cell--mystery' }} {{ $cell['selected'] ? 'codex-matrix-cell--selected' : '' }}"
                                                >
                                                    <span aria-hidden="true">{{ $cell['short_label'] }}</span>
                                                </button>
                                            @else
                                                <span class="codex-matrix-empty" aria-hidden="true">·</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Légende de la matrice --}}
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-body text-ink-sepia pt-1">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="codex-legend-swatch codex-matrix-cell--harmonic">✦</span>
                        <span>Harmonieuse découverte</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="codex-legend-swatch codex-matrix-cell--unstable">⚡</span>
                        <span>Instable découverte</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="codex-legend-swatch codex-matrix-cell--harmonic codex-matrix-cell--mystery">❓</span>
                        <span>Harmonieuse mystère</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="codex-legend-swatch codex-matrix-cell--unstable codex-matrix-cell--mystery">⚡?</span>
                        <span>Instable mystère</span>
                    </span>
                </div>

                {{-- Fiche focus de la synergie sélectionnée dans la matrice --}}
                @if ($selected !== null)
                    <div class="p-4 rounded-lg border-2 {{ $selected['is_unstable'] ? 'bg-wax/10 border-wax' : 'bg-brass/15 border-brass-dark' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full font-display text-[10px] font-bold uppercase tracking-wider {{ $selected['is_unstable'] ? 'bg-wax text-[#FBF1DC]' : 'bg-brass-dark text-[#FBF1DC]' }}">
                                    {{ $selected['is_unstable'] ? '⚡ Synergie Instable' : '✦ Synergie Harmonieuse' }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full font-display text-[10px] font-bold uppercase tracking-wider {{ $selected['discovered'] ? 'bg-forest/15 text-forest border border-forest/40' : 'bg-parchment-bright text-ink-sepia border border-parchment-border' }}">
                                    {{ $selected['discovered'] ? 'Découverte' : 'Mystère ❓' }}
                                </span>
                                @foreach ($selected['component_badges'] as $badge)
                                    <span class="px-2 py-0.5 rounded bg-parchment-bright border border-parchment-border font-display text-[11px] font-bold text-ink">
                                        {{ $badge['category'] }} : {{ $badge['label'] }}
                                    </span>
                                @endforeach
                            </div>

                            <h4 class="font-display text-base font-bold text-ink">
                                {{ $selected['display_name'] }}
                            </h4>
                            <p class="font-body text-sm text-ink-sepia">
                                {{ $selected['display_description'] }}
                            </p>
                        </div>

                        <button
                            type="button"
                            wire:click="selectSynergy(null)"
                            class="btn-cartouche btn-cartouche--sm shrink-0 self-start sm:self-center"
                        >
                            Fermer l'aperçu
                        </button>
                    </div>
                @endif
            </div>

            {{-- 6B. CATALOGUE FILTRABLE DES 16 SYNERGIES --}}
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <h3 class="font-display text-lg font-bold text-ink">Catalogue des 16 Synergies &amp; Instabilités</h3>

                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filtrer le catalogue des synergies">
                        <button type="button" wire:click="setSynergyFilter('all')" class="filter-chip {{ $synergyFilter === 'all' ? 'is-active' : '' }}">
                            Toutes ({{ $discovery['total_synergies'] }})
                        </button>
                        <button type="button" wire:click="setSynergyFilter('harmonic')" class="filter-chip {{ $synergyFilter === 'harmonic' ? 'is-active' : '' }}">
                            Harmonieuses ({{ $discovery['total_harmonic'] }})
                        </button>
                        <button type="button" wire:click="setSynergyFilter('unstable')" class="filter-chip {{ $synergyFilter === 'unstable' ? 'is-active' : '' }}" style="--chip-hex: var(--wax);">
                            Instables ({{ $discovery['total_unstable'] }})
                        </button>
                        <button type="button" wire:click="setSynergyFilter('discovered')" class="filter-chip {{ $synergyFilter === 'discovered' ? 'is-active' : '' }}" style="--chip-hex: var(--forest);">
                            Découvertes ({{ $discovery['discovered_count'] }})
                        </button>
                        <button type="button" wire:click="setSynergyFilter('mystery')" class="filter-chip {{ $synergyFilter === 'mystery' ? 'is-active' : '' }}">
                            Mystères ({{ $mysteryCount }})
                        </button>
                    </div>
                </div>

                @if (count($catalog) === 0)
                    <div class="codex-panel p-6 text-center space-y-3">
                        <p class="font-display text-sm font-bold text-ink-sepia">
                            Aucune synergie ne correspond à ce filtre pour le moment.
                        </p>
                        <button type="button" wire:click="setSynergyFilter('all')" class="btn-cartouche btn-cartouche--sm">
                            Afficher les 16 synergies
                        </button>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach ($catalog as $synergy)
                            <article
                                wire:key="codex-syn-{{ $synergy['id'] }}"
                                class="codex-panel p-4 flex flex-col justify-between gap-3 {{ $synergy['is_unstable'] ? 'codex-synergy-card--unstable' : '' }} {{ $synergy['discovered'] ? '' : 'codex-synergy-card--mystery' }} {{ $synergy['selected'] ? 'codex-synergy-card--selected' : '' }}"
                            >
                                <div class="space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="px-2 py-0.5 rounded-full font-display text-[10px] font-bold uppercase tracking-wider {{ $synergy['is_unstable'] ? 'bg-wax text-[#FBF1DC]' : 'bg-brass-dark text-[#FBF1DC]' }}">
                                            {{ $synergy['is_unstable'] ? '⚡ Instable' : '✦ Harmonieuse' }}
                                        </span>

                                        <span class="px-2 py-0.5 rounded-full font-display text-[10px] font-bold uppercase tracking-wider {{ $synergy['discovered'] ? 'bg-forest/15 text-forest border border-forest/45' : 'bg-parchment-shade/70 text-ink-sepia border border-parchment-border' }}">
                                            {{ $synergy['discovered'] ? 'Découverte' : 'Mystère ❓' }}
                                        </span>
                                    </div>

                                    <h4 class="font-display text-base font-bold text-ink">
                                        {{ $synergy['display_name'] }}
                                    </h4>

                                    {{-- Option A : paire de composants requise toujours indiquée --}}
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @foreach ($synergy['component_badges'] as $index => $badge)
                                            @if ($index > 0)
                                                <span class="font-display text-xs font-bold text-brass-dark">+</span>
                                            @endif
                                            <span class="px-2 py-0.5 rounded bg-parchment-bright border border-parchment-border font-display text-xs font-bold text-ink">
                                                {{ $badge['label'] }}
                                            </span>
                                        @endforeach
                                    </div>

                                    <p class="font-body text-sm leading-snug {{ $synergy['discovered'] ? 'text-ink' : 'italic text-ink-muted' }}">
                                        {{ $synergy['display_description'] }}
                                    </p>
                                </div>

                                <div class="pt-2 border-t border-parchment-border/60 flex items-center justify-between text-xs">
                                    <span class="font-display font-bold text-ink-muted">{{ $synergy['axis_label'] }}</span>
                                    <button
                                        type="button"
                                        wire:click="jumpToSynergy('{{ $synergy['id'] }}')"
                                        @click="document.getElementById('codex-synergy-matrix')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })"
                                        class="font-display font-bold text-brass-dark hover:text-wax transition"
                                    >
                                        Voir dans la matrice →
                                    </button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
