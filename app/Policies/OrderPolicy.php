<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->isOwner() || $order->user_id === $user->id;
    }

    public function updateStatus(User $user, Order $order, OrderStatus $target): bool
    {
        if ($user->isOwner()) {
            return true;
        }

        return $order->user_id === $user->id && $target === OrderStatus::Received;
    }

    public function updatePayment(User $user, Order $order): bool
    {
        return $user->isOwner();
    }
}
