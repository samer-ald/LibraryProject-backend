<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderPaymentTest extends TestCase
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

    public function test_owner_marks_order_as_paid(): void
    {
        $order = Order::factory()->create(['user_id' => $this->borrower()->id]);
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/payment", ['payment_status' => 'paid'])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid');

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_owner_can_set_order_back_to_unpaid(): void
    {
        $order = Order::factory()->paid()->create(['user_id' => $this->borrower()->id]);
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/payment", ['payment_status' => 'unpaid'])
            ->assertOk();

        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_borrower_cannot_change_payment_even_on_own_order(): void
    {
        $user = $this->borrower();
        $order = Order::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/orders/{$order->id}/payment", ['payment_status' => 'paid'])
            ->assertForbidden();

        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_invalid_payment_value_is_rejected(): void
    {
        $order = Order::factory()->create(['user_id' => $this->borrower()->id]);
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/payment", ['payment_status' => 'banana'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['payment_status']);
    }

    public function test_missing_payment_value_is_rejected(): void
    {
        $order = Order::factory()->create(['user_id' => $this->borrower()->id]);
        Sanctum::actingAs($this->owner());

        $this->patchJson("/api/orders/{$order->id}/payment", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['payment_status']);
    }

    public function test_guest_cannot_change_payment(): void
    {
        $order = Order::factory()->create(['user_id' => $this->borrower()->id]);

        $this->patchJson("/api/orders/{$order->id}/payment", ['payment_status' => 'paid'])
            ->assertUnauthorized();
    }

    public function test_missing_order_returns_404(): void
    {
        Sanctum::actingAs($this->owner());

        $this->patchJson('/api/orders/9999/payment', ['payment_status' => 'paid'])
            ->assertNotFound();
    }
}
