<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use App\Models\TechnicianDocument;
use App\Services\PrivateFileService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * R12: satu-satunya pintu ke berkas privat. URL tidak dapat ditebak & selalu lewat Policy.
 */
class FileController extends Controller
{
    public function __construct(private readonly PrivateFileService $files)
    {
    }

    public function orderPhoto(ServiceOrder $order, string $kind): StreamedResponse
    {
        abort_unless(in_array($kind, ['problem', 'qc'], true), 404);
        Gate::authorize('viewFiles', $order);

        $path = $kind === 'problem' ? $order->problem_photo : $order->qc_photo;
        abort_unless($this->files->exists($path), 404);

        return $this->files->response($path);
    }

    public function technicianDocument(TechnicianDocument $document): StreamedResponse
    {
        $user = request()->user();
        $document->load('profile');

        // Hanya Admin (verifikasi) dan pemilik dokumen
        abort_unless($user->can('verifikasi-teknisi') || $document->profile->user_id === $user->id, 403);
        abort_unless($this->files->exists($document->file_path), 404);

        return $this->files->response($document->file_path);
    }
}
