<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * GET /api/v1/geocode/reverse : proxy Nominatim OSM (R10).
 * Dipanggil server-side agar header User-Agent identitas aplikasi benar-benar terkirim,
 * hasil di-cache per koordinat, dan dibatasi throttle (Nominatim maksimal 1 request/detik).
 */
class ReverseGeocodeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lat = round((float) $data['lat'], 4);
        $lng = round((float) $data['lng'], 4);

        $address = Cache::remember("geocode:{$lat}:{$lng}", now()->addDay(), function () use ($lat, $lng): ?string {
            try {
                $res = Http::withUserAgent((string) config('ezcell.nominatim_user_agent'))
                    ->acceptJson()
                    ->timeout(6)
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format' => 'jsonv2', 'lat' => $lat, 'lon' => $lng, 'accept-language' => 'id', 'zoom' => 18,
                    ]);

                return $res->successful() ? ($res->json('display_name') ?: null) : null;
            } catch (Throwable) {
                return null;
            }
        });

        return response()->json([
            'address' => $address ?? sprintf('Koordinat %.5f, %.5f', $lat, $lng),
            'resolved' => $address !== null,
        ]);
    }
}
