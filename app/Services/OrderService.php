<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CreateOrderDTO;
use App\Events\OrderPlaced;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
    ) {}

    public function listFor(User $user, ?OrderStatus $status = null): LengthAwarePaginator
    {
        return $user->isOwner()
            ? $this->orders->paginateAll(15, $status)
            : $this->orders->paginateForUser($user->id, 15, $status);
    }

    public function find(int $id): Order
    {
        return $this->orders->findWithRelations($id) ?? throw new ModelNotFoundException();
    }

    public function create(CreateOrderDTO $dto): Order
    {
        $orderId = DB::transaction(function () use ($dto): int {
            $books = Book::query()
                ->whereIn('id', array_column($dto->items, 'book_id'))
                ->get(['id', 'title', 'quantity', 'price'])
                ->keyBy('id');

            $items = [];

            foreach ($dto->items as $index => $item) {
                $book = $books->get($item['book_id']);

                if ($book->quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => __('orders.insufficient_stock', ['title' => $book->title]),
                    ]);
                }

                $items[] = [
                    'book_id' => $book->id,
                    'quantity' => $item['quantity'],
                    'price' => $book->price,
                    'return_date' => $item['return_date'],
                ];
            }

            $order = $this->orders->create($dto->userId, $dto->location, $dto->paymentInfo);
            $this->orders->addItems($order, $items);

            return $order->id;
        });

        OrderPlaced::dispatch($orderId);

        return $this->find($orderId);
    }

    public function changeStatus(int $orderId, OrderStatus $target): Order
    {
        DB::transaction(function () use ($orderId, $target): void {
            $order = $this->orders->findForUpdate($orderId) ?? throw new ModelNotFoundException();

            if (! $order->status->canTransitionTo($target)) {
                throw ValidationException::withMessages([
                    'status' => __('orders.invalid_transition'),
                ]);
            }

            match ($target) {
                OrderStatus::Sent => $this->decreaseStock($order),
                OrderStatus::Returned => $this->restoreStock($order),
                default => null,
            };

            $this->orders->updateStatus($order, $target);
        });

        return $this->find($orderId);
    }

    public function changePayment(int $orderId, PaymentStatus $target): Order
    {
        $order = $this->find($orderId);

        $this->orders->updatePaymentStatus($order, $target);

        return $this->find($orderId);
    }

    private function decreaseStock(Order $order): void
    {
        $items = $order->items()->get();

        // lock books in a fixed order (by id) to avoid deadlocks between concurrent orders
        $books = Book::query()
            ->whereIn('id', $items->pluck('book_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $book = $books->get($item->book_id);

            if ($book->quantity < $item->quantity) {
                throw ValidationException::withMessages([
                    'status' => __('orders.insufficient_stock', ['title' => $book->title]),
                ]);
            }
        }

        foreach ($items as $item) {
            $books->get($item->book_id)->decrement('quantity', $item->quantity);
        }
    }

    private function restoreStock(Order $order): void
    {
        foreach ($order->items()->get() as $item) {
            Book::query()->whereKey($item->book_id)->increment('quantity', $item->quantity);
        }
    }
}
