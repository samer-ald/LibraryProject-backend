<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Notifications\ReturnReminderNotification;

class ReturnReminderService
{
    /** Returns the number of reminders sent. */
    public function send(int $daysAhead = 3): int
    {
        $today = now()->startOfDay();
        $sent = 0;

        OrderItem::query()
            ->whereNull('return_reminder_sent_at')
            ->whereDate('return_date', '<=', $today->copy()->addDays($daysAhead))
            ->whereHas('order', fn ($query) => $query->whereIn('status', [
                OrderStatus::Sent->value,
                OrderStatus::Received->value,
            ]))
            ->with(['order.user', 'book:id,title'])
            ->chunkById(100, function ($items) use ($today, &$sent): void {
                foreach ($items as $item) {
                    $daysLeft = (int) $today->diffInDays($item->return_date->startOfDay(), false);

                    $item->order->user->notify(
                        new ReturnReminderNotification($item->order_id, $item->book->title, $daysLeft)
                    );

                    $item->forceFill(['return_reminder_sent_at' => now()])->save();
                    $sent++;
                }
            });

        return $sent;
    }
}
