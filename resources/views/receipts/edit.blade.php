@extends('layouts.app')

@section('title', 'Edit Receipt — Receipt Vault')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
        <a href="{{ route('receipts.index') }}" class="inline-flex items-center gap-1 text-sm text-surface-500 hover:text-surface-700 transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
            </svg>
            Back to receipts
        </a>
        <h1 class="text-2xl font-semibold text-surface-900">Review Receipt Details</h1>
        <p class="mt-1 text-sm text-surface-500">Verify the information below and make any corrections before confirming.</p>
    </div>

    @if (session('status'))
        <div class="mb-6 rounded-md bg-accent-50 border border-accent-200 px-4 py-3 text-sm text-accent-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bg-white rounded-lg border border-surface-200 p-4">
            <h2 class="text-sm font-medium text-surface-700 mb-3">Receipt Image</h2>
            <div class="rounded-md overflow-hidden bg-surface-50">
                @if ($receipt->image_path)
                    <img src="{{ route('storage.local', $receipt->image_path) }}" alt="Receipt" class="w-full object-contain max-h-[600px]">
                @else
                    <div class="flex items-center justify-center h-64 text-surface-400 text-sm">No image available</div>
                @endif
            </div>
        </div>

        <div class="bg-white rounded-lg border border-surface-200 p-6">
            <h2 class="text-sm font-medium text-surface-700 mb-4">Receipt Details</h2>

            @if ($receipt->isPendingParse())
                <div class="mb-4 rounded-md bg-yellow-50 border border-yellow-200 px-4 py-3 text-sm text-yellow-800">
                    AI parsing is not yet configured. Please enter the details manually.
                </div>
            @endif

            <form method="POST" action="{{ route('receipts.update', $receipt) }}">
                @csrf
                @method('PUT')
                <div class="space-y-4">
                    <div>
                        <label for="store_name" class="block text-sm font-medium text-surface-700 mb-1">Store name</label>
                        <input type="text" id="store_name" name="store_name" value="{{ old('store_name', $receipt->store_name) }}" required class="block w-full rounded-md border border-surface-300 bg-white px-3 py-2 text-sm text-surface-900 placeholder-surface-400 focus:border-accent-500 focus:outline-none focus:ring-1 focus:ring-accent-500" placeholder="e.g. Best Buy">
                    </div>
                    <div>
                        <label for="item_name" class="block text-sm font-medium text-surface-700 mb-1">Item name</label>
                        <input type="text" id="item_name" name="item_name" value="{{ old('item_name', $receipt->item_name) }}" required class="block w-full rounded-md border border-surface-300 bg-white px-3 py-2 text-sm text-surface-900 placeholder-surface-400 focus:border-accent-500 focus:outline-none focus:ring-1 focus:ring-accent-500" placeholder="e.g. Wireless Headphones">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="price" class="block text-sm font-medium text-surface-700 mb-1">Price ($)</label>
                            <input type="number" id="price" name="price" value="{{ old('price', $receipt->price) }}" required step="0.01" min="0" class="block w-full rounded-md border border-surface-300 bg-white px-3 py-2 text-sm text-surface-900 placeholder-surface-400 focus:border-accent-500 focus:outline-none focus:ring-1 focus:ring-accent-500" placeholder="79.99">
                        </div>
                        <div>
                            <label for="purchase_date" class="block text-sm font-medium text-surface-700 mb-1">Purchase date</label>
                            <input type="date" id="purchase_date" name="purchase_date" value="{{ old('purchase_date', $receipt->purchase_date?->format('Y-m-d')) }}" required max="{{ date('Y-m-d') }}" class="block w-full rounded-md border border-surface-300 bg-white px-3 py-2 text-sm text-surface-900 focus:border-accent-500 focus:outline-none focus:ring-1 focus:ring-accent-500">
                        </div>
                    </div>
                    <div>
                        <label for="warranty_months" class="block text-sm font-medium text-surface-700 mb-1">Warranty (months)</label>
                        <input type="number" id="warranty_months" name="warranty_months" value="{{ old('warranty_months', $receipt->warranty_months ?? 12) }}" required min="0" max="120" class="block w-full rounded-md border border-surface-300 bg-white px-3 py-2 text-sm text-surface-900 placeholder-surface-400 focus:border-accent-500 focus:outline-none focus:ring-1 focus:ring-accent-500" placeholder="12">
                        <p class="mt-1 text-xs text-surface-400">Enter 0 for no warranty.</p>
                    </div>
                </div>
                <div class="mt-6 flex items-center gap-3">
                    <button type="submit" id="confirm-receipt-btn" class="flex-1 rounded-md bg-accent-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-accent-700 focus:outline-none focus:ring-2 focus:ring-accent-600 focus:ring-offset-2 transition-colors">Confirm & save</button>
                    <a href="{{ route('receipts.index') }}" class="rounded-md border border-surface-300 bg-white px-4 py-2.5 text-sm font-medium text-surface-700 hover:bg-surface-50 transition-colors">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
