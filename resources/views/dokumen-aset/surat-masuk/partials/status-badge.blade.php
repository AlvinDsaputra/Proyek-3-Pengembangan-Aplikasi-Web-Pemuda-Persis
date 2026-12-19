@php
    $classes = match ($status) {
        'Diarsipkan'      => 'bg-blue-100 text-blue-800',
        'Ditindaklanjuti' => 'bg-green-100 text-green-800',
        default           => 'bg-stone-soft text-ink',
    };
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $classes }}">{{ $status }}</span>
