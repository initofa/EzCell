<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function response(string $path): StreamedResponse
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = $this->disk();

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
