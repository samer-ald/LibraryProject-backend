<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_is_created_with_default_statuses(): void
    {
        $order = Order::factory()->create();

        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_order_has_items_and_each_item_has_a_book(): void
    {
        $order = Order::factory()->create();
        $book = Book::factory()->create();
        OrderItem::factory()->create(['order_id' => $order->id, 'book_id' => $book->id]);

        $item = $order->fresh()->items()->with('book')->first();

        $this->assertCount(1, $order->items);
        $this->assertTrue($item->book->is($book));
    }

    public function test_only_the_next_status_is_an_allowed_transition(): void
    {
        $this->assertTrue(OrderStatus::Preparing->canTransitionTo(OrderStatus::Sent));
        $this->assertTrue(OrderStatus::Sent->canTransitionTo(OrderStatus::Received));
        $this->assertTrue(OrderStatus::Received->canTransitionTo(OrderStatus::Returned));
        $this->assertFalse(OrderStatus::Preparing->canTransitionTo(OrderStatus::Received));
        $this->assertFalse(OrderStatus::Sent->canTransitionTo(OrderStatus::Preparing));
        $this->assertFalse(OrderStatus::Returned->canTransitionTo(OrderStatus::Received));
    }

    public function test_deleting_an_order_deletes_its_items(): void
    {
        $item = OrderItem::factory()->create();

        $item->order->delete();

        $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
    }
}
