@extends('layouts.app')

@section('title', 'Receipts — Receipt Vault')

@section('content')

<x-page title="Receipts">
    <x-slot:actions>
        <x-button :href="route('receipts.create')">Upload receipt</x-button>
    </x-slot:actions>

    <form method="GET" class="mb-6 grid grid-cols-2 items-end gap-3 rounded-lg border border-surface-200 bg-white p-4 md:grid-cols-4 lg:grid-cols-8">
        <label class="col-span-2 text-xs font-medium text-surface-600">Search
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Store or item" class="form-control mt-1">
        </label>
        <label class="text-xs font-medium text-surface-600">Status
            <select name="status" class="form-control mt-1">
                <option value="">All</option>
                @foreach (\App\Enums\ReceiptStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-medium text-surface-600">Category
            <select name="category" class="form-control mt-1">
                <option value="">All</option>
                @foreach (\App\Enums\ItemCategory::cases() as $category)
                    <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>{{ $category->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-medium text-surface-600">Bought from
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control mt-1">
        </label>
        <label class="text-xs font-medium text-surface-600">Bought until
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control mt-1">
        </label>
        <label class="text-xs font-medium text-surface-600">Sort by
            <select name="sort" class="form-control mt-1">
                @foreach (['newest' => 'Newest', 'purchased' => 'Purchase date', 'price' => 'Price'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <x-button variant="secondary">Apply</x-button>
    </form>

    @if ($receipts->isEmpty())
        @if ($filters)
            <x-empty title="No receipts match these filters"><a href="{{ route('receipts.index') }}" class="text-accent-600 hover:text-accent-700">Clear filters</a></x-empty>
        @else
            <x-empty title="No receipts yet">
                Upload your first receipt to start tracking warranties.
                <x-slot:action><x-button :href="route('receipts.create')">Upload receipt</x-button></x-slot:action>
            </x-empty>
        @endif
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($receipts as $receipt)
                <a href="{{ route('receipts.show', $receipt) }}" class="overflow-hidden rounded-lg border border-surface-200 bg-white transition-colors hover:border-surface-300">
                    <div class="flex aspect-[4/3] items-center justify-center bg-surface-100">
                        @if ($receipt->isPdf())
                            <span class="text-sm font-medium text-surface-500">PDF</span>
                        @else
                            <img src="{{ route($receipt->thumbnail_path ? 'receipts.thumbnail' : 'receipts.file', $receipt) }}" alt="" class="h-full w-full object-cover" loading="lazy">
                        @endif
                    </div>
                    <div class="p-4">
                        <p class="truncate text-sm font-medium text-surface-900">{{ $receipt->title }}</p>
                        <p class="truncate text-xs text-surface-500">{{ $receipt->store_name ?? 'Unknown store' }}</p>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-sm font-medium text-surface-900">{{ \App\Support\Money::format($receipt->price) }}</span>
                            <x-badge :status="$receipt->status" />
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-8">{{ $receipts->links() }}</div>
    @endif
</x-page>
@endsection
