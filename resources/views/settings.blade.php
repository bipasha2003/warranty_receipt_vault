@extends('layouts.app')

@section('title', 'Settings — Receipt Vault')

@section('content')

@php
    $fortifyMessages = ['profile-information-updated' => 'Profile saved.', 'password-updated' => 'Password changed.'];
    if (isset($fortifyMessages[session('status')])) {
        session()->now('status', $fortifyMessages[session('status')]);
    }
@endphp
<x-page title="Settings" width="max-w-3xl">
    <div class="space-y-8">
        <x-card title="Profile">
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-field label="Name" name="name" bag="updateProfileInformation" :value="old('name', $user->name)" required autocomplete="name" />
                <x-field label="Email" name="email" type="email" bag="updateProfileInformation" :value="old('email', $user->email)" required autocomplete="email" hint="A new address has to be verified again." />
                <x-button>Save profile</x-button>
            </form>
        </x-card>

        <x-card title="Password">
            <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-field label="Current password" name="current_password" type="password" bag="updatePassword" required autocomplete="current-password" />
                <x-field label="New password" name="password" type="password" bag="updatePassword" required autocomplete="new-password" />
                <x-field label="Repeat new password" name="password_confirmation" type="password" bag="updatePassword" required autocomplete="new-password" />
                <x-button>Change password</x-button>
            </form>
        </x-card>

        <x-card title="Passkeys" x-data="passkeyManager">
            <p class="mb-4 text-sm text-surface-500">Sign in with your fingerprint, face or screen lock instead of a password.</p>
            @foreach ($passkeys as $passkey)
                <div class="flex items-center justify-between border-t border-surface-100 py-3 text-sm">
                    <span>{{ $passkey->name }}<span class="ml-2 text-surface-500">added {{ $passkey->created_at->format('M j, Y') }}</span></span>
                    <form method="POST" action="{{ route('passkey.destroy', $passkey) }}">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-600 hover:text-red-700">Remove</button>
                    </form>
                </div>
            @endforeach
            @if ($passwordConfirmed)
                <form class="flex items-end gap-3" x-on:submit.prevent="register">
                    <label class="flex-1 text-sm font-medium text-surface-700">Passkey name
                        <input type="text" x-model="name" required maxlength="255" placeholder="My laptop" class="form-control mt-1">
                    </label>
                    <x-button ::disabled="busy">Add passkey</x-button>
                </form>
                <p x-show="error" x-cloak x-text="error" role="alert" class="mt-2 text-sm text-red-600"></p>
            @else
                <x-button variant="secondary" :href="route('settings.unlock')">Confirm your password to manage passkeys</x-button>
            @endif
        </x-card>

        <x-card title="API tokens">
            @if (session('token'))
                <div role="status" class="mb-4 rounded-md border border-accent-200 bg-accent-50 p-4 text-sm text-accent-800">
                    <p>Copy this token now. It is shown only once.</p>
                    <code class="mt-2 block break-all font-mono">{{ session('token') }}</code>
                </div>
            @endif
            @foreach ($tokens as $token)
                <div class="flex items-center justify-between border-t border-surface-100 py-3 text-sm">
                    <span>{{ $token->name }}<span class="ml-2 text-surface-500">{{ $token->last_used_at ? 'last used '.$token->last_used_at->diffForHumans() : 'never used' }}</span></span>
                    <form method="POST" action="{{ route('settings.tokens.destroy', $token->id) }}">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-600 hover:text-red-700">Revoke</button>
                    </form>
                </div>
            @endforeach
            <form method="POST" action="{{ route('settings.tokens.store') }}" class="space-y-4">
                @csrf
                <x-field label="Token name" name="token_name" bag="createToken" required maxlength="100" placeholder="Phone app" />
                <x-button>Create token</x-button>
            </form>
        </x-card>
    </div>
</x-page>
@endsection
