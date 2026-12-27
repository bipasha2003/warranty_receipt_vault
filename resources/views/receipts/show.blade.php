@extends('layouts.app')

@section('title', ($receipt->item_name ?: 'Receipt') . ' — Receipt Vault')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
        <a href="{{ route('receipts.index') }}" class="inline-flex items-center gap-1 text-sm text-surface-500 hover:text-surface-700 transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
            </svg>
            Back to receipts
        </a>
    </div>

    @if (session('status'))
        <div class="mb-6 rounded-md bg-accent-50 border border-accent-200 px-4 py-3 text-sm text-accent-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        {{-- Image --}}
        <div class="bg-white rounded-lg border border-surface-200 p-4">
            <div class="rounded-md overflow-hidden bg-surface-50">
                @if ($receipt->image_path)
                    <img src="{{ route('receipts.file', $receipt) }}" alt="Receipt" class="w-full object-contain max-h-[600px]">
                @else
                    <div class="flex items-center justify-center h-64 text-surface-400 text-sm">No image</div>
                @endif
            </div>
        </div>

        {{-- Details card --}}
        <div class="space-y-6">
            <div class="bg-white rounded-lg border border-surface-200 p-6">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h1 class="text-xl font-semibold text-surface-900">{{ $receipt->item_name ?: 'Untitled Receipt' }}</h1>
                        <p class="mt-0.5 text-sm text-surface-500">{{ $receipt->store_name ?: 'Unknown store' }}</p>
                    </div>
                    @switch($receipt->status)
                        @case('pending_parse')
                            <span class="inline-flex items-center rounded-full bg-yellow-50 px-2.5 py-1 text-xs font-medium text-yellow-800 ring-1 ring-inset ring-yellow-600/20">Pending</span>
                            @break
                        @case('pending_review')
                            <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-600/20">Review</span>
                            @break
                        @case('confirmed')
                            <span class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-800 ring-1 ring-inset ring-green-600/20">Confirmed</span>
                            @break
                        @case('failed')
                            <span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-800 ring-1 ring-inset ring-red-600/20">Failed</span>
                            @break
                    @endswitch
                </div>

                <dl class="divide-y divide-surface-100">
                    <div class="py-3 flex justify-between text-sm">
                        <dt class="text-surface-500">Price</dt>
                        <dd class="font-medium text-surface-900">{{ $receipt->price ? '$'.number_format($receipt->price, 2) : '—' }}</dd>
                    </div>
                    <div class="py-3 flex justify-between text-sm">
                        <dt class="text-surface-500">Purchase date</dt>
                        <dd class="font-medium text-surface-900">{{ $receipt->purchase_date?->format('M j, Y') ?? '—' }}</dd>
                    </div>
                    <div class="py-3 flex justify-between text-sm">
                        <dt class="text-surface-500">Warranty</dt>
                        <dd class="font-medium text-surface-900">
                            @if ($receipt->warranty_months)
                                {{ $receipt->warranty_months }} month{{ $receipt->warranty_months === 1 ? '' : 's' }}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    @if ($receipt->warranty_months && $receipt->purchase_date)
                        <div class="py-3 flex justify-between text-sm">
                            <dt class="text-surface-500">Warranty expires</dt>
                            @php $expiresAt = $receipt->purchase_date->addMonthsNoOverflow($receipt->warranty_months); @endphp
                            <dd class="font-medium {{ $expiresAt->isBefore(today()) ? 'text-red-600' : (today()->diffInDays($expiresAt) <= 30 ? 'text-yellow-600' : 'text-surface-900') }}">
                                {{ $expiresAt->format('M j, Y') }}
                                @if ($expiresAt->isBefore(today()))
                                    <span class="text-xs">(expired)</span>
                                @elseif (today()->diffInDays($expiresAt) <= 30)
                                    <span class="text-xs">({{ $expiresAt->diffForHumans() }})</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                    <div class="py-3 flex justify-between text-sm">
                        <dt class="text-surface-500">Uploaded</dt>
                        <dd class="text-surface-900">{{ $receipt->created_at->format('M j, Y \a\t g:i A') }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-3">
                @unless ($receipt->isConfirmed())
                    <a href="{{ route('receipts.edit', $receipt) }}" class="flex-1 text-center rounded-md bg-accent-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-accent-700 transition-colors">
                        Edit details
                    </a>
                @else
                    <a href="{{ route('receipts.edit', $receipt) }}" class="flex-1 text-center rounded-md border border-surface-300 bg-white px-4 py-2.5 text-sm font-medium text-surface-700 hover:bg-surface-50 transition-colors">
                        Edit details
                    </a>
                @endunless

                <form method="POST" action="{{ route('receipts.destroy', $receipt) }}" x-data x-on:submit.prevent="if (confirm('Delete this receipt? This cannot be undone.')) $el.submit()">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-md border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50 transition-colors">
                        Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
