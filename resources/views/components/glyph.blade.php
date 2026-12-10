@props(['name'])

@php
    // Glyphes d'interface au trait du Codex (1.8, currentColor) : remplacent les emojis.
    $paths = [
        'coin' => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="5.5" stroke-width="1.2"/><path d="M12 9.5 14.5 12 12 14.5 9.5 12Z" fill="currentColor" stroke="none"/>',
        'ticket' => '<path d="M3.5 7.5h17v3a1.5 1.5 0 0 0 0 3v3h-17v-3a1.5 1.5 0 0 0 0-3Z"/><path d="M15 7.5v9" stroke-dasharray="1.5 2"/>',
        'crown' => '<path d="M4.5 17 3.5 7.5l4.5 3.5 4-6 4 6 4.5-3.5-1 9.5Z"/><path d="M4.5 20h15"/>',
        'shield' => '<path d="M12 3 5 5.8v5.4c0 4.3 3 7.8 7 9.3 4-1.5 7-5 7-9.3V5.8Z"/>',
        'medal' => '<circle cx="12" cy="15" r="5.5"/><path d="M8.5 10.5 6 3.5h4l2 4.5 2-4.5h4l-2.5 7"/>',
        'swords' => '<path d="M4 4h3.5L17 13.5M4 4v3.5l9.5 9.5M14.5 18l3.5-3.5M16.5 16.5 20 20M20 4h-3.5L12 8.5M20 4v3.5l-4.5 4.5M9.5 18 6 14.5M7.5 16.5 4 20"/>',
        'automaton' => '<rect x="5" y="8" width="14" height="11" rx="2"/><path d="M12 4.5V8M9.5 12.5v1.5M14.5 12.5v1.5M9.5 16.5h5"/>',
        'bolt' => '<path d="M13.5 3 6 13.5h5L10 21l8-11h-5Z"/>',
        'warning' => '<path d="M12 4 3 19.5h18Z"/><path d="M12 10v4.5M12 17h.01"/>',
        'heart' => '<path d="M12 19.5c-5-3.2-8-6.5-8-10A4 4 0 0 1 12 7a4 4 0 0 1 8 2.5c0 3.5-3 6.8-8 10Z"/>',
        'magnet' => '<path d="M6 4.5v7a6 6 0 0 0 12 0v-7h-3.5v7a2.5 2.5 0 0 1-5 0v-7Z"/><path d="M6 8h3.5M14.5 8H18"/>',
        'drop' => '<path d="M12 3.5c3.5 4.5 6 7.8 6 10.5a6 6 0 0 1-12 0c0-2.7 2.5-6 6-10.5Z"/>',
        'flask' => '<path d="M9.5 3.5h5M10.5 3.5v5L5 18.5a1.5 1.5 0 0 0 1.3 2h11.4a1.5 1.5 0 0 0 1.3-2l-5.5-10v-5"/><path d="M7.5 14.5h9"/>',
        'star' => '<path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.8l-5.2 2.8 1-5.8-4.3-4.1 5.9-.8Z"/>',
        'burst' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M5.6 5.6l2.9 2.9M15.5 15.5l2.9 2.9M18.4 5.6l-2.9 2.9M8.5 15.5l-2.9 2.9"/>',
        'trophy' => '<path d="M7.5 4h9v5a4.5 4.5 0 0 1-9 0Z"/><path d="M7.5 6H4.5a3 3 0 0 0 3 4M16.5 6h3a3 3 0 0 1-3 4M12 13.5V17M8.5 20h7l-1-3h-5Z"/>',
    ];
@endphp

<svg {{ $attributes->merge(['class' => 'glyph']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths[$name] ?? $paths['shield'] !!}</svg>
