<div
    class="space-y-6"
    @if(! $isAdmin && ! $isSpinning && $spinCharges < $maxCharges) wire:poll.10s="refreshState" @endif
>
    {{-- Notification Codex --}}
    @if ($notification)
        <div
            role="status"
            class="codex-alert {{ $notificationType === 'error' ? 'codex-alert--error' : ($notificationType === 'success' ? 'codex-alert--success' : ($notificationType === 'warning' ? 'codex-alert--warning' : 'codex-alert--info')) }}"
        >
            <span>{{ $notification }}</span>
            <button type="button" wire:click="dismissNotification" class="font-display font-bold px-2 py-0.5 rounded hover:bg-black/5 cursor-pointer" aria-label="Fermer">&times;</button>
        </div>
    @endif

    {{-- Barre Admin & Forge Personnalisée --}}
    @if ($isAdmin)
        <div class="space-y-4">
            <div class="codex-panel codex-panel--gold p-4 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-full bg-brass/20 border border-brass-dark/50 flex items-center justify-center text-lg shrink-0" aria-hidden="true"><x-glyph name="crown" /></span>
                    <div>
                        <h3 class="font-display font-bold text-sm text-ink flex items-center gap-2">
                            <span>Atelier Administrateur</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-display font-bold bg-wax/15 text-wax border border-wax/40">ACTIF</span>
                        </h3>
                        <p class="text-sm text-ink-sepia">Tirages illimités · Pièces infinies · Contrôles de test</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="adminAddCoins(50000)" class="btn-cartouche btn-cartouche--sm">
                        +50 000 <x-glyph name="coin" />
                    </button>
                    <button type="button" wire:click="adminTriggerSuperSpin" class="btn-cartouche btn-cartouche--sm">
                        Forcer Super Spin (10/10)
                    </button>
                    <button type="button" wire:click="adminResetPity" class="btn-cartouche btn-cartouche--sm">
                        Reset Pity
                    </button>
                    <button type="button" wire:click="toggleAdminForge" class="btn-brass btn-brass--sm">
                        <span>Forge personnalisée</span>
                        <span class="text-xs opacity-80">{{ $showAdminForge ? '▲' : '▼' }}</span>
                    </button>
                </div>
            </div>

            @if ($showAdminForge)
                <div class="codex-panel codex-panel--gold p-5 space-y-5">
                    <div class="flex items-start justify-between gap-3 pb-3 border-b border-parchment-border">
                        <div>
                            <h4 class="font-display font-bold text-base text-ink">
                                Forge Personnalisée &amp; Simulateur de Roue
                            </h4>
                            <p class="text-sm text-ink-sepia">
                                Composez une combinaison Race, Arme, Pouvoir et Rareté pour tester le Paper Doll et la Volvelle.
                            </p>
                        </div>
                        <button type="button" wire:click="toggleAdminForge" class="btn-cartouche btn-cartouche--sm" aria-label="Fermer la Forge">&times;</button>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <div class="lg:col-span-7 space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="codex-well p-3">
                                    <label for="admin-race" class="block font-display text-xs font-bold uppercase tracking-wider text-ink-sepia mb-1.5">
                                        1. Race
                                    </label>
                                    <select id="admin-race" wire:model.live="adminSelectedRace" class="codex-select w-full">
                                        @foreach ($this->adminAllRaces as $r)
                                            <option value="{{ $r['id'] }}">{{ $r['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="codex-well p-3">
                                    <label for="admin-weapon" class="block font-display text-xs font-bold uppercase tracking-wider text-ink-sepia mb-1.5">
                                        2. Arme
                                    </label>
                                    <select id="admin-weapon" wire:model.live="adminSelectedWeapon" class="codex-select w-full">
                                        @foreach ($this->adminAllWeapons as $w)
                                            <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="codex-well p-3">
                                    <label for="admin-power" class="block font-display text-xs font-bold uppercase tracking-wider text-ink-sepia mb-1.5">
                                        3. Pouvoir
                                    </label>
                                    <select id="admin-power" wire:model.live="adminSelectedPower" class="codex-select w-full">
                                        @foreach ($this->adminAllPowers as $p)
                                            <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="codex-well p-3">
                                    <label for="admin-rarity" class="block font-display text-xs font-bold uppercase tracking-wider text-ink-sepia mb-1.5">
                                        4. Palier Rareté
                                    </label>
                                    <select id="admin-rarity" wire:model.live="adminSelectedRarity" class="codex-select w-full">
                                        @foreach (\App\Enums\Rarity::cases() as $rarity)
                                            <option value="{{ $rarity->value }}">{{ $rarity->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Diagnostic Calques & Synergies --}}
                            <div class="codex-well p-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-display text-xs font-bold uppercase text-ink-sepia">Calques :</span>
                                    <span class="px-2 py-0.5 rounded font-display text-xs font-bold border {{ $this->adminAssetStatus['race'] ? 'bg-forest/10 border-forest/40 text-forest' : 'bg-parchment-shade/60 border-parchment-border text-ink-muted' }}">
                                        Race {{ $this->adminAssetStatus['race'] ? '✓' : 'Blason' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded font-display text-xs font-bold border {{ $this->adminAssetStatus['weapon'] ? 'bg-forest/10 border-forest/40 text-forest' : 'bg-parchment-shade/60 border-parchment-border text-ink-muted' }}">
                                        Arme {{ $this->adminAssetStatus['weapon'] ? '✓' : '—' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded font-display text-xs font-bold border {{ $this->adminAssetStatus['aura'] ? 'bg-brass/20 border-brass-dark/40 text-brass-dark' : 'bg-parchment-shade/60 border-parchment-border text-ink-muted' }}">
                                        Aura {{ $this->adminAssetStatus['aura'] ? '✓' : '—' }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-2 flex-wrap">
                                    @forelse ($this->adminDetectedSynergies as $syn)
                                        <span class="px-2.5 py-0.5 rounded-full font-display text-xs font-bold border {{ ! empty($syn['is_unstable']) ? 'bg-wax/10 border-wax/40 text-wax' : 'bg-brass/20 border-brass-dark/40 text-brass-dark' }}">
                                            {{ ! empty($syn['is_unstable']) ? 'ϟ' : '✦' }} {{ $syn['name'] }}
                                        </span>
                                    @empty
                                        <span class="text-sm italic text-ink-muted">Aucune synergie directe</span>
                                    @endforelse
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button" wire:click="adminSpawnCustom(false)" class="btn-brass flex-1">
                                    Révélation Directe
                                </button>
                                <button type="button" wire:click="adminSpawnCustom(true)" class="btn-wax flex-1">
                                    Lancer la Roue Synchronisée
                                </button>
                            </div>
                        </div>

                        {{-- Aperçu Live via la vraie Carte Universelle --}}
                        <div class="lg:col-span-5 flex flex-col items-center gap-2">
                            <span class="font-display text-xs font-bold uppercase tracking-wider text-ink-sepia">
                                Aperçu Live · Carte Universelle
                            </span>
                            <x-folio-card :card="$this->adminPreviewCard" :showOwnerActions="false" folioKey="admin-forge-preview" />
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- En-tête & Cartouches Énergie / Pity --}}
    {{-- Scène Principale : Panel Gauche (Charges/Chance + Volvelle) & Panel Droit (Étapes + Carte Universelle) --}}
    <div
        x-data="codexVolvelle()"
        class="invocation-grid"
    >
        {{-- Colonne Gauche : Charges & Chance compacts au-dessus de la Volvelle centrée --}}
        <div class="volvelle-column">
            <script type="application/json" x-ref="bootConfig" wire:ignore>@json($volvelleBootConfig)</script>

            <section class="volvelle-status-panel codex-panel w-full p-3 space-y-2" aria-label="La Roue du Destin">
                <h1 class="sr-only">La Roue du Destin</h1>

                {{-- Charges + Chrono Live --}}
                <div class="codex-well px-3 py-1.5 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-display text-[11px] font-bold uppercase tracking-wider text-ink-sepia">Charges :</span>
                        @if ($isAdmin)
                            <span class="font-display font-bold text-xs text-brass-dark tabular-nums">∞ Illimité</span>
                        @else
                            <div class="flex items-center gap-0.5" aria-label="{{ $spinCharges }} sur {{ $maxCharges }} charges">
                                @for ($i = 1; $i <= $maxCharges; $i++)
                                    <svg class="w-3.5 h-3.5 {{ $i <= $spinCharges ? 'text-wax' : 'text-ink-muted/30' }}" viewBox="0 0 18 22" aria-hidden="true">
                                        <path d="M9 1.5 C9 1.5 2.5 10 2.5 14.2 C2.5 17.8 5.4 20.5 9 20.5 C12.6 20.5 15.5 17.8 15.5 14.2 C15.5 10 9 1.5 9 1.5 Z" fill="currentColor"/>
                                    </svg>
                                @endfor
                                <span class="font-display text-xs font-bold text-ink tabular-nums ml-1">({{ $spinCharges }}/{{ $maxCharges }})</span>
                            </div>
                        @endif
                    </div>

                    @if (! $isAdmin && $spinCharges < $maxCharges)
                        <div
                            wire:key="spin-timer-{{ $spinCharges }}-{{ $nextRegenSeconds }}"
                            x-data="{
                                remaining: {{ (int) $nextRegenSeconds }},
                                interval: null,
                                formatTime() {
                                    const s = Math.max(0, parseInt(this.remaining, 10) || 0);
                                    const m = Math.floor(s / 60);
                                    const sec = s % 60;
                                    return (m < 10 ? '0' : '') + m + ':' + (sec < 10 ? '0' : '') + sec;
                                },
                                init() {
                                    this.interval = setInterval(() => {
                                        if (this.remaining > 0) {
                                            this.remaining--;
                                        } else if (!this.$wire?.isSpinning) {
                                            clearInterval(this.interval);
                                            this.interval = null;
                                            $wire.call('refreshState');
                                        }
                                    }, 1000);
                                },
                                destroy() {
                                    if (this.interval) clearInterval(this.interval);
                                }
                            }"
                            class="px-2 py-0.5 rounded-full bg-parchment-bright border border-brass-dark/40 font-display text-[11px] font-bold text-ink-sepia tabular-nums"
                        >
                            +1 dans <strong x-text="formatTime()" class="text-ink">{{ sprintf('%02d:%02d', floor($nextRegenSeconds / 60), $nextRegenSeconds % 60) }}</strong>
                        </div>
                    @endif
                </div>

                {{-- Jauge de Chance (Pity 10/10) --}}
                <div class="codex-well px-3 py-1.5 flex items-center gap-2.5">
                    <span class="font-display text-[11px] font-bold uppercase tracking-wider text-ink-sepia shrink-0">Chance :</span>
                    <div class="flex-1 h-2 rounded-full bg-ink-sepia/15 overflow-hidden border border-brass-dark/30">
                        <div
                            class="h-full rounded-full transition-all duration-500 {{ $pityCounter >= $pityMax ? 'bg-gradient-to-r from-brass-dark via-brass to-brass-light animate-pulse' : 'bg-gradient-to-r from-wax to-brass' }}"
                            style="width: {{ min(100, ($pityCounter / $pityMax) * 100) }}%"
                        ></div>
                    </div>
                    <span class="font-display text-xs font-bold text-brass-dark tabular-nums shrink-0">{{ $pityCounter }}/{{ $pityMax }}</span>
                    @if ($pityCounter >= $pityMax)
                        <span class="px-2 py-0.5 rounded-full bg-brass/25 border border-brass-dark/50 font-display text-[10px] font-bold text-brass-dark shrink-0">
                            ✦ SUPER SPIN
                        </span>
                    @endif
                </div>
            </section>

            <div class="volvelle-wheel-wrap">
            <div class="volvelle-stage">
                <svg class="volvelle-pointer" viewBox="0 0 32 40" aria-hidden="true">
                    <polygon points="16,38 3,6 16,13 29,6" fill="#C49A3A" stroke="#3B2A10" stroke-width="1.8"/>
                    <circle cx="16" cy="10" r="3.4" fill="#F5E4B8" stroke="#3B2A10" stroke-width="1.3"/>
                </svg>

                <div wire:ignore class="w-full h-full">
                    <svg class="volvelle-svg" viewBox="0 0 500 500" role="img" aria-label="Volvelle à trois anneaux : Races, Armes, Pouvoirs">
                        <defs>
                            <radialGradient id="volvelleRim" cx="50%" cy="50%" r="50%">
                                <stop offset="86%" stop-color="#EBE0C8"/>
                                <stop offset="96%" stop-color="#C8B48A"/>
                                <stop offset="100%" stop-color="#7D6239"/>
                            </radialGradient>
                            <filter id="ringGlowFilter" x="-15%" y="-15%" width="130%" height="130%">
                                <feGaussianBlur stdDeviation="3.5" result="blur"/>
                                <feMerge>
                                    <feMergeNode in="blur"/>
                                    <feMergeNode in="SourceGraphic"/>
                                </feMerge>
                            </filter>
                            <clipPath id="volvelle-clip-25" clipPathUnits="userSpaceOnUse"><circle cx="0" cy="0" r="12.5"/></clipPath>
                            <clipPath id="volvelle-clip-30" clipPathUnits="userSpaceOnUse"><circle cx="0" cy="0" r="15"/></clipPath>
                            <clipPath id="volvelle-clip-34" clipPathUnits="userSpaceOnUse"><circle cx="0" cy="0" r="17"/></clipPath>
                        </defs>

                        <circle cx="250" cy="250" r="245" fill="url(#volvelleRim)" stroke="#4A3618" stroke-width="3"/>

                        <g x-ref="ringPowers" class="volvelle-ring volvelle-ring--powers"></g>
                        <circle class="volvelle-ring-glow" :class="{ 'is-active-ring': activeRing === 'power' }" cx="250" cy="250" r="213" fill="none" stroke="#F0CC6B" stroke-width="58" filter="url(#ringGlowFilter)" opacity="0" pointer-events="none"/>
                        <circle cx="250" cy="250" r="184" fill="none" stroke="#4A3618" stroke-width="2.4"/>

                        <g x-ref="ringWeapons" class="volvelle-ring volvelle-ring--weapons"></g>
                        <circle class="volvelle-ring-glow" :class="{ 'is-active-ring': activeRing === 'weapon' }" cx="250" cy="250" r="155" fill="none" stroke="#F0CC6B" stroke-width="58" filter="url(#ringGlowFilter)" opacity="0" pointer-events="none"/>
                        <circle cx="250" cy="250" r="126" fill="none" stroke="#4A3618" stroke-width="2.4"/>

                        <g x-ref="ringRaces" class="volvelle-ring volvelle-ring--races"></g>
                        <circle class="volvelle-ring-glow" :class="{ 'is-active-ring': activeRing === 'race' }" cx="250" cy="250" r="96" fill="none" stroke="#F0CC6B" stroke-width="60" filter="url(#ringGlowFilter)" opacity="0" pointer-events="none"/>
                        <circle cx="250" cy="250" r="66" fill="#D9CBA8" stroke="#4A3618" stroke-width="2.6"/>
                    </svg>
                </div>

                {{-- Sceau Central 1:1 --}}
                <div class="volvelle-center-trigger">
                    <button
                        type="button"
                        wire:click="spin"
                        wire:loading.attr="disabled"
                        @disabled((! $isAdmin && $spinCharges <= 0) || ! empty($revealedCharacter) || $isSpinning)
                        class="btn-wax-seal {{ $pityCounter >= $pityMax ? 'btn-wax-seal--gold' : '' }}"
                        title="{{ ! empty($revealedCharacter) ? 'Finalisez le tirage ci-dessous' : 'Lancer la Roue' }}"
                    >
                        <span wire:loading.remove wire:target="spin" class="flex flex-col items-center gap-0.5 leading-tight">
                            @if ($pityCounter >= $pityMax)
                                <span>Super Spin !</span>
                            @else
                                <span>Lancer la Roue</span>
                            @endif
                            <small class="text-[10px] opacity-90 font-semibold normal-case tracking-normal">
                                @if ($isAdmin)
                                    ∞ Illimité
                                @elseif ($spinCharges > 0)
                                    1 charge
                                @else
                                    Recharge en cours
                                @endif
                            </small>
                        </span>
                        <span wire:loading wire:target="spin" class="text-[11px]">
                            Tirage...
                        </span>
                    </button>
                </div>
            </div>

            {{-- Ticket d'Urgence si 0 charge --}}
            @if (! $isAdmin && $spinCharges <= 0 && empty($revealedCharacter) && ! $isSpinning)
                <div class="w-full max-w-sm flex flex-col items-center gap-1.5 pt-1">
                    @if ($emergencyCost !== null)
                        <button
                            type="button"
                            wire:click="buyEmergencySpin"
                            wire:loading.attr="disabled"
                            @disabled($coins < $emergencyCost)
                            class="btn-brass btn-brass--sm w-full"
                        >
                            <span wire:loading.remove wire:target="buyEmergencySpin"><x-glyph name="ticket" /> Ticket d'Urgence : +1 charge ({{ $emergencyCost }} <x-glyph name="coin" />)</span>
                            <span wire:loading wire:target="buyEmergencySpin">Achat en cours...</span>
                        </button>
                        <span class="text-xs font-display font-semibold text-ink-sepia">
                            @if ($coins < $emergencyCost)
                                Pas assez de pièces ({{ $coins }}/{{ $emergencyCost }} <x-glyph name="coin" />)
                            @else
                                {{ $emergencyRemaining }} achat{{ $emergencyRemaining > 1 ? 's' : '' }} restant{{ $emergencyRemaining > 1 ? 's' : '' }} aujourd'hui
                            @endif
                        </span>
                    @else
                        <span class="text-xs font-display font-semibold text-ink-muted">
                            Tickets d'Urgence épuisés pour aujourd'hui
                        </span>
                    @endif
                </div>
            @endif
            </div>
        </div>

        {{-- Colonne Droite : 3 Pilules Séquentielles + Scène de Révélation --}}
        <div class="flex flex-col gap-4">
            <ol class="sequence-steps" aria-label="Étapes du tirage">
                <li class="seq-pill" :class="{ 'is-active': activeRing === 'race', 'is-locked': Boolean(stepState.race) }">
                    <span class="seq-pill-num">1</span>
                    <span class="seq-pill-icon" x-html="stepState.race ? stepIconHtml('races', stepState.race.id, stepState.race.name) : '?'">?</span>
                    <span class="seq-pill-body">
                        <span class="seq-pill-label">Race</span>
                        <strong class="seq-pill-value" x-text="stepState.race ? stepState.race.name : '—'">—</strong>
                    </span>
                </li>

                <li class="seq-pill" :class="{ 'is-active': activeRing === 'weapon', 'is-locked': Boolean(stepState.weapon) }">
                    <span class="seq-pill-num">2</span>
                    <span class="seq-pill-icon" x-html="stepState.weapon ? stepIconHtml('weapons', stepState.weapon.id, stepState.weapon.name) : '?'">?</span>
                    <span class="seq-pill-body">
                        <span class="seq-pill-label">Arme</span>
                        <strong class="seq-pill-value" x-text="stepState.weapon ? stepState.weapon.name : '—'">—</strong>
                    </span>
                </li>

                <li class="seq-pill" :class="{ 'is-active': activeRing === 'power', 'is-locked': Boolean(stepState.power) }" :style="stepState.power ? '--step-accent:' + stepState.power.pigment_hex : ''">
                    <span class="seq-pill-num">3</span>
                    <span class="seq-pill-icon" x-html="stepState.power ? stepIconHtml('powers', stepState.power.id, stepState.power.name) : '?'">?</span>
                    <span class="seq-pill-body">
                        <span class="seq-pill-label">Pouvoir</span>
                        <strong class="seq-pill-value" x-text="stepState.power ? stepState.power.name : '—'">—</strong>
                    </span>
                </li>
            </ol>

            <div class="ritual-stage" x-ref="ritualStage" aria-live="polite">
                @if ($revealedCharacter && ! $isSpinning)
                    <div class="w-full flex flex-col items-center gap-3.5 folio-reveal-arrive">
                        <span class="px-3.5 py-1 rounded-full bg-brass/20 border border-brass-dark/45 font-display text-xs font-bold uppercase tracking-wider text-brass-dark">
                            Finalisez le tirage ci-dessous
                        </span>

                        <x-folio-card
                            :card="$revealedCharacter"
                            :showOwnerActions="false"
                            :animateStamp="true"
                            folioKey="wheel-reveal-{{ $revealedCharacter['id'] }}"
                        />

                        {{-- Wrapper Externe : Actions Garder / Recycler & Indice Flip --}}
                        <div class="flex flex-wrap items-center justify-center gap-3 w-full max-w-[316px]">
                            <button
                                type="button"
                                wire:click="keepCharacter"
                                wire:loading.attr="disabled"
                                class="btn-brass flex-1 whitespace-nowrap"
                            >
                                <span wire:loading.remove wire:target="keepCharacter">Garder</span>
                                <span wire:loading wire:target="keepCharacter">Ajout...</span>
                            </button>
                            <button
                                type="button"
                                wire:click="recycleCharacter"
                                wire:loading.attr="disabled"
                                class="btn-cartouche flex-1 whitespace-nowrap tabular-nums"
                            >
                                <span wire:loading.remove wire:target="recycleCharacter">Recycler (+{{ $revealedCharacter['recycle_value'] }} <x-glyph name="coin" />)</span>
                                <span wire:loading wire:target="recycleCharacter">Recyclage...</span>
                            </button>
                        </div>

                        <p class="text-xs font-body italic text-ink-muted text-center">
                            Cliquez sur la carte pour la retourner et voir ses stats &amp; capacités.
                        </p>
                    </div>
                @elseif ($isSpinning)
                    <div class="w-full flex flex-col items-center gap-3.5">
                        <span
                            class="px-3.5 py-1 rounded-full bg-brass/20 border border-brass-dark/45 font-display text-xs font-bold uppercase tracking-wider text-brass-dark transition-colors duration-300"
                            x-text="assemblyStatusLabel()"
                        >
                            Les roues tournent...
                        </span>

                        {{-- Folio d'Incantation : assemblage progressif 316×440 avant bascule sur <x-folio-card> --}}
                        <div
                            class="incantation-folio"
                            :data-rarity="assembly.showRarity && assembly.reveal?.rarity ? assembly.reveal.rarity.key : 'pending'"
                            :class="{
                                'is-phase-race': assembly.showRace,
                                'is-phase-weapon': assembly.showWeapon,
                                'is-phase-power': assembly.showPower,
                                'is-climax': assembly.showRarity,
                                'is-lucky-spin': Boolean(assembly.reveal?.is_lucky_spin),
                                'is-impact-pulse': assembly.impactPulse,
                                'is-rarity-shake': assembly.rarityShake,
                            }"
                            :style="assembly.showPower && assembly.reveal?.power ? '--incant-power:' + assembly.reveal.power.pigment_hex + '; --incant-power-soft:' + assembly.reveal.power.pigment_soft : ''"
                        >
                            <div class="incantation-folio-face">
                                {{-- En-tête mystère + Flash Synergie --}}
                                <div class="folio-head">
                                    <div class="folio-title-block">
                                        <span class="incant-title-mystery" x-text="assembly.showRarity ? 'Scellement...' : 'Incantation...'">Incantation...</span>
                                        <span
                                            x-show="assembly.showPower && (assembly.reveal?.synergy?.count || 0) > 0"
                                            x-cloak
                                            class="syn-seal-badge incant-syn-flash"
                                            :class="{ 'is-unstable': Boolean(assembly.reveal?.synergy?.has_unstable) }"
                                            aria-hidden="true"
                                        >
                                            <span x-text="assembly.reveal?.synergy?.has_unstable ? 'ϟ' : '✦'">✦</span>
                                            <small
                                                x-show="(assembly.reveal?.synergy?.count || 0) > 1"
                                                class="syn-seal-count tabular-nums"
                                                x-text="assembly.reveal?.synergy?.count"
                                            ></small>
                                        </span>
                                    </div>
                                    <span class="power-medallion incant-score-mystery tabular-nums" aria-hidden="true">?</span>
                                </div>

                                {{-- Cadre Portrait Miroir (196×196) : Assemblage Calques & Particules --}}
                                <div class="codex-portrait-frame incant-portrait">
                                    <div class="incant-rune-ring" :class="{ 'is-dimmed': assembly.showRace }" aria-hidden="true">
                                        <svg viewBox="0 0 180 180">
                                            <circle cx="90" cy="90" r="82" fill="none" stroke="currentColor" stroke-width="1.2" stroke-dasharray="4 5"/>
                                            <circle cx="90" cy="90" r="64" fill="none" stroke="currentColor" stroke-width="1" stroke-dasharray="2 4"/>
                                            <polygon points="90,12 100,76 164,90 100,104 90,168 80,104 16,90 80,76" fill="none" stroke="currentColor" stroke-width="1.1"/>
                                        </svg>
                                    </div>

                                    {{-- Sigil de Pouvoir en filigrane (Étape 3) --}}
                                    <div
                                        x-show="assembly.showPower"
                                        x-cloak
                                        class="incant-sigil-slot"
                                        x-html="assemblyPowerSigilHtml()"
                                    ></div>

                                    {{-- Estampille discrète Super Spin --}}
                                    <span
                                        x-show="Boolean(assembly.reveal?.is_lucky_spin)"
                                        x-cloak
                                        class="folio-lucky-mark incant-lucky-pulse"
                                        aria-hidden="true"
                                    >
                                        <svg viewBox="0 0 20 20">
                                            <path d="M10 1.5 L12.1 7.9 L18.5 10 L12.1 12.1 L10 18.5 L7.9 12.1 L1.5 10 L7.9 7.9 Z" fill="currentColor"/>
                                        </svg>
                                    </span>

                                    {{-- Assemblage Paper Doll (quand la race a son portrait WebP) --}}
                                    <div
                                        x-show="Boolean(assembly.reveal?.layers?.has_portrait)"
                                        x-cloak
                                        class="codex-doll"
                                        :class="{ 'is-contrast-halo': assembly.showPower && Boolean(assembly.reveal?.layers?.is_pale_aura) }"
                                        :style="{ '--halo-pigment': assembly.reveal?.power?.pigment_soft || 'rgba(184, 146, 58, 0.18)' }"
                                    >
                                        <div class="codex-doll-halo incant-halo" :class="{ 'is-bloom': assembly.showPower }"></div>

                                        <img
                                            x-show="assembly.showRace && Boolean(assembly.reveal?.layers?.race)"
                                            :src="assembly.reveal?.layers?.race || ''"
                                            class="codex-doll-layer codex-doll-layer--race incant-layer-race"
                                            alt=""
                                        >

                                        <img
                                            x-show="assembly.showWeapon && Boolean(assembly.reveal?.layers?.base_weapon)"
                                            :src="assembly.reveal?.layers?.base_weapon || ''"
                                            class="codex-doll-layer codex-doll-layer--weapon incant-layer-weapon"
                                            :class="{ 'is-dissolving': assembly.weaponDissolved }"
                                            alt=""
                                        >

                                        <div
                                            x-show="assembly.showWeapon && !assembly.reveal?.layers?.base_weapon && !assembly.showPower"
                                            x-cloak
                                            class="incant-weapon-glyph"
                                            x-html="assembly.reveal?.weapon ? stepIconHtml('weapons', assembly.reveal.weapon.id, assembly.reveal.weapon.name) : ''"
                                        ></div>

                                        <img
                                            x-show="assembly.showPower && Boolean(assembly.reveal?.layers?.aura)"
                                            :src="assembly.reveal?.layers?.aura || ''"
                                            class="codex-doll-layer codex-doll-layer--aura incant-layer-aura"
                                            :class="{
                                                'is-pale-aura': Boolean(assembly.reveal?.layers?.is_pale_aura),
                                                'is-teleport-aura': Boolean(assembly.reveal?.layers?.is_teleportation_aura),
                                                'is-invis-reveal': Boolean(assembly.reveal?.layers?.is_invisibility),
                                            }"
                                            alt=""
                                        >
                                    </div>

                                    {{-- Repli Blason Héraldique (race sans portrait WebP) --}}
                                    <div
                                        x-show="assembly.showRace && assembly.reveal && !assembly.reveal.layers?.has_portrait"
                                        x-cloak
                                        class="heraldic-blason incant-layer-race"
                                    >
                                        <span class="heraldic-initial" x-text="assembly.reveal?.race?.initial || '?'">?</span>
                                        <span
                                            class="heraldic-rune inline-flex items-center justify-center"
                                            x-html="assembly.reveal?.race ? stepIconHtml('races', assembly.reveal.race.id, assembly.reveal.race.name) : ''"
                                        ></span>
                                    </div>

                                    {{-- Calque VFX : ondes, trait de forge & étincelles (protégé wire:ignore) --}}
                                    <div class="incant-vfx-layer" x-ref="incantVfx" wire:ignore aria-hidden="true"></div>
                                </div>

                                {{-- 3 Pastilles-Traits qui se tamponnent à chaque roue --}}
                                <div class="folio-pills" aria-label="Assemblage des attributs">
                                    <span class="trait-pill incant-pill" :class="{ 'is-stamped': assembly.showRace }">
                                        <span class="trait-pill-icon inline-flex items-center justify-center" x-html="assembly.showRace && assembly.reveal?.race ? stepIconHtml('races', assembly.reveal.race.id, assembly.reveal.race.name) : '·'">·</span>
                                        <span x-text="assembly.showRace && assembly.reveal?.race ? assembly.reveal.race.name : 'Race'">Race</span>
                                    </span>

                                    <span class="trait-pill incant-pill" :class="{ 'is-stamped': assembly.showWeapon }">
                                        <span class="trait-pill-icon inline-flex items-center justify-center" x-html="assembly.showWeapon && assembly.reveal?.weapon ? stepIconHtml('weapons', assembly.reveal.weapon.id, assembly.reveal.weapon.name) : '·'">·</span>
                                        <span x-text="assembly.showWeapon && assembly.reveal?.weapon ? assembly.reveal.weapon.name : 'Arme'">Arme</span>
                                    </span>

                                    <span
                                        class="trait-pill trait-pill--power incant-pill"
                                        :class="{ 'is-stamped': assembly.showPower }"
                                        :style="assembly.showPower && assembly.reveal?.power ? '--power-hex:' + assembly.reveal.power.pigment_hex : ''"
                                    >
                                        <span class="trait-pill-icon inline-flex items-center justify-center" x-html="assembly.showPower && assembly.reveal?.power ? stepIconHtml('powers', assembly.reveal.power.id, assembly.reveal.power.name) : '·'">·</span>
                                        <span x-text="assembly.showPower && assembly.reveal?.power ? assembly.reveal.power.name : 'Pouvoir'">Pouvoir</span>
                                    </span>
                                </div>

                                {{-- Pied Rareté : neutre durant les 3 roues, scellé au Climax Final --}}
                                <div class="folio-foot folio-foot--front">
                                    <template x-if="assembly.showRarity && assembly.reveal?.rarity">
                                        <span
                                            class="rarity-seal-pill wax-stamp-drop"
                                            :style="{ '--seal-hex': assembly.reveal.rarity.seal_hex }"
                                        >
                                            <span class="rarity-wax-dot" aria-hidden="true"></span>
                                            <span x-text="assembly.reveal.rarity.label"></span>
                                        </span>
                                    </template>

                                    <span
                                        x-show="!assembly.showRarity"
                                        class="incant-rarity-pending"
                                    >
                                        <span class="incant-pending-dot" aria-hidden="true"></span>
                                        <span>Rareté scellée...</span>
                                    </span>
                                </div>

                                <div class="incant-climax-veil" aria-hidden="true"></div>
                            </div>
                        </div>

                        {{-- Zone Basse Réservée (hauteur miroir de Garder/Recycler) : Bouton Discret Passer --}}
                        <div class="flex items-center justify-center w-full max-w-[316px] min-h-[42px]">
                            <button
                                type="button"
                                x-on:click="skipSequence()"
                                class="btn-cartouche btn-cartouche--sm"
                                title="Passer l'animation et dévoiler immédiatement la carte"
                            >
                                Passer ⏭
                            </button>
                        </div>

                        <p class="text-xs font-body italic text-ink-muted text-center">
                            L'encre et les sceaux gravent votre combattant...
                        </p>
                    </div>
                @else
                    <div class="ritual-idle">
                        <svg class="ritual-idle-emblem" viewBox="0 0 120 120" aria-hidden="true">
                            <circle cx="60" cy="60" r="50" fill="none" stroke="currentColor" stroke-width="1.5" stroke-dasharray="4 4"/>
                            <circle cx="60" cy="60" r="34" fill="none" stroke="currentColor" stroke-width="1.2"/>
                            <polygon points="60,14 68,52 106,60 68,68 60,106 52,68 14,60 52,52" fill="none" stroke="currentColor" stroke-width="1.3"/>
                        </svg>
                        <p class="ritual-cue">Pressez le sceau central</p>
                        <p class="text-sm text-ink-sepia max-w-xs">
                            Tournez la Volvelle pour invoquer un héros, puis cliquez sur sa carte pour révéler ses statistiques et capacités.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
