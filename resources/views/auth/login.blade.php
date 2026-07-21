@extends('layouts.auth')

@section('title', 'Sign in — Receipt Vault')
@section('heading', 'Welcome back')
@section('subheading', 'Sign in to your Receipt Vault account.')

@section('form')
    {{-- Passkey login button --}}
    <div x-data="{ loading: false, error: null }" class="mb-6">
        <button
            type="button"
            x-on:click="
                loading = true;
                error = null;
                Passkeys.verify()
                    .then(() => { window.location.href = '{{ config('fortify.home', '/dashboard') }}'; })
                    .catch(e => {
                        loading = false;
                        if (e.name !== 'AbortError' && e.name !== 'NotAllowedError') {
                            error = 'Passkey authentication failed. Try signing in with your password instead.';
                        }
                    });
            "
            x-bind:disabled="loading"
            class="w-full flex items-center justify-center gap-2 rounded-md bg-surface-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-surface-800 focus:outline-none focus:ring-2 focus:ring-surface-900 focus:ring-offset-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            id="passkey-login-btn"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7.864 4.243A7.5 7.5 0 0 1 19.5 10.5c0 2.92-.556 5.709-1.568 8.268M5.742 6.364A7.465 7.465 0 0 0 4.5 10.5a7.464 7.464 0 0 1-1.15 3.993m1.989 3.559A11.209 11.209 0 0 0 8.25 10.5a3.75 3.75 0 1 1 7.5 0c0 .527-.021 1.049-.064 1.565M12 10.5a14.94 14.94 0 0 1-3.6 9.75m6.633-4.596a18.666 18.666 0 0 1-2.485 5.33" />
            </svg>
            <span x-text="loading ? 'Authenticating...' : 'Sign in with Passkey'"></span>
        </button>
        <p x-show="error" x-text="error" class="mt-2 text-sm text-red-600" x-cloak></p>
    </div>

    <div class="relative mb-6">
        <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-surface-200"></div>
        </div>
        <div class="relative flex justify-center text-xs uppercase">
            <span class="bg-white px-2 text-surface-400">or continue with email</span>
        </div>
    </div>

    {{-- Email/password form --}}
    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="space-y-4">
            <div>
                <label for="email" class="block text-sm font-medium text-surface-700 mb-1">Email address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    class="block w-full rounded-md border border-surface-300 bg-white px-3 py-2 text-sm text-surface-900 placeholder-surface-400 focus:border-accent-500 focus:outline-none focus:ring-1 focus:ring-accent-500 transition-colors"
                    placeholder="you@example.com"
                >
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="password" class="block text-sm font-medium text-surface-700">Password</label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-xs text-accent-600 hover:text-accent-700">Forgot password?</a>
                    @endif
                </div>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="block w-full rounded-md border border-surface-300 bg-white px-3 py-2 text-sm text-surface-900 placeholder-surface-400 focus:border-accent-500 focus:outline-none focus:ring-1 focus:ring-accent-500 transition-colors"
                    placeholder="••••••••"
                >
            </div>

            <div class="flex items-center">
                <input
                    type="checkbox"
                    id="remember"
                    name="remember"
                    class="h-4 w-4 rounded border-surface-300 text-accent-600 focus:ring-accent-500"
                >
                <label for="remember" class="ml-2 text-sm text-surface-600">Remember me</label>
            </div>
        </div>

        <button
            type="submit"
            id="email-login-btn"
            class="mt-6 w-full rounded-md bg-accent-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-accent-700 focus:outline-none focus:ring-2 focus:ring-accent-600 focus:ring-offset-2 transition-colors"
        >
            Sign in
        </button>
    </form>
@endsection

@section('footer')
    Don't have an account?
    <a href="{{ route('register') }}" class="text-accent-600 hover:text-accent-700 font-medium">Create one</a>
@endsection
