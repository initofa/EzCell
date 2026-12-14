<?php

declare(strict_types=1);

namespace App\Enums;

enum HandoverMethod: string
{
    case PickupDelivery = 'pickup_delivery';
    case DropOff = 'drop_off';

    public function label(): string
    {
        return match ($this) {
            self::PickupDelivery => 'Pickup & Delivery',
            self::DropOff => 'Drop-off ke workshop',
        };
    }
}
