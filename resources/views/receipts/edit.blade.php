@extends('layouts.app')

@section('title', 'Review receipt — Receipt Vault')

@section('content')

@php
    $rows = old('items', $receipt->items->map(fn ($item) => [
        'id' => $item->id,
        'name' => $item->name,
        'category' => $item->category->value,
        'price' => $item->price,
        'warranty_months' => $item->warranty_months,
        'uncertain' => ! $receipt->isConfirmed() && $item->confidence !== null && $item->confidence < config('ai.confidence_threshold'),
    ])->all());
@endphp
<x-page title="Review receipt" subtitle="Check the details, then save." :back="route('receipts.index')" back-label="Receipts">
    <div class="grid gap-8 lg:grid-cols-2">
        @include('receipts._file')

        @if ($receipt->isPendingParse())
            <x-card title="Reading your receipt…" x-data="parseStatus('{{ route('receipts.status', $receipt) }}')" class="self-start" aria-live="polite">
                <p class="text-sm text-surface-500">This usually takes a few seconds. The page updates by itself.</p>
                <p x-show="slow" x-cloak class="mt-3 text-sm text-surface-700">This is taking longer than usual. You can leave this page and come back later.</p>
            </x-card>
        @else
            <x-card title="Details" class="self-start">
                @if ($receipt->status === \App\Enums\ReceiptStatus::Failed)
                    <p class="mb-4 rounded-md border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">We couldn't read this receipt. Enter the details below, or try again.</p>
                @endif

                <form method="POST" action="{{ route('receipts.update', $receipt) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-field label="Store" name="store_name" :value="old('store_name', $receipt->store_name)" required maxlength="255" :warn="$receipt->isUncertain('store_name')" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-field :label="'Total ('.config('app.currency_symbol').')'" name="price" type="number" step="0.01" min="0" :value="old('price', $receipt->price)" required :warn="$receipt->isUncertain('price')" />
                        <x-field label="Purchase date" name="purchase_date" type="date" :max="today()->toDateString()" :value="old('purchase_date', $receipt->purchase_date?->toDateString())" required :warn="$receipt->isUncertain('purchase_date')" />
                    </div>

                    <fieldset x-data="receiptItems(@js(array_values($rows)))">
                        <legend class="mb-2 text-sm font-medium text-surface-700">Items</legend>
                        <div class="space-y-3">
                            <template x-for="(item, index) in items" :key="item.key">
                                <div class="rounded-md border border-surface-200 p-4" :class="item.uncertain && 'border-yellow-500 bg-yellow-50'">
                                    <input type="hidden" :name="`items[${index}][id]`" :value="item.id">
                                    <div class="flex items-end gap-3">
                                        <label class="flex-1 text-xs font-medium text-surface-600">Name
                                            <input type="text" class="form-control mt-1" :name="`items[${index}][name]`" x-model="item.name" required maxlength="255">
                                        </label>
                                        <button type="button" class="py-2 text-sm text-red-600 hover:text-red-700" x-show="items.length > 1" x-on:click="remove(index)" :aria-label="`Remove ${item.name || 'item'}`">Remove</button>
                                    </div>
                                    <div class="mt-3 grid grid-cols-3 gap-3">
                                        <label class="text-xs font-medium text-surface-600">Category
                                            <select class="form-control mt-1" :name="`items[${index}][category]`" x-model="item.category">
                                                @foreach (\App\Enums\ItemCategory::cases() as $category)
                                                    <option value="{{ $category->value }}">{{ $category->label() }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label class="text-xs font-medium text-surface-600">Price
                                            <input type="number" class="form-control mt-1" step="0.01" min="0" :name="`items[${index}][price]`" x-model="item.price">
                                        </label>
                                        <label class="text-xs font-medium text-surface-600">Warranty (months)
                                            <input type="number" class="form-control mt-1" min="0" max="120" :name="`items[${index}][warranty_months]`" x-model="item.warranty_months" required>
                                        </label>
                                    </div>
                                    <p x-show="item.uncertain" class="mt-2 text-xs text-yellow-700">The AI was not sure about this item. Please check it.</p>
                                </div>
                            </template>
                        </div>
                        <div class="mt-3 flex items-center justify-between">
                            <button type="button" class="text-sm font-medium text-accent-600 hover:text-accent-700" x-on:click="add()">Add item</button>
                            <p class="text-xs text-surface-500">Use 0 months for no warranty.</p>
                        </div>
                    </fieldset>

                    <div class="flex gap-3 pt-2">
                        <x-button class="flex-1">Save receipt</x-button>
                        <x-button variant="secondary" :href="route('receipts.index')">Cancel</x-button>
                    </div>
                </form>

                @if (! $receipt->isConfirmed() && filled(config('ai.api_key')))
                    <form method="POST" action="{{ route('receipts.parse', $receipt) }}" class="mt-4 border-t border-surface-100 pt-4">
                        @csrf
                        <button class="text-sm text-accent-600 hover:text-accent-700">Read the receipt again with AI</button>
                    </form>
                @endif
            </x-card>
        @endif
    </div>
</x-page>
@endsection
