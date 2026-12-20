<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'book_id' => Book::factory(),
            'quantity' => 1,
            'price' => fake()->randomFloat(2, 5, 100),
            'return_date' => now()->addDays(fake()->numberBetween(3, 14))->toDateString(),
        ];
    }
}
