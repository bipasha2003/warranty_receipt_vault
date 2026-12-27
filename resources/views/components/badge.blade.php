@props(['status'])
@php
    $tones = [
        'green' => 'bg-green-50 text-green-800 ring-green-600/20',
        'yellow' => 'bg-yellow-50 text-yellow-800 ring-yellow-600/20',
        'blue' => 'bg-blue-50 text-blue-800 ring-blue-600/20',
        'red' => 'bg-red-50 text-red-800 ring-red-600/20',
        'gray' => 'bg-surface-100 text-surface-600 ring-surface-500/20',
    ];
@endphp
<span {{ $attributes->class(['inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset', $tones[$status->tone()]]) }}>{{ $status->label() }}</span>
