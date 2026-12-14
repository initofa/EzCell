<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teknisi;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ServiceOrder;
use App\Services\OrderStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, OrderStatusService $orders): View
    {
        $user = $request->user();
        $user->loadMissing('technicianProfile.documents');
        $orders->expireStale(technicianId: $user->id); // K5 lazy check

        $all = ServiceOrder::query()
            ->with(['deviceCategory', 'customer', 'estimation', 'payment'])
            ->where('technician_id', $user->id)
            ->latest('id')
            ->get();

        $incoming = $all->filter(fn (ServiceOrder $o) => $o->status === OrderStatus::Diajukan)->values();
        $active = $all->filter(fn (ServiceOrder $o) => in_array($o->status, [OrderStatus::Dikonfirmasi, OrderStatus::DijemputDiantar, OrderStatus::Diproses, OrderStatus::Selesai], true)
            || ($o->status === OrderStatus::Dibatalkan && $o->hasDeviceInCustody()))->values();
        $history = $all->reject(fn (ServiceOrder $o) => $incoming->contains($o) || $active->contains($o))->values();

        return view('teknisi.dashboard', [
            'profile' => $user->technicianProfile,
            'incoming' => $incoming,
            'active' => $active,
            'history' => $history,
        ]);
    }

    /** Sakelar Online/Offline. Hanya mitra terverifikasi dengan lokasi workshop yang boleh online. */
    public function toggleOnline(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('kelola-status-online'), 403);

        $user = $request->user();
        $user->loadMissing('technicianProfile');

        if (! $user->is_online) {
            if (! $user->technicianProfile?->isApproved()) {
                return back()->with('error', 'Akun mitra Anda belum diverifikasi Admin.');
            }
            if (! $user->hasLocation()) {
                return back()->with('error', 'Lengkapi titik lokasi workshop di halaman profil terlebih dahulu.');
            }
        }

        $user->forceFill(['is_online' => ! $user->is_online])->save();

        return back()->with('status', $user->is_online ? 'Status Anda sekarang Online.' : 'Status Anda sekarang Offline.');
    }
}
