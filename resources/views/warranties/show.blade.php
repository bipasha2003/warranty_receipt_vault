@extends('layouts.app')

@section('title', $warranty->item->name.' — Receipt Vault')

@section('content')
<x-page :title="$warranty->item->name" :subtitle="'Bought at '.$warranty->receipt->store_name" :back="route('warranties.index')" back-label="Warranties" width="max-w-5xl">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('receipts.show', $warranty->receipt)">View receipt</x-button>
    </x-slot:actions>

    <div class="grid gap-8 lg:grid-cols-2">
        <div class="space-y-6">
            <x-card title="Warranty">
                <dl class="divide-y divide-surface-100 text-sm">
                    <div class="flex justify-between py-3"><dt class="text-surface-500">Status</dt><dd><x-badge :status="$warranty->state" /></dd></div>
                    <div class="flex justify-between py-3"><dt class="text-surface-500">Started</dt><dd>{{ $warranty->starts_at->format('M j, Y') }}</dd></div>
                    <div class="flex justify-between py-3"><dt class="text-surface-500">Last day</dt><dd class="font-medium">{{ $warranty->expires_at->format('M j, Y') }}</dd></div>
                    @if ($warranty->state !== \App\Enums\WarrantyState::Expired)
                        <div class="flex justify-between py-3"><dt class="text-surface-500">Days left</dt><dd>{{ $warranty->daysRemaining() }}</dd></div>
                    @endif
                </dl>
            </x-card>

            <x-card title="Claims">
                @forelse ($warranty->claims as $claim)
                    <a href="{{ route('claims.show', $claim) }}" class="flex items-center justify-between gap-4 border-t border-surface-100 py-3 text-sm first-of-type:border-t-0">
                        <span class="truncate font-medium text-surface-900">{{ $claim->title }}</span>
                        <x-badge :status="$claim->status" />
                    </a>
                @empty
                    <p class="text-sm text-surface-500">No claims for this item.</p>
                @endforelse
            </x-card>
        </div>

        <x-card title="Open a claim" class="self-start">
            @if ($warranty->state === \App\Enums\WarrantyState::Expired)
                <p class="mb-4 text-sm text-surface-500">This warranty has ended. You can still record a claim you made earlier.</p>
            @endif
            <form method="POST" action="{{ route('warranties.claims.store', $warranty) }}" class="space-y-4">
                @csrf
                <x-field label="Problem" name="title" :value="old('title')" required maxlength="255" placeholder="Screen flickers" />
                <x-field label="What happened?" name="description">
                    <textarea id="description" name="description" rows="4" required maxlength="5000" class="form-control">{{ old('description') }}</textarea>
                </x-field>
                <x-field label="Reference number (optional)" name="reference_number" :value="old('reference_number')" maxlength="100" hint="From the store or manufacturer." />
                <x-button class="w-full">Open claim</x-button>
            </form>
        </x-card>
    </div>
</x-page>
@endsection
