<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, User::where('role', 'owner')->count());
        $this->assertSame(5, User::where('role', 'borrower')->count());
        $this->assertSame(7, Category::count());
        $this->assertSame(34, Book::count());
        $this->assertSame(8, Order::count());
        $this->assertSame(11, OrderItem::count());
        $this->assertSame(5, DB::table('favorites')->count());
        $this->assertSame(10, DB::table('notifications')->count());
    }

    public function test_seeded_owner_is_recognized_as_owner(): void
    {
        $this->seed();

        $this->assertTrue(User::where('phone', '0900000001')->first()->isOwner());
    }

    public function test_seeded_stock_is_consistent_and_not_decreased_twice(): void
    {
        $this->seed();
        $this->seed();

        // one sent order took one copy from the 4 in stock
        $this->assertSame(3, Book::where('title', 'The Kite Runner')->value('quantity'));
        // a returned order leaves the stock untouched
        $this->assertSame(7, Book::where('title', 'The Little Prince')->value('quantity'));
        // an out of stock book for testing
        $this->assertSame(0, Book::where('title', 'Refactoring')->value('quantity'));
    }

    public function test_seeded_reminders_go_to_the_right_borrowers(): void
    {
        $this->seed();

        $due = User::where('phone', '0900000002')->first()->notifications()->first();
        $overdue = User::where('phone', '0900000004')->first()->notifications()->first();

        $this->assertSame('return_reminder', $due->data['type']);
        $this->assertSame('return_overdue', $overdue->data['type']);
        $this->assertSame(0, User::where('phone', '0900000003')->first()->notifications()->count());
    }

    public function test_seeded_unverified_account_needs_the_otp(): void
    {
        $this->seed();

        $this->assertFalse(User::where('phone', '0900000099')->first()->hasVerifiedPhone());
        $this->assertTrue(User::where('phone', '0900000002')->first()->hasVerifiedPhone());
    }
}
