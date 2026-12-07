<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * SSO Google Workspace kampus. Login Google TIDAK melalui pipeline Fortify
 * (langsung Auth::login) — akun dengan Two-Factor aktif akan MELEWATI
 * tantangan 2FA lewat jalur ini; belum ditangani sengaja (lihat catatan tim).
 */
class SsoController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->with(['hd' => config('services.google.workspace_domain')])
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors(['login' => 'Login Google dibatalkan atau gagal. Silakan coba lagi.']);
        }

        $domain = Str::lower(config('services.google.workspace_domain'));
        $email = $googleUser->getEmail();
        $terverifikasi = $googleUser->user['email_verified'] ?? $googleUser->user['verified_email'] ?? true;

        if (! $email || ! $terverifikasi || ! Str::endsWith(Str::lower($email), '@'.$domain)) {
            return redirect()->route('login')->withErrors(['login' => "Gunakan akun Google @{$domain} untuk masuk lewat SSO."]);
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            return redirect()->route('login')->withErrors(['login' => 'Akun Google ini belum terdaftar di SIAKAD. Hubungi BAAK untuk didaftarkan.']);
        }

        if (! $user->is_aktif) {
            return redirect()->route('login')->withErrors(['login' => 'Akun Anda nonaktif. Hubungi BAAK.']);
        }

        auth()->login($user);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
