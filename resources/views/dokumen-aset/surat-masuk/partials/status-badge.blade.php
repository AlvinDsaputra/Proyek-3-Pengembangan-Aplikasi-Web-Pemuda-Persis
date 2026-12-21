@php
    $classes = match ($status) {
        'Tercatat' => 'bg-gray-100 text-gray-700',
        'Ditindaklanjuti' => 'bg-green-100 text-green-800',
        'Diarsipkan' => 'bg-blue-100 text-blue-800',
        default => 'bg-gray-100 text-gray-700',
    };
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $classes }}">
    {{ $status }}
</span>