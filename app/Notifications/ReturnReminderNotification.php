<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use App\Notifications\Channels\FcmChannel;
use App\Contracts\PushNotification;

class ReturnReminderNotification extends Notification implements PushNotification
{
    public function __construct(
        private readonly int $orderId,
        private readonly string $bookTitle,
        private readonly int $daysLeft,
    ) {}

    /** @return array<int, string> */
    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    /** @return array{title: string, body: string, data: array<string, string>} */
    public function toFcm(object $notifiable): array
    {
        $type = $this->type();

        return [
            'title' => __('orders.push_titles.' . $type),
            'body' => __('orders.notifications.' . $type, [
                'book_title' => $this->bookTitle,
                'days_left' => $this->daysLeft,
            ]),
            'data' => ['type' => $type, 'order_id' => (string) $this->orderId],
        ];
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
