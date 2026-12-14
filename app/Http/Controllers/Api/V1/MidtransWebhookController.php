<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /api/v1/webhooks/midtrans : satu-satunya jalur yang mengubah pembayaran menjadi lunas (R5). */
class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        [$code, $message] = $payments->handleNotification($request->all());

        return response()->json(['message' => $message], $code);
    }
}
