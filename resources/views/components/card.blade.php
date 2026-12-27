@props(['title' => null])
<section {{ $attributes->class('bg-white rounded-lg border border-surface-200 p-6') }}>
    @if ($title)
        <h2 class="mb-4 text-base font-medium text-surface-900">{{ $title }}</h2>
    @endif
    {{ $slot }}
</section>
