<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Services\InvalidOrderTransition;
use Closure;
use Illuminate\Http\RedirectResponse;

trait HandlesServiceErrors
{
    /**
     * Jalankan aksi service; ubah InvalidOrderTransition menjadi flash error yang ramah pengguna.
     */
    protected function attempt(Closure $action, string $successMessage): RedirectResponse
    {
        try {
            $action();
        } catch (InvalidOrderTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $successMessage);
    }
}
