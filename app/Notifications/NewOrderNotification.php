<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification
{
    public function __construct(
        private readonly int $orderId,
        private readonly string $borrowerName,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'new_order',
            'order_id' => $this->orderId,
            'borrower_name' => $this->borrowerName,
        ];
    }
}
