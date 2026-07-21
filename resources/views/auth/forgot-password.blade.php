@extends('layouts.auth')

@section('title', 'Forgot password — Receipt Vault')
@section('heading', 'Reset your password')
@section('subheading', 'Enter your email and we'll send you a reset link.')

@section('form')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf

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

        <button
            type="submit"
            id="forgot-password-btn"
            class="mt-6 w-full rounded-md bg-accent-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-accent-700 focus:outline-none focus:ring-2 focus:ring-accent-600 focus:ring-offset-2 transition-colors"
        >
            Send reset link
        </button>
    </form>
@endsection

@section('footer')
    <a href="{{ route('login') }}" class="text-accent-600 hover:text-accent-700 font-medium">Back to sign in</a>
@endsection
