@extends('layouts.app')

@section('title', 'Warranties — Receipt Vault')

@section('content')

<x-page title="Warranties">
    <nav class="mb-6 flex flex-wrap gap-2" aria-label="Filter by status">
        @foreach ([null, ...\App\Enums\WarrantyState::cases()] as $option)
            <a href="{{ route('warranties.index', array_filter(['state' => $option?->value])) }}" @if ($state === $option) aria-current="page" @endif
               @class(['rounded-full border px-3 py-1 text-sm', 'border-accent-600 bg-accent-50 text-accent-800' => $state === $option, 'border-surface-300 bg-white text-surface-600 hover:bg-surface-50' => $state !== $option])>{{ $option?->label() ?? 'All' }}</a>
        @endforeach
    </nav>

    @if ($warranties->isEmpty())
        <x-empty title="No warranties here">Warranties appear when you save a receipt with a warranty period.</x-empty>
    @else
        <div class="overflow-x-auto rounded-lg border border-surface-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-surface-200 text-xs text-surface-500">
                    <tr><th class="px-6 py-3 font-medium">Item</th><th class="px-6 py-3 font-medium">Store</th><th class="px-6 py-3 font-medium">Expires</th><th class="px-6 py-3 font-medium">Status</th><th class="px-6 py-3 font-medium">Claims</th></tr>
                </thead>
                <tbody class="divide-y divide-surface-100">
                    @foreach ($warranties as $warranty)
                        <tr class="hover:bg-surface-50">
                            <td class="px-6 py-4"><a href="{{ route('warranties.show', $warranty) }}" class="font-medium text-surface-900 hover:text-accent-600">{{ $warranty->item->name }}</a></td>
                            <td class="px-6 py-4 text-surface-500">{{ $warranty->receipt->store_name }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-surface-700">{{ $warranty->expires_at->format('M j, Y') }}</td>
                            <td class="px-6 py-4"><x-badge :status="$warranty->state" /></td>
                            <td class="px-6 py-4 text-surface-500">{{ $warranty->claims_count ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-8">{{ $warranties->links() }}</div>
    @endif
</x-page>
@endsection
