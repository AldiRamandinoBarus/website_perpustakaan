<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showAccount(Request $request): View
    {
        $accountSummary = null;
        if ($user = $request->user()) {
            $accountSummary = [
                'active_loans' => $user->activeLoanItems()->count(),
                'active_reservations' => $user->activeReservations()->count(),
                'unpaid_fines_total' => (int) $user->unpaidFines()->sum('amount'),
            ];
        }

        return view('auth.login', compact('accountSummary'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin Perpustakaan.',
            ]);
        }

        return redirect()->intended(
            $user->isAdmin() ? route('admin.dashboard') : route('account.index')
        )->with('success', "Selamat datang kembali, {$user->name}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Anda telah keluar dari sistem.');
    }
}
