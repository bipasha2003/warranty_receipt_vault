@extends('layouts.app')

@section('title', $claim->title.' — Receipt Vault')

@section('content')
<x-page :title="$claim->title" :subtitle="$claim->warranty->item->name.' · '.$claim->warranty->receipt->store_name" :back="route('warranties.show', $claim->warranty)" back-label="Warranty" width="max-w-5xl">
    <x-slot:actions>
        <form method="POST" action="{{ route('claims.destroy', $claim) }}" x-data x-on:submit="confirm('Delete this claim, its history and documents? This cannot be undone.') || $event.preventDefault()">
            @csrf
            @method('DELETE')
            <x-button variant="danger">Delete claim</x-button>
        </form>
    </x-slot:actions>

    <div class="grid gap-8 lg:grid-cols-2">
        <div class="space-y-6">
            <x-card title="Claim">
                <p class="whitespace-pre-line break-words text-sm text-surface-700">{{ $claim->description }}</p>
                <dl class="mt-4 divide-y divide-surface-100 text-sm">
                    <div class="flex justify-between py-3"><dt class="text-surface-500">Status</dt><dd><x-badge :status="$claim->status" /></dd></div>
                    <div class="flex justify-between py-3"><dt class="text-surface-500">Reference number</dt><dd>{{ $claim->reference_number ?? '—' }}</dd></div>
                </dl>
            </x-card>

            <x-card title="Documents">
                @foreach ($claim->documents as $document)
                    <div class="flex items-center justify-between gap-4 border-t border-surface-100 py-3 text-sm first-of-type:border-t-0">
                        <a href="{{ route('claims.documents.show', [$claim, $document]) }}" class="truncate text-accent-600 hover:text-accent-700">{{ $document->original_name }}</a>
                        <form method="POST" action="{{ route('claims.documents.destroy', [$claim, $document]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="text-red-600 hover:text-red-700" aria-label="Remove {{ $document->original_name }}">Remove</button>
                        </form>
                    </div>
                @endforeach
                <form method="POST" action="{{ route('claims.documents.store', $claim) }}" enctype="multipart/form-data" class="mt-3 flex items-center gap-3">
                    @csrf
                    <input type="file" name="document" aria-label="Document" required accept="image/jpeg,image/png,image/webp,application/pdf" class="form-control min-w-0">
                    <x-button variant="secondary">Add</x-button>
                </form>
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card title="Update">
                <form method="POST" action="{{ route('claims.update', $claim) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-field label="Status" name="status">
                        <select id="status" name="status" class="form-control">
                            @foreach (\App\Enums\ClaimStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $claim->status->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field label="Note" name="note">
                        <textarea id="note" name="note" rows="3" maxlength="5000" class="form-control" placeholder="Sent to the service centre">{{ old('note') }}</textarea>
                    </x-field>
                    <x-field label="Reference number" name="reference_number" :value="old('reference_number', $claim->reference_number)" maxlength="100" />
                    <x-button class="w-full">Save update</x-button>
                </form>
            </x-card>

            <x-card title="History">
                <ol class="space-y-4 border-l border-surface-200 pl-4">
                    @foreach ($claim->events as $event)
                        <li class="text-sm">
                            <time class="text-xs text-surface-500" datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->format('M j, Y, H:i') }}</time>
                            @if ($event->from_status)
                                <p class="font-medium text-surface-900">{{ $event->from_status->label() }} &rarr; {{ $event->to_status->label() }}</p>
                            @endif
                            @if ($event->note)
                                <p class="whitespace-pre-line break-words text-surface-700">{{ $event->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </x-card>
        </div>
    </div>
</x-page>
@endsection
