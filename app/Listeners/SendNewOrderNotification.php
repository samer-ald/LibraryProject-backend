<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Models\Order;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class SendNewOrderNotification implements ShouldQueue
{
    public function handle(OrderPlaced $event): void
    {
        $order = Order::query()->with('user:id,name')->find($event->orderId);

        if ($order === null) {
            return;
        }

        $owners = User::query()->where('role', 'owner')->get();

        Notification::send($owners, new NewOrderNotification($order->id, $order->user->name));
    }
}
