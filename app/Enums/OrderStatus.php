<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Preparing = 'preparing';
    case Sent = 'sent';
    case Received = 'received';
    case Returned = 'returned';

    public function next(): ?self
    {
        return match ($this) {
            self::Preparing => self::Sent,
            self::Sent => self::Received,
            self::Received => self::Returned,
            self::Returned => null,
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return $this->next() === $target;
    }
}