<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Petugas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PetugasLoginController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::guard('petugas')->check()) {
            return redirect()->route(
                Auth::guard('petugas')->user()?->dashboardRouteName() ?? 'petugas.dashboard'
            );
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $remember = (bool) ($credentials['remember'] ?? false);
        unset($credentials['remember']);

        $throttleKey = Str::transliterate(
            Str::lower($credentials['username']).'|'.$request->ip()
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        // Cari username tanpa membedakan huruf besar/kecil. MySQL *_ci sudah
        // case-insensitive, PostgreSQL belum, jadi samakan lewat LOWER().
        $petugas = Petugas::query()
            ->whereRaw('LOWER(username) = ?', [Str::lower($credentials['username'])])
            ->first();

        if (! $petugas || ! Hash::check($credentials['password'], $petugas->password_hash)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'username' => 'NIP/username atau kata sandi dinas tidak sesuai.',
            ]);
        }

        Auth::guard('petugas')->login($petugas, $remember);

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $destination = route(Auth::guard('petugas')->user()?->dashboardRouteName() ?? 'petugas.dashboard');

        return redirect()->intended($destination);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('petugas')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
