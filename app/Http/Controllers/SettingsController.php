<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function show(Request $request): View
    {
        return view('settings', [
            'user' => $request->user(),
            'passkeys' => $request->user()->passkeys()->latest()->get(),
            // Fortify only allows passkey changes shortly after a password check.
            'passwordConfirmed' => time() - $request->session()->get('auth.password_confirmed_at', 0) < config('auth.password_timeout'),
            'tokens' => $request->user()->tokens()->latest()->get(),
        ]);
    }

    public function storeToken(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('createToken', ['token_name' => ['required', 'string', 'max:100']]);
        $token = $request->user()->createToken($data['token_name'], expiresAt: now()->addYear());

        // Shown once: only a hash of the token is stored.
        return redirect()->route('settings')->with('token', $token->plainTextToken);
    }

    public function destroyToken(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->findOrFail($token)->delete();

        return redirect()->route('settings')->with('status', 'API token revoked.');
    }
}
