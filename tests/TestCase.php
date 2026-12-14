<?php

namespace Tests;

use App\Services\Midtrans\SnapGateway;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Tests\Support\FakeSnapGateway;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        FakeSnapGateway::$created = [];
        FakeSnapGateway::$statusResponses = [];
        $this->app->bind(SnapGateway::class, FakeSnapGateway::class);
        $this->withoutVite();
    }

    /** Siapkan role & permission Spatie. Panggil di test yang butuh user ber-role. */
    protected function seedRoles(): void
    {
        $this->seed(RolePermissionSeeder::class);
    }

    /** Hitung signature Midtrans untuk payload webhook test. */
    protected function midtransPayload(string $orderId, int $gross, string $status = 'settlement', array $extra = []): array
    {
        $statusCode = '200';
        $grossStr = number_format($gross, 2, '.', '');

        return [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossStr,
            'transaction_status' => $status,
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'signature_key' => hash('sha512', $orderId.$statusCode.$grossStr.config('services.midtrans.server_key')),
        ] + $extra;
    }

    /** PNG 1x1 valid (tanpa ekstensi GD). $padKb menambah ukuran berkas untuk uji batas. */
    protected function fakePng(string $name = 'foto.png', int $padKb = 0): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png.str_repeat("\0", $padKb * 1024));
    }
}
