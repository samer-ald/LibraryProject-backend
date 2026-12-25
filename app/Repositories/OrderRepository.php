<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository implements OrderRepositoryInterface
{
    public function create(int $userId, string $location, string $paymentInfo): Order
    {
        return Order::create([
            'user_id' => $userId,
            'status' => OrderStatus::Preparing,
            'payment_status' => PaymentStatus::Unpaid,
            'location' => $location,
            'payment_info' => $paymentInfo,
        ]);
    }

    public function addItems(Order $order, array $items): void
    {
        $order->items()->createMany($items);
    }

    public function findWithRelations(int $id): ?Order
    {
        return Order::with(['user', 'items.book'])->find($id);
    }

    public function findForUpdate(int $id): ?Order
    {
        return Order::query()->lockForUpdate()->find($id);
    }

    public function paginateForUser(int $userId, int $perPage = 15, ?OrderStatus $status = null): LengthAwarePaginator
    {
        return Order::query()
            ->where('user_id', $userId)
            ->when($status, fn($query) => $query->where('status', $status->value))
            ->with('items.book')
            ->latest('id')
            ->paginate($perPage);
    }

    public function paginateAll(int $perPage = 15, ?OrderStatus $status = null): LengthAwarePaginator
    {
        return Order::query()
            ->when($status, fn($query) => $query->where('status', $status->value))
            ->with(['user', 'items.book'])
            ->latest('id')
            ->paginate($perPage);
    }

    public function updateStatus(Order $order, OrderStatus $status): void
    {
        $order->update(['status' => $status]);
    }

    public function updatePaymentStatus(Order $order, PaymentStatus $status): void
    {
        $order->update(['payment_status' => $status]);
    }
}
