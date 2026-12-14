<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * UU PDP (Modul 7): hapus akun = anonimisasi PII + soft delete.
 * Data transaksi/keuangan tetap utuh agar laporan historis tidak rusak.
 */
final class AccountAnonymizer
{
    public function __construct(private readonly PrivateFileService $files)
    {
    }

    /** Apakah masih ada pesanan berjalan yang melibatkan user (menghalangi penghapusan). */
    public function hasOpenOrders(User $user): bool
    {
        return ServiceOrder::query()
            ->whereNotIn('status', ['BERGARANSI', 'DIBATALKAN'])
            ->where(fn ($q) => $q->where('customer_id', $user->id)->orWhere('technician_id', $user->id))
            ->exists()
            || ServiceOrder::query()
                ->where('status', 'DIBATALKAN')
                ->whereNotNull('technician_id')
                ->whereNull('device_returned_at')
                ->whereHas('estimation', fn ($q) => $q->where('approval_status', 'rejected'))
                ->where(fn ($q) => $q->where('customer_id', $user->id)->orWhere('technician_id', $user->id))
                ->exists();
    }

    public function anonymize(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->loadMissing('technicianProfile.documents');

            if ($user->technicianProfile !== null) {
                foreach ($user->technicianProfile->documents as $doc) {
                    $this->files->delete($doc->file_path);
                    $doc->delete();
                }
                $user->technicianProfile->forceFill([
                    'workshop_name' => 'Workshop Terhapus',
                    'workshop_address' => '-',
                ])->save();
            }

            $user->forceFill([
                'name' => 'Pengguna Terhapus #'.$user->id,
                'email' => 'anon-'.$user->id.'-'.Str::lower(Str::random(6)).'@deleted.ezcell.invalid',
                'google_id' => null,
                'avatar' => null,
                'phone' => null,
                'address' => null,
                'latitude' => null,
                'longitude' => null,
                'password' => Str::random(48),
                'remember_token' => null,
                'is_online' => false,
                'is_verified' => false,
                'anonymized_at' => now(),
            ])->save();

            $user->delete(); // soft delete
        });
    }
}
