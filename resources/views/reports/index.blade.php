@extends('layouts.app')

@section('title', 'Reports — Receipt Vault')

@section('content')

@php $max = max(1, ...array_values($spending['months'])); @endphp
<x-page title="Reports">
    <x-slot:actions>
        <form method="GET" x-data>
            <select name="year" aria-label="Year" class="form-control" x-on:change="$el.form.submit()">
                @foreach ($years->push($year)->unique()->sortDesc() as $option)
                    <option value="{{ $option }}" @selected($option === $year)>{{ $option }}</option>
                @endforeach
            </select>
        </form>
        <x-button variant="secondary" :href="route('reports.csv', ['year' => $year])">Export {{ $year }} as CSV</x-button>
        <x-button variant="secondary" :href="route('reports.pdf')">Full inventory as PDF</x-button>
    </x-slot:actions>

    @if ($spending['total'] <= 0)
        <x-empty :title="'No purchases in '.$year">Saved receipts from this year will show up here.</x-empty>
    @else
        <x-card :title="'Spending in '.$year" class="mb-8">
            <p class="text-3xl font-semibold text-surface-900">{{ \App\Support\Money::format($spending['total']) }}</p>
            <div class="mt-6 flex h-48 gap-2 border-b border-surface-300" aria-hidden="true">
                @foreach ($spending['months'] as $month => $value)
                    <div class="group relative flex h-full flex-1 items-end justify-center">
                        <div class="w-full max-w-6 rounded-t bg-accent-600 group-hover:bg-accent-700" style="height: {{ round($value / $max * 100, 1) }}%"></div>
                        <div class="pointer-events-none absolute top-0 z-10 hidden whitespace-nowrap rounded bg-surface-900 px-2 py-1 text-xs text-white group-hover:block">{{ $month }}: {{ \App\Support\Money::format($value) }}</div>
                    </div>
                @endforeach
            </div>
            <div class="mt-1 flex gap-2" aria-hidden="true">
                @foreach (array_keys($spending['months']) as $month)
                    <span class="flex-1 text-center text-xs text-surface-500">{{ $month }}</span>
                @endforeach
            </div>
            <details class="mt-4 text-sm">
                <summary class="cursor-pointer text-accent-600">Show as table</summary>
                <table class="mt-2 w-full max-w-xs">
                    @foreach ($spending['months'] as $month => $value)
                        <tr><th scope="row" class="py-1 text-left font-normal text-surface-500">{{ $month }}</th><td class="py-1 text-right tabular-nums">{{ \App\Support\Money::format($value) }}</td></tr>
                    @endforeach
                </table>
            </details>
        </x-card>

        <div class="grid gap-8 lg:grid-cols-2">
            <x-card title="By category">
                @if ($spending['categories'])
                    <x-bar-list :values="$spending['categories']" />
                    <p class="mt-4 text-xs text-surface-500">Adds up item prices, so it can differ from the receipt totals.</p>
                @else
                    <p class="text-sm text-surface-500">Add item prices to see this.</p>
                @endif
            </x-card>
            <x-card title="Top stores"><x-bar-list :values="$spending['stores']" /></x-card>
        </div>
    @endif
</x-page>
@endsection
