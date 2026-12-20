@props(['name'])
{{-- Decorative inline SVG icons (hidden from screen readers; give the parent an accessible name). --}}
@php
    $icons = [
        'arrow-right' => ['stroke', 2, '<path d="M4 12h15M13 6l6 6-6 6"/>'],
        'arrow-up' => ['stroke', 2, '<path d="M12 20V5M6 11l6-6 6 6"/>'],
        'pin' => ['stroke', 2, '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>'],
        'helmet' => ['stroke', 1.8, '<path d="M4 15a8 8 0 0 1 16 0v2H4z"/><path d="M12 7V4M4 17h16"/>'],
        'guide' => ['stroke', 1.8, '<circle cx="12" cy="7" r="3.5"/><path d="M5 21c0-4 3-6.5 7-6.5s7 2.5 7 6.5"/>'],
        'clock' => ['stroke', 1.8, '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>'],
        'shower' => ['stroke', 1.8, '<path d="M7 4v6a5 5 0 0 0 10 0V4"/><path d="M12 15v5M9 20h6"/>'],
        'pause' => ['fill', 0, '<path d="M7 5h3v14H7zM14 5h3v14h-3z"/>'],
        'play' => ['fill', 0, '<path d="M8 5v14l11-7z"/>'],
    ];
    [$mode, $width, $paths] = $icons[$name];
    $square = in_array($name, ['arrow-right', 'arrow-up'], true);
@endphp
@if ($mode === 'fill')
<svg {{ $attributes }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">{!! $paths !!}</svg>
@else
<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $width }}" @if ($square) stroke-linecap="square" @endif aria-hidden="true" focusable="false">{!! $paths !!}</svg>
@endif
