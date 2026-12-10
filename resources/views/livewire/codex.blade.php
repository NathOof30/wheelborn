<div class="compendium space-y-6 pb-16">
    {{-- Préambule & état de la découverte --}}
    <section class="codex-panel codex-panel--framed p-5 sm:p-7 compendium-preamble">
        <div class="space-y-2 min-w-0">
            <h1 class="font-display text-2xl sm:text-3xl font-semibold text-ink">Le Codex des Sceaux</h1>
            <p class="font-body text-base sm:text-lg text-ink-sepia leading-relaxed max-w-2xl">
                Tout ce que la Roue peut sceller sur un folio : huit races, huit armes, huit pouvoirs,
                et les seize alliances qui naissent de leur rencontre. Ce que tu as déjà invoqué est consigné ici.
            </p>
        </div>

        <dl class="compendium-ledger compendium-ledger--tally">
            @foreach ($this->catalog['progress'] as $tally)
                <div class="compendium-ledger-row">
                    <dt>{{ $tally['label'] }}</dt>
                    <dd>{{ $tally['found'] }}&thinsp;/&thinsp;{{ $tally['total'] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Onglets : flèches gauche/droite pour passer d'un chapitre à l'autre --}}
    <div
        class="compendium-tabs flex flex-wrap gap-2"
        role="tablist"
        aria-label="Chapitres du Codex"
        x-data="{ move(step) { const tabs = [...$el.querySelectorAll('[role=tab]')]; const next = tabs[(tabs.indexOf(document.activeElement) + step + tabs.length) % tabs.length]; next.focus(); next.click(); } }"
        x-on:keydown.arrow-right.prevent="move(1)"
        x-on:keydown.arrow-left.prevent="move(-1)"
    >
        @foreach ($tabs as $key => $label)
            <button
                type="button"
                role="tab"
                wire:key="codex-tab-{{ $key }}"
                wire:click="setTab('{{ $key }}')"
                aria-selected="{{ $this->activeTab === $key ? 'true' : 'false' }}"
                tabindex="{{ $this->activeTab === $key ? '0' : '-1' }}"
                class="filter-chip {{ $this->activeTab === $key ? 'is-active' : '' }}"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($this->activeTab !== 'synergies')
        {{-- Fiches : races, armes ou pouvoirs --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" role="tabpanel">
            @foreach ($this->entries as $entry)
                <article
                    wire:key="codex-{{ $this->activeTab }}-{{ $entry['id'] }}"
                    class="codex-panel compendium-entry {{ $entry['count'] === 0 ? 'is-unseen' : '' }}"
                    @isset($entry['pigment']) style="--pigment: {{ $entry['pigment'] }};" @endisset
                >
                    <figure class="compendium-plate compendium-plate--{{ $this->activeTab }}">
                        @if ($entry['plate'])
                            <img src="{{ $entry['plate'] }}" alt="{{ $entry['name'] }}" loading="lazy">
                        @else
                            <span class="compendium-seal">{!! $entry['icon'] !!}</span>
                        @endif
                    </figure>

                    <header class="compendium-entry-head">
                        <div class="min-w-0">
                            @isset($entry['tier'])
                                <p class="compendium-tier">{{ $entry['tier'] }}</p>
                            @endisset
                            <h2 class="font-display text-lg font-semibold text-ink leading-tight">{{ $entry['name'] }}</h2>
                            <p class="mt-1 font-body text-sm text-ink-sepia leading-snug">{{ $entry['subtitle'] }}</p>
                        </div>
                    </header>

                    <p class="font-body text-base text-ink leading-snug">{{ $entry['text'] }}</p>

                    <dl class="compendium-ledger">
                        @foreach ($entry['lines'] as $line)
                            <div class="compendium-ledger-row">
                                <dt>{{ $line['label'] }}</dt>
                                <dd class="is-{{ $line['tone'] }}">{{ $line['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <footer class="compendium-entry-foot">
                        <span>{{ $entry['seen_label'] }}</span>
                        @isset($entry['frequency'])
                            <span>Fréquence {{ $entry['frequency'] }}</span>
                        @endisset
                    </footer>
                </article>
            @endforeach
        </div>
    @else
        {{-- Synergies : alliances harmonieuses puis instabilités --}}
        <div class="space-y-8" role="tabpanel">
            @foreach (['harmonious' => 'Alliances harmonieuses', 'unstable' => 'Instabilités'] as $group => $title)
                <section class="space-y-4">
                    <div class="compendium-group-head">
                        <h2 class="font-display text-xl font-semibold {{ $group === 'unstable' ? 'text-wax' : 'text-ink' }}">{{ $title }}</h2>
                        <p class="font-body text-sm compendium-muted">
                            @if ($group === 'unstable')
                                Combinaisons à double tranchant : leur puissance se retourne parfois contre leur porteur.
                            @else
                                Quand race, arme et pouvoir s'accordent, le folio gagne un bonus permanent.
                            @endif
                        </p>
                    </div>

                    <div class="grid gap-4 lg:grid-cols-2">
                        @foreach ($this->catalog['synergies'][$group] as $synergy)
                            <article
                                wire:key="codex-synergy-{{ $synergy['id'] }}"
                                class="codex-panel compendium-recipe {{ $synergy['is_unstable'] ? 'is-unstable' : '' }} {{ $synergy['is_found'] ? 'is-found' : 'is-mystery' }}"
                            >
                                <div class="compendium-formula">
                                    @foreach ($synergy['formula'] as $ingredients)
                                        @if (! $loop->first)
                                            <span class="compendium-formula-join" aria-hidden="true">+</span>
                                        @endif
                                        <span class="compendium-formula-group">
                                            @foreach ($ingredients as $ingredient)
                                                <span class="compendium-formula-option">
                                                    @if (! $loop->first)
                                                        <span class="compendium-formula-or">ou</span>
                                                    @endif
                                                    <span class="compendium-chip">{!! $ingredient['icon'] !!}{{ $ingredient['name'] }}</span>
                                                </span>
                                            @endforeach
                                        </span>
                                    @endforeach
                                </div>

                                <div class="compendium-recipe-body">
                                    <h3 class="font-display text-base font-semibold text-ink leading-tight">{{ $synergy['name'] }}</h3>
                                    <p class="font-body text-base text-ink-sepia leading-snug">{{ $synergy['text'] }}</p>
                                </div>

                                @if ($synergy['is_found'])
                                    <span class="compendium-stamp">Découverte</span>
                                @else
                                    <span class="compendium-mystery">Mystère</span>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</div>
