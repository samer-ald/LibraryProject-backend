<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    public function create(int $userId, string $location, string $paymentInfo): Order;

    /**
     * @param array<int, array{book_id: int, quantity: int, price: string|float|int, return_date: string}> $items
     */
    public function addItems(Order $order, array $items): void;

    public function findWithRelations(int $id): ?Order;

    public function findForUpdate(int $id): ?Order;

    public function paginateForUser(int $userId, int $perPage = 15): LengthAwarePaginator;

    public function paginateAll(int $perPage = 15): LengthAwarePaginator;

    public function updateStatus(Order $order, OrderStatus $status): void;

    public function updatePaymentStatus(Order $order, PaymentStatus $status): void;
}
