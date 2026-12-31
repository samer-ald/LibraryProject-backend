<?php

namespace App\Contracts;

interface PushNotification
{
    /** @return array{title: string, body: string, data?: array<string, string>} */
    public function toFcm(object $notifiable): array;
}
