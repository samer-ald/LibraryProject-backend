<?php

namespace App\Contracts;

interface PushSender
{
    /**
     * Sends a push message to one device.
     * Returns false only when the device token is no longer valid.
     *
     * @param  array<string, string>  $data
     */
    public function send(string $token, string $title, string $body, array $data = []): bool;
}
