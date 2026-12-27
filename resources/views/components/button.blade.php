@props(['variant' => 'primary', 'href' => null])
@php
    $classes = 'inline-flex items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed '.[
        'primary' => 'bg-accent-600 text-white hover:bg-accent-700 focus-visible:ring-accent-600',
        'secondary' => 'border border-surface-300 bg-white text-surface-700 hover:bg-surface-50 focus-visible:ring-accent-600',
        'danger' => 'border border-red-200 bg-white text-red-600 hover:bg-red-50 focus-visible:ring-red-600',
    ][$variant];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>{{ $slot }}</button>
@endif
