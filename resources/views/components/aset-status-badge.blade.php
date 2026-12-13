@props(['status'])

@php
    $classes = match ($status) {
        'Diperbarui' => 'bg-ochre-bg text-ochre',
        'Sudah Dihapus' => 'bg-danger-bg text-danger',
        default => 'bg-green-100 text-green-800',
    };
@endphp

<span {{ $attributes->merge(['class' => "px-2 py-1 text-xs font-semibold rounded-full {$classes}"]) }}>{{ $status }}</span>
