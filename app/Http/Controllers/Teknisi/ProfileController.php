<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teknisi;

use App\Enums\DocumentType;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTechnicianLocationRequest;
use App\Services\AccountAnonymizer;
use App\Services\PrivateFileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing('technicianProfile.documents');

        return view('teknisi.profile', ['user' => $user, 'profile' => $user->technicianProfile]);
    }

    public function update(UpdateTechnicianLocationRequest $request, PrivateFileService $files): RedirectResponse
    {
        $user = $request->user();
        $user->loadMissing('technicianProfile.documents');
        $profile = $user->technicianProfile;

        $docFields = [
            'doc_ktp' => DocumentType::Ktp,
            'doc_sertifikat' => DocumentType::Sertifikat,
            'doc_foto_workshop' => DocumentType::FotoWorkshop,
        ];

        $newPaths = [];
        $oldPaths = [];

        try {
            DB::transaction(function () use ($request, $user, $profile, $docFields, $files, &$newPaths, &$oldPaths): void {
                $user->update([
                    'phone' => $request->validated('phone'),
                    'address' => $request->validated('workshop_address'),
                    'latitude' => $request->validated('latitude'),
                    'longitude' => $request->validated('longitude'),
                ]);

                $profile->update([
                    'workshop_name' => $request->validated('workshop_name'),
                    'workshop_address' => $request->validated('workshop_address'),
                ]);

                $docsChanged = false;
                foreach ($docFields as $field => $type) {
                    if (! $request->hasFile($field)) {
                        continue;
                    }
                    $docsChanged = true;
                    $path = $files->store($request->file($field), 'technician-documents');
                    $newPaths[] = $path;

                    $existing = $profile->documents->firstWhere('type', $type);
                    if ($existing !== null) {
                        $oldPaths[] = $existing->file_path;
                        $existing->update(['file_path' => $path]);
                    } else {
                        $profile->documents()->create(['type' => $type, 'file_path' => $path]);
                    }
                }

                // Dokumen diunggah ulang setelah ditolak -> ajukan verifikasi ulang
                if ($docsChanged && $profile->verification_status === VerificationStatus::Rejected) {
                    $profile->update(['verification_status' => VerificationStatus::Pending, 'verification_note' => null]);
                }
            });
        } catch (\Throwable $e) {
            foreach ($newPaths as $p) {
                $files->delete($p);
            }
            throw $e;
        }

        foreach ($oldPaths as $p) {
            $files->delete($p);
        }

        return back()->with('status', 'Profil workshop diperbarui.');
    }

    public function destroy(Request $request, AccountAnonymizer $anonymizer): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($request->string('password')->toString(), (string) $user->password)) {
            return back()->withErrors(['password' => 'Kata sandi salah.'], 'deleteAccount');
        }

        if ($anonymizer->hasOpenOrders($user)) {
            return back()->with('error', 'Akun belum dapat dihapus karena masih ada pesanan yang berjalan.');
        }

        $anonymizer->anonymize($user);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('status', 'Akun mitra dihapus dan data pribadi dianonimkan.');
    }
}
