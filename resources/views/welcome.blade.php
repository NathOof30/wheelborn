@php
    $iconRegistry = app(\App\Support\CodexIconRegistry::class);
    $preset = $volvelleDemo['preset'];
    $presetRarity = $preset['rarity'];
    $dustMotes = [
        ['x' => '62%', 'size' => '4px', 'dur' => '6.8s', 'delay' => '0.2s', 'drift' => '18px'],
        ['x' => '71%', 'size' => '3px', 'dur' => '7.6s', 'delay' => '1.4s', 'drift' => '-14px'],
        ['x' => '78%', 'size' => '5px', 'dur' => '8.2s', 'delay' => '0.8s', 'drift' => '22px'],
        ['x' => '84%', 'size' => '3.5px', 'dur' => '6.4s', 'delay' => '2.3s', 'drift' => '-16px'],
        ['x' => '89%', 'size' => '4px', 'dur' => '7.9s', 'delay' => '3.1s', 'drift' => '12px'],
        ['x' => '67%', 'size' => '3px', 'dur' => '8.8s', 'delay' => '4.0s', 'drift' => '-20px'],
        ['x' => '75%', 'size' => '4.5px', 'dur' => '7.1s', 'delay' => '2.8s', 'drift' => '16px'],
        ['x' => '93%', 'size' => '3px', 'dur' => '6.9s', 'delay' => '1.9s', 'drift' => '-12px'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="sfx-base" content="{{ asset('audio/sfx') }}">

    <title>WHEELBORN — Forgez votre destin</title>
    <meta name="description" content="WHEELBORN : jeu de cartes et de duels 1v1 en ligne. Tournez la Volvelle à trois anneaux, révélez 16 synergies secrètes et gravissez les 5 ligues Élo de l'Arène.">

    <meta property="og:title" content="WHEELBORN — Forgez votre Combattant Ultime">
    <meta property="og:description" content="512 combinaisons de races, d'armes et de pouvoirs, 16 synergies secrètes et combats tactiques en Arène Élo. Essayez la Volvelle sans compte.">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Crimson+Pro:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=UnifrakturCook:wght@700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="codex-body font-body antialiased min-h-screen flex flex-col">
    {{-- 0. En-tête Cuir & Laiton Unifié --}}
    <header class="codex-navbar" role="banner">
        <div class="codex-navbar-inner welcome-navbar-inner">
            <x-codex-brand href="/" ariaLabel="WHEELBORN — Accueil" />

            <nav class="codex-nav hidden lg:flex" aria-label="Sections de présentation">
                <a href="#volvelle" class="codex-nav-link">Volvelle</a>
                <a href="#combattants" class="codex-nav-link">Combattants</a>
                <a href="#arene" class="codex-nav-link">Arène</a>
                <a href="#synergies" class="codex-nav-link">Synergies</a>
            </nav>

            <div class="welcome-navbar-actions flex items-center gap-2 sm:gap-3 shrink-0">
                <button
                    type="button"
                    data-welcome-sfx-toggle
                    class="codex-sfx-toggle"
                    aria-pressed="false"
                    aria-label="Activer les effets sonores"
                    title="Activer les effets sonores"
                >
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 9.5 H7.5 L12 5.5 V18.5 L7.5 14.5 H4 Z"/>
                        <g data-sfx-on hidden>
                            <path d="M15.5 9 C16.8 10.4 16.8 13.6 15.5 15"/>
                            <path d="M18 6.5 C20.6 9.2 20.6 14.8 18 17.5"/>
                        </g>
                        <g data-sfx-off>
                            <path d="M16 9.5 L20.5 14.5 M20.5 9.5 L16 14.5"/>
                        </g>
                    </svg>
                </button>

                @if (Route::has('login'))
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-brass btn-brass--sm">
                            Ouvrir le Jeu
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="welcome-nav-login font-display text-xs sm:text-sm font-bold text-parchment-shade hover:text-parchment-bright px-2 sm:px-3 py-1.5 transition whitespace-nowrap">
                            Connexion
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="welcome-nav-cta btn-wax btn-wax--sm whitespace-nowrap">
                                S'inscrire
                            </a>
                        @endif
                    @endauth
                @endif
            </div>
        </div>
    </header>

    {{-- Couverture du Grimoire --}}
    <div class="codex-stage flex-1" data-welcome-root>
        <main class="codex-shell" aria-label="Codex Wheelborn">
            <aside class="codex-spine" aria-hidden="true">
                <span class="spine-band"></span>
                <span class="spine-band"></span>
                <span class="spine-band"></span>
                <span class="spine-band"></span>
                <div class="codex-clasp codex-clasp--top"></div>
                <div class="codex-clasp codex-clasp--bottom"></div>
            </aside>

            <div class="codex-vellum welcome-vellum">
                {{-- 1. HERO SPLIT — COUVERTURE ENLUMINÉE --}}
                <section class="welcome-hero" aria-labelledby="welcome-hero-title">
                    <div class="welcome-hero-backdrop" aria-hidden="true">
                        <svg class="welcome-hero-volvelle" viewBox="0 0 400 400">
                            <g class="welcome-orbit-outer">
                                <circle cx="200" cy="200" r="186" fill="none" stroke="currentColor" stroke-width="2"/>
                                <circle cx="200" cy="200" r="170" fill="none" stroke="currentColor" stroke-width="1.2" stroke-dasharray="6 6"/>
                                @for ($deg = 0; $deg < 360; $deg += 30)
                                    <line x1="200" y1="14" x2="200" y2="38" stroke="currentColor" stroke-width="1.4" transform="rotate({{ $deg }} 200 200)"/>
                                @endfor
                            </g>
                            <g class="welcome-orbit-mid">
                                <circle cx="200" cy="200" r="134" fill="none" stroke="currentColor" stroke-width="1.6"/>
                                <circle cx="200" cy="200" r="118" fill="none" stroke="currentColor" stroke-width="1" stroke-dasharray="3 5"/>
                                @for ($deg = 0; $deg < 360; $deg += 45)
                                    <line x1="200" y1="66" x2="200" y2="118" stroke="currentColor" stroke-width="1.1" transform="rotate({{ $deg }} 200 200)"/>
                                @endfor
                            </g>
                            <g class="welcome-orbit-inner">
                                <circle cx="200" cy="200" r="78" fill="none" stroke="currentColor" stroke-width="1.6"/>
                                <polygon points="200,130 214,186 270,200 214,214 200,270 186,214 130,200 186,186" fill="none" stroke="currentColor" stroke-width="1.3"/>
                            </g>
                        </svg>

                        @foreach ($dustMotes as $mote)
                            <span
                                class="welcome-dust-mote"
                                style="--mote-x: {{ $mote['x'] }}; --mote-size: {{ $mote['size'] }}; --mote-dur: {{ $mote['dur'] }}; --mote-delay: {{ $mote['delay'] }}; --mote-drift: {{ $mote['drift'] }};"
                            ></span>
                        @endforeach
                    </div>

                    <div class="welcome-hero-grid">
                        <div class="space-y-5">
                            <p class="welcome-eyebrow">
                                Codex des Sceaux · Duels d'Arène 1v1
                            </p>

                            <h1 id="welcome-hero-title" class="welcome-hero-title">
                                Créez votre <span class="text-wax">Combattant Ultime.</span>
                            </h1>

                            <p class="welcome-hero-pitch">
                                Tournez la Volvelle à trois anneaux pour sceller une race, une arme et un pouvoir arcanique, révélez des synergies secrètes et imposez vos folios dans les cinq ligues de l'Arène.
                            </p>

                            <div class="welcome-hero-actions pt-1 flex flex-wrap items-center gap-3.5">
                                @auth
                                    <a href="{{ route('dashboard') }}" class="btn-wax px-7 py-3.5 text-sm sm:text-base">
                                        Ouvrir le Jeu
                                    </a>
                                @else
                                    @if (Route::has('register'))
                                        <a href="{{ route('register') }}" class="btn-wax px-7 py-3.5 text-sm sm:text-base">
                                            Forger mon destin
                                        </a>
                                    @endif
                                @endauth
                                <a href="#volvelle" class="btn-cartouche px-6 py-3.5 text-sm">
                                    Essayer la Volvelle ↓
                                </a>
                            </div>

                            <div class="welcome-hero-starter">
                                <span class="welcome-hero-starter-tag">Gratuit</span>
                                <span>
                                    {{ $metrics['starter']['spin_charges'] }} tirages, {{ $metrics['starter']['arena_tickets'] }} duels &amp; {{ $metrics['starter']['coins'] }} pièces offerts dès l'inscription
                                </span>
                            </div>
                        </div>

                        <div class="welcome-hero-card-col">
                            <div class="welcome-card-tilt">
                                <x-folio-card
                                    :card="$heroCard"
                                    :eager="true"
                                    :showOwnerActions="false"
                                    :folioKey="$heroCard['id']"
                                />
                            </div>
                            <p class="welcome-card-hint">
                                <span aria-hidden="true">↻</span>
                                <span>Cliquez sur la carte pour retourner le folio</span>
                            </p>
                        </div>
                    </div>
                </section>

                {{-- 2. RUBAN DES SCEAUX (4 CARTOUCHES) --}}
                <section class="welcome-ribbon" aria-label="Chiffres clés du Codex">
                    <article class="welcome-seal-card">
                        <span class="welcome-seal-value tabular-nums">{{ $metrics['combinations'] }}</span>
                        <span class="welcome-seal-label">Combinaisons</span>
                        <span class="welcome-seal-meta">{{ $metrics['races_count'] }} Races × {{ $metrics['weapons_count'] }} Armes × {{ $metrics['powers_count'] }} Pouvoirs</span>
                    </article>

                    <article class="welcome-seal-card">
                        <span class="welcome-seal-value tabular-nums">{{ $metrics['synergies_count'] }}</span>
                        <span class="welcome-seal-label">Synergies Secrètes</span>
                        <span class="welcome-seal-meta">dont {{ $metrics['unstable_synergies_count'] }} Instables</span>
                    </article>

                    <article class="welcome-seal-card">
                        <span class="welcome-seal-value tabular-nums">{{ $metrics['pity_threshold'] }}/{{ $metrics['pity_threshold'] }}</span>
                        <span class="welcome-seal-label">Super Spin Garanti</span>
                        <span class="welcome-seal-meta">Rare, Épique ou Légendaire</span>
                    </article>

                    <article class="welcome-seal-card">
                        <span class="welcome-seal-value tabular-nums">{{ $metrics['leagues_count'] }} Ligues</span>
                        <span class="welcome-seal-label">Classement Élo</span>
                        <span class="welcome-seal-meta">Départ {{ $metrics['starter']['league_label'] }} ({{ $metrics['starter']['elo'] }})</span>
                    </article>
                </section>

                {{-- 3. ATELIER D'ESSAI : TOURNEZ LA VOLVELLE (SANS COMPTE) --}}
                <section id="volvelle" class="welcome-section" aria-labelledby="welcome-volvelle-title" data-welcome-reveal>
                    <script type="application/json" id="welcome-volvelle-data">@json($volvelleDemo)</script>

                    <header class="welcome-section-head">
                        <p class="welcome-eyebrow">Atelier d'Essai Libre</p>
                        <h2 id="welcome-volvelle-title" class="welcome-heading">Tournez la Volvelle</h2>
                        <p class="welcome-subtitle">
                            Testez immédiatement le tirage à trois anneaux sans créer de compte — mêmes poids, mêmes synergies et mêmes calques illustrés qu'en jeu.
                        </p>
                    </header>

                    <div class="codex-panel codex-panel--framed welcome-volvelle-shell">
                        <div class="welcome-volvelle-grid">
                            {{-- Colonne Gauche : Mini-Volvelle SVG 3 anneaux --}}
                            <div class="welcome-volvelle-left">
                                <div class="volvelle-stage welcome-volvelle-stage">
                                    <svg class="volvelle-pointer" viewBox="0 0 32 40" aria-hidden="true">
                                        <polygon points="16,38 3,6 16,13 29,6" fill="#C49A3A" stroke="#3B2A10" stroke-width="1.8"/>
                                        <circle cx="16" cy="10" r="3.4" fill="#F5E4B8" stroke="#3B2A10" stroke-width="1.3"/>
                                    </svg>

                                    <svg class="volvelle-svg" viewBox="0 0 500 500" role="img" aria-label="Volvelle interactive à trois anneaux : Races, Armes et Pouvoirs">
                                        <defs>
                                            <radialGradient id="welcomeVolvelleRim" cx="50%" cy="50%" r="50%">
                                                <stop offset="86%" stop-color="#EBE0C8"/>
                                                <stop offset="96%" stop-color="#C8B48A"/>
                                                <stop offset="100%" stop-color="#7D6239"/>
                                            </radialGradient>
                                            <filter id="welcomeRingGlow" x="-15%" y="-15%" width="130%" height="130%">
                                                <feGaussianBlur stdDeviation="3.5" result="blur"/>
                                                <feMerge>
                                                    <feMergeNode in="blur"/>
                                                    <feMergeNode in="SourceGraphic"/>
                                                </feMerge>
                                            </filter>
                                            <clipPath id="welcome-clip-25" clipPathUnits="userSpaceOnUse"><circle cx="0" cy="0" r="12.5"/></clipPath>
                                            <clipPath id="welcome-clip-30" clipPathUnits="userSpaceOnUse"><circle cx="0" cy="0" r="15"/></clipPath>
                                            <clipPath id="welcome-clip-34" clipPathUnits="userSpaceOnUse"><circle cx="0" cy="0" r="17"/></clipPath>
                                        </defs>

                                        <circle cx="250" cy="250" r="245" fill="url(#welcomeVolvelleRim)" stroke="#4A3618" stroke-width="3"/>

                                        <g data-demo-ring="power" class="volvelle-ring volvelle-ring--powers"></g>
                                        <circle data-demo-glow="power" class="volvelle-ring-glow" cx="250" cy="250" r="213" fill="none" stroke="#F0CC6B" stroke-width="58" filter="url(#welcomeRingGlow)" opacity="0" pointer-events="none"/>
                                        <circle cx="250" cy="250" r="184" fill="none" stroke="#4A3618" stroke-width="2.4"/>

                                        <g data-demo-ring="weapon" class="volvelle-ring volvelle-ring--weapons"></g>
                                        <circle data-demo-glow="weapon" class="volvelle-ring-glow" cx="250" cy="250" r="155" fill="none" stroke="#F0CC6B" stroke-width="58" filter="url(#welcomeRingGlow)" opacity="0" pointer-events="none"/>
                                        <circle cx="250" cy="250" r="126" fill="none" stroke="#4A3618" stroke-width="2.4"/>

                                        <g data-demo-ring="race" class="volvelle-ring volvelle-ring--races"></g>
                                        <circle data-demo-glow="race" class="volvelle-ring-glow" cx="250" cy="250" r="96" fill="none" stroke="#F0CC6B" stroke-width="60" filter="url(#welcomeRingGlow)" opacity="0" pointer-events="none"/>
                                        <circle cx="250" cy="250" r="66" fill="#D9CBA8" stroke="#4A3618" stroke-width="2.6"/>
                                    </svg>

                                    <div class="volvelle-center-trigger">
                                        <button type="button" class="btn-wax-seal" data-demo-spin-btn>
                                            <span>Tourner</span>
                                            <small class="text-[10px] opacity-90 font-semibold normal-case tracking-normal">Essai libre</small>
                                        </button>
                                    </div>
                                </div>

                                <ol class="welcome-demo-steps" aria-label="Étapes du tirage d'essai">
                                    <li class="welcome-demo-step is-locked" data-demo-step="race">
                                        <span class="welcome-demo-step-label">1. Race</span>
                                        <strong class="welcome-demo-step-value" data-demo-step-val>{{ $preset['race_name'] }}</strong>
                                    </li>
                                    <li class="welcome-demo-step is-locked" data-demo-step="weapon">
                                        <span class="welcome-demo-step-label">2. Arme</span>
                                        <strong class="welcome-demo-step-value" data-demo-step-val>{{ $preset['weapon_name'] }}</strong>
                                    </li>
                                    <li class="welcome-demo-step is-locked" data-demo-step="power" style="--step-accent: {{ $preset['power_pigment_hex'] }};">
                                        <span class="welcome-demo-step-label">3. Pouvoir</span>
                                        <strong class="welcome-demo-step-value" data-demo-step-val>{{ $preset['power_name'] }}</strong>
                                    </li>
                                </ol>
                            </div>

                            {{-- Colonne Droite : Folio d'assemblage en direct --}}
                            <div class="welcome-demo-folio" data-demo-folio data-rarity="{{ $presetRarity['key'] }}" aria-live="polite">
                                <div class="welcome-demo-folio-head">
                                    <span class="welcome-demo-status" data-demo-status>Exemple d'assemblage en direct</span>
                                    <span class="rarity-seal-pill" data-demo-rarity style="--seal-hex: {{ $presetRarity['seal_hex'] }};">
                                        <span class="rarity-wax-dot" aria-hidden="true"></span>
                                        <span>{{ $presetRarity['label'] }}</span>
                                    </span>
                                </div>

                                <div class="codex-portrait-frame welcome-demo-portrait">
                                    <div data-demo-sigil class="absolute inset-0 pointer-events-none">
                                        {!! $iconRegistry->renderPowerSigil($preset['power_id'], $preset['power_pigment_hex']) !!}
                                    </div>

                                    <div
                                        class="codex-doll {{ $preset['layers']['is_pale_aura'] ? 'is-contrast-halo' : '' }}"
                                        data-demo-doll
                                        style="--halo-pigment: {{ $preset['power_pigment_soft'] }};"
                                    >
                                        <div class="codex-doll-halo"></div>
                                        @if (! empty($preset['layers']['race']))
                                            <img class="codex-doll-layer codex-doll-layer--race welcome-demo-layer" data-demo-layer="race" src="{{ $preset['layers']['race'] }}" alt="{{ $preset['race_name'] }}" loading="lazy">
                                        @endif
                                        @if (! empty($preset['layers']['weapon']))
                                            <img class="codex-doll-layer codex-doll-layer--weapon welcome-demo-layer" data-demo-layer="weapon" src="{{ $preset['layers']['weapon'] }}" alt="{{ $preset['weapon_name'] }}" loading="lazy">
                                        @endif
                                        @if (! empty($preset['layers']['aura']))
                                            <img class="codex-doll-layer codex-doll-layer--aura welcome-demo-layer {{ $preset['layers']['is_pale_aura'] ? 'is-pale-aura' : '' }}" data-demo-layer="aura" src="{{ $preset['layers']['aura'] }}" alt="Aura {{ $preset['power_name'] }}" loading="lazy">
                                        @endif
                                    </div>
                                </div>

                                <div class="folio-pills" aria-label="Attributs assemblés">
                                    <span class="trait-pill" data-demo-pill="race" title="{{ $preset['race_name'] }}">
                                        {!! $iconRegistry->renderInlineIcon('races', $preset['race_id'], 'trait-pill-icon', $preset['race_name']) !!}
                                        <span>{{ $preset['race_name'] }}</span>
                                    </span>
                                    <span class="trait-pill" data-demo-pill="weapon" title="{{ $preset['weapon_name'] }}">
                                        {!! $iconRegistry->renderInlineIcon('weapons', $preset['weapon_id'], 'trait-pill-icon', $preset['weapon_name']) !!}
                                        <span>{{ $preset['weapon_name'] }}</span>
                                    </span>
                                    <span class="trait-pill trait-pill--power" data-demo-pill="power" style="--power-hex: {{ $preset['power_pigment_hex'] }};" title="{{ $preset['power_name'] }}">
                                        {!! $iconRegistry->renderInlineIcon('powers', $preset['power_id'], 'trait-pill-icon', $preset['power_name']) !!}
                                        <span>{{ $preset['power_name'] }}</span>
                                    </span>
                                </div>

                                <div class="welcome-demo-synergies" data-demo-synergies>
                                    <div class="welcome-demo-syn-list">
                                        @foreach ($preset['synergies'] as $syn)
                                            <span class="welcome-demo-syn-badge {{ $syn['is_unstable'] ? 'is-unstable' : '' }}">
                                                <span aria-hidden="true">{{ $syn['is_unstable'] ? 'ϟ' : '✦' }}</span>
                                                <span>{{ $syn['name'] }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                    <p class="welcome-demo-syn-desc">
                                        {{ collect($preset['synergies'])->pluck('description')->implode(' · ') }}
                                    </p>
                                </div>

                                <div class="welcome-demo-foot">
                                    <span class="welcome-demo-counter" data-demo-count>Pressez le sceau rouge pour lancer un essai</span>
                                    @auth
                                        <a href="{{ route('dashboard') }}" class="btn-brass btn-brass--sm">
                                            Jouer en vrai →
                                        </a>
                                    @else
                                        @if (Route::has('register'))
                                            <a href="{{ route('register') }}" class="btn-brass btn-brass--sm">
                                                Garder vos vrais héros →
                                            </a>
                                        @endif
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="welcome-divider" aria-hidden="true">
                    <span class="welcome-divider-glyph">✦</span>
                </div>

                {{-- 4. GALERIE DES 3 FOLIOS UNIVERSELS FLIPPABLES --}}
                <section id="combattants" class="welcome-section" aria-labelledby="welcome-gallery-title">
                    <header class="welcome-section-head" data-welcome-reveal>
                        <p class="welcome-eyebrow">Folios du Grimoire</p>
                        <h2 id="welcome-gallery-title" class="welcome-heading">Des combattants gravés dans le parchemin</h2>
                        <p class="welcome-subtitle">
                            Cliquez sur chaque carte pour la retourner, puis survolez ses passifs et synergies pour ouvrir les notes du Codex.
                        </p>
                    </header>

                    <div class="folios-grid">
                        @foreach ($galleryCards as $demoCard)
                            <div class="welcome-card-tilt">
                                <x-folio-card
                                    :card="$demoCard"
                                    :showOwnerActions="false"
                                    :folioKey="$demoCard['id']"
                                />
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- 5. L'ARÈNE 1V1 (RUPTURE SOMBRE) & L'ASCENSION ÉLO --}}
                <section id="arene" class="welcome-section" aria-labelledby="welcome-arena-title" data-welcome-reveal>
                    <header class="welcome-section-head">
                        <p class="welcome-eyebrow">Établi de Duel 1v1</p>
                        <h2 id="welcome-arena-title" class="welcome-heading">L'Arène 1v1 &amp; L'Ascension Élo</h2>
                        <p class="welcome-subtitle">
                            Initiative, critiques, esquives et altérations élémentaires : chaque tour s'inscrit dans la chronique avant de trancher votre classement FIDE.
                        </p>
                    </header>

                    <div class="duel-workbench welcome-arena-stage">
                        <div class="welcome-arena-grid">
                            {{-- Combattant Gauche (Vainqueur) --}}
                            @php $leftFighter = $arenaShowcase['left']; @endphp
                            <div class="welcome-arena-side">
                                <div class="duel-hp-hud tabular-nums">
                                    <span class="duel-hp-label">PV</span>
                                    <div class="duel-hp-track">
                                        <div class="duel-hp-fill duel-hp-fill--player" style="width: {{ $leftFighter['hp_pct'] }}%;"></div>
                                    </div>
                                    <span class="duel-hp-val">{{ $leftFighter['hp_current'] }} / {{ $leftFighter['hp_max'] }}</span>
                                </div>

                                <article class="welcome-arena-fighter is-winner">
                                    <div class="folio-head">
                                        <h3 class="folio-name">{{ $leftFighter['name'] }}</h3>
                                        <span class="power-medallion tabular-nums">{{ $leftFighter['power_score'] }}</span>
                                    </div>

                                    <div class="codex-portrait-frame welcome-arena-portrait">
                                        <div class="codex-doll {{ $leftFighter['layers']['is_pale_aura'] ? 'is-contrast-halo' : '' }}" style="--halo-pigment: {{ $leftFighter['power_pigment_soft'] }};">
                                            <div class="codex-doll-halo"></div>
                                            @if (! empty($leftFighter['layers']['race']))
                                                <img class="codex-doll-layer codex-doll-layer--race" src="{{ $leftFighter['layers']['race'] }}" alt="{{ $leftFighter['race_name'] }}" loading="lazy">
                                            @endif
                                            @if (! empty($leftFighter['layers']['weapon']))
                                                <img class="codex-doll-layer codex-doll-layer--weapon" src="{{ $leftFighter['layers']['weapon'] }}" alt="{{ $leftFighter['weapon_name'] }}" loading="lazy">
                                            @endif
                                            @if (! empty($leftFighter['layers']['aura']))
                                                <img class="codex-doll-layer codex-doll-layer--aura {{ $leftFighter['layers']['is_pale_aura'] ? 'is-pale-aura' : '' }}" src="{{ $leftFighter['layers']['aura'] }}" alt="Aura {{ $leftFighter['power_name'] }}" loading="lazy">
                                            @endif
                                        </div>
                                    </div>

                                    <div class="welcome-arena-meta">
                                        <span class="text-ink-sepia">{{ $leftFighter['race_name'] }} · {{ $leftFighter['weapon_name'] }} · {{ $leftFighter['power_name'] }}</span>
                                        <span class="welcome-arena-elo--up tabular-nums">{{ $leftFighter['elo_delta'] }}</span>
                                    </div>

                                    <span class="duel-stamp duel-stamp--win">VICTOIRE</span>
                                </article>
                            </div>

                            <div class="duel-vs-medallion" aria-hidden="true">VS</div>

                            {{-- Combattant Droit (Vaincu) --}}
                            @php $rightFighter = $arenaShowcase['right']; @endphp
                            <div class="welcome-arena-side">
                                <div class="duel-hp-hud tabular-nums">
                                    <span class="duel-hp-label">PV</span>
                                    <div class="duel-hp-track">
                                        <div class="duel-hp-fill" style="width: {{ $rightFighter['hp_pct'] }}%;"></div>
                                    </div>
                                    <span class="duel-hp-val">{{ $rightFighter['hp_current'] }} / {{ $rightFighter['hp_max'] }}</span>
                                </div>

                                <article class="welcome-arena-fighter is-loser">
                                    <div class="folio-head">
                                        <h3 class="folio-name">{{ $rightFighter['name'] }}</h3>
                                        <span class="power-medallion tabular-nums">{{ $rightFighter['power_score'] }}</span>
                                    </div>

                                    <div class="codex-portrait-frame welcome-arena-portrait">
                                        <div class="codex-doll {{ $rightFighter['layers']['is_pale_aura'] ? 'is-contrast-halo' : '' }}" style="--halo-pigment: {{ $rightFighter['power_pigment_soft'] }};">
                                            <div class="codex-doll-halo"></div>
                                            @if (! empty($rightFighter['layers']['race']))
                                                <img class="codex-doll-layer codex-doll-layer--race" src="{{ $rightFighter['layers']['race'] }}" alt="{{ $rightFighter['race_name'] }}" loading="lazy">
                                            @endif
                                            @if (! empty($rightFighter['layers']['weapon']))
                                                <img class="codex-doll-layer codex-doll-layer--weapon" src="{{ $rightFighter['layers']['weapon'] }}" alt="{{ $rightFighter['weapon_name'] }}" loading="lazy">
                                            @endif
                                            @if (! empty($rightFighter['layers']['aura']))
                                                <img class="codex-doll-layer codex-doll-layer--aura {{ $rightFighter['layers']['is_pale_aura'] ? 'is-pale-aura' : '' }}" src="{{ $rightFighter['layers']['aura'] }}" alt="Aura {{ $rightFighter['power_name'] }}" loading="lazy">
                                            @endif
                                        </div>
                                    </div>

                                    <div class="welcome-arena-meta">
                                        <span class="text-ink-sepia">{{ $rightFighter['race_name'] }} · {{ $rightFighter['weapon_name'] }} · {{ $rightFighter['power_name'] }}</span>
                                        <span class="welcome-arena-elo--down tabular-nums">{{ $rightFighter['elo_delta'] }}</span>
                                    </div>

                                    <span class="duel-stamp duel-stamp--lose">K.O.</span>
                                </article>
                            </div>
                        </div>

                        {{-- Chronique d'Encre Authentique --}}
                        <div class="duel-log-scroll welcome-arena-log" aria-label="Extrait de chronique de combat">
                            <div class="welcome-arena-log-head">
                                <span>Chronique de Duel</span>
                                <span>5 tours · Match classé Élo</span>
                            </div>

                            @foreach ($arenaShowcase['logs'] as $entry)
                                <div class="codex-log-entry {{ $entry['class'] }}">
                                    <span class="welcome-log-turn">{{ $entry['turn'] }}</span>
                                    <span>{{ $entry['text'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Frise des 5 Ligues FIDE --}}
                    <div class="welcome-leagues-strip" aria-label="Les cinq ligues du classement Élo">
                        @foreach ($arenaShowcase['leagues'] as $league)
                            <article
                                class="welcome-league-card {{ $league['is_starter'] ? 'is-starter' : '' }}"
                                style="--league-ink: {{ $league['ink_color'] }};"
                            >
                                @if ($league['is_starter'])
                                    <span class="welcome-league-starter-badge">Départ · 1000 Élo</span>
                                @endif
                                <x-glyph :name="$league['icon']" class="welcome-league-icon" />
                                <strong class="welcome-league-name">{{ $league['label'] }}</strong>
                                <span class="welcome-league-range tabular-nums">{{ $league['range_label'] }} Élo</span>
                            </article>
                        @endforeach
                    </div>
                </section>

                <div class="welcome-divider" aria-hidden="true">
                    <span class="welcome-divider-glyph">✦</span>
                </div>

                {{-- 6. SYNERGIES SECRÈTES, ROSTER DES 8 RACES & BOUCLE EN 4 ACTES --}}
                <section id="synergies" class="welcome-section space-y-10" aria-labelledby="welcome-synergies-title" data-welcome-reveal>
                    <header class="welcome-section-head">
                        <p class="welcome-eyebrow">Compendium &amp; Stratégie</p>
                        <h2 id="welcome-synergies-title" class="welcome-heading">16 Synergies Secrètes &amp; 8 Races</h2>
                        <p class="welcome-subtitle">
                            Certaines alliances forgent des accords harmonieux, d'autres libèrent des instabilités volcaniques à haut risque.
                        </p>
                    </header>

                    {{-- 4 Recettes Compendium --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach ($compendiumPreview['recipes'] as $recipe)
                            <article class="codex-panel compendium-recipe is-found {{ $recipe['is_unstable'] ? 'is-unstable' : '' }}">
                                <div class="compendium-formula">
                                    @foreach ($recipe['formula'] as $ingredients)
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
                                    <h3 class="font-display text-base font-bold text-ink leading-tight">{{ $recipe['name'] }}</h3>
                                    <p class="font-body text-[0.95rem] text-ink-sepia leading-snug">{{ $recipe['description'] }}</p>
                                </div>

                                <span class="compendium-stamp">{{ $recipe['stamp'] }}</span>
                            </article>
                        @endforeach
                    </div>

                    {{-- Frise Compacte des 8 Races --}}
                    <div class="space-y-3">
                        <div class="compendium-group-head">
                            <h3 class="font-display text-lg font-bold text-ink">Les 8 Races du Grimoire</h3>
                            <p class="font-body text-sm italic text-ink-muted">Chacune porte son passif de combat et sa silhouette illustrée.</p>
                        </div>

                        <div class="welcome-races-grid">
                            @foreach ($compendiumPreview['races'] as $race)
                                <article class="welcome-race-tile">
                                    <div class="welcome-race-plate">
                                        @if (! empty($race['plate']))
                                            <img src="{{ $race['plate'] }}" alt="{{ $race['name'] }}" loading="lazy">
                                        @else
                                            {!! $race['icon'] !!}
                                        @endif
                                    </div>
                                    <strong class="welcome-race-name">{{ $race['name'] }}</strong>
                                    <span class="welcome-race-archetype">{{ $race['archetype'] }} · {{ $race['passive'] }}</span>
                                </article>
                            @endforeach
                        </div>
                    </div>

                    {{-- Boucle de jeu en 4 Actes Romains --}}
                    <div class="space-y-3">
                        <div class="compendium-group-head">
                            <h3 class="font-display text-lg font-bold text-ink">La Boucle du Codex en Quatre Actes</h3>
                            <p class="font-body text-sm italic text-ink-muted">Le hasard forge, l'Atelier renforce, la stratégie tranche.</p>
                        </div>

                        <div class="welcome-acts-grid">
                            @foreach ($compendiumPreview['acts'] as $act)
                                <article class="codex-panel codex-panel--framed welcome-act-card">
                                    <div class="flex items-center gap-2.5">
                                        <span class="welcome-act-numeral">{{ $act['numeral'] }}</span>
                                        <h4 class="welcome-act-title">{{ $act['title'] }}</h4>
                                    </div>
                                    <p class="welcome-act-desc">{{ $act['summary'] }}</p>
                                    <span class="welcome-act-detail">{{ $act['detail'] }}</span>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- 7. APPEL À L'ACTION FINAL — SCELLEZ VOTRE SERMENT --}}
                <section class="codex-panel codex-panel--gold welcome-cta-final" aria-labelledby="welcome-cta-title" data-welcome-reveal>
                    <p class="welcome-eyebrow">Ouverture du Grimoire</p>
                    <h2 id="welcome-cta-title" class="welcome-heading">Scellez votre Serment</h2>

                    <p class="welcome-cta-lead">
                        <span class="welcome-dropcap">O</span>uvrez votre premier folio, faites tourner les anneaux d'or et entrez dans l'Arène avec votre pack de départ complet. Chaque combattant forgé enrichit votre Codex et renforce votre Atelier.
                    </p>

                    <div class="welcome-cta-pack">
                        <span class="welcome-cta-chip">{{ $metrics['starter']['spin_charges'] }} charges de tirage</span>
                        <span class="welcome-cta-chip">{{ $metrics['starter']['arena_tickets'] }} tickets d'arène</span>
                        <span class="welcome-cta-chip">{{ $metrics['starter']['coins'] }} <x-glyph name="coin" /></span>
                        <span class="welcome-cta-chip">{{ $metrics['starter']['elo'] }} Élo (Ligue {{ $metrics['starter']['league_label'] }})</span>
                    </div>

                    <div class="pt-1 flex flex-wrap items-center justify-center gap-3.5">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn-wax px-8 py-3.5 text-sm sm:text-base">
                                Ouvrir le Jeu
                            </a>
                        @else
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="btn-wax px-8 py-3.5 text-sm sm:text-base">
                                    Forger mon destin
                                </a>
                            @endif
                            @if (Route::has('login'))
                                <a href="{{ route('login') }}" class="btn-cartouche px-7 py-3.5 text-sm">
                                    Connexion
                                </a>
                            @endif
                        @endauth
                    </div>
                </section>
            </div>

            <div class="codex-gilded-edge" aria-hidden="true"></div>
        </main>
    </div>

    {{-- Colophon sobre --}}
    <footer class="codex-colophon">
        <span>WHEELBORN — Nathanaël &amp; Mathéo</span>
    </footer>

    {{-- Portal Tooltip Parchemin unique sur <body> pour les cartes vitrine --}}
    <div id="codex-tooltip-portal" class="codex-tooltip" role="tooltip" hidden></div>
</body>
</html>
