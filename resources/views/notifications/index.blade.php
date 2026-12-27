@extends('layouts.app')

@section('title', 'Notifications — Receipt Vault')

@section('content')

<x-page title="Notifications" width="max-w-3xl">
    <x-slot:actions>
        <form method="POST" action="{{ route('notifications.read') }}">@csrf<x-button variant="secondary">Mark all as read</x-button></form>
    </x-slot:actions>

    @if ($notifications->isEmpty())
        <x-empty title="No notifications">You'll hear from us 30, 7 and 1 days before a warranty ends.</x-empty>
    @else
        <ul class="divide-y divide-surface-100 rounded-lg border border-surface-200 bg-white">
            @foreach ($notifications as $notification)
                <li>
                    <a href="{{ route('warranties.show', $notification->data['warranty_id']) }}" class="flex justify-between gap-4 px-6 py-4 text-sm hover:bg-surface-50">
                        <span @class(['font-semibold text-surface-900' => ! $notification->read_at, 'text-surface-600' => $notification->read_at])>{{ $notification->data['message'] }}</span>
                        <span class="shrink-0 text-xs text-surface-500">{{ $notification->created_at->format('M j, Y') }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $notifications->links() }}</div>
    @endif
</x-page>
@endsection
