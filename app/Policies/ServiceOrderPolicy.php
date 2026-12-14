<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\ServiceOrder;
use App\Models\User;

/** Otorisasi tingkat objek (anti-IDOR): hanya pemilik, teknisi yang ditugaskan, atau admin. */
class ServiceOrderPolicy
{
    public function view(User $user, ServiceOrder $order): bool
    {
        return $user->isAdmin()
            || $order->customer_id === $user->id
            || $order->technician_id === $user->id;
    }

    /** Berkas privat (foto kerusakan / QC) mengikuti hak lihat order. */
    public function viewFiles(User $user, ServiceOrder $order): bool
    {
        return $this->view($user, $order);
    }

    public function selectTechnician(User $user, ServiceOrder $order): bool
    {
        return $order->customer_id === $user->id && $order->isAwaitingTechnician();
    }

    public function cancel(User $user, ServiceOrder $order): bool
    {
        return $order->customer_id === $user->id
            && in_array($order->status, [OrderStatus::Diajukan, OrderStatus::Dikonfirmasi], true);
    }

    public function pay(User $user, ServiceOrder $order): bool
    {
        return $order->customer_id === $user->id;
    }

    public function review(User $user, ServiceOrder $order): bool
    {
        return $order->customer_id === $user->id && $order->status === OrderStatus::Bergaransi;
    }

    public function complain(User $user, ServiceOrder $order): bool
    {
        return $order->customer_id === $user->id
            && in_array($order->status, [OrderStatus::Selesai, OrderStatus::Bergaransi, OrderStatus::Diproses, OrderStatus::Dibatalkan], true);
    }

    /** Aksi teknisi (terima, tolak, terima perangkat, diagnosis, QC, konfirmasi kembali). */
    public function handle(User $user, ServiceOrder $order): bool
    {
        return $order->technician_id === $user->id && $user->isTeknisi();
    }

    public function viewReceipt(User $user, ServiceOrder $order): bool
    {
        return $this->view($user, $order);
    }
}
