<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\DocumentType;
use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterCustomerRequest;
use App\Http\Requests\Auth\RegisterTechnicianRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\PrivateFileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Registrasi dengan role whitelist (customer / teknisi). Admin hanya lewat seeder.
 * pdp_consent_at dicatat sebelum akun dibuat (UU PDP).
 */
class RegisterController extends Controller
{
    public function __construct(private readonly PrivateFileService $files)
    {
    }

    public function createCustomer(): View
    {
        return view('auth.register', ['role' => Role::Customer->value]);
    }

    public function createTechnician(): View
    {
        return view('auth.register-technician');
    }

    public function storeCustomer(RegisterCustomerRequest $request): RedirectResponse
    {
        $user = User::query()->create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'password' => $request->validated('password'),
            'pdp_consent_at' => now(),
        ]);
        $user->assignRole(Role::Customer->value);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('customer.dashboard')->with('status', 'Akun berhasil dibuat. Selamat datang di EzCell.');
    }

    public function storeTechnician(RegisterTechnicianRequest $request): RedirectResponse
    {
        $storedPaths = [];

        try {
            $user = DB::transaction(function () use ($request, &$storedPaths): User {
                $user = User::query()->create([
                    'name' => $request->validated('name'),
                    'email' => $request->validated('email'),
                    'phone' => $request->validated('phone'),
                    'password' => $request->validated('password'),
                    'address' => $request->validated('workshop_address'),
                    'latitude' => $request->validated('latitude'),
                    'longitude' => $request->validated('longitude'),
                    'is_verified' => false,
                    'is_online' => false,
                    'pdp_consent_at' => now(),
                ]);
                $user->assignRole(Role::Teknisi->value);

                $profile = TechnicianProfile::query()->create([
                    'user_id' => $user->id,
                    'workshop_name' => $request->validated('workshop_name'),
                    'workshop_address' => $request->validated('workshop_address'),
                    'verification_status' => VerificationStatus::Pending,
                ]);

                foreach ([
                    'doc_ktp' => DocumentType::Ktp,
                    'doc_sertifikat' => DocumentType::Sertifikat,
                    'doc_foto_workshop' => DocumentType::FotoWorkshop,
                ] as $field => $type) {
                    $path = $this->files->store($request->file($field), 'technician-documents');
                    $storedPaths[] = $path;
                    $profile->documents()->create(['type' => $type, 'file_path' => $path]);
                }

                return $user;
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                $this->files->delete($path);
            }
            throw $e;
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('teknisi.dashboard')
            ->with('status', 'Pendaftaran mitra diterima. Dokumen Anda akan diverifikasi Admin.');
    }
}
