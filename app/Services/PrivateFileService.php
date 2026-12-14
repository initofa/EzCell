<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * R1/R12: semua unggahan disimpan di disk PRIVAT dan hanya disajikan lewat controller berotorisasi.
 */
final class PrivateFileService
{
    public function disk(): Filesystem
    {
        return Storage::disk((string) config('ezcell.private_disk', 'local'));
    }

    /** Simpan dengan nama acak (path tidak dapat ditebak). Return path relatif. */
    public function store(UploadedFile $file, string $directory): string
    {
        $path = $this->disk()->putFile($directory, $file);

        if ($path === false) {
            throw new \RuntimeException('Gagal menyimpan berkas ke penyimpanan privat.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            $this->disk()->delete($path);
        }
    }

    public function exists(?string $path): bool
    {
        return $path !== null && $path !== '' && $this->disk()->exists($path);
    }

    public function response(string $path): Response
    {
        $diskName = (string) config('ezcell.private_disk', 'local');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = $this->disk();

        // Di produksi (Supabase S3), arahkan ke signed URL agar tidak memakan limit/bandwidth fungsi Vercel.
        if (config("filesystems.disks.{$diskName}.driver") === 's3') {
            try {
                return redirect()->away($disk->temporaryUrl($path, now()->addMinutes(5)), 302, [
                    'Cache-Control' => 'private, no-store',
                ]);
            } catch (\Throwable) {
                // Fallback ke streaming jika endpoint S3 tidak mendukung presigned URL.
            }
        }

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
