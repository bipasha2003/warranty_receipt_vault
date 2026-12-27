@extends('layouts.app')

@section('title', 'Dashboard — Receipt Vault')

@section('content')

<x-page title="Dashboard" :subtitle="'Welcome back, '.auth()->user()->name.'.'">
    <x-slot:actions>
        <x-button :href="route('receipts.create')">Upload receipt</x-button>
    </x-slot:actions>

    <dl class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-5">
        @foreach ([
            ['Receipts', $stats['receipts'], route('receipts.index')],
            ['Value under warranty', \App\Support\Money::format($stats['protected_value']), route('reports.index')],
            ['Active warranties', $stats['active_warranties'], route('warranties.index', ['state' => 'active'])],
            ['Expiring in 30 days', $stats['expiring_soon'], route('warranties.index', ['state' => 'expiring_soon'])],
            ['Open claims', $stats['open_claims'], route('warranties.index')],
        ] as [$label, $value, $url])
            <a href="{{ $url }}" class="rounded-lg border border-surface-200 bg-white p-5 transition-colors hover:border-surface-300">
                <dt class="text-sm font-medium text-surface-500">{{ $label }}</dt>
                <dd class="mt-2 text-2xl font-semibold text-surface-900">{{ $value }}</dd>
            </a>
        @endforeach
    </dl>

    @if ($stats['needs_review'])
        <p class="mb-8 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
            {{ $stats['needs_review'] }} {{ Str::plural('receipt', $stats['needs_review']) }} waiting for your review.
            <a href="{{ route('receipts.index') }}" class="font-medium underline">Open receipts</a>
        </p>
    @endif

    @if ($recentReceipts->isEmpty())
        <x-empty title="No receipts yet">
            Upload your first receipt to start tracking warranties.
            <x-slot:action><x-button :href="route('receipts.create')">Upload receipt</x-button></x-slot:action>
        </x-empty>
    @else
        <div class="grid gap-8 lg:grid-cols-2">
            <x-card title="Expiring soon">
                @forelse ($expiring as $warranty)
                    <a href="{{ route('warranties.show', $warranty) }}" class="flex justify-between gap-4 border-t border-surface-100 py-3 text-sm first-of-type:border-t-0">
                        <span class="truncate font-medium text-surface-900">{{ $warranty->item->name }}</span>
                        <span class="shrink-0 text-surface-500">{{ $warranty->expires_at->format('M j, Y') }}</span>
                    </a>
                @empty
                    <p class="text-sm text-surface-500">No warranty ends in the next 30 days.</p>
                @endforelse
            </x-card>

            <x-card title="Recent receipts">
                @foreach ($recentReceipts as $receipt)
                    <a href="{{ route('receipts.show', $receipt) }}" class="flex items-center justify-between gap-4 border-t border-surface-100 py-3 text-sm first-of-type:border-t-0">
                        <span class="truncate font-medium text-surface-900">{{ $receipt->title }}</span>
                        <x-badge :status="$receipt->status" />
                    </a>
                @endforeach
            </x-card>
        </div>
    @endif
</x-page>
@endsection
