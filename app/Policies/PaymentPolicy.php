<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        $order = $payment->order;

        return $user->isAdmin() || $order->customer_id === $user->id || $order->technician_id === $user->id;
    }

    public function pay(User $user, Payment $payment): bool
    {
        return $payment->order->customer_id === $user->id;
    }
}
