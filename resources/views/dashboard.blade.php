@extends('layouts.app')

@section('title', 'Dashboard — Receipt Vault')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-2xl font-semibold text-surface-900">Dashboard</h1>
            <p class="mt-1 text-sm text-surface-500">Welcome back, {{ auth()->user()->name }}.</p>
        </div>

        {{-- Stats cards — placeholder for Dashboard module --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg border border-surface-200 p-6">
                <div class="text-sm font-medium text-surface-500">Total Receipts</div>
                <div class="mt-2 text-3xl font-semibold text-surface-900">0</div>
            </div>
            <div class="bg-white rounded-lg border border-surface-200 p-6">
                <div class="text-sm font-medium text-surface-500">Active Warranties</div>
                <div class="mt-2 text-3xl font-semibold text-surface-900">0</div>
            </div>
            <div class="bg-white rounded-lg border border-surface-200 p-6">
                <div class="text-sm font-medium text-surface-500">Expiring Soon</div>
                <div class="mt-2 text-3xl font-semibold text-surface-900">0</div>
            </div>
        </div>

        {{-- Empty state --}}
        <div class="bg-white rounded-lg border border-surface-200 p-12 text-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-12 w-12 text-surface-300" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15a2.25 2.25 0 0 1 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
            </svg>
            <h3 class="mt-4 text-sm font-medium text-surface-900">No receipts yet</h3>
            <p class="mt-1 text-sm text-surface-500">Upload your first receipt to start tracking warranties.</p>
            <div class="mt-6">
                <a href="{{ url('/receipts/create') }}" class="inline-flex items-center gap-2 rounded-md bg-accent-600 px-4 py-2 text-sm font-medium text-white hover:bg-accent-700 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Upload receipt
                </a>
            </div>
        </div>
    </div>
@endsection
