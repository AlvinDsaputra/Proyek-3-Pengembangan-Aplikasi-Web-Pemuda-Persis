@props(['status'])

@php
    $classes = match ($status) {
        'Diarsipkan' => 'bg-stone-soft text-ink-muted',
        default => 'bg-green-100 text-green-800',
    };
@endphp

<span {{ $attributes->merge(['class' => "px-2 py-1 text-xs font-semibold rounded-full {$classes}"]) }}>{{ $status }}</span>
