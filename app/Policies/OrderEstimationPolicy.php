<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ApprovalStatus;
use App\Models\OrderEstimation;
use App\Models\User;

class OrderEstimationPolicy
{
    public function view(User $user, OrderEstimation $estimation): bool
    {
        $order = $estimation->order;

        return $user->isAdmin() || $order->customer_id === $user->id || $order->technician_id === $user->id;
    }

    /** Hanya customer pemilik order yang boleh memutuskan Approval Gate. */
    public function respond(User $user, OrderEstimation $estimation): bool
    {
        return $estimation->order->customer_id === $user->id
            && $estimation->approval_status === ApprovalStatus::Pending;
    }
}
