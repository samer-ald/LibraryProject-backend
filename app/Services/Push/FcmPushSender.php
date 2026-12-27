<?php

namespace App\Services\Push;

use App\Contracts\PushSender;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

class FcmPushSender implements PushSender
{
    public function __construct(private readonly Messaging $messaging) {}

    public function send(string $token, string $title, string $body, array $data = []): bool
    {
        $message = CloudMessage::new()
            ->toToken($token)
            ->withNotification(Notification::create($title, $body))
            ->withData($data);

        try {
            $this->messaging->send($message);
        } catch (NotFound) {
            // the app was uninstalled or the token expired: the caller removes it
            return false;
        } catch (Throwable $e) {
            // a Firebase or network problem must never break an order or a reminder
            report($e);
        }

        return true;
    }
}
