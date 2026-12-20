<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class CreateOrderDTO
{
    /**
     * @param array<int, array{book_id: int, quantity: int, return_date: string}> $items
     */
    public function __construct(
        public int $userId,
        public string $location,
        public string $paymentInfo,
        public array $items,
    ) {}
}
