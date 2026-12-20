<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnReminderTest extends TestCase
{
    use RefreshDatabase;

    private function item(User $user, int $daysFromToday, string $state = 'sent'): OrderItem
    {
        $factory = Order::factory();
        $order = match ($state) {
            'sent' => $factory->sent()->create(['user_id' => $user->id]),
            'received' => $factory->received()->create(['user_id' => $user->id]),
            'returned' => $factory->create(['user_id' => $user->id, 'status' => 'returned']),
            default => $factory->create(['user_id' => $user->id]),
        };

        return OrderItem::factory()->create([
            'order_id' => $order->id,
            'return_date' => now()->addDays($daysFromToday)->toDateString(),
        ]);
    }

    public function test_reminder_is_sent_for_an_item_due_soon(): void
    {
        $user = User::factory()->create(['role' => 'borrower']);
        $item = $this->item($user, 2);

        $this->artisan('app:send-return-reminders')
            ->expectsOutput('Reminders sent: 1')
            ->assertSuccessful();

        $notification = $user->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertSame('return_reminder', $notification->data['type']);
        $this->assertSame(2, $notification->data['days_left']);
        $this->assertNotNull($item->fresh()->return_reminder_sent_at);
    }

    public function test_reminder_is_sent_only_once(): void
    {
        $user = User::factory()->create(['role' => 'borrower']);
        $this->item($user, 1);

        $this->artisan('app:send-return-reminders');
        $this->artisan('app:send-return-reminders')->expectsOutput('Reminders sent: 0');

        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_no_reminder_for_far_future_return_date(): void
    {
        $user = User::factory()->create(['role' => 'borrower']);
        $this->item($user, 10);

        $this->artisan('app:send-return-reminders')->expectsOutput('Reminders sent: 0');

        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_no_reminder_for_orders_not_sent_or_already_returned(): void
    {
        $user = User::factory()->create(['role' => 'borrower']);
        $this->item($user, 1, 'preparing');
        $this->item($user, 1, 'returned');

        $this->artisan('app:send-return-reminders')->expectsOutput('Reminders sent: 0');

        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_overdue_item_gets_overdue_reminder(): void
    {
        $user = User::factory()->create(['role' => 'borrower']);
        $this->item($user, -2, 'received');

        $this->artisan('app:send-return-reminders');

        $notification = $user->notifications()->first();
        $this->assertSame('return_overdue', $notification->data['type']);
        $this->assertSame(-2, $notification->data['days_left']);
    }

    public function test_item_due_today_gets_due_today_reminder(): void
    {
        $user = User::factory()->create(['role' => 'borrower']);
        $this->item($user, 0);

        $this->artisan('app:send-return-reminders');

        $this->assertSame('return_due_today', $user->notifications()->first()->data['type']);
    }

    public function test_reminder_goes_only_to_the_order_owner(): void
    {
        $user = User::factory()->create(['role' => 'borrower']);
        $other = User::factory()->create(['role' => 'borrower']);
        $this->item($user, 1);

        $this->artisan('app:send-return-reminders');

        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame(0, $other->notifications()->count());
    }
}
