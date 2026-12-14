<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * Google OAuth KHUSUS Customer (K8, R11).
 * - Email Google wajib terverifikasi.
 * - Akun Teknisi/Admin tidak boleh ditautkan.
 * - Pengguna baru wajib memberi persetujuan UU PDP sebelum akun dibuat.
 */
class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors(['email' => 'Login Google gagal atau dibatalkan. Silakan coba lagi.']);
        }

        $raw = $google->user ?? [];
        $verified = (bool) ($raw['email_verified'] ?? $raw['verified_email'] ?? false);

        if (! $verified || ! $google->getEmail()) {
            return redirect()->route('login')->withErrors(['email' => 'Email Google Anda belum terverifikasi.']);
        }

        $existing = User::query()->where('google_id', $google->getId())->orWhere('email', $google->getEmail())->first();

        if ($existing !== null) {
            if (! $existing->isCustomer()) {
                return redirect()->route('login')->withErrors(['email' => 'Login Google hanya untuk akun Customer. Mitra Teknisi dan Admin wajib masuk dengan email dan kata sandi.']);
            }

            $existing->forceFill([
                'google_id' => $existing->google_id ?? $google->getId(),
                'avatar' => $existing->avatar ?? $google->getAvatar(),
                'email_verified_at' => $existing->email_verified_at ?? now(),
            ])->save();

            Auth::login($existing, true);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        // Pengguna baru: tahan data di session, minta persetujuan UU PDP dulu
        $request->session()->put('google_pending', [
            'google_id' => $google->getId(),
            'email' => $google->getEmail(),
            'name' => $google->getName() ?: $google->getEmail(),
            'avatar' => $google->getAvatar(),
        ]);

        return redirect()->route('google.consent');
    }

    public function consent(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('google_pending');
        if (! $pending) {
            return redirect()->route('login');
        }

        return view('auth.google-consent', ['pending' => $pending]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('google_pending');
        if (! $pending) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'pdp_consent' => ['accepted'],
        ], ['pdp_consent.accepted' => 'Anda wajib menyetujui pemrosesan data pribadi sesuai UU PDP.']);

        $user = User::query()->create([
            'name' => $pending['name'],
            'email' => $pending['email'],
            'google_id' => $pending['google_id'],
            'avatar' => $pending['avatar'],
            'phone' => $data['phone'],
            'email_verified_at' => now(),
            'pdp_consent_at' => now(),
        ]);
        $user->assignRole(Role::Customer->value);

        $request->session()->forget('google_pending');
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('customer.dashboard')->with('status', 'Akun Google berhasil ditautkan.');
    }
}
