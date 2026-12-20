<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, User::where('role', 'owner')->count());
        $this->assertSame(1, User::where('role', 'borrower')->count());
        $this->assertSame(3, Category::count());
        $this->assertSame(5, Book::count());
    }

    public function test_seeded_owner_is_recognized_as_owner(): void
    {
        $this->seed();

        $this->assertTrue(User::where('phone', '0900000001')->first()->isOwner());
    }
}
