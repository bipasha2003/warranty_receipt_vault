<x-card title="Receipt">
    @if ($receipt->isPdf())
        <object data="{{ route('receipts.file', $receipt) }}" type="application/pdf" class="h-[600px] w-full rounded-md">
            <p class="text-sm text-surface-500">Your browser can't show this PDF.</p>
        </object>
    @else
        <img src="{{ route('receipts.file', $receipt) }}" alt="Receipt from {{ $receipt->store_name ?? 'unknown store' }}" class="max-h-[600px] w-full rounded-md object-contain">
    @endif
    <a href="{{ route('receipts.file', $receipt) }}" target="_blank" rel="noopener" class="mt-3 inline-block text-sm text-accent-600 hover:text-accent-700">Open original</a>
</x-card>
