<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    private function borrower(): User
    {
        return User::factory()->create(['role' => 'borrower']);
    }

    /** @return array{0: Order, 1: Book} */
    private function orderWithBook(int $stock, int $quantity, ?User $user = null, string $state = 'create'): array
    {
        $book = Book::factory()->create(['quantity' => $stock]);
        $owner = ($user ?? $this->borrower())->id;
        $factory = Order::factory();
        $order = match ($state) {
            'sent' => $factory->sent()->create(['user_id' => $owner]),
            'received' => $factory->received()->create(['user_id' => $owner]),
            default => $factory->create(['user_id' => $owner]),
        };
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'book_id' => $book->id,
            'quantity' => $quantity,
        ]);

        return [$order, $book];
    }

    public function test_owner_sends_order_and_stock_decreases(): void
    {
        [$order, $book] = $this->orderWithBook(5, 2);
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'sent'])
            ->assertOk()
            ->assertJsonPath('data.status', 'sent');

        $this->assertSame(3, $book->fresh()->quantity);
    }

    public function test_sending_fails_and_changes_nothing_when_stock_is_insufficient(): void
    {
        [$order, $book] = $this->orderWithBook(1, 2);
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'sent'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
        $this->assertSame(1, $book->fresh()->quantity);
    }

    public function test_stock_does_not_decrease_on_other_transitions(): void
    {
        [$order, $book] = $this->orderWithBook(5, 2, null, 'sent');
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'received'])->assertOk();

        $this->assertSame(5, $book->fresh()->quantity);
    }

    public function test_owner_cannot_skip_a_status(): void
    {
        [$order] = $this->orderWithBook(5, 1);
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'received'])
            ->assertUnprocessable();

        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
    }

    public function test_status_cannot_go_backward(): void
    {
        [$order] = $this->orderWithBook(5, 1, null, 'sent');
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'preparing'])
            ->assertUnprocessable();
    }

    public function test_borrower_cannot_send_an_order(): void
    {
        $user = $this->borrower();
        [$order] = $this->orderWithBook(5, 1, $user);
        Sanctum::actingAs($user);

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'sent'])->assertForbidden();
    }

    public function test_borrower_can_mark_own_sent_order_as_received(): void
    {
        $user = $this->borrower();
        [$order] = $this->orderWithBook(5, 1, $user, 'sent');
        Sanctum::actingAs($user);

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'received'])
            ->assertOk()
            ->assertJsonPath('data.status', 'received');
    }

    public function test_borrower_cannot_change_another_borrowers_order(): void
    {
        [$order] = $this->orderWithBook(5, 1, null, 'sent');
        Sanctum::actingAs($this->borrower());

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'received'])->assertForbidden();
    }

    public function test_returning_an_order_restores_stock(): void
    {
        [$order, $book] = $this->orderWithBook(3, 2, null, 'received');
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'returned'])->assertOk();

        $this->assertSame(5, $book->fresh()->quantity);
    }

    public function test_invalid_status_value_is_rejected(): void
    {
        [$order] = $this->orderWithBook(5, 1);
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'banana'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_guest_cannot_change_status(): void
    {
        [$order] = $this->orderWithBook(5, 1);

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'sent'])->assertUnauthorized();
    }

    public function test_missing_order_returns_404(): void
    {
        Sanctum::actingAs($this->owner());

        $this->patchJson('/api/orders/9999/status', ['status' => 'sent'])->assertNotFound();
    }
}
