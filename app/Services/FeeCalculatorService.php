<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HandoverMethod;

/**
 * PRD v2.0 Financial & Geospatial Calculator (100% Integer Rupiah).
 * Implements Decisions K1 (Split & Rounding) and K3 (Round-Trip Shipping).
 */
final class FeeCalculatorService
{
    public const int PLATFORM_SERVICE_FEE = 5000;
    public const int MIN_DELIVERY_FEE = 8000;
    public const int DELIVERY_RATE_PER_KM = 3000;
    public const int DELIVERY_ROUNDING_STEP = 500;

    /**
     * K3: Calculate total round-trip delivery fee in integer Rupiah.
     */
    public function calculateDeliveryFee(float $oneWayDistanceKm, HandoverMethod $method): int
    {
        if ($method === HandoverMethod::DropOff) {
            return 0;
        }

        $safeDistance = max(0.0, $oneWayDistanceKm);
        $rawFee = max(self::MIN_DELIVERY_FEE, (int) round($safeDistance * self::DELIVERY_RATE_PER_KM));

        return (int) (ceil($rawFee / self::DELIVERY_ROUNDING_STEP) * self::DELIVERY_ROUNDING_STEP);
    }

    /**
     * K1: Calculate customer total, platform commission, and technician earning.
     * Guarantees: platform_fee + technician_earning === total_amount.
     *
     * @return array{
     *   service_fee: int,
     *   sparepart_fee: int,
     *   delivery_fee: int,
     *   platform_service_fee: int,
     *   total_amount: int,
     *   platform_fee: int,
     *   technician_earning: int
     * }
     */
    public function calculateOrderBreakdown(int $serviceFee, int $sparepartFee, int $deliveryFee): array
    {
        $service = max(0, $serviceFee);
        $sparepart = max(0, $sparepartFee);
        $delivery = max(0, $deliveryFee);

        $totalAmount = $service + $sparepart + $delivery + self::PLATFORM_SERVICE_FEE;
        $platformFee = (int) floor(0.10 * $service) + self::PLATFORM_SERVICE_FEE;
        $technicianEarning = $totalAmount - $platformFee;

        return [
            'service_fee' => $service,
            'sparepart_fee' => $sparepart,
            'delivery_fee' => $delivery,
            'platform_service_fee' => self::PLATFORM_SERVICE_FEE,
            'total_amount' => $totalAmount,
            'platform_fee' => $platformFee,
            'technician_earning' => $technicianEarning,
        ];
    }

    /**
     * Haversine great-circle distance in kilometers (PRD Section 6.2).
     */
    public function calculateHaversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $radLat1 = deg2rad($lat1);
        $radLat2 = deg2rad($lat2);
        $radDeltaLng = deg2rad($lng2 - $lng1);

        $cosArg = cos($radLat1) * cos($radLat2) * cos($radDeltaLng) + sin($radLat1) * sin($radLat2);
        $clamped = min(1.0, max(-1.0, $cosArg));

        return round(6371.0 * acos($clamped), 2);
    }
}
