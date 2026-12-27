@props(['values'])
@php $max = max([1, ...array_values($values)]); @endphp
<ul class="space-y-3">
    @foreach ($values as $label => $value)
        <li>
            <div class="flex justify-between gap-4 text-sm">
                <span class="truncate text-surface-700">{{ $label }}</span>
                <span class="tabular-nums text-surface-900">{{ \App\Support\Money::format($value) }}</span>
            </div>
            <div class="mt-1 h-2">
                <div class="h-2 rounded-r bg-accent-600" style="width: {{ round($value / $max * 100, 1) }}%"></div>
            </div>
        </li>
    @endforeach
</ul>
