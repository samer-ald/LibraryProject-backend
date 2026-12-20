<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CreateOrderDTO;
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

    public function listFor(User $user): LengthAwarePaginator
    {
        return $user->isOwner()
            ? $this->orders->paginateAll()
            : $this->orders->paginateForUser($user->id);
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

        return $this->find($orderId);
    }
}
