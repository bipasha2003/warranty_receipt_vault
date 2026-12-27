@extends('layouts.app')

@section('title', 'Dashboard — Receipt Vault')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-2xl font-semibold text-surface-900">Dashboard</h1>
            <p class="mt-1 text-sm text-surface-500">Welcome back, {{ auth()->user()->name }}.</p>
        </div>

        @php
            $user = auth()->user();
            $totalReceipts = \App\Models\Receipt::forUser($user->id)->count();
            $confirmedReceipts = \App\Models\Receipt::forUser($user->id)->confirmed()->get();
            $totalValue = $confirmedReceipts->sum('price');
            $activeWarranties = $confirmedReceipts->filter(fn ($r) =>
                $r->warranty_months && $r->purchase_date && $r->purchase_date->addMonthsNoOverflow($r->warranty_months)->gte(today())
            )->count();
            $expiringSoon = $confirmedReceipts->filter(fn ($r) =>
                $r->warranty_months && $r->purchase_date &&
                $r->purchase_date->addMonthsNoOverflow($r->warranty_months)->gte(today()) &&
                today()->diffInDays($r->purchase_date->addMonthsNoOverflow($r->warranty_months)) <= 30
            )->count();
            $recentReceipts = \App\Models\Receipt::forUser($user->id)->latest()->take(5)->get();
        @endphp

        {{-- Stats cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg border border-surface-200 p-6">
                <div class="text-sm font-medium text-surface-500">Total Receipts</div>
                <div class="mt-2 text-3xl font-semibold text-surface-900">{{ $totalReceipts }}</div>
            </div>
            <div class="bg-white rounded-lg border border-surface-200 p-6">
                <div class="text-sm font-medium text-surface-500">Total Value</div>
                <div class="mt-2 text-3xl font-semibold text-surface-900">${{ number_format($totalValue, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg border border-surface-200 p-6">
                <div class="text-sm font-medium text-surface-500">Active Warranties</div>
                <div class="mt-2 text-3xl font-semibold text-accent-600">{{ $activeWarranties }}</div>
            </div>
            <div class="bg-white rounded-lg border border-surface-200 p-6">
                <div class="text-sm font-medium text-surface-500">Expiring Soon</div>
                <div class="mt-2 text-3xl font-semibold {{ $expiringSoon > 0 ? 'text-yellow-600' : 'text-surface-900' }}">{{ $expiringSoon }}</div>
            </div>
        </div>

        @if ($recentReceipts->isEmpty())
            {{-- Empty state --}}
            <div class="bg-white rounded-lg border border-surface-200 p-12 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-12 w-12 text-surface-300" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15a2.25 2.25 0 0 1 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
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
            {{-- Recent receipts table --}}
            <div class="bg-white rounded-lg border border-surface-200">
                <div class="px-6 py-4 border-b border-surface-200 flex items-center justify-between">
                    <h2 class="text-base font-medium text-surface-900">Recent Receipts</h2>
                    <a href="{{ route('receipts.index') }}" class="text-sm text-accent-600 hover:text-accent-700 font-medium">View all</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-surface-100">
                                <th class="px-6 py-3 text-left text-xs font-medium text-surface-500 uppercase tracking-wider">Item</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-surface-500 uppercase tracking-wider">Store</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-surface-500 uppercase tracking-wider">Price</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-surface-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-surface-500 uppercase tracking-wider">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-100">
                            @foreach ($recentReceipts as $receipt)
                                <tr class="hover:bg-surface-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <a href="{{ route('receipts.show', $receipt) }}" class="font-medium text-surface-900 hover:text-accent-600">
                                            {{ $receipt->item_name ?: 'Untitled' }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-surface-500">{{ $receipt->store_name ?: '—' }}</td>
                                    <td class="px-6 py-4 text-surface-900">{{ $receipt->price ? '$'.number_format($receipt->price, 2) : '—' }}</td>
                                    <td class="px-6 py-4">
                                        @switch($receipt->status)
                                            @case('confirmed')
                                                <span class="inline-flex items-center rounded-full bg-green-50 px-2 py-0.5 text-xs font-medium text-green-800 ring-1 ring-inset ring-green-600/20">Confirmed</span>
                                                @break
                                            @case('pending_review')
                                                <span class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-600/20">Review</span>
                                                @break
                                            @default
                                                <span class="inline-flex items-center rounded-full bg-yellow-50 px-2 py-0.5 text-xs font-medium text-yellow-800 ring-1 ring-inset ring-yellow-600/20">Pending</span>
                                        @endswitch
                                    </td>
                                    <td class="px-6 py-4 text-surface-400">{{ $receipt->created_at->format('M j') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
