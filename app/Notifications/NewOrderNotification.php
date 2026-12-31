<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use App\Notifications\Channels\FcmChannel;
use App\Contracts\PushNotification;

class NewOrderNotification extends Notification implements PushNotification
{
    public function __construct(
        private readonly int $orderId,
        private readonly string $borrowerName,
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
        return [
            'title' => __('orders.push_titles.new_order'),
            'body' => __('orders.notifications.new_order', [
                'borrower_name' => $this->borrowerName,
                'order_id' => $this->orderId,
            ]),
            'data' => ['type' => 'new_order', 'order_id' => (string) $this->orderId],
        ];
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
