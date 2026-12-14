<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCustomerProfileRequest;
use App\Services\AccountAnonymizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('customer.profile', ['user' => $request->user()]);
    }

    public function update(UpdateCustomerProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('status', 'Profil diperbarui.');
    }

    /** UU PDP: hapus akun = anonimisasi PII (data transaksi tetap utuh). */
    public function destroy(Request $request, AccountAnonymizer $anonymizer): RedirectResponse
    {
        $user = $request->user();

        // Akun Google tidak punya password: konfirmasi dengan mengetik "HAPUS"
        if ($user->password !== null) {
            $request->validate(['password' => ['required', 'string']]);
            if (! Hash::check($request->string('password')->toString(), $user->password)) {
                return back()->withErrors(['password' => 'Kata sandi salah.'], 'deleteAccount');
            }
        } else {
            $request->validate(['confirm_text' => ['required', 'in:HAPUS']]);
        }

        if ($anonymizer->hasOpenOrders($user)) {
            return back()->with('error', 'Akun belum dapat dihapus karena masih ada pesanan yang berjalan.');
        }

        $anonymizer->anonymize($user);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('status', 'Akun Anda telah dihapus dan data pribadi dianonimkan.');
    }
}
