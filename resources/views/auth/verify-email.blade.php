@extends('layouts.auth')

@section('title', 'Verify email — Receipt Vault')
@section('heading', 'Check your email')
@section('subheading', 'We sent a verification link to your email address.')

@section('form')
    <div class="text-sm text-surface-600 space-y-4">
        <p>Before continuing, please click the verification link in the email we sent you. If you didn't receive the email, we can send another.</p>

        @if (session('status') == 'verification-link-sent')
            <div class="rounded-md bg-accent-50 border border-accent-200 px-4 py-3 text-sm text-accent-800">
                A new verification link has been sent to your email address.
            </div>
        @endif
    </div>

    <div class="mt-6 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button
                type="submit"
                id="resend-verification-btn"
                class="rounded-md bg-accent-600 px-4 py-2 text-sm font-medium text-white hover:bg-accent-700 focus:outline-none focus:ring-2 focus:ring-accent-600 focus:ring-offset-2 transition-colors"
            >
                Resend verification email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="text-sm text-surface-500 hover:text-surface-700 transition-colors"
            >
                Sign out
            </button>
        </form>
    </div>
@endsection
