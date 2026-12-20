<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    private function borrower(): User
    {
        return User::factory()->create(['role' => 'borrower']);
    }

    private function orderWithItem(User $user, string $status, string $date, int $quantity, ?Book $book = null): Order
    {
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => $status,
            'created_at' => $date.' 10:00:00',
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'book_id' => ($book ?? Book::factory()->create())->id,
            'quantity' => $quantity,
        ]);

        return $order;
    }

    private function range(string $from = '2026-12-01', string $to = '2026-12-31'): string
    {
        return "from={$from}&to={$to}";
    }

    public function test_owner_borrowed_books_report_totals(): void
    {
        $bookA = Book::factory()->create(['title' => 'Book A']);
        $bookB = Book::factory()->create(['title' => 'Book B']);
        $u1 = $this->borrower();
        $u2 = $this->borrower();

        $this->orderWithItem($u1, 'sent', '2026-12-05', 2, $bookA);
        $this->orderWithItem($u2, 'received', '2026-12-05', 3, $bookA);
        $this->orderWithItem($u2, 'returned', '2026-12-10', 1, $bookB);

        Sanctum::actingAs($this->owner());

        $this->getJson('/api/reports/borrowed-books?'.$this->range())
            ->assertOk()
            ->assertJsonPath('data.total_books', 6)
            ->assertJsonCount(2, 'data.by_day')
            ->assertJsonPath('data.by_day.0.date', '2026-12-05')
            ->assertJsonPath('data.by_day.0.books', 5)
            ->assertJsonPath('data.by_day.1.books', 1)
            ->assertJsonPath('data.top_books.0.title', 'Book A')
            ->assertJsonPath('data.top_books.0.books', 5);
    }

    public function test_borrower_sees_only_own_borrowed_books(): void
    {
        $user = $this->borrower();
        $other = $this->borrower();

        $this->orderWithItem($user, 'sent', '2026-12-05', 2);
        $this->orderWithItem($other, 'sent', '2026-12-05', 7);

        Sanctum::actingAs($user);

        $this->getJson('/api/reports/borrowed-books?'.$this->range())
            ->assertOk()
            ->assertJsonPath('data.total_books', 2);
    }

    public function test_preparing_orders_are_not_counted_as_borrowed(): void
    {
        $this->orderWithItem($this->borrower(), 'preparing', '2026-12-05', 4);

        Sanctum::actingAs($this->owner());

        $this->getJson('/api/reports/borrowed-books?'.$this->range())
            ->assertOk()
            ->assertJsonPath('data.total_books', 0)
            ->assertJsonCount(0, 'data.by_day');
    }

    public function test_range_excludes_orders_outside_dates(): void
    {
        $user = $this->borrower();
        $this->orderWithItem($user, 'sent', '2026-11-30', 5);
        $this->orderWithItem($user, 'sent', '2026-12-15', 2);
        $this->orderWithItem($user, 'sent', '2027-01-01', 9);

        Sanctum::actingAs($this->owner());

        $this->getJson('/api/reports/borrowed-books?'.$this->range())
            ->assertOk()
            ->assertJsonPath('data.total_books', 2);
    }

    public function test_range_includes_the_last_day(): void
    {
        $this->orderWithItem($this->borrower(), 'sent', '2026-12-31', 3);

        Sanctum::actingAs($this->owner());

        $this->getJson('/api/reports/borrowed-books?'.$this->range())
            ->assertOk()
            ->assertJsonPath('data.total_books', 3);
    }

    public function test_orders_report_counts_by_status_with_all_statuses_present(): void
    {
        $user = $this->borrower();
        $this->orderWithItem($user, 'preparing', '2026-12-02', 1);
        $this->orderWithItem($user, 'preparing', '2026-12-03', 1);
        $this->orderWithItem($user, 'sent', '2026-12-04', 1);

        Sanctum::actingAs($this->owner());

        $this->getJson('/api/reports/orders?'.$this->range())
            ->assertOk()
            ->assertJsonPath('data.total_orders', 3)
            ->assertJsonPath('data.by_status.preparing', 2)
            ->assertJsonPath('data.by_status.sent', 1)
            ->assertJsonPath('data.by_status.received', 0)
            ->assertJsonPath('data.by_status.returned', 0);
    }

    public function test_borrower_orders_report_is_scoped_to_own_orders(): void
    {
        $user = $this->borrower();
        $this->orderWithItem($user, 'sent', '2026-12-04', 1);
        $this->orderWithItem($this->borrower(), 'sent', '2026-12-04', 1);

        Sanctum::actingAs($user);

        $this->getJson('/api/reports/orders?'.$this->range())
            ->assertOk()
            ->assertJsonPath('data.total_orders', 1);
    }

    public function test_range_validation(): void
    {
        Sanctum::actingAs($this->owner());

        $this->getJson('/api/reports/orders')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from', 'to']);

        $this->getJson('/api/reports/orders?from=2026-12-10&to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to']);

        $this->getJson('/api/reports/orders?from=banana&to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from']);
    }

    public function test_guest_cannot_view_reports(): void
    {
        $this->getJson('/api/reports/borrowed-books?'.$this->range())->assertUnauthorized();
        $this->getJson('/api/reports/orders?'.$this->range())->assertUnauthorized();
    }
}
