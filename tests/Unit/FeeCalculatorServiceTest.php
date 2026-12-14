<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\HandoverMethod;
use App\Services\FeeCalculatorService;
use PHPUnit\Framework\TestCase;

final class FeeCalculatorServiceTest extends TestCase
{
    private FeeCalculatorService $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new FeeCalculatorService();
    }

    public function test_k3_dropoff_delivery_fee_is_always_zero(): void
    {
        $this->assertSame(0, $this->calculator->calculateDeliveryFee(12.5, HandoverMethod::DropOff));
    }

    public function test_k3_pickup_delivery_enforces_minimum_and_500_rupiah_rounding(): void
    {
        $this->assertSame(8000, $this->calculator->calculateDeliveryFee(1.2, HandoverMethod::PickupDelivery));
        $this->assertSame(8000, $this->calculator->calculateDeliveryFee(2.0, HandoverMethod::PickupDelivery));
        $this->assertSame(13000, $this->calculator->calculateDeliveryFee(4.2, HandoverMethod::PickupDelivery));
        $this->assertSame(9500, $this->calculator->calculateDeliveryFee(3.1, HandoverMethod::PickupDelivery));
    }

    public function test_k1_split_sum_always_equals_total_amount_for_odd_values(): void
    {
        $result = $this->calculator->calculateOrderBreakdown(175555, 50000, 9500);

        $this->assertSame(240055, $result['total_amount']);
        $this->assertSame(22555, $result['platform_fee']);
        $this->assertSame(217500, $result['technician_earning']);
        $this->assertSame($result['total_amount'], $result['platform_fee'] + $result['technician_earning']);
    }

    public function test_haversine_clamps_identical_coordinates_to_zero(): void
    {
        $this->assertSame(0.0, $this->calculator->calculateHaversineKm(-6.8914, 107.6132, -6.8914, 107.6132));
    }
}
