<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadQcRequest;
use App\Models\ServiceOrder;
use App\Services\InvalidOrderTransition;
use App\Services\OrderStatusService;
use App\Services\PrivateFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Progres perbaikan: unggah foto QC lalu tandai siap dibayar (K2). */
class ProgressController extends Controller
{
    public function store(UploadQcRequest $request, ServiceOrder $order, OrderStatusService $orders, PrivateFileService $files): RedirectResponse
    {
        Gate::authorize('handle', $order);

        $oldPath = $order->qc_photo;
        $newPath = $files->store($request->file('qc_photo'), 'qc-photos');

        try {
            $orders->markRepairDone($order, $request->user(), $newPath);
        } catch (InvalidOrderTransition $e) {
            $files->delete($newPath); // jangan tinggalkan berkas yatim
            return back()->with('error', $e->getMessage());
        }

        if ($oldPath !== null && $oldPath !== $newPath) {
            $files->delete($oldPath);
        }

        return back()->with('status', 'Foto QC diunggah. Customer sekarang dapat melakukan pembayaran.');
    }
}
