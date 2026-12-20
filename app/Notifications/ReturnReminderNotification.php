<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ReturnReminderNotification extends Notification
{
    public function __construct(
        private readonly int $orderId,
        private readonly string $bookTitle,
        private readonly int $daysLeft,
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
            'type' => $this->type(),
            'order_id' => $this->orderId,
            'book_title' => $this->bookTitle,
            'days_left' => $this->daysLeft,
        ];
    }

    private function type(): string
    {
        return match (true) {
            $this->daysLeft > 0 => 'return_reminder',
            $this->daysLeft === 0 => 'return_due_today',
            default => 'return_overdue',
        };
    }
}
