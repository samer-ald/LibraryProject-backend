<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\OrderRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private OrderRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = $this->app->make(OrderRepositoryInterface::class);
    }

    public function test_interface_is_bound_to_the_repository(): void
    {
        $this->assertInstanceOf(OrderRepository::class, $this->repository);
    }

    public function test_create_sets_default_statuses(): void
    {
        $user = User::factory()->create();

        $order = $this->repository->create($user->id, 'Damascus', 'Cash');

        $this->assertSame(OrderStatus::Preparing, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'user_id' => $user->id]);
    }

    public function test_add_items_stores_all_items(): void
    {
        $order = Order::factory()->create();
        $books = Book::factory()->count(2)->create();

        $this->repository->addItems($order, [
            ['book_id' => $books[0]->id, 'quantity' => 1, 'price' => 10, 'return_date' => now()->addDays(5)->toDateString()],
            ['book_id' => $books[1]->id, 'quantity' => 2, 'price' => 20, 'return_date' => now()->addDays(7)->toDateString()],
        ]);

        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'book_id' => $books[1]->id, 'quantity' => 2]);
    }

    public function test_paginate_for_user_returns_only_that_users_orders(): void
    {
        $user = User::factory()->create();
        Order::factory()->count(2)->create(['user_id' => $user->id]);
        Order::factory()->count(3)->create();

        $result = $this->repository->paginateForUser($user->id);

        $this->assertSame(2, $result->total());
    }

    public function test_paginate_all_returns_every_order(): void
    {
        Order::factory()->count(3)->create();

        $this->assertSame(3, $this->repository->paginateAll()->total());
    }

    public function test_find_with_relations_returns_null_for_missing_order(): void
    {
        $this->assertNull($this->repository->findWithRelations(999));
    }
}
