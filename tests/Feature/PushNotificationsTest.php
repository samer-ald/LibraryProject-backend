<?php

namespace Tests\Feature;

use App\Contracts\PushSender;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PushNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private object $push;

    protected function setUp(): void
    {
        parent::setUp();

        $this->push = new class implements PushSender
        {
            public array $sent = [];

            public bool $valid = true;

            public function send(string $token, string $title, string $body, array $data = []): bool
            {
                $this->sent[] = compact('token', 'title', 'body', 'data');

                return $this->valid;
            }
        };

        $this->app->instance(PushSender::class, $this->push);
    }

    private function placeOrder(User $borrower): void
    {
        $book = Book::factory()->create(['quantity' => 5]);
        Sanctum::actingAs($borrower);

        $this->postJson('/api/orders', [
            'location' => 'Damascus',
            'payment_info' => 'Cash on delivery',
            'items' => [[
                'book_id' => $book->id,
                'quantity' => 1,
                'return_date' => now()->addDays(7)->toDateString(),
            ]],
        ])->assertCreated();
    }

    public function test_owner_with_a_device_token_gets_a_push_for_a_new_order(): void
    {
        User::factory()->create(['role' => 'owner', 'fcm_token' => 'owner-device', 'locale' => 'en']);
        $borrower = User::factory()->create(['role' => 'borrower', 'name' => 'Sara']);

        $this->placeOrder($borrower);

        $this->assertCount(1, $this->push->sent);
        $this->assertSame('owner-device', $this->push->sent[0]['token']);
        $this->assertSame('New order', $this->push->sent[0]['title']);
        $this->assertStringContainsString('Sara', $this->push->sent[0]['body']);
        $this->assertSame('new_order', $this->push->sent[0]['data']['type']);
        $this->assertIsString($this->push->sent[0]['data']['order_id']);
    }

    public function test_owner_without_a_token_gets_only_the_stored_notification(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $borrower = User::factory()->create(['role' => 'borrower']);

        $this->placeOrder($borrower);

        $this->assertCount(0, $this->push->sent);
        $this->assertSame(1, $owner->notifications()->count());
    }

    public function test_borrower_gets_a_push_for_a_return_reminder(): void
    {
        $borrower = User::factory()->create(['role' => 'borrower', 'fcm_token' => 'borrower-device']);
        $order = Order::factory()->sent()->create(['user_id' => $borrower->id]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'return_date' => now()->addDays(2)->toDateString(),
        ]);

        $this->artisan('app:send-return-reminders')->assertSuccessful();

        $this->assertCount(1, $this->push->sent);
        $this->assertSame('borrower-device', $this->push->sent[0]['token']);
        $this->assertSame('return_reminder', $this->push->sent[0]['data']['type']);
        $this->assertSame(1, $borrower->notifications()->count());
    }

    public function test_a_dead_device_token_is_removed(): void
    {
        $this->push->valid = false;
        $owner = User::factory()->create(['role' => 'owner', 'fcm_token' => 'old-device']);

        $owner->notify(new NewOrderNotification(1, 'Sara'));

        $this->assertNull($owner->fresh()->fcm_token);
        $this->assertSame(1, $owner->notifications()->count());
    }

    public function test_the_push_text_follows_the_notification_language(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'fcm_token' => 'owner-device']);

        $owner->notify((new NewOrderNotification(7, 'Sara'))->locale('ar'));

        $this->assertSame('طلب جديد', $this->push->sent[0]['title']);
        $this->assertStringContainsString('Sara', $this->push->sent[0]['body']);
        $this->assertStringContainsString('7', $this->push->sent[0]['body']);
    }

    public function test_the_channel_ignores_notifications_that_do_not_support_push(): void
    {
        $owner = User::factory()->create(['fcm_token' => 'device']);
        $notification = new class extends \Illuminate\Notifications\Notification {};

        app(\App\Notifications\Channels\FcmChannel::class)->send($owner, $notification);

        $this->assertCount(0, $this->push->sent);
    }
    public function test_push_uses_the_users_stored_language(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'fcm_token' => 'owner-device', 'locale' => 'en']);
        $other = User::factory()->create(['role' => 'owner', 'fcm_token' => 'other-device', 'locale' => 'ar']);

        $owner->notify(new NewOrderNotification(7, 'Sara'));
        $other->notify(new NewOrderNotification(7, 'Sara'));

        $this->assertSame('New order', $this->push->sent[0]['title']);
        $this->assertSame('طلب جديد', $this->push->sent[1]['title']);
    }

    public function test_missing_stored_language_falls_back_to_arabic(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'fcm_token' => 'owner-device']);

        $owner->notify(new NewOrderNotification(7, 'Sara'));

        $this->assertSame('طلب جديد', $this->push->sent[0]['title']);
    }
}
