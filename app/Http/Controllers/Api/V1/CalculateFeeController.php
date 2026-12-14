<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\HandoverMethod;
use App\Http\Controllers\Controller;
use App\Services\FeeCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** GET /api/v1/calculate-fee : simulasi ongkir K3 (publik, dipakai Landing Page). */
class CalculateFeeController extends Controller
{
    public function __invoke(Request $request, FeeCalculatorService $calculator): JsonResponse
    {
        $data = $request->validate([
            'distance_km' => ['required', 'numeric', 'min:0', 'max:15'],
            // 'dropoff' diterima demi kompatibilitas mockup
            'method' => ['required', Rule::in(['pickup_delivery', 'drop_off', 'dropoff'])],
        ]);

        $method = in_array($data['method'], ['drop_off', 'dropoff'], true)
            ? HandoverMethod::DropOff
            : HandoverMethod::PickupDelivery;
        $distance = round((float) $data['distance_km'], 2);

        return response()->json([
            'distance_km' => $distance,
            'method' => $method->value,
            'delivery_fee' => $calculator->calculateDeliveryFee($distance, $method),
            'platform_service_fee' => FeeCalculatorService::PLATFORM_SERVICE_FEE,
        ]);
    }
}
