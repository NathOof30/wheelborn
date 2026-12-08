<x-app-layout>
    <x-slot name="header">
        <h2 class="codex-chapter-title">
            <svg class="w-5 h-5 text-brass-dark shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M6 4 H17 A2 2 0 0 1 19 6 V18 A2 2 0 0 1 17 20 H6 A2 2 0 0 1 4 18 V6 A2 2 0 0 1 6 4 Z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/>
                <path d="M8 4 V20 M11 9 H16 M11 13 H16 M11 17 H14" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
            </svg>
            <span>Le Codex des Arcanes</span>
        </h2>
        <span class="codex-chapter-sub hidden sm:inline">Compendium des 512 Archétypes &amp; 16 Synergies</span>
    </x-slot>

    <livewire:codex />
</x-app-layout>
