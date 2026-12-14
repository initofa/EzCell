<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\FeeCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/v1/calculate-breakdown : pratinjau K1 untuk form diagnosis (kalkulasi tetap di backend). */
class CalculateBreakdownController extends Controller
{
    public function __invoke(Request $request, FeeCalculatorService $calculator): JsonResponse
    {
        $data = $request->validate([
            'service_fee' => ['required', 'integer', 'min:0', 'max:50000000'],
            'sparepart_fee' => ['required', 'integer', 'min:0', 'max:50000000'],
            'delivery_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        return response()->json($calculator->calculateOrderBreakdown(
            (int) $data['service_fee'], (int) $data['sparepart_fee'], (int) $data['delivery_fee'],
        ));
    }
}
