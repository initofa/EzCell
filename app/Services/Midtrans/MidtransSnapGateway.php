<?php

declare(strict_types=1);

namespace App\Services\Midtrans;

use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

final class MidtransSnapGateway implements SnapGateway
{
    public function __construct()
    {
        Config::$serverKey = (string) config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function createSnapToken(array $params): string
    {
        return (string) Snap::getSnapToken($params);
    }

    public function transactionStatus(string $orderId): array
    {
        return json_decode(json_encode(Transaction::status($orderId)), true) ?: [];
    }
}
