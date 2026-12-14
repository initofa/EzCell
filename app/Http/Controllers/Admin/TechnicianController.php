<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyTechnicianRequest;
use App\Models\TechnicianProfile;
use App\Services\OrderStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Verifikasi dokumen mitra & pemantauan kuota (permission: verifikasi-teknisi / pantau-kuota-order). */
class TechnicianController extends Controller
{
    public function index(): View
    {
        abort_unless(request()->user()->can('verifikasi-teknisi') || request()->user()->can('pantau-kuota-order'), 403);

        return view('admin.technicians.index', [
            'profiles' => TechnicianProfile::query()->with(['user', 'documents'])->latest('id')->get(),
        ]);
    }

    public function show(TechnicianProfile $technician): View
    {
        abort_unless(request()->user()->can('verifikasi-teknisi'), 403);

        $technician->load(['user', 'documents', 'verifier']);

        return view('admin.technicians.show', ['profile' => $technician]);
    }

    public function approve(VerifyTechnicianRequest $request, TechnicianProfile $technician): RedirectResponse
    {
        $technician->loadMissing('user');

        $technician->update([
            'verification_status' => VerificationStatus::Approved,
            'verification_note' => $request->validated('verification_note'),
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ]);
        $technician->user->forceFill(['is_verified' => true])->save();

        return redirect()->route('admin.technicians.index')->with('status', 'Mitra '.$technician->workshop_name.' disetujui.');
    }

    public function reject(VerifyTechnicianRequest $request, TechnicianProfile $technician): RedirectResponse
    {
        $request->validate(['verification_note' => ['required', 'string', 'max:1000']]);
        $technician->loadMissing('user');

        $technician->update([
            'verification_status' => VerificationStatus::Rejected,
            'verification_note' => $request->validated('verification_note'),
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ]);
        // Mitra yang ditolak otomatis offline & tidak lagi masuk radar
        $technician->user->forceFill(['is_verified' => false, 'is_online' => false])->save();

        return redirect()->route('admin.technicians.index')->with('status', 'Mitra '.$technician->workshop_name.' ditolak.');
    }
}
