@extends('layouts.auth')

@section('title', 'Confirm password — Receipt Vault')
@section('heading', 'Confirm your password')
@section('subheading', 'Please confirm your password before continuing.')

@section('form')
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-surface-700 mb-1">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                required
                autofocus
                autocomplete="current-password"
                class="block w-full rounded-md border border-surface-300 bg-white px-3 py-2 text-sm text-surface-900 placeholder-surface-400 focus:border-accent-500 focus:outline-none focus:ring-1 focus:ring-accent-500 transition-colors"
                placeholder="••••••••"
            >
        </div>

        <button
            type="submit"
            id="confirm-password-btn"
            class="mt-6 w-full rounded-md bg-accent-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-accent-700 focus:outline-none focus:ring-2 focus:ring-accent-600 focus:ring-offset-2 transition-colors"
        >
            Confirm
        </button>
    </form>
@endsection
