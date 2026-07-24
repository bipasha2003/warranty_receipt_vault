@extends('layouts.app')

@section('title', 'Receipts — Receipt Vault')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    {{-- Header --}}
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-2xl font-semibold text-surface-900">Receipts</h1>
            <p class="mt-1 text-sm text-surface-500">All your uploaded purchase receipts.</p>
        </div>
        <a href="{{ route('receipts.create') }}"
           class="inline-flex items-center gap-2 rounded-md bg-accent-600 px-4 py-2 text-sm font-medium text-white hover:bg-accent-700 transition-colors"
           id="upload-receipt-btn">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Upload receipt
        </a>
    </div>

    {{-- Status message --}}
    @if (session('status'))
        <div class="mb-6 rounded-md bg-accent-50 border border-accent-200 px-4 py-3 text-sm text-accent-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($receipts->isEmpty())
        {{-- Empty state --}}
        <div class="bg-white rounded-lg border border-surface-200 p-12 text-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-12 w-12 text-surface-300" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.41a2.25 2.25 0 013.182 0l2.909 2.91m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
            </svg>
            <h3 class="mt-4 text-sm font-medium text-surface-900">No receipts yet</h3>
            <p class="mt-1 text-sm text-surface-500">Upload your first receipt to start tracking warranties.</p>
            <div class="mt-6">
                <a href="{{ route('receipts.create') }}" class="inline-flex items-center gap-2 rounded-md bg-accent-600 px-4 py-2 text-sm font-medium text-white hover:bg-accent-700 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Upload receipt
                </a>
            </div>
        </div>
    @else
        {{-- Receipt grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @foreach ($receipts as $receipt)
                <a href="{{ route('receipts.show', $receipt) }}"
                   class="group bg-white rounded-lg border border-surface-200 overflow-hidden hover:border-surface-300 hover:shadow-sm transition-all"
                   id="receipt-card-{{ $receipt->id }}">
                    {{-- Thumbnail --}}
                    <div class="aspect-[4/3] bg-surface-100 relative overflow-hidden">
                        @if ($receipt->thumbnail_path)
                            <img src="{{ route('storage.local', $receipt->thumbnail_path) }}"
                                 alt="Receipt image"
                                 class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-200"
                                 loading="lazy">
                        @elseif ($receipt->image_path)
                            <img src="{{ route('storage.local', $receipt->image_path) }}"
                                 alt="Receipt image"
                                 class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-200"
                                 loading="lazy">
                        @else
                            <div class="flex items-center justify-center h-full">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-surface-300" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.41a2.25 2.25 0 013.182 0l2.909 2.91m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                </svg>
                            </div>
                        @endif

                        {{-- Status badge --}}
                        <div class="absolute top-2 right-2">
                            @switch($receipt->status)
                                @case('pending_parse')
                                    <span class="inline-flex items-center rounded-full bg-yellow-50 px-2 py-0.5 text-xs font-medium text-yellow-800 ring-1 ring-inset ring-yellow-600/20">Pending</span>
                                    @break
                                @case('pending_review')
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-600/20">Review</span>
                                    @break
                                @case('confirmed')
                                    <span class="inline-flex items-center rounded-full bg-green-50 px-2 py-0.5 text-xs font-medium text-green-800 ring-1 ring-inset ring-green-600/20">Confirmed</span>
                                    @break
                                @case('failed')
                                    <span class="inline-flex items-center rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-800 ring-1 ring-inset ring-red-600/20">Failed</span>
                                    @break
                            @endswitch
                        </div>
                    </div>

                    {{-- Details --}}
                    <div class="p-4">
                        <h3 class="text-sm font-medium text-surface-900 truncate">
                            {{ $receipt->item_name ?: 'Untitled receipt' }}
                        </h3>
                        <p class="mt-0.5 text-xs text-surface-500 truncate">
                            {{ $receipt->store_name ?: 'Unknown store' }}
                        </p>
                        <div class="mt-2 flex items-center justify-between">
                            <span class="text-sm font-medium text-surface-900">
                                @if ($receipt->price)
                                    ${{ number_format($receipt->price, 2) }}
                                @else
                                    —
                                @endif
                            </span>
                            <span class="text-xs text-surface-400">
                                {{ $receipt->created_at->diffForHumans() }}
                            </span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="mt-8">
            {{ $receipts->links() }}
        </div>
    @endif
</div>
@endsection
