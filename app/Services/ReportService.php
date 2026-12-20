<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\CarbonImmutable;

class ReportService
{
    /** @return array{total_books: int, by_day: array<int, array{date: string, books: int}>, top_books: array<int, array{book_id: int, title: string, books: int}>} */
    public function borrowedBooks(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $lent = [OrderStatus::Sent->value, OrderStatus::Received->value, OrderStatus::Returned->value];

        $items = OrderItem::query()
            ->with(['order:id,created_at', 'book:id,title'])
            ->whereHas('order', function ($query) use ($user, $from, $to, $lent): void {
                $query->whereIn('status', $lent)->whereBetween('created_at', [$from, $to]);

                if (! $user->isOwner()) {
                    $query->where('user_id', $user->id);
                }
            })
            ->get();

        $byDay = $items
            ->groupBy(fn (OrderItem $item) => $item->order->created_at->toDateString())
            ->map(fn ($group, $date) => ['date' => $date, 'books' => (int) $group->sum('quantity')])
            ->sortKeys()
            ->values()
            ->all();

        $topBooks = $items
            ->groupBy('book_id')
            ->map(fn ($group, $bookId) => [
                'book_id' => (int) $bookId,
                'title' => $group->first()->book->title,
                'books' => (int) $group->sum('quantity'),
            ])
            ->sortByDesc('books')
            ->take(5)
            ->values()
            ->all();

        return [
            'total_books' => (int) $items->sum('quantity'),
            'by_day' => $byDay,
            'top_books' => $topBooks,
        ];
    }

    /** @return array{total_orders: int, by_status: array<string, int>} */
    public function orders(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $query = Order::query()->whereBetween('created_at', [$from, $to]);

        if (! $user->isOwner()) {
            $query->where('user_id', $user->id);
        }

        $counts = $query->get(['id', 'status'])->countBy(fn (Order $order) => $order->status->value);

        $byStatus = [];
        foreach (OrderStatus::cases() as $status) {
            $byStatus[$status->value] = (int) $counts->get($status->value, 0);
        }

        return [
            'total_orders' => array_sum($byStatus),
            'by_status' => $byStatus,
        ];
    }
}
