<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StoreOrderTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Book $book, array $override = []): array
    {
        return array_merge([
            'location' => 'Damascus, Mazzeh',
            'payment_info' => 'Cash on delivery',
            'items' => [
                [
                    'book_id' => $book->id,
                    'quantity' => 2,
                    'return_date' => now()->addDays(7)->toDateString(),
                ],
            ],
        ], $override);
    }

    private function borrower(): User
    {
        return User::factory()->create(['role' => 'borrower']);
    }

    public function test_borrower_can_create_an_order(): void
    {
        $user = $this->borrower();
        $book = Book::factory()->create(['quantity' => 5, 'price' => 12.50]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/orders', $this->payload($book));

        $response->assertCreated()
            ->assertJsonPath('data.status', 'preparing')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonCount(1, 'data.items');

        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'location' => 'Damascus, Mazzeh']);
        $this->assertDatabaseHas('order_items', ['book_id' => $book->id, 'quantity' => 2]);
    }

    public function test_item_price_is_copied_from_the_book(): void
    {
        $book = Book::factory()->create(['quantity' => 5, 'price' => 12.50]);
        Sanctum::actingAs($this->borrower());

        $this->postJson('/api/orders', $this->payload($book))->assertCreated();

        $this->assertDatabaseHas('order_items', ['book_id' => $book->id, 'price' => 12.50]);
    }

    public function test_creating_an_order_does_not_decrease_stock(): void
    {
        $book = Book::factory()->create(['quantity' => 5]);
        Sanctum::actingAs($this->borrower());

        $this->postJson('/api/orders', $this->payload($book))->assertCreated();

        $this->assertSame(5, $book->fresh()->quantity);
    }

    public function test_status_and_payment_status_cannot_be_injected(): void
    {
        $book = Book::factory()->create(['quantity' => 5]);
        Sanctum::actingAs($this->borrower());

        $this->postJson('/api/orders', $this->payload($book, [
            'status' => 'received',
            'payment_status' => 'paid',
        ]))->assertCreated();

        $this->assertDatabaseHas('orders', [
            'status' => OrderStatus::Preparing->value,
            'payment_status' => PaymentStatus::Unpaid->value,
        ]);
    }

    public function test_user_id_cannot_be_injected(): void
    {
        $user = $this->borrower();
        $other = $this->borrower();
        $book = Book::factory()->create(['quantity' => 5]);
        Sanctum::actingAs($user);

        $this->postJson('/api/orders', $this->payload($book, ['user_id' => $other->id]))->assertCreated();

        $this->assertDatabaseHas('orders', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('orders', ['user_id' => $other->id]);
    }

    public function test_order_is_rejected_when_stock_is_insufficient(): void
    {
        $book = Book::factory()->create(['quantity' => 1]);
        Sanctum::actingAs($this->borrower());

        $this->postJson('/api/orders', $this->payload($book))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.quantity']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_nothing_is_saved_when_one_of_several_items_fails(): void
    {
        $enough = Book::factory()->create(['quantity' => 5]);
        $notEnough = Book::factory()->create(['quantity' => 1]);
        Sanctum::actingAs($this->borrower());

        $payload = $this->payload($enough);
        $payload['items'][] = [
            'book_id' => $notEnough->id,
            'quantity' => 3,
            'return_date' => now()->addDays(7)->toDateString(),
        ];

        $this->postJson('/api/orders', $payload)->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_guest_cannot_create_an_order(): void
    {
        $book = Book::factory()->create(['quantity' => 5]);

        $this->postJson('/api/orders', $this->payload($book))->assertUnauthorized();
    }

    public function test_owner_cannot_create_an_order(): void
    {
        $book = Book::factory()->create(['quantity' => 5]);
        Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

        $this->postJson('/api/orders', $this->payload($book))->assertForbidden();
    }

    public function test_invalid_payload_returns_validation_errors(): void
    {
        Sanctum::actingAs($this->borrower());

        $this->postJson('/api/orders', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['location', 'payment_info', 'items']);
    }
}
