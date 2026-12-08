<x-app-layout>
    <x-slot name="header">
        <h2 class="codex-chapter-title">
            <svg class="w-5 h-5 text-brass-dark shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <polygon points="12,4.5 14,10 19.5,12 14,14 12,19.5 10,14 4.5,12 10,10" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
            </svg>
            <span>Le Codex</span>
        </h2>
        <span class="codex-chapter-sub hidden sm:inline">Compendium des Sceaux</span>
    </x-slot>

    <livewire:codex />
</x-app-layout>
