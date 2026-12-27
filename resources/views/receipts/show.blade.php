@extends('layouts.app')

@section('title', $receipt->title.' — Receipt Vault')

@section('content')
<x-page :title="$receipt->title" :subtitle="$receipt->store_name ?? 'Unknown store'" :back="route('receipts.index')" back-label="Receipts">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('receipts.edit', $receipt)">{{ $receipt->isConfirmed() ? 'Edit' : 'Review' }}</x-button>
        <form method="POST" action="{{ route('receipts.destroy', $receipt) }}" x-data x-on:submit="confirm('Delete this receipt with its warranties and claims? This cannot be undone.') || $event.preventDefault()">
            @csrf
            @method('DELETE')
            <x-button variant="danger">Delete</x-button>
        </form>
    </x-slot:actions>

    <div class="grid gap-8 lg:grid-cols-2">
        @include('receipts._file')

        <div class="space-y-6">
            <x-card title="Details">
                <dl class="divide-y divide-surface-100 text-sm">
                    <div class="flex justify-between py-3"><dt class="text-surface-500">Status</dt><dd><x-badge :status="$receipt->status" /></dd></div>
                    <div class="flex justify-between py-3"><dt class="text-surface-500">Total</dt><dd class="font-medium">{{ \App\Support\Money::format($receipt->price) }}</dd></div>
                    <div class="flex justify-between py-3"><dt class="text-surface-500">Purchased</dt><dd class="font-medium">{{ $receipt->purchase_date?->format('M j, Y') ?? '—' }}</dd></div>
                    <div class="flex justify-between py-3"><dt class="text-surface-500">Uploaded</dt><dd>{{ $receipt->created_at->format('M j, Y') }}</dd></div>
                </dl>
            </x-card>

            <x-card title="Items">
                @forelse ($receipt->items as $item)
                    <div class="flex items-start justify-between gap-4 border-t border-surface-100 py-3 text-sm first-of-type:border-t-0">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-surface-900">{{ $item->name }}</p>
                            <p class="text-surface-500">{{ $item->category->label() }} · {{ \App\Support\Money::format($item->price) }}</p>
                        </div>
                        @if ($item->warranty)
                            <a href="{{ route('warranties.show', $item->warranty) }}" class="shrink-0 text-right">
                                <x-badge :status="$item->warranty->state" />
                                <span class="mt-1 block text-xs text-surface-500">until {{ $item->warranty->expires_at->format('M j, Y') }}</span>
                            </a>
                        @else
                            <span class="shrink-0 text-xs text-surface-500">{{ $receipt->isConfirmed() ? 'No warranty' : 'Not saved yet' }}</span>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-surface-500">No items yet.</p>
                @endforelse
            </x-card>
        </div>
    </div>
</x-page>
@endsection
