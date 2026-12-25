<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Order;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class OrderViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create(['role' => 'borrower']);
        Order::factory()->create(['user_id' => $user->id]);
        Order::factory()->received()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->getJson('/api/orders?status=received')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/orders?status=banana')->assertUnprocessable();
    }
}
