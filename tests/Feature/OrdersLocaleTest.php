<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrdersLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_message_follows_accept_language(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $owner->notify(new NewOrderNotification(1, 'Sara'));
        Sanctum::actingAs($owner);

        $this->getJson('/api/notifications', ['Accept-Language' => 'en'])
            ->assertJsonPath('data.0.message', 'Sara placed a new order (#1).');

        $this->getJson('/api/notifications', ['Accept-Language' => 'ar'])
            ->assertJsonPath('data.0.message', 'قام Sara بإنشاء طلب جديد (#1).');
    }

    public function test_insufficient_stock_message_follows_accept_language(): void
    {
        $borrower = User::factory()->create(['role' => 'borrower']);
        $book = Book::factory()->create(['title' => 'Cosmos', 'quantity' => 1]);
        Sanctum::actingAs($borrower);

        $payload = [
            'location' => 'Damascus',
            'payment_info' => 'Cash',
            'items' => [[
                'book_id' => $book->id,
                'quantity' => 5,
                'return_date' => now()->addDays(7)->toDateString(),
            ]],
        ];

        $this->postJson('/api/orders', $payload, ['Accept-Language' => 'ar'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.quantity' => 'الكمية المتوفرة من "Cosmos" غير كافية.']);

        $this->postJson('/api/orders', $payload, ['Accept-Language' => 'en'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.quantity' => 'The available quantity of "Cosmos" is not enough.']);
    }

    public function test_order_validation_messages_follow_accept_language(): void
    {
        $borrower = User::factory()->create(['role' => 'borrower']);
        $book = Book::factory()->create(['quantity' => 5]);
        Sanctum::actingAs($borrower);

        $payload = [
            'location' => 'Damascus',
            'payment_info' => '1234567890123456',
            'items' => [[
                'book_id' => $book->id,
                'quantity' => 0,
                'return_date' => now()->toDateString(),
            ]],
        ];

        $this->postJson('/api/orders', $payload, ['Accept-Language' => 'ar'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'payment_info' => 'صيغة حقل معلومات الدفع غير صحيحة.',
                'items.0.quantity' => 'يجب ألا تقل قيمة الكمية عن 1.',
                'items.0.return_date' => 'يجب أن يكون تاريخ الإرجاع في المستقبل.',
            ]);

        $this->postJson('/api/orders', $payload, ['Accept-Language' => 'en'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'payment_info' => 'The payment info field format is invalid.',
                'items.0.quantity' => 'The items.0.quantity field must be at least 1.',
                'items.0.return_date' => 'The items.0.return_date field must be a date after today.',
            ]);
    }

    public function test_invalid_transition_message_follows_accept_language(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $order = Order::factory()->create(['user_id' => $owner->id]);
        Sanctum::actingAs($owner);

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'received'], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status' => 'تغيير الحالة هذا غير مسموح.']);

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'received'], ['Accept-Language' => 'en'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status' => 'This status change is not allowed.']);
    }

    public function test_arabic_orders_file_has_same_keys_as_english(): void
    {
        $en = require base_path('lang/en/orders.php');
        $ar = require base_path('lang/ar/orders.php');

        $this->assertSame(array_keys($en), array_keys($ar));
        $this->assertSame(array_keys($en['notifications']), array_keys($ar['notifications']));
    }
}
