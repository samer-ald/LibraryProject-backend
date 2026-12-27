<?php

namespace App\Services\Push;

use App\Contracts\PushSender;
use Illuminate\Support\Facades\Log;

class LogPushSender implements PushSender
{
    public function send(string $token, string $title, string $body, array $data = []): bool
    {
        Log::info('PUSH', ['token' => $token, 'title' => $title, 'body' => $body, 'data' => $data]);

        return true;
    }
}
