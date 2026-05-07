<?php

declare(strict_types=1);

namespace App\Frame\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Web (session-cookie) auth: GET /login + POST /login + POST /logout.
 * Sanctum handles API-token auth separately.
 */
final class SessionAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);
        if (! Auth::attempt($credentials, (bool) $request->boolean('remember'))) {
            return back()->withInput($request->except('password'))->withErrors([
                'email' => 'Invalid email or password.',
            ]);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
