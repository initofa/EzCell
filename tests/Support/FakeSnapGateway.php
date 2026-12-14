<?php

namespace Tests\Support;

use App\Services\Midtrans\SnapGateway;

/** Pengganti Midtrans untuk test: tanpa jaringan. */
class FakeSnapGateway implements SnapGateway
{
    public static array $created = [];
    public static array $statusResponses = [];

    public function createSnapToken(array $params): string
    {
        self::$created[] = $params;

        return 'snap-token-'.$params['transaction_details']['order_id'];
    }

    public function transactionStatus(string $orderId): array
    {
        return self::$statusResponses[$orderId] ?? [];
    }
}
