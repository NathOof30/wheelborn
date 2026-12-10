@props([
    'href' => '/',
    'ariaLabel' => 'WHEELBORN — Accueil',
    'variant' => 'navbar',
])

@if ($variant === 'guest')
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'codex-brand group mb-7 flex flex-col items-center gap-3 text-center']) }} aria-label="{{ $ariaLabel }}">
        <span class="w-16 h-16 rounded-full bg-leather border-2 border-brass flex items-center justify-center shadow-xl transition-transform duration-300 group-hover:scale-105" aria-hidden="true">
            <x-application-logo class="w-10 h-10 text-brass-light" />
        </span>
        <span class="font-gothic text-3xl tracking-wider text-parchment-bright drop-shadow">
            Wheelborn
        </span>
    </a>
@else
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'codex-brand']) }} aria-label="{{ $ariaLabel }}">
        <x-application-logo class="codex-brand-crest" />
        <span class="codex-brand-name">Wheelborn</span>
    </a>
@endif
