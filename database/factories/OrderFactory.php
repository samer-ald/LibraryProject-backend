<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => OrderStatus::Preparing,
            'payment_status' => PaymentStatus::Unpaid,
            'location' => fake()->address(),
            'payment_info' => 'Cash on delivery',
        ];
    }

    public function sent(): static
    {
        return $this->state(['status' => OrderStatus::Sent]);
    }

    public function received(): static
    {
        return $this->state(['status' => OrderStatus::Received]);
    }

    public function paid(): static
    {
        return $this->state(['payment_status' => PaymentStatus::Paid]);
    }
}
