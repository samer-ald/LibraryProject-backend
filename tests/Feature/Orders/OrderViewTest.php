<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrower_sees_only_own_orders(): void
    {
        $user = User::factory()->create(['role' => 'borrower']);
        Order::factory()->count(2)->create(['user_id' => $user->id]);
        Order::factory()->count(3)->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_owner_sees_all_orders(): void
    {
        Order::factory()->count(3)->create();
        Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_guest_cannot_list_orders(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();
    }

    public function test_borrower_can_view_own_order_with_items(): void
    {
        $user = User::factory()->create(['role' => 'borrower']);
        $order = Order::factory()->create(['user_id' => $user->id]);
        OrderItem::factory()->create(['order_id' => $order->id]);
        Sanctum::actingAs($user);

        $this->getJson("/api/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $order->id)
            ->assertJsonCount(1, 'data.items');
    }

    public function test_borrower_cannot_view_another_borrowers_order(): void
    {
        $order = Order::factory()->create();
        Sanctum::actingAs(User::factory()->create(['role' => 'borrower']));

        $this->getJson("/api/orders/{$order->id}")->assertForbidden();
    }

    public function test_owner_can_view_any_order(): void
    {
        $order = Order::factory()->create();
        Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

        $this->getJson("/api/orders/{$order->id}")->assertOk();
    }

    public function test_missing_order_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

        $this->getJson('/api/orders/9999')->assertNotFound();
    }
}
