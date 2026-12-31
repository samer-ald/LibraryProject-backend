<?php

namespace App\Notifications\Channels;

use App\Contracts\PushSender;
use Illuminate\Notifications\Notification;
use App\Contracts\PushNotification;

class FcmChannel
{
    public function __construct(private readonly PushSender $push) {}

    public function send(object $notifiable, Notification $notification): void
    {
        // a user without a device token (never logged in from the app) just has no push
        if (! $notification instanceof PushNotification || ! $notifiable->fcm_token) {
            return;
        }

        $message = $notification->toFcm($notifiable);

        $delivered = $this->push->send(
            $notifiable->fcm_token,
            $message['title'],
            $message['body'],
            $message['data'] ?? [],
        );

        // the device token is dead (app uninstalled): stop using it
        if (! $delivered) {
            $notifiable->clearFcmToken();
        }
    }
}
