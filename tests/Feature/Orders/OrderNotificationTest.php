<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Models\Book;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Book $book): array
    {
        return [
            'location' => 'Damascus, Mazzeh',
            'payment_info' => 'Cash on delivery',
            'items' => [
                [
                    'book_id' => $book->id,
                    'quantity' => 1,
                    'return_date' => now()->addDays(7)->toDateString(),
                ],
            ],
        ];
    }

    public function test_all_owners_are_notified_when_an_order_is_placed(): void
    {
        Notification::fake();

        $ownerA = User::factory()->create(['role' => 'owner']);
        $ownerB = User::factory()->create(['role' => 'owner']);
        $borrower = User::factory()->create(['role' => 'borrower']);
        $otherBorrower = User::factory()->create(['role' => 'borrower']);
        $book = Book::factory()->create(['quantity' => 5]);

        Sanctum::actingAs($borrower);
        $this->postJson('/api/orders', $this->payload($book))->assertCreated();

        Notification::assertSentTo([$ownerA, $ownerB], NewOrderNotification::class);
        Notification::assertNotSentTo([$borrower, $otherBorrower], NewOrderNotification::class);
    }

    public function test_notification_is_stored_with_type_and_borrower_name(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $borrower = User::factory()->create(['role' => 'borrower', 'name' => 'Sara']);
        $book = Book::factory()->create(['quantity' => 5]);

        Sanctum::actingAs($borrower);
        $this->postJson('/api/orders', $this->payload($book))->assertCreated();

        $notification = $owner->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertSame('new_order', $notification->data['type']);
        $this->assertSame('Sara', $notification->data['borrower_name']);
    }

    public function test_no_notification_when_order_creation_fails(): void
    {
        Notification::fake();

        User::factory()->create(['role' => 'owner']);
        $borrower = User::factory()->create(['role' => 'borrower']);
        $book = Book::factory()->create(['quantity' => 1]);

        $payload = $this->payload($book);
        $payload['items'][0]['quantity'] = 5;

        Sanctum::actingAs($borrower);
        $this->postJson('/api/orders', $payload)->assertUnprocessable();

        Notification::assertNothingSent();
    }
}
