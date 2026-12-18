<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|string|email|max:191',
            'password' => 'required|string|max:256',
        ], [
            'email.required' => 'Isi alamat email.',
            'email.email' => 'Periksa format alamat email.',
            'password.required' => 'Isi kata sandi.',
        ]);
        $credentials['email'] = mb_strtolower($credentials['email']);
        if (! Auth::attempt($credentials + ['is_active' => true])) {
            throw ValidationException::withMessages(['email' => 'Periksa email dan kata sandi, atau hubungi admin untuk memeriksa akses.']);
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return redirect('/login');
    }
}
