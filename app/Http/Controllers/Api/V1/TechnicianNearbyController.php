<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\HandoverMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\TechnicianResource;
use App\Services\TechnicianMatchingService;
use App\Services\TechnicianRatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** GET /api/v1/technicians/nearby : radar Haversine <= 15 km (Modul 5). */
class TechnicianNearbyController extends Controller
{
    public function __invoke(Request $request, TechnicianMatchingService $matching, TechnicianRatingService $ratings): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'method' => ['nullable', Rule::enum(HandoverMethod::class)],
        ]);

        $method = HandoverMethod::tryFrom($data['method'] ?? '') ?? HandoverMethod::PickupDelivery;
        $candidates = $matching->nearby((float) $data['lat'], (float) $data['lng']);
        $ratingMap = $ratings->forTechnicians($candidates->pluck('user.id'));

        $rows = $candidates->map(fn (array $c) => $c + [
            'method' => $method,
            'rating' => $ratingMap->get($c['user']->id),
        ]);

        return response()->json([
            'data' => TechnicianResource::collection($rows)->resolve($request),
            'meta' => [
                'radius_km' => config('ezcell.max_radius_km'),
                'count' => $rows->count(),
                'method' => $method->value,
            ],
        ]);
    }
}
