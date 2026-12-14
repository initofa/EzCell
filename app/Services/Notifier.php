<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * R8: email dikirim SINKRON di dalam try-catch (Vercel memutus proses setelah response).
 * Kegagalan SMTP tidak boleh menggagalkan transaksi bisnis.
 */
final class Notifier
{
    public function send(?User $recipient, Mailable $mailable): bool
    {
        if ($recipient === null || $recipient->isAnonymized() || $recipient->trashed()) {
            return false;
        }

        try {
            Mail::to($recipient->email)->send($mailable);

            return true;
        } catch (Throwable $e) {
            Log::warning('Email notifikasi gagal dikirim', [
                'to' => $recipient->id,
                'mailable' => $mailable::class,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
