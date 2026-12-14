<?php

declare(strict_types=1);

namespace App\Services\Midtrans;

/**
 * Abstraksi gateway Midtrans agar PaymentService dapat diuji tanpa jaringan.
 */
interface SnapGateway
{
    /** @param array<string, mixed> $params Parameter Snap (transaction_details, item_details, customer_details) */
    public function createSnapToken(array $params): string;

    /**
     * Status transaksi resmi dari Midtrans (server-to-server).
     *
     * @return array<string, mixed>
     */
    public function transactionStatus(string $orderId): array;
}
